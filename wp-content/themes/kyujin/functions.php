<?php
/**
 * Kyujin テーマの初期設定。機能ごとに inc/ 以下のファイルへ分けている。
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/post-types.php';   // 求人の投稿タイプと分類（職種・勤務地・雇用形態）
require_once __DIR__ . '/inc/job-fields.php';   // 求人の入力項目（会社名・給与など）と管理画面の入力欄
require_once __DIR__ . '/inc/search.php';       // 求人一覧の検索条件
require_once __DIR__ . '/inc/entry.php';        // 応募フォーム（Contact Form 7）との連携
require_once __DIR__ . '/inc/csv.php';          // CSV の取り込み・出力
require_once __DIR__ . '/inc/template-tags.php';// テンプレートで使う表示用の関数

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus( array( 'primary' => 'ヘッダーメニュー' ) );
} );

add_action( 'wp_enqueue_scripts', function () {
	$path = get_theme_file_path( 'assets/css/main.css' );
	wp_enqueue_style( 'kyujin-main', get_theme_file_uri( 'assets/css/main.css' ), array(), (string) filemtime( $path ) );
} );
