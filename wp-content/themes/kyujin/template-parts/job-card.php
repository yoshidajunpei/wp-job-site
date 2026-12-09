<?php
/**
 * 求人一覧の1件分。ループの中で使う。
 */
$post_id = get_the_ID();
?>
<article class="job-card">
	<div class="job-card__head">
		<p class="job-card__company"><?php echo esc_html( kyujin_get_field( $post_id, 'company' ) ); ?></p>
		<?php if ( kyujin_is_new() ) : ?><span class="badge badge--new">NEW</span><?php endif; ?>
	</div>
	<h2 class="job-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
	<ul class="job-card__tags">
		<?php foreach ( array( 'job_category', 'job_type' ) as $taxonomy ) : ?>
			<?php $text = kyujin_terms_text( $post_id, $taxonomy ); ?>
			<?php if ( $text ) : ?><li><?php echo esc_html( $text ); ?></li><?php endif; ?>
		<?php endforeach; ?>
	</ul>
	<dl class="job-card__meta">
		<div><dt>給与</dt><dd><?php echo esc_html( kyujin_salary_text( $post_id ) ); ?></dd></div>
		<div><dt>勤務地</dt><dd><?php echo esc_html( kyujin_terms_text( $post_id, 'job_area' ) ); ?></dd></div>
	</dl>
	<p class="job-card__excerpt"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_content() ), 60, '…' ) ); ?></p>
	<a class="button button--outline" href="<?php the_permalink(); ?>">詳細を見る</a>
</article>
