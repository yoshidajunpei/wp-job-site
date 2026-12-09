<?php
/**
 * 求人の投稿タイプ（job）と、検索に使う3つの分類を登録する。
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', function () {
	register_post_type( 'job', array(
		'labels'        => array(
			'name'          => '求人',
			'singular_name' => '求人',
			'add_new'       => '求人を追加',
			'add_new_item'  => '求人を追加',
			'edit_item'     => '求人を編集',
			'all_items'     => '求人一覧',
			'search_items'  => '求人を検索',
			'not_found'     => '求人が見つかりません',
		),
		'public'        => true,
		'has_archive'   => 'jobs',                 // 一覧は /jobs/
		'rewrite'       => array( 'slug' => 'jobs' ), // 詳細は /jobs/{スラッグ}/
		'menu_icon'     => 'dashicons-id-alt',
		'menu_position' => 5,
		'supports'      => array( 'title', 'editor', 'thumbnail' ),
		'show_in_rest'  => true,
	) );

	$taxonomies = array(
		'job_category' => '職種',
		'job_area'     => '勤務地',
		'job_type'     => '雇用形態',
	);
	foreach ( $taxonomies as $taxonomy => $label ) {
		register_taxonomy( $taxonomy, 'job', array(
			'labels'             => array( 'name' => $label, 'singular_name' => $label, 'all_items' => $label . 'の一覧', 'add_new_item' => $label . 'を追加', 'edit_item' => $label . 'を編集', 'search_items' => $label . 'を検索' ),
			'hierarchical'       => true,  // 管理画面でチェックボックスで選べるようにする
			'public'             => true,
			'publicly_queryable' => false, // 分類ごとのページは作らず、求人一覧の検索で絞り込む
			'show_admin_column'  => true,
			'show_in_rest'       => true,
		) );
	}
} );
