#!/bin/sh
# WordPress の初期設定を行う（何度実行しても同じ状態になる）。
# 実行：docker compose run --rm cli sh /scripts/setup.sh
set -eu

URL="http://localhost:8090"

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="$URL" --title="キャリアナビ（デモ）" \
    --admin_user=admin --admin_password=password --admin_email=admin@example.com --skip-email
fi

# WordPress 本体を最新版にする（Docker イメージより新しい版が出ていることがあるため）
wp core update
wp core update-db

# 日本語化と基本設定
wp language core install ja --activate || true
wp option update timezone_string "Asia/Tokyo"
wp option update date_format "Y年n月j日"
wp option update blogdescription "求人サイトのデモ（WordPress オリジナルテーマ）"
wp rewrite structure "/%postname%/" --hard

# テーマとプラグイン
wp theme activate kyujin
wp plugin install contact-form-7 flamingo --activate
wp language plugin install contact-form-7 ja || true
wp language plugin install flamingo ja || true

# 初期データ（WordPress の見本記事・ページは削除する）
wp post delete 1 2 --force 2>/dev/null || true
wp eval-file /scripts/create-entry-form.php
if [ -z "$(wp post list --post_type=page --name=entry --field=ID)" ]; then
  wp post create --post_type=page --post_title="応募フォーム" --post_name=entry --post_status=publish
fi
wp kyujin import /data/sample-jobs.csv

# 新着順が分かるよう、サンプル求人の掲載日を1日ずつずらす
wp eval '
$ids = get_posts( array( "post_type" => "job", "post_status" => "any", "posts_per_page" => -1, "orderby" => "ID", "order" => "DESC", "fields" => "ids" ) );
foreach ( $ids as $i => $id ) {
	$date = wp_date( "Y-m-d H:i:s", time() - $i * DAY_IN_SECONDS );
	wp_update_post( array( "ID" => $id, "post_date" => $date, "post_date_gmt" => get_gmt_from_date( $date ) ) );
}
'
wp rewrite flush --hard
echo "セットアップ完了：$URL （管理画面：$URL/wp-admin  ユーザー admin / パスワード password）"
