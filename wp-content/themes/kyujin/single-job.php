<?php
/**
 * 求人詳細（/jobs/{スラッグ}/）。
 */
get_header();
while ( have_posts() ) :
	the_post();
	$post_id = get_the_ID();
	$rows    = array(
		'職種'     => kyujin_terms_text( $post_id, 'job_category' ),
		'雇用形態' => kyujin_terms_text( $post_id, 'job_type' ),
		'給与'     => kyujin_salary_text( $post_id ),
		'勤務地'   => trim( kyujin_terms_text( $post_id, 'job_area' ) . '　' . kyujin_get_field( $post_id, 'access' ) ),
		'勤務時間' => kyujin_get_field( $post_id, 'work_hours' ),
		'応募資格' => kyujin_get_field( $post_id, 'requirements' ),
	);
	?>
	<div class="container section job-detail">
		<p class="breadcrumb"><a href="<?php echo esc_url( get_post_type_archive_link( 'job' ) ); ?>">求人一覧</a> ＞ <?php the_title(); ?></p>
		<p class="job-detail__company"><?php echo esc_html( kyujin_get_field( $post_id, 'company' ) ); ?></p>
		<h1 class="page-title"><?php the_title(); ?></h1>
		<p class="muted">求人番号：<?php echo esc_html( kyujin_get_field( $post_id, 'job_code' ) ); ?>　掲載日：<?php echo esc_html( get_the_date( 'Y年n月j日' ) ); ?></p>

		<div class="job-detail__body">
			<section class="card">
				<h2>仕事内容</h2>
				<div class="entry-content"><?php the_content(); ?></div>
			</section>
			<section class="card">
				<h2>募集要項</h2>
				<table class="spec-table">
					<?php foreach ( $rows as $label => $value ) : ?>
						<?php if ( '' !== $value ) : ?>
							<tr><th><?php echo esc_html( $label ); ?></th><td><?php echo nl2br( esc_html( $value ) ); ?></td></tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</table>
			</section>
		</div>
		<p class="center"><a class="button button--large" href="<?php echo esc_url( kyujin_entry_url( get_post() ) ); ?>">この求人に応募する</a></p>
	</div>
	<?php
endwhile;
get_footer();
