<?php
/**
 * 求人一覧（/jobs/）。検索条件は inc/search.php で反映している。
 */
get_header();
global $wp_query;
?>
<div class="container section">
	<h1 class="page-title">求人を探す</h1>
	<?php get_template_part( 'template-parts/search-form' ); ?>

	<p class="result-count">
		<?php echo kyujin_is_filtered() ? '検索結果' : '掲載中の求人'; ?>
		<strong><?php echo esc_html( number_format( (int) $wp_query->found_posts ) ); ?></strong> 件
		<?php if ( kyujin_is_filtered() ) : ?>
			<a class="clear-link" href="<?php echo esc_url( get_post_type_archive_link( 'job' ) ); ?>">条件をクリア</a>
		<?php endif; ?>
	</p>

	<?php if ( have_posts() ) : ?>
		<div class="job-list">
			<?php while ( have_posts() ) : the_post(); ?>
				<?php get_template_part( 'template-parts/job-card' ); ?>
			<?php endwhile; ?>
		</div>
		<?php the_posts_pagination( array( 'mid_size' => 1, 'prev_text' => '前へ', 'next_text' => '次へ' ) ); ?>
	<?php else : ?>
		<div class="empty">
			<p>条件に合う求人が見つかりませんでした。</p>
			<p>キーワードを変える、条件を減らすなどして、もう一度お試しください。</p>
		</div>
	<?php endif; ?>
</div>
<?php
get_footer();
