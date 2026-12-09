<?php
/**
 * 求人一覧（/jobs/）の検索。URL のパラメータから WP_Query の条件を組み立てる。
 *   kw           キーワード（求人タイトル・本文）
 *   job_category 職種のスラッグ
 *   job_area     勤務地のスラッグ
 *   job_type     雇用形態のスラッグ
 *   salary       月給の下限（万円）
 */

defined( 'ABSPATH' ) || exit;

/**
 * 検索条件を URL から取り出して整える。
 *
 * @return array{kw: string, job_category: string, job_area: string, job_type: string, salary: int}
 */
function kyujin_search_params(): array {
	// 検索フォームは GET で送るため nonce は使わない（値は必ず整えてから使う）
	$get = static fn( string $key ): string => isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? wp_unslash( $_GET[ $key ] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	return array(
		'kw'           => sanitize_text_field( $get( 'kw' ) ),
		'job_category' => sanitize_title( $get( 'job_category' ) ),
		'job_area'     => sanitize_title( $get( 'job_area' ) ),
		'job_type'     => sanitize_title( $get( 'job_type' ) ),
		'salary'       => absint( $get( 'salary' ) ),
	);
}

/** 月給の下限の選択肢（万円） */
function kyujin_salary_options(): array {
	return array( 18, 20, 22, 25, 30, 35, 40 );
}

add_action( 'pre_get_posts', function ( WP_Query $query ) {
	if ( is_admin() || ! $query->is_main_query() || ! $query->is_post_type_archive( 'job' ) ) {
		return;
	}
	$params = kyujin_search_params();
	$query->set( 'posts_per_page', 10 );

	if ( '' !== $params['kw'] ) {
		$query->set( 's', $params['kw'] );
	}

	$tax_query = array( 'relation' => 'AND' );
	foreach ( array( 'job_category', 'job_area', 'job_type' ) as $taxonomy ) {
		if ( '' !== $params[ $taxonomy ] ) {
			$tax_query[] = array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => $params[ $taxonomy ] );
		}
	}
	if ( count( $tax_query ) > 1 ) {
		$query->set( 'tax_query', $tax_query );
	}

	if ( $params['salary'] > 0 ) {
		// 「月給〇万円以上」は、月給の求人で給与の下限が指定額以上のもの
		$query->set( 'meta_query', array(
			'relation' => 'AND',
			array( 'key' => '_kyujin_salary_type', 'value' => 'monthly' ),
			array( 'key' => '_kyujin_salary_min', 'value' => $params['salary'] * 10000, 'compare' => '>=', 'type' => 'NUMERIC' ),
		) );
	}
} );

/** 検索条件が1つでも指定されているか */
function kyujin_is_filtered(): bool {
	return (bool) array_filter( kyujin_search_params() );
}
