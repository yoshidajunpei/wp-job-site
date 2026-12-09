<?php
/**
 * 求人の検索フォーム。結果は求人一覧（/jobs/）に表示する。
 */
$params = kyujin_search_params();
?>
<form class="search-form" method="get" action="<?php echo esc_url( get_post_type_archive_link( 'job' ) ); ?>" role="search">
	<label class="field field--wide"><span>キーワード</span>
		<input type="search" name="kw" value="<?php echo esc_attr( $params['kw'] ); ?>" placeholder="例：経理、リモート、未経験">
	</label>
	<?php kyujin_taxonomy_select( 'job_category', '職種', $params['job_category'] ); ?>
	<?php kyujin_taxonomy_select( 'job_area', '勤務地', $params['job_area'] ); ?>
	<?php kyujin_taxonomy_select( 'job_type', '雇用形態', $params['job_type'] ); ?>
	<label class="field"><span>月給</span>
		<select name="salary">
			<option value="">指定なし</option>
			<?php foreach ( kyujin_salary_options() as $man ) : ?>
				<option value="<?php echo (int) $man; ?>" <?php selected( $params['salary'], $man ); ?>><?php echo (int) $man; ?>万円以上</option>
			<?php endforeach; ?>
		</select>
	</label>
	<button class="button" type="submit">検索する</button>
</form>
