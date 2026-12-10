# 求人サイト（WordPress オリジナルテーマ）

WordPress で作成した求人サイトのデモです。
提供された HTML・CSS をもとに WordPress へ組み込む、という実案件に近い形を想定し、**テーマを一から自作**しました。
求人の検索、応募フォーム、CSV による求人の一括登録・出力ができます。

![トップページ](docs/screenshots/top.jpg)

## 主な機能

| 機能 | 内容 |
|---|---|
| 求人の管理 | カスタム投稿タイプ「求人」。会社名・給与・勤務時間・応募資格などの項目を管理画面で入力 |
| 分類 | 職種・勤務地・雇用形態の3つのカスタムタクソノミー |
| 求人検索 | キーワード・職種・勤務地・雇用形態・月給（〇万円以上）で絞り込み、ページング |
| 応募フォーム | Contact Form 7 で作成。どの求人への応募かを自動で引き継ぎ、Flamingo に応募内容を保存 |
| メール通知 | 応募があると管理者へ通知し、応募者には自動返信（ローカルでは Mailpit で確認） |
| CSV 取り込み | 求人番号で新規・更新を判定。**1行でもエラーがあれば何も登録せず、行番号付きでエラーを表示** |
| CSV 出力 | Excel でそのまま開ける UTF-8（BOM 付き）で出力 |

## 画面

| 検索結果 | 求人詳細 |
|---|---|
| ![検索結果](docs/screenshots/search.jpg) | ![求人詳細](docs/screenshots/detail.jpg) |

| 応募フォーム | 管理画面：求人の編集 |
|---|---|
| ![応募フォーム](docs/screenshots/entry.jpg) | ![求人の編集](docs/screenshots/admin-edit.jpg) |

| 管理画面：求人一覧 | 管理画面：CSV 入出力 |
|---|---|
| ![求人一覧](docs/screenshots/admin-jobs.jpg) | ![CSV入出力](docs/screenshots/admin-csv.jpg) |

## 設計で工夫した点

画面・データ・各機能の仕様は [設計書（docs/design.md）](docs/design.md) にまとめています。

- **入力チェックを1か所にまとめた**
  求人の項目の定義と入力チェック（`kyujin_job_fields()` / `kyujin_validate_fields()`）を共通化し、管理画面からの保存と CSV 取り込みの両方で同じルールを使っています。
- **CSV は「全件チェックしてから登録」**
  途中の行でエラーが出て中途半端に登録されることがないよう、先にすべての行を検証し、問題がなければまとめて登録します。Excel で保存した Shift_JIS の CSV にも対応しています。
- **応募フォームと求人の連携**
  応募ページの URL（`/entry/?job_code=J-0001`）から求人番号をフォームに引き継ぎ、送信時にサーバー側で「公開中の求人か」を確認します。求人名と会社名は送信データに追加しているので、通知メールと Flamingo の両方に残ります。
- **セキュリティ**
  管理画面の保存と CSV の入出力は nonce と権限で保護し、出力はすべてエスケープしています。
- **環境をコードで再現できる**
  Docker と WP-CLI のセットアップスクリプトで、WordPress のインストールからプラグイン、応募フォーム、サンプルデータまで1コマンドで再現できます。

## 技術構成

| 分類 | 使用技術 |
|---|---|
| CMS | WordPress 7（オリジナルテーマ） |
| 言語 | PHP 8.3、HTML、CSS |
| プラグイン | Contact Form 7、Flamingo |
| DB | MariaDB 11 |
| 開発環境 | Docker / Docker Compose、WP-CLI、Mailpit |

```
wp-content/themes/kyujin
├── functions.php          テーマの初期設定（inc/ を読み込む）
├── inc/
│   ├── post-types.php     求人の投稿タイプと分類（職種・勤務地・雇用形態）
│   ├── job-fields.php     求人の入力項目、入力チェック、管理画面の入力欄
│   ├── search.php         求人一覧の検索条件（pre_get_posts）
│   ├── entry.php          応募フォーム（Contact Form 7）との連携
│   ├── csv.php            CSV の取り込み・出力、WP-CLI コマンド
│   └── template-tags.php  表示用の関数（給与の表示など）
├── front-page.php         トップページ
├── archive-job.php        求人一覧・検索結果
├── single-job.php         求人詳細
├── page-entry.php         応募ページ
├── template-parts/        検索フォーム、求人カード
└── assets/css/main.css

bin/
├── setup.sh               初期設定（WordPress・プラグイン・応募フォーム・サンプルデータ）
└── create-entry-form.php  応募フォームの作成
data/sample-jobs.csv       サンプルの求人データ（24件）
```

## 動かし方

必要なもの：Docker

```bash
# 1. WordPress・DB・Mailpit を起動
docker compose up -d

# 2. 初期設定（初回のみ。何度実行しても同じ状態になります）
docker compose run --rm cli sh /scripts/setup.sh
```

| 画面 | URL |
|---|---|
| サイト | http://localhost:8090 |
| 管理画面 | http://localhost:8090/wp-admin （ユーザー `admin` ／ パスワード `password`） |
| Mailpit（送信メールの確認） | http://localhost:8025 |

初期状態に戻したいときは `docker compose down -v` を実行し、1・2 をやり直してください。

### CSV の取り込み

管理画面「求人 > CSV入出力」から取り込めます。WP-CLI でも実行できます。

```bash
docker compose run --rm cli wp kyujin import /data/sample-jobs.csv
```

| 列 | 内容 |
|---|---|
| `job_code` | 求人番号（必須・重複不可）。同じ番号の求人があれば更新 |
| `title` / `content` | 求人タイトル（必須）／ 仕事内容 |
| `status` | `publish`（公開）または `draft`（下書き）。省略時は公開 |
| `company` | 会社名（必須） |
| `salary_type` | `monthly`（月給）／ `hourly`（時給）／ `yearly`（年収）（必須） |
| `salary_min` / `salary_max` | 給与の下限（必須）／ 上限（円） |
| `work_hours` / `access` / `requirements` | 勤務時間 ／ 勤務地の詳細 ／ 応募資格 |
| `job_category` / `job_area` / `job_type` | 職種 ／ 勤務地 ／ 雇用形態。`営業\|事務` のように `\|` 区切りで複数指定 |

※ 掲載している会社名・求人はすべて架空のものです。

## 作者

吉田 純平 — Java / Spring Boot・PHP を中心としたバックエンドエンジニア。
WordPress の学習を兼ねて、個人で企画・開発しました。
