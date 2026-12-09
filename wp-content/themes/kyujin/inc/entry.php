<?php
/**
 * 応募フォーム（Contact Form 7）との連携。
 *
 * 求人詳細の「この求人に応募する」から /entry/?job_code={求人番号} へ移動し、
 * フォームの hidden 項目 job_code に求人番号が入る（[hidden job_code default:get]）。
 * ※ パラメータ名を job にすると、WordPress が投稿タイプ job の表示と解釈して 404 になるため job_code にしている。
 * 送信時に求人名・会社名を送信データへ追加するので、通知メールと Flamingo（応募の保存）にも残る。
 */

defined( 'ABSPATH' ) || exit;

/** 応募フォームの ID（初期設定スクリプトで作成して保存する） */
function kyujin_entry_form_id(): int {
	return (int) get_option( 'kyujin_entry_form_id', 0 );
}

/** 応募ページの URL */
function kyujin_entry_url( WP_Post $job ): string {
	return add_query_arg( 'job_code', rawurlencode( kyujin_get_field( $job->ID, 'job_code' ) ), home_url( '/entry/' ) );
}

/** 求人番号から、公開中の求人を取得する。 */
function kyujin_published_job_by_code( string $code ): ?WP_Post {
	$post_id = kyujin_find_job_by_code( sanitize_text_field( $code ) );
	$post    = $post_id ? get_post( $post_id ) : null;
	return ( $post && 'publish' === $post->post_status ) ? $post : null;
}

/** 応募ページで表示中の求人（URL の job_code から取得） */
function kyujin_entry_job(): ?WP_Post {
	$code = isset( $_GET['job_code'] ) && is_string( $_GET['job_code'] ) ? wp_unslash( $_GET['job_code'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return '' === $code ? null : kyujin_published_job_by_code( $code );
}

/** 応募フォームの送信かどうか */
function kyujin_is_entry_form( $contact_form ): bool {
	return $contact_form instanceof WPCF7_ContactForm && $contact_form->id() === kyujin_entry_form_id();
}

// 求人番号が公開中の求人でなければ、送信を受け付けない
add_filter( 'wpcf7_validate', function ( $result, $tags ) {
	if ( ! kyujin_is_entry_form( WPCF7_ContactForm::get_current() ) ) {
		return $result;
	}
	foreach ( $tags as $tag ) {
		if ( 'job_code' === $tag->name ) {
			$code = isset( $_POST['job_code'] ) ? wp_unslash( $_POST['job_code'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- CF7 が独自に検証する
			if ( ! is_string( $code ) || ! kyujin_published_job_by_code( $code ) ) {
				$result->invalidate( $tag, 'この求人は応募を受け付けていません。求人一覧からもう一度お選びください。' );
			}
		}
	}
	return $result;
}, 10, 2 );

// 送信データに求人名と会社名を追加する（メール本文の [job-title] [job-company] と Flamingo で使う）
add_filter( 'wpcf7_posted_data', function ( array $posted ) {
	if ( ! kyujin_is_entry_form( WPCF7_ContactForm::get_current() ) ) {
		return $posted;
	}
	$job = kyujin_published_job_by_code( (string) ( $posted['job_code'] ?? '' ) );
	if ( $job ) {
		$posted['job-title']   = get_the_title( $job );
		$posted['job-company'] = kyujin_get_field( $job->ID, 'company' );
	}
	return $posted;
} );
