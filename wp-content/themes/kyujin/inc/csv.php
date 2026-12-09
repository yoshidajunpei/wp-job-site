<?php
/**
 * 求人の CSV 取り込み・出力。
 *
 * - 管理画面「求人 > CSV入出力」から操作する
 * - 求人番号（job_code）が同じ求人があれば更新、なければ新規登録する
 * - 1行でもエラーがあれば何も登録せず、エラーの行番号と内容を表示する（中途半端な取り込みを防ぐ）
 * - 文字コードは UTF-8（BOM あり・なし）と Shift_JIS（Excel で保存した CSV）に対応する
 * - WP-CLI からも実行できる：wp kyujin import <ファイル>
 */

defined( 'ABSPATH' ) || exit;

const KYUJIN_CSV_TAXONOMIES = array( 'job_category', 'job_area', 'job_type' );

/** CSV の列（1行目の見出し）。 */
function kyujin_csv_columns(): array {
	return array_merge(
		array( 'job_code', 'title', 'status', 'content' ),
		array_keys( array_diff_key( kyujin_job_fields(), array( 'job_code' => true ) ) ),
		KYUJIN_CSV_TAXONOMIES
	);
}

/**
 * CSV ファイルを読み込み、行ごとの連想配列にする。
 *
 * @return array{rows: array<int, array<string,string>>, errors: string[]} rows のキーは CSV 上の行番号
 */
function kyujin_csv_read( string $path ): array {
	$content = file_get_contents( $path );
	if ( false === $content || '' === $content ) {
		return array( 'rows' => array(), 'errors' => array( 'ファイルを読み込めませんでした' ) );
	}
	$content = preg_replace( '/^\xEF\xBB\xBF/', '', $content ); // BOM を除く
	if ( ! mb_check_encoding( $content, 'UTF-8' ) ) {
		$content = mb_convert_encoding( $content, 'UTF-8', 'SJIS-win' );
	}

	$stream = fopen( 'php://temp', 'r+' );
	fwrite( $stream, $content );
	rewind( $stream );

	$header = fgetcsv( $stream, null, ',', '"', '' );
	$header = array_map( static fn( $h ) => trim( (string) $h ), $header ?: array() );
	$missing = array_diff( array( 'job_code', 'title' ), $header );
	if ( $missing ) {
		fclose( $stream );
		return array( 'rows' => array(), 'errors' => array( '1行目に必要な列がありません：' . implode( '、', $missing ) ) );
	}
	$unknown = array_diff( $header, kyujin_csv_columns() );
	if ( $unknown ) {
		fclose( $stream );
		return array( 'rows' => array(), 'errors' => array( '1行目に不明な列があります：' . implode( '、', $unknown ) ) );
	}

	$rows   = array();
	$errors = array();
	$line   = 1;
	while ( ( $cells = fgetcsv( $stream, null, ',', '"', '' ) ) !== false ) {
		++$line;
		if ( array( null ) === $cells || '' === trim( implode( '', $cells ) ) ) {
			continue; // 空行は読み飛ばす
		}
		if ( count( $cells ) !== count( $header ) ) {
			$errors[] = $line . '行目：列の数が見出しと一致しません（' . count( $cells ) . '列）';
			continue;
		}
		$rows[ $line ] = array_combine( $header, $cells );
	}
	fclose( $stream );
	return array( 'rows' => $rows, 'errors' => $errors );
}

/**
 * CSV を検証してから取り込む。
 *
 * @return array{created: int, updated: int, errors: string[]}
 */
