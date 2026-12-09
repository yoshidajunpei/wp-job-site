<?php get_header(); ?>
<div class="container section narrow center">
	<h1 class="page-title">ページが見つかりません</h1>
	<p>お探しのページは移動または削除された可能性があります。</p>
	<p><a class="button" href="<?php echo esc_url( get_post_type_archive_link( 'job' ) ); ?>">求人一覧へ</a></p>
</div>
<?php get_footer(); ?>
