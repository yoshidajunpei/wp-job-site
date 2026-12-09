<?php
/**
 * 応募ページ（固定ページ「entry」）。URL の ?job_code={求人番号} の求人に応募する。
 */
get_header();
$job = kyujin_entry_job();
?>
<div class="container section narrow">
	<h1 class="page-title">応募フォーム</h1>
	<?php if ( ! $job ) : ?>
		<div class="empty">
			<p>応募する求人が見つかりません。募集が終了したか、URL が正しくない可能性があります。</p>
			<p><a class="button" href="<?php echo esc_url( get_post_type_archive_link( 'job' ) ); ?>">求人一覧へ</a></p>
		</div>
	<?php elseif ( ! kyujin_entry_form_id() || ! shortcode_exists( 'contact-form-7' ) ) : ?>
		<div class="empty"><p>応募フォームが設定されていません。管理者にお問い合わせください。</p></div>
	<?php else : ?>
		<div class="card entry-job">
			<p class="muted">応募する求人</p>
			<p class="entry-job__title"><a href="<?php echo esc_url( get_permalink( $job ) ); ?>"><?php echo esc_html( get_the_title( $job ) ); ?></a></p>
			<p><?php echo esc_html( kyujin_get_field( $job->ID, 'company' ) ); ?>　<?php echo esc_html( kyujin_salary_text( $job->ID ) ); ?></p>
		</div>
		<div class="card">
			<?php echo do_shortcode( '[contact-form-7 id="' . kyujin_entry_form_id() . '"]' ); ?>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