function kyujin_csv_import( string $path ): array {
	$result = array( 'created' => 0, 'updated' => 0, 'errors' => array() );
	$read   = kyujin_csv_read( $path );
	if ( $read['errors'] ) {
		$result['errors'] = $read['errors'];
		return $result;
	}
	if ( ! $read['rows'] ) {
		$result['errors'][] = '取り込むデータがありません';
		return $result;
	}

	// 1. すべての行を検証する
	$jobs  = array();
	$codes = array();
	foreach ( $read['rows'] as $line => $row ) {
		$errors = array();
		$code   = trim( $row['job_code'] ?? '' );
		if ( isset( $codes[ $code ] ) && '' !== $code ) {
			$errors[] = '求人番号「' . $code . '」が' . $codes[ $code ] . '行目と重複しています';
		}
		$codes[ $code ] = $line;

		$title = sanitize_text_field( $row['title'] ?? '' );
		if ( '' === $title ) {
			$errors[] = '求人タイトルを入力してください';
		}
		$status = trim( $row['status'] ?? '' ) ?: 'publish';
		if ( ! in_array( $status, array( 'publish', 'draft' ), true ) ) {
			$errors[] = 'status は publish か draft にしてください';
		}

		$post_id = kyujin_find_job_by_code( $code );
		$fields  = kyujin_validate_fields( $row, $post_id );
		$errors  = array_merge( $errors, $fields['errors'] );

		if ( $errors ) {
			$result['errors'][] = $line . '行目：' . implode( '／', $errors );
			continue;
		}
		$jobs[] = array(
			'post_id' => $post_id,
			'post'    => array(
				'post_type'    => 'job',
				'post_name'    => sanitize_title( $code ), // URL は /jobs/j-0001/ のように求人番号にする
				'post_title'   => $title,
				'post_status'  => $status,
				'post_content' => wp_kses_post( $row['content'] ?? '' ),
			),
			'fields'  => $fields['values'],
			'terms'   => array_intersect_key( $row, array_flip( KYUJIN_CSV_TAXONOMIES ) ),
		);
	}
	if ( $result['errors'] ) {
		return $result; // エラーが1件でもあれば何も登録しない
	}

	// 2. 登録・更新する
	foreach ( $jobs as $job ) {
		$postarr = $job['post'];
		if ( $job['post_id'] ) {
			$postarr['ID'] = $job['post_id'];
		}
		$post_id = wp_insert_post( wp_slash( $postarr ), true );
		if ( is_wp_error( $post_id ) ) {
			$result['errors'][] = '「' . $postarr['post_title'] . '」を保存できませんでした：' . $post_id->get_error_message();
			continue;
		}
		kyujin_save_fields( $post_id, $job['fields'] );
		foreach ( $job['terms'] as $taxonomy => $names ) {
			kyujin_csv_set_terms( $post_id, $taxonomy, $names );
		}
		$job['post_id'] ? ++$result['updated'] : ++$result['created'];
	}
	return $result;
}

/** 「営業|事務」のように | 区切りで書かれた分類を設定する。なければ作成する。 */
function kyujin_csv_set_terms( int $post_id, string $taxonomy, string $names ): void {
	$term_ids = array();
	foreach ( array_filter( array_map( 'trim', explode( '|', $names ) ) ) as $name ) {
		$term = term_exists( $name, $taxonomy );
		if ( ! $term ) {
			$term = wp_insert_term( $name, $taxonomy );
			if ( ! is_wp_error( $term ) ) {
				kyujin_ascii_term_slug( (int) $term['term_id'], $taxonomy );
			}
		}
		if ( ! is_wp_error( $term ) ) {
			$term_ids[] = (int) $term['term_id'];
		}
	}
	wp_set_object_terms( $post_id, $term_ids, $taxonomy );
}

/**
 * 日本語の名前から作られたスラッグ（%e5%96%b6... のような形）を、「cat-3」のような英数字に置き換える。
 * 検索結果の URL（?job_category=cat-3）を短く読みやすくするため。
 */
function kyujin_ascii_term_slug( int $term_id, string $taxonomy ): void {
	$term = get_term( $term_id, $taxonomy );
	if ( $term && ! is_wp_error( $term ) && str_contains( $term->slug, '%' ) ) {
		$prefix = array( 'job_category' => 'cat', 'job_area' => 'area', 'job_type' => 'type' )[ $taxonomy ] ?? 'term';
		wp_update_term( $term_id, $taxonomy, array( 'slug' => $prefix . '-' . $term_id ) );
	}
}

/** 求人を CSV に出力する（Excel で開けるよう UTF-8 BOM 付き）。 */
function kyujin_csv_export( $out ): void {
	fwrite( $out, "\xEF\xBB\xBF" );
	fputcsv( $out, kyujin_csv_columns(), ',', '"', '' );
	$posts = get_posts( array(
		'post_type'      => 'job',
		'post_status'    => array( 'publish', 'draft' ),
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );
	foreach ( $posts as $post ) {
		$row = array();
		foreach ( kyujin_csv_columns() as $column ) {
			$row[] = match ( true ) {
				'title' === $column   => $post->post_title,
				'status' === $column  => $post->post_status,
				'content' === $column => $post->post_content,
				in_array( $column, KYUJIN_CSV_TAXONOMIES, true ) => implode( '|', wp_get_post_terms( $post->ID, $column, array( 'fields' => 'names' ) ) ),
				default               => kyujin_get_field( $post->ID, $column ),
			};
		}
		fputcsv( $out, $row, ',', '"', '' );
	}
}

// ---------------------------------------------------------------- 管理画面

add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=job', 'CSV入出力', 'CSV入出力', 'edit_others_posts', 'kyujin-csv', 'kyujin_render_csv_page' );
} );

