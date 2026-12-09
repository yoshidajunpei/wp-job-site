<?php
/**
 * 求人の入力項目。投稿メタ（post meta）に保存し、管理画面に入力欄を追加する。
 */

defined( 'ABSPATH' ) || exit;

/**
 * 項目の定義。キーは投稿メタのキー、CSV の列名にも同じ定義を使う。
 *
 * @return array<string, array{label: string, type: string, required?: bool, options?: array<string,string>}>
 */
function kyujin_job_fields(): array {
	return array(
		'job_code'     => array( 'label' => '求人番号', 'type' => 'text', 'required' => true ),
		'company'      => array( 'label' => '会社名', 'type' => 'text', 'required' => true ),
		'salary_type'  => array( 'label' => '給与の種類', 'type' => 'select', 'required' => true, 'options' => kyujin_salary_types() ),
		'salary_min'   => array( 'label' => '給与（下限・円）', 'type' => 'number', 'required' => true ),
		'salary_max'   => array( 'label' => '給与（上限・円）', 'type' => 'number' ),
		'work_hours'   => array( 'label' => '勤務時間', 'type' => 'text' ),
		'access'       => array( 'label' => '勤務地の詳細・アクセス', 'type' => 'text' ),
		'requirements' => array( 'label' => '応募資格', 'type' => 'textarea' ),
	);
}

/** @return array<string,string> 給与の種類（保存値 => 表示名） */
function kyujin_salary_types(): array {
	return array(
		'monthly' => '月給',
		'hourly'  => '時給',
		'yearly'  => '年収',
	);
}

/** 求人の項目の値を取得する。 */
function kyujin_get_field( int $post_id, string $key ): string {
	return (string) get_post_meta( $post_id, '_kyujin_' . $key, true );
}

/**
 * 入力値を項目の種類に合わせて整える。
 *
 * @return string|int|null 保存する値。不正な値は null
 */
function kyujin_sanitize_field( string $key, $value ) {
	$field = kyujin_job_fields()[ $key ];
	$value = is_string( $value ) ? trim( $value ) : '';
	if ( '' === $value ) {
		return '';
	}
	switch ( $field['type'] ) {
		case 'number':
			$digits = str_replace( array( ',', '円' ), '', $value );
			return ctype_digit( $digits ) ? (int) $digits : null;
		case 'select':
			return array_key_exists( $value, $field['options'] ) ? $value : null;
		case 'textarea':
			return sanitize_textarea_field( $value );
		default:
			return sanitize_text_field( $value );
	}
}

/**
 * 項目の値をまとめて検証する。管理画面と CSV 取り込みの両方で使う。
 *
 * @param array<string,mixed> $values 項目キー => 入力値（スラッシュを取り除いたもの）
 * @return array{values: array<string,mixed>, errors: string[]}
 */
function kyujin_validate_fields( array $values, int $post_id = 0 ): array {
	$clean  = array();
	$errors = array();
	foreach ( kyujin_job_fields() as $key => $field ) {
		$value = kyujin_sanitize_field( $key, $values[ $key ] ?? '' );
		if ( null === $value ) {
			$errors[] = $field['label'] . 'の値が正しくありません';
			continue;
		}
		if ( ! empty( $field['required'] ) && '' === $value ) {
			$errors[] = $field['label'] . 'を入力してください';
			continue;
		}
		$clean[ $key ] = $value;
	}
	if ( ! $errors && '' !== $clean['salary_max'] && $clean['salary_max'] < $clean['salary_min'] ) {
		$errors[] = '給与の上限は下限以上にしてください';
	}
	if ( ! $errors ) {
		$other = kyujin_find_job_by_code( (string) $clean['job_code'] );
		if ( $other && $other !== $post_id ) {
			$errors[] = '求人番号「' . $clean['job_code'] . '」はすでに使われています';
		}
	}
	return array( 'values' => $clean, 'errors' => $errors );
}

/** 求人番号から求人の投稿 ID を探す。見つからなければ 0。 */
function kyujin_find_job_by_code( string $code ): int {
	if ( '' === $code ) {
		return 0;
	}
	$ids = get_posts( array(
		'post_type'      => 'job',
		'post_status'    => 'any',
		'meta_key'       => '_kyujin_job_code',
		'meta_value'     => $code,
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'no_found_rows'  => true,
	) );
	return $ids ? (int) $ids[0] : 0;
}

/** 検証済みの値を保存する。 */
function kyujin_save_fields( int $post_id, array $values ): void {
	foreach ( $values as $key => $value ) {
		update_post_meta( $post_id, '_kyujin_' . $key, $value );
	}
}

// ---------------------------------------------------------------- 管理画面の入力欄

// 求人は入力項目が中心なので、ブロックエディターではなくクラシックエディターで編集する
add_filter( 'use_block_editor_for_post_type', function ( bool $use, string $post_type ) {
	return 'job' === $post_type ? false : $use;
}, 10, 2 );

add_action( 'add_meta_boxes_job', function () {
	add_meta_box( 'kyujin-job-fields', '募集要項', 'kyujin_render_meta_box', 'job', 'normal', 'high' );
} );

function kyujin_render_meta_box( WP_Post $post ): void {
	wp_nonce_field( 'kyujin_save_job', 'kyujin_job_nonce' );
	$errors = get_transient( 'kyujin_job_errors_' . $post->ID );
	if ( $errors ) {
		delete_transient( 'kyujin_job_errors_' . $post->ID );
		echo '<div class="notice notice-error inline"><p>' . implode( '<br>', array_map( 'esc_html', $errors ) ) . '</p></div>';
	}
	echo '<table class="form-table" role="presentation">';
	foreach ( kyujin_job_fields() as $key => $field ) {
		$id    = 'kyujin_' . $key;
		$value = kyujin_get_field( $post->ID, $key );
		$mark  = ! empty( $field['required'] ) ? ' <span style="color:#d63638">*</span>' : '';
		echo '<tr><th scope="row"><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . $mark . '</label></th><td>';
		switch ( $field['type'] ) {
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="kyujin[' . esc_attr( $key ) . ']"><option value="">選択してください</option>';
				foreach ( $field['options'] as $option => $label ) {
					echo '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $label ) . '</option>';
				}
				echo '</select>';
				break;
			case 'textarea':
				echo '<textarea id="' . esc_attr( $id ) . '" name="kyujin[' . esc_attr( $key ) . ']" rows="4" class="large-text">' . esc_textarea( $value ) . '</textarea>';
				break;
			default:
				$type = 'number' === $field['type'] ? 'number' : 'text';
				echo '<input type="' . $type . '" id="' . esc_attr( $id ) . '" name="kyujin[' . esc_attr( $key ) . ']" value="' . esc_attr( $value ) . '" class="regular-text"' . ( 'number' === $type ? ' min="0" step="1"' : '' ) . '>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

add_action( 'save_post_job', function ( int $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! isset( $_POST['kyujin_job_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['kyujin_job_nonce'] ), 'kyujin_save_job' ) ) {
		return; // 管理画面の入力欄から送られた保存だけを扱う（CSV 取り込みは別の経路で保存する）
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$input  = isset( $_POST['kyujin'] ) && is_array( $_POST['kyujin'] ) ? wp_unslash( $_POST['kyujin'] ) : array(); // 値は kyujin_validate_fields で検証する
	$result = kyujin_validate_fields( $input, $post_id );
	if ( $result['errors'] ) {
		set_transient( 'kyujin_job_errors_' . $post_id, $result['errors'], 60 );
		return;
	}
	kyujin_save_fields( $post_id, $result['values'] );
} );
