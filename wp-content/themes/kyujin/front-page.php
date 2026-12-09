<?php
/**
 * トップページ：検索フォーム、職種から探す、新着求人。
 */
get_header();
$latest = new WP_Query( array( 'post_type' => 'job', 'posts_per_page' => 4, 'no_found_rows' => true ) );
$total  = (int) wp_count_posts( 'job' )->publish;
?>
<section class="hero">
	<div class="container">
		<h1 class="hero__title">あなたに合う仕事が、きっと見つかる。</h1>
		<p class="hero__lead">掲載中の求人 <strong><?php echo esc_html( number_format( $total ) ); ?></strong> 件</p>
		<?php get_template_part( 'template-parts/search-form' ); ?>
	</div>
</section>

<section class="container section">
	<h2 class="section__title">職種から探す</h2>
	<ul class="category-list">
		<?php foreach ( get_terms( array( 'taxonomy' => 'job_category', 'hide_empty' => true ) ) as $term ) : ?>
			<li><a href="<?php echo esc_url( add_query_arg( 'job_category', $term->slug, get_post_type_archive_link( 'job' ) ) ); ?>">
				<?php echo esc_html( $term->name ); ?><span class="count"><?php echo (int) $term->count; ?></span></a></li>
		<?php endforeach; ?>
	</ul>
</section>

<section class="container section">
	<h2 class="section__title">新着の求人</h2>
	<div class="job-list">
		<?php while ( $latest->have_posts() ) : $latest->the_post(); ?>
			<?php get_template_part( 'template-parts/job-card' ); ?>
		<?php endwhile; wp_reset_postdata(); ?>
	</div>
	<p class="center"><a class="button" href="<?php echo esc_url( get_post_type_archive_link( 'job' ) ); ?>">すべての求人を見る</a></p>
</section>
<?php
get_footer();