function kyujin_render_csv_page(): void {
	$result = get_transient( 'kyujin_csv_result_' . get_current_user_id() );
	delete_transient( 'kyujin_csv_result_' . get_current_user_id() );
	?>
	<div class="wrap">
		<h1>求人の CSV 入出力</h1>
		<?php if ( $result ) : ?>
			<?php if ( $result['errors'] ) : ?>
				<div class="notice notice-error"><p><strong>取り込みを中止しました（データは登録されていません）。</strong>次のエラーを修正して、もう一度お試しください。</p>
					<ul style="list-style:disc;padding-left:1.5em"><?php foreach ( $result['errors'] as $error ) : ?><li><?php echo esc_html( $error ); ?></li><?php endforeach; ?></ul></div>
			<?php else : ?>
				<div class="notice notice-success"><p>取り込みが完了しました（新規 <?php echo (int) $result['created']; ?> 件、更新 <?php echo (int) $result['updated']; ?> 件）。</p></div>
			<?php endif; ?>
		<?php endif; ?>

		<h2>CSV 出力</h2>
		<p>公開中・下書きの求人を CSV で出力します。Excel でそのまま開けます。</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kyujin_csv_export">
			<?php wp_nonce_field( 'kyujin_csv_export' ); ?>
			<?php submit_button( 'CSV をダウンロード', 'secondary', 'submit', false ); ?>
		</form>

		<h2 style="margin-top:2em">CSV 取り込み</h2>
		<p>求人番号（job_code）が同じ求人は更新、それ以外は新規登録します。1行でもエラーがあれば、何も登録しません。</p>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="kyujin_csv_import">
			<?php wp_nonce_field( 'kyujin_csv_import' ); ?>
			<input type="file" name="csv" accept=".csv,text/csv" required>
			<?php submit_button( '取り込む', 'primary', 'submit', false ); ?>
		</form>
		<p class="description">列：<code><?php echo esc_html( implode( ',', kyujin_csv_columns() ) ); ?></code><br>
			給与の種類は monthly（月給）／hourly（時給）／yearly（年収）。職種・勤務地・雇用形態は「営業|事務」のように | で区切ると複数指定できます。</p>
	</div>
	<?php
}

add_action( 'admin_post_kyujin_csv_export', function () {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( '権限がありません', 403 );
	}
	check_admin_referer( 'kyujin_csv_export' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="jobs-' . wp_date( 'Ymd' ) . '.csv"' );
	kyujin_csv_export( fopen( 'php://output', 'w' ) );
	exit;
} );

add_action( 'admin_post_kyujin_csv_import', function () {
	if ( ! current_user_can( 'edit_others_posts' ) ) {
		wp_die( '権限がありません', 403 );
	}
	check_admin_referer( 'kyujin_csv_import' );
	$file = $_FILES['csv'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- tmp_name のみを読み込む
	if ( ! $file || UPLOAD_ERR_OK !== $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
		$result = array( 'created' => 0, 'updated' => 0, 'errors' => array( 'CSV ファイルを選択してください' ) );
	} elseif ( $file['size'] > 5 * MB_IN_BYTES ) {
		$result = array( 'created' => 0, 'updated' => 0, 'errors' => array( 'ファイルサイズは 5MB までです' ) );
	} else {
		$result = kyujin_csv_import( $file['tmp_name'] );
	}
	set_transient( 'kyujin_csv_result_' . get_current_user_id(), $result, 60 );
	wp_safe_redirect( admin_url( 'edit.php?post_type=job&page=kyujin-csv' ) );
	exit;
} );

// ---------------------------------------------------------------- WP-CLI

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'kyujin import', function ( array $args ) {
		$result = kyujin_csv_import( $args[0] );
		if ( $result['errors'] ) {
			foreach ( $result['errors'] as $error ) {
				WP_CLI::warning( $error );
			}
			WP_CLI::error( '取り込みを中止しました' );
		}
		WP_CLI::success( sprintf( '新規 %d 件、更新 %d 件', $result['created'], $result['updated'] ) );
	} );
}
