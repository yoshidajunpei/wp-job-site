# 求人サイト 設計書

| 項目 | 内容 |
|---|---|
| システム名 | 求人サイト（WordPress オリジナルテーマ「Kyujin」） |
| 版 | 1.0 |
| 作成日 | 2026年12月10日 |
| 作成者 | 吉田 純平 |

## 目次

1. [概要](#1-概要)
2. [システム構成](#2-システム構成)
3. [機能一覧](#3-機能一覧)
4. [画面設計](#4-画面設計)
5. [データ設計](#5-データ設計)
6. [機能詳細設計](#6-機能詳細設計)
7. [メッセージ一覧](#7-メッセージ一覧)
8. [セキュリティ設計](#8-セキュリティ設計)
9. [モジュール構成](#9-モジュール構成)
10. [環境・運用](#10-環境運用)
11. [制約事項と今後の課題](#11-制約事項と今後の課題)

---

## 1. 概要

### 1.1 目的

求職者が求人を検索して応募でき、運営者が求人と応募を管理できる求人サイトを、WordPress で構築する。

### 1.2 対象範囲

| 対象 | 内容 |
|---|---|
| 公開サイト | トップ、求人一覧・検索、求人詳細、応募フォーム |
| 管理画面 | 求人の登録・編集、分類の管理、CSV 取り込み・出力、応募の確認 |
| 開発環境 | Docker によるローカル環境、初期設定の自動化 |

### 1.3 前提

- HTML・CSS のデザインは確定済みのものを使い、WordPress のテーマとして組み込む想定とする。
- テーマはクラシックテーマ（PHP テンプレート）で作成する。
- フォームは Contact Form 7、応募の保存は Flamingo を使う。それ以外の機能（求人の項目、検索、CSV）はテーマに実装し、追加のプラグインに頼らない。

### 1.4 利用者

| 利用者 | 主な操作 | 必要な権限 |
|---|---|---|
| 求職者 | 求人の検索・閲覧、応募 | なし（ログイン不要） |
| 運営者（編集者） | 求人の登録・編集、CSV 取り込み・出力、応募の確認 | WordPress の「編集者」以上（`edit_others_posts`） |
| 管理者 | 上記に加えて、プラグイン・テーマ・ユーザーの管理 | WordPress の「管理者」 |

---

## 2. システム構成

### 2.1 構成図

```mermaid
flowchart LR
    user[求職者・運営者<br>ブラウザ] -->|http://localhost:8090| wp

    subgraph docker[Docker Compose]
        wp[wordpress<br>WordPress 7 / PHP 8.3 / Apache]
        db[(db<br>MariaDB 11)]
        mail[mailpit<br>開発用メールサーバー]
        cli[cli<br>WP-CLI<br>初期設定時のみ]
    end

    wp -->|SQL| db
    wp -->|SMTP :1025| mail
    cli -->|SQL| db
    user -->|http://localhost:8025<br>送信メールの確認| mail
```

### 2.2 使用技術

| 分類 | 使用技術 | バージョン |
|---|---|---|
| CMS | WordPress | 7.2 |
| 言語 | PHP | 8.3（テーマは 8.1 以上が必要） |
| DB | MariaDB | 11 |
| Web サーバー | Apache | WordPress 公式 Docker イメージに同梱 |
| プラグイン | Contact Form 7 | 6.2 |
| プラグイン | Flamingo | 2.6 |
| 開発環境 | Docker Compose、WP-CLI、Mailpit | — |

---

## 3. 機能一覧

| ID | 機能 | 利用者 | 実装場所 |
|---|---|---|---|
| F-01 | 求人の登録・編集 | 運営者 | WordPress 標準の投稿画面 ＋ `inc/job-fields.php` |
| F-02 | 分類（職種・勤務地・雇用形態）の管理 | 運営者 | WordPress 標準のタクソノミー画面 ＋ `inc/post-types.php` |
| F-03 | 求人検索 | 求職者 | `inc/search.php`、`archive-job.php` |
| F-04 | 求人詳細の表示 | 求職者 | `single-job.php` |
| F-05 | 応募 | 求職者 | Contact Form 7 ＋ `inc/entry.php`、`page-entry.php` |
| F-06 | 応募の通知メール・自動返信メール | 運営者・求職者 | Contact Form 7（`bin/create-entry-form.php` で設定） |
| F-07 | 応募の保存・確認 | 運営者 | Flamingo |
| F-08 | 求人の CSV 取り込み | 運営者 | `inc/csv.php`（管理画面・WP-CLI） |
| F-09 | 求人の CSV 出力 | 運営者 | `inc/csv.php` |
| F-10 | 環境の初期設定 | 開発者 | `bin/setup.sh` |

---

## 4. 画面設計

### 4.1 画面一覧

| ID | 画面 | URL | テンプレート | 主な内容 |
|---|---|---|---|---|
| S-01 | トップ | `/` | `front-page.php` | 掲載件数、検索フォーム、職種から探す、新着求人4件 |
| S-02 | 求人一覧・検索結果 | `/jobs/` | `archive-job.php` | 検索フォーム、件数、求人カード（10件ごとにページング） |
| S-03 | 求人詳細 | `/jobs/{求人番号}/` 例：`/jobs/j-0001/` | `single-job.php` | 仕事内容、募集要項、応募ボタン |
| S-04 | 応募フォーム | `/entry/?job_code={求人番号}` | `page-entry.php` | 応募する求人の概要、応募フォーム |
| S-05 | ページが見つからない | — | `404.php` | 案内と求人一覧へのリンク |
| A-01 | 求人一覧（管理） | `/wp-admin/edit.php?post_type=job` | WordPress 標準 | 求人の一覧、分類の列 |
| A-02 | 求人の編集（管理） | `/wp-admin/post.php?post={ID}&action=edit` | WordPress 標準 ＋ メタボックス | タイトル、本文、募集要項、分類 |
| A-03 | CSV 入出力（管理） | `/wp-admin/edit.php?post_type=job&page=kyujin-csv` | `kyujin_render_csv_page()` | CSV 出力ボタン、CSV 取り込みフォーム、結果表示 |
| A-04 | 応募一覧（管理） | Flamingo の「受信メッセージ」 | Flamingo | 届いた応募の一覧・詳細 |

### 4.2 画面遷移図

```mermaid
flowchart LR
    S01[S-01 トップ] -->|検索・職種を選択| S02[S-02 求人一覧]
    S01 -->|新着求人| S03[S-03 求人詳細]
    S02 -->|詳細を見る| S03
    S02 -->|条件を変えて検索| S02
    S03 -->|この求人に応募する| S04[S-04 応募フォーム]
    S04 -->|送信| S04
    S04 -->|求人が見つからない| S02
```

応募の送信は、Contact Form 7 の非同期通信で行う。送信後も同じ画面に、完了メッセージかエラーメッセージを表示する。

### 4.3 共通レイアウト

| 領域 | 内容 | テンプレート |
|---|---|---|
| ヘッダー | サイト名（トップへのリンク）、「求人を探す」 | `header.php` |
| フッター | コピーライト、デモサイトである旨の注記 | `footer.php` |

### 4.4 部品

| 部品 | 使う画面 | テンプレート |
|---|---|---|
| 検索フォーム | S-01、S-02 | `template-parts/search-form.php` |
| 求人カード | S-01、S-02 | `template-parts/job-card.php` |

求人カードの表示項目：会社名、NEW バッジ（公開から7日以内）、求人タイトル、職種・雇用形態のタグ、給与、勤務地、仕事内容の抜粋（60文字程度。`wp_trim_words` は日本語の設定では文字数で数える）、「詳細を見る」ボタン。

---

## 5. データ設計

### 5.1 方針

- **独自のテーブルは作らない。** WordPress 標準のテーブルに保存する。
- 求人は**カスタム投稿タイプ**、分類は**カスタムタクソノミー**、求人の項目は**投稿メタ**（`wp_postmeta`）で表現する。
- 投稿メタのキーには、他のプラグインと重ならないよう接頭辞 `_kyujin_` を付ける。先頭の `_` により、WordPress 標準の「カスタムフィールド」欄には表示されない。

### 5.2 テーブルの関係

```mermaid
erDiagram
    wp_posts ||--o{ wp_postmeta : "求人の項目"
    wp_posts ||--o{ wp_term_relationships : "分類の紐づけ"
    wp_term_relationships }o--|| wp_term_taxonomy : ""
    wp_term_taxonomy }o--|| wp_terms : ""

    wp_posts {
        bigint ID PK
        varchar post_type "job"
        varchar post_name "スラッグ（求人番号の小文字）"
        text post_title "求人タイトル"
        longtext post_content "仕事内容"
        varchar post_status "publish / draft"
        datetime post_date "掲載日"
    }
    wp_postmeta {
        bigint post_id FK
        varchar meta_key "_kyujin_〇〇"
        longtext meta_value
    }
    wp_term_taxonomy {
        bigint term_taxonomy_id PK
        bigint term_id FK
        varchar taxonomy "job_category / job_area / job_type"
    }
    wp_terms {
        bigint term_id PK
        varchar name "営業、東京都など"
        varchar slug "cat-3、area-5など"
    }
```

### 5.3 投稿タイプ

| 項目 | 値 |
|---|---|
| 投稿タイプ名 | `job` |
| 表示名 | 求人 |
| 一覧の URL | `/jobs/` |
| 詳細の URL | `/jobs/{スラッグ}/`（スラッグは求人番号の小文字。例：`j-0001`） |
| 使う機能 | タイトル、本文、アイキャッチ画像 |
| 編集画面 | クラシックエディター（入力項目が中心のため、ブロックエディターは使わない） |

### 5.4 タクソノミー（分類）

| タクソノミー名 | 表示名 | 階層 | 分類ごとのページ | スラッグの形式 |
|---|---|---|---|---|
| `job_category` | 職種 | あり | 作らない | `cat-{term_id}` |
| `job_area` | 勤務地 | あり | 作らない | `area-{term_id}` |
| `job_type` | 雇用形態 | あり | 作らない | `type-{term_id}` |

- 階層ありにしているのは、管理画面でチェックボックスで選べるようにするため。
- 分類ごとのページは作らず、絞り込みは求人一覧（S-02）の検索に一本化する。
- CSV 取り込みで新しく作った分類は、日本語から作られたスラッグ（`%e5%96%b6…`）を英数字の形式に置き換え、検索結果の URL を短くする。

### 5.5 求人の項目（投稿メタ）

定義は `kyujin_job_fields()` に集約し、管理画面の入力欄、入力チェック、CSV の列はすべてこの定義から作る。

| キー（投稿メタは `_kyujin_` ＋キー） | 項目名 | 種類 | 必須 | 入力チェック・整形 |
|---|---|---|---|---|
| `job_code` | 求人番号 | text | ○ | 全求人で重複不可 |
| `company` | 会社名 | text | ○ | — |
| `salary_type` | 給与の種類 | select | ○ | `monthly`（月給）／`hourly`（時給）／`yearly`（年収）のいずれか |
| `salary_min` | 給与（下限・円） | number | ○ | 0以上の整数。「250,000円」のようなカンマ・「円」は取り除く |
| `salary_max` | 給与（上限・円） | number | — | 同上。入力した場合は下限以上 |
| `work_hours` | 勤務時間 | text | — | — |
| `access` | 勤務地の詳細・アクセス | text | — | — |
| `requirements` | 応募資格 | textarea | — | 改行を保持する |

共通の整形：前後の空白を取り除く。text は `sanitize_text_field`、textarea は `sanitize_textarea_field` で整える。

### 5.6 設定値（`wp_options`）

| キー | 内容 | 設定する処理 |
|---|---|---|
| `kyujin_entry_form_id` | 応募フォーム（Contact Form 7）の投稿 ID | `bin/create-entry-form.php` |
| `permalink_structure` | `/%postname%/` | `bin/setup.sh` |
| `timezone_string` | `Asia/Tokyo` | `bin/setup.sh` |
| `date_format` | `Y年n月j日` | `bin/setup.sh` |

### 5.7 一時データ（トランジェント）

| キー | 内容 | 有効期限 |
|---|---|---|
| `kyujin_job_errors_{投稿ID}` | 求人の保存時の入力エラー（次の画面で表示して削除） | 60秒 |
| `kyujin_csv_result_{ユーザーID}` | CSV 取り込みの結果（次の画面で表示して削除） | 60秒 |

### 5.8 プラグインが保存するデータ

| データ | 保存先 | 内容 |
|---|---|---|
| 応募フォーム | `wp_posts`（`post_type = wpcf7_contact_form`） | フォームの項目、メールの設定 |
| 応募の記録 | `wp_posts`（`post_type = flamingo_inbound`）＋ `wp_postmeta` | 送信された全項目（求人番号、求人名、会社名を含む） |
| 応募者の連絡先 | `wp_posts`（`post_type = flamingo_contact`） | メールアドレスと名前 |

---

## 6. 機能詳細設計

### 6.1 F-01 求人の登録・編集

**処理の流れ**

```mermaid
flowchart TD
    A[編集画面で「公開」「更新」を押す] --> B{自動保存か}
    B -->|はい| Z[項目は保存しない]
    B -->|いいえ| C{nonce は正しいか}
    C -->|いいえ| Z
    C -->|はい| D{編集権限があるか}
    D -->|いいえ| Z
    D -->|はい| E[入力チェック<br>kyujin_validate_fields]
    E -->|エラーあり| F[エラーを一時保存し<br>編集画面に表示<br>項目は保存しない]
    E -->|エラーなし| G[項目を投稿メタに保存]
```

- タイトル・本文・分類は WordPress 標準の処理で保存する。
- 項目（5.5）は `save_post_job` フックで保存する。入力エラーがある場合、項目は保存せず、編集画面の上部にエラーを表示する。

### 6.2 F-03 求人検索

**検索条件（URL パラメータ）**

| パラメータ | 内容 | 整形 | 条件 |
|---|---|---|---|
| `kw` | キーワード | `sanitize_text_field` | 求人タイトルと本文に含む（WordPress 標準の検索） |
| `job_category` | 職種のスラッグ | `sanitize_title` | 指定した職種が付いている |
| `job_area` | 勤務地のスラッグ | `sanitize_title` | 指定した勤務地が付いている |
| `job_type` | 雇用形態のスラッグ | `sanitize_title` | 指定した雇用形態が付いている |
| `salary` | 月給の下限（万円） | `absint` | 給与の種類が月給、かつ給与の下限が「指定額 × 10,000円」以上 |

- 複数の条件は AND で組み合わせる。
- 月給の選択肢：18／20／22／25／30／35／40 万円以上。
- 表示件数は1ページ10件。並び順は掲載日の新しい順（WordPress 標準）。
- 公開中（`publish`）の求人のみが対象。下書きは表示しない。

**実装方式**

`pre_get_posts` フックで、求人一覧のメインクエリにだけ条件を追加する。管理画面やその他のページのクエリには影響させない。給与は文字列で保存されているため、`'type' => 'NUMERIC'` で数値として比較する。

**表示**

| 状態 | 表示 |
|---|---|
| 条件なし | 「掲載中の求人 ◯件」 |
| 条件あり | 「検索結果 ◯件」と「条件をクリア」リンク |
| 0件 | 「条件に合う求人が見つかりませんでした。」と、条件の見直しの案内 |

### 6.3 F-04 求人詳細

**募集要項の表示項目**

| 表示名 | 内容 |
|---|---|
| 職種 | 職種の名前（複数は「、」区切り） |
| 雇用形態 | 雇用形態の名前 |
| 給与 | 「月給 25万円〜35万円」の形式（6.7 参照） |
| 勤務地 | 勤務地の名前 ＋ 勤務地の詳細・アクセス |
| 勤務時間 | 勤務時間 |
| 応募資格 | 応募資格（改行を保持） |

値が空の項目は、行ごと表示しない。

### 6.4 F-05 応募

**処理の流れ**

```mermaid
sequenceDiagram
    actor U as 求職者
    participant D as 求人詳細
    participant E as 応募ページ
    participant CF as Contact Form 7
    participant T as テーマ（inc/entry.php）
    participant M as メール（Mailpit）
    participant F as Flamingo

    U->>D: 「この求人に応募する」
    D->>E: /entry/?job_code=J-0001
    E->>E: 公開中の求人か確認し、求人の概要とフォームを表示
    Note over E: 隠し項目 job_code に求人番号が入る
    U->>CF: 入力して送信
    CF->>T: wpcf7_validate
    T-->>CF: 公開中の求人でなければエラー
    CF->>T: wpcf7_posted_data
    T-->>CF: 求人名・会社名を送信データに追加
    CF->>M: 管理者への通知メール
    CF->>M: 応募者への自動返信メール
    CF->>F: 応募内容を保存
    CF-->>U: 完了メッセージ
```

**応募ページの表示条件**

| 条件 | 表示 |
|---|---|
| `job_code` が公開中の求人 | 求人の概要（タイトル、会社名、給与）と応募フォーム |
| `job_code` がない、存在しない、または下書き | 「応募する求人が見つかりません。…」と求人一覧へのリンク |
| 応募フォームが未設定 | 「応募フォームが設定されていません。…」 |

URL パラメータ名を `job` にすると、WordPress が投稿タイプ `job` の表示と解釈して 404 になるため、`job_code` とする。

**フォームの項目**

| 項目 | フォームタグ | 必須 | 備考 |
|---|---|---|---|
| お名前 | `your-name` | ○ | |
| フリガナ | `your-kana` | ○ | |
| メールアドレス | `your-email` | ○ | メール形式のチェックあり |
| 電話番号 | `your-tel` | ○ | 電話番号形式のチェックあり |
| 現在の状況 | `your-status` | — | 在職中／離職中／学生／その他 |
| 志望動機・自己PR | `your-message` | — | |
| 求人番号 | `job_code` | — | 隠し項目。URL の `job_code` を初期値にする |
| 個人情報の取り扱いへの同意 | `privacy` | ○ | チェックしないと送信できない |
| 求人名 | `job-title` | — | 送信時にサーバー側で追加（画面には表示しない） |
| 会社名 | `job-company` | — | 送信時にサーバー側で追加（画面には表示しない） |

**メール**

| 種類 | 宛先 | 件名 | 本文の主な内容 |
|---|---|---|---|
| 通知メール | サイトの管理者メールアドレス | `[サイト名] 応募がありました：[求人名]` | 求人名・会社名・求人番号、応募者の全項目、Flamingo の案内 |
| 自動返信メール | 応募者のメールアドレス | `[サイト名] ご応募ありがとうございます` | お礼、3営業日以内に連絡する旨 |

- 送信元：`[サイト名] <noreply@example.com>`
- 通知メールの返信先（Reply-To）は応募者のメールアドレスとし、運営者がそのまま返信できるようにする。
- 開発環境では、mu-plugin（`local-mail.php`）で送信先を Mailpit に切り替える。

### 6.5 F-08 CSV 取り込み

**列の仕様**

| 列名 | 内容 | 必須 | 備考 |
|---|---|---|---|
| `job_code` | 求人番号 | ○ | 同じ番号の求人があれば更新、なければ新規登録 |
| `title` | 求人タイトル | ○ | |
| `status` | 公開状態 | — | `publish` または `draft`。省略時は `publish` |
| `content` | 仕事内容 | — | HTML は `wp_kses_post` で許可されたタグのみ残す |
| `company` | 会社名 | ○ | |
| `salary_type` | 給与の種類 | ○ | `monthly`／`hourly`／`yearly` |
| `salary_min` | 給与（下限・円） | ○ | |
| `salary_max` | 給与（上限・円） | — | |
| `work_hours` | 勤務時間 | — | |
| `access` | 勤務地の詳細・アクセス | — | |
| `requirements` | 応募資格 | — | |
| `job_category` | 職種 | — | 名前で指定。`営業\|事務` のように `\|` 区切りで複数指定。存在しない名前は新規作成 |
| `job_area` | 勤務地 | — | 同上 |
| `job_type` | 雇用形態 | — | 同上 |

- 1行目は見出し行とする。`job_code` と `title` の列は必須で、列の順番は自由。上記以外の列名があればエラーとする。
- 文字コード：UTF-8（BOM あり・なし）と Shift_JIS に対応する。UTF-8 として正しくなければ Shift_JIS（`SJIS-win`）とみなして変換する。
- 空行は読み飛ばす。
- ファイルサイズは 5MB まで。

**処理の流れ**

```mermaid
flowchart TD
    A[CSV を選択して「取り込む」] --> B{権限・nonce・ファイルは正しいか}
    B -->|いいえ| X[エラーを表示]
    B -->|はい| C[読み込み<br>BOM除去・文字コード変換]
    C --> D{見出し行は正しいか<br>列の数は見出しと一致するか}
    D -->|いいえ| X
    D -->|はい| E[全行を検証<br>ファイル内の求人番号の重複<br>タイトル・status<br>項目の入力チェック]
    E --> F{エラーが1件でもあるか}
    F -->|はい| Y[何も登録せず<br>行番号付きでエラーを表示]
    F -->|いいえ| G[全行を登録・更新<br>項目・分類も保存]
    G --> H[「新規 ◯件、更新 ◯件」を表示]
```

- **全件を検証してから登録する。** 途中の行でエラーになり、一部だけ登録された状態になることを防ぐ。
- 項目の入力チェックは、管理画面と同じ `kyujin_validate_fields()` を使う。
- 求人の URL（スラッグ）は求人番号の小文字にする（例：`J-0001` → `/jobs/j-0001/`）。
- 処理後は CSV 入出力画面にリダイレクトし、結果を表示する（再読み込みによる二重登録を防ぐ PRG パターン）。

**WP-CLI**

`wp kyujin import <ファイル>` で同じ処理を実行できる。エラーがあれば行ごとに警告を出し、終了コード1で終了する。

### 6.6 F-09 CSV 出力

- 対象：公開中と下書きの求人すべて（ID の昇順）。
- 列：6.5 と同じ。分類は名前を `|` 区切りで出力する。
- 文字コード：UTF-8（BOM 付き）。Excel でそのまま開けるようにする。
- ファイル名：`jobs-{YYYYMMDD}.csv`

出力した CSV は、そのまま取り込みに使える（編集して取り込み直すと、求人番号で照合して更新される）。

### 6.7 表示の共通ルール

| 対象 | ルール | 例 |
|---|---|---|
| 金額 | 1万円以上かつ千円単位なら「万円」、それ以外は「円」（3桁区切り） | 250000 → `25万円`、1200 → `1,200円` |
| 給与 | `{給与の種類} {下限}〜{上限}`。上限がない、または下限以下なら上限を省略 | `月給 25万円〜35万円`、`時給 1,200円〜` |
| 分類 | 複数は「、」区切り | `営業、事務・アシスタント` |
| NEW バッジ | 公開から7日以内 | — |
| 掲載日 | `Y年n月j日` | `2026年12月10日` |

---

## 7. メッセージ一覧

### 7.1 入力チェック（管理画面・CSV 共通）

| メッセージ | 条件 |
|---|---|
| ◯◯を入力してください | 必須項目が空 |
| ◯◯の値が正しくありません | 数値でない、選択肢にない |
| 給与の上限は下限以上にしてください | 上限 < 下限 |
| 求人番号「◯◯」はすでに使われています | 他の求人と求人番号が重複 |

### 7.2 CSV 取り込み

| メッセージ | 条件 |
|---|---|
| CSV ファイルを選択してください | ファイルが選択されていない、アップロードに失敗 |
| ファイルサイズは 5MB までです | 5MB を超える |
| ファイルを読み込めませんでした | ファイルが空、または読み込めない |
| 1行目に必要な列がありません：◯◯ | `job_code` または `title` の列がない |
| 1行目に不明な列があります：◯◯ | 定義にない列がある |
| ◯行目：列の数が見出しと一致しません（◯列） | 行の列数が見出しと異なる |
| 取り込むデータがありません | データ行が0件 |
| ◯行目：求人番号「◯◯」が◯行目と重複しています | ファイル内で求人番号が重複 |
| ◯行目：求人タイトルを入力してください | タイトルが空 |
| ◯行目：status は publish か draft にしてください | status が不正 |
| 取り込みを中止しました（データは登録されていません）。 | エラーが1件以上ある |
| 取り込みが完了しました（新規 ◯ 件、更新 ◯ 件）。 | 正常終了 |
| 権限がありません | 権限のないユーザーが実行（HTTP 403） |

### 7.3 応募フォーム

| メッセージ | 条件 |
|---|---|
| ご応募ありがとうございました。確認のメールをお送りしました。 | 送信成功 |
| 入力内容に誤りがあります。ご確認ください。 | 入力エラー |
| この求人は応募を受け付けていません。求人一覧からもう一度お選びください。 | 求人番号が公開中の求人でない |

必須・形式のエラーなど、上記以外は Contact Form 7 の標準メッセージ（日本語）を使う。

---

## 8. セキュリティ設計

| 脅威 | 対策 | 実装箇所 |
|---|---|---|
| CSRF（なりすまし送信） | 管理画面の保存と CSV の取り込み・出力で nonce を確認する | `job-fields.php`、`csv.php` |
| 権限のない操作 | 求人の保存は `edit_post`、CSV の取り込み・出力は `edit_others_posts` の権限を確認する | `job-fields.php`、`csv.php` |
| XSS | 画面に出力する値は、すべて `esc_html` ／ `esc_attr` ／ `esc_url` ／ `esc_textarea` でエスケープする。CSV の本文は `wp_kses_post` で許可されたタグのみ残す | テンプレート全般、`csv.php` |
| 不正な入力値 | URL パラメータ・入力値は `sanitize_text_field` ／ `sanitize_title` ／ `absint` などで整えてから使う | `search.php`、`job-fields.php` |
| SQL インジェクション | SQL は書かず、`WP_Query` ／ `get_posts` ／ `update_post_meta` など WordPress の API を使う | 全般 |
| 隠し項目の改ざん | 応募の送信時に、求人番号が公開中の求人かをサーバー側で確認する | `entry.php` |
| 不正なファイルのアップロード | `is_uploaded_file` でアップロードされたファイルか確認し、サイズを 5MB に制限する。ファイルは保存せず、一時ファイルを読むだけにする | `csv.php` |
| オープンリダイレクト | リダイレクトは `wp_safe_redirect` で、管理画面内の URL に限定する | `csv.php` |
| テーマファイルへの直接アクセス | `inc/` のファイルの先頭で `defined( 'ABSPATH' ) \|\| exit;` を確認する | `inc/` 全般 |

---

## 9. モジュール構成

### 9.1 ファイル構成と責務

```
wp-content/themes/kyujin/
├── style.css                 テーマの宣言
├── functions.php             テーマの初期設定、inc/ の読み込み、CSS の読み込み
├── inc/
│   ├── post-types.php        投稿タイプ・タクソノミーの登録
│   ├── job-fields.php        項目の定義、整形、入力チェック、保存、管理画面の入力欄
│   ├── search.php            検索条件の取得、メインクエリへの条件追加
│   ├── entry.php             応募ページの求人取得、Contact Form 7 のフック
│   ├── csv.php               CSV の読み込み・取り込み・出力、管理画面、WP-CLI コマンド
│   └── template-tags.php     表示用の関数（金額・給与・分類・NEW・セレクトボックス）
├── header.php / footer.php   共通レイアウト
├── front-page.php            S-01
├── archive-job.php           S-02
├── single-job.php            S-03
├── page-entry.php            S-04
├── 404.php                   S-05
├── page.php / index.php      その他のページ
├── template-parts/           部品（検索フォーム、求人カード）
└── assets/css/main.css       スタイル
```

### 9.2 モジュールの依存関係

```mermaid
flowchart TD
    T[テンプレート<br>front-page / archive-job / single-job / page-entry] --> TT[template-tags.php<br>表示用の関数]
    T --> S[search.php]
    T --> E[entry.php]
    TT --> JF[job-fields.php<br>項目の定義・取得]
    S --> JF
    E --> JF
    C[csv.php] --> JF
    JF --> PT[post-types.php]
```

`job-fields.php` の項目定義と入力チェックを、管理画面・CSV・表示のすべてが共有する。項目を追加する場合は `kyujin_job_fields()` に1行追加すれば、入力欄・入力チェック・CSV の列に反映される（表示は個別にテンプレートへ追加する）。

### 9.3 主な関数

| 関数 | ファイル | 役割 |
|---|---|---|
| `kyujin_job_fields()` | job-fields.php | 項目の定義を返す |
| `kyujin_validate_fields( $values, $post_id )` | job-fields.php | 全項目を整形・検証し、値とエラーを返す |
| `kyujin_find_job_by_code( $code )` | job-fields.php | 求人番号から投稿 ID を探す |
| `kyujin_save_fields()` ／ `kyujin_get_field()` | job-fields.php | 項目の保存・取得 |
| `kyujin_search_params()` | search.php | URL から検索条件を取り出して整える |
| `kyujin_published_job_by_code( $code )` | entry.php | 公開中の求人を求人番号で取得する |
| `kyujin_entry_url( $job )` | entry.php | 応募ページの URL を作る |
| `kyujin_csv_read( $path )` | csv.php | CSV を読み込み、行ごとの配列にする |
| `kyujin_csv_import( $path )` | csv.php | 全行を検証してから登録する |
| `kyujin_csv_export( $out )` | csv.php | CSV を出力する |
| `kyujin_salary_text( $post_id )` | template-tags.php | 給与の表示文字列を作る |

---

## 10. 環境・運用

### 10.1 コンテナ

| サービス | イメージ | ポート | データの保存先 |
|---|---|---|---|
| `wordpress` | `wordpress:6-php8.3-apache`（初期設定で 7.2 に更新） | 8090 | ボリューム `wpdata`（本体・プラグイン・アップロード） |
| `db` | `mariadb:11` | 公開しない | ボリューム `dbdata` |
| `mailpit` | `axllent/mailpit` | 8025 | なし |
| `cli` | `wordpress:cli-php8.3` | なし | 初期設定時のみ起動 |

自作テーマ（`wp-content/themes/kyujin`）と mu-plugin はホストのフォルダをマウントし、編集がすぐに反映されるようにする。

### 10.2 初期設定（`bin/setup.sh`）

| 順番 | 処理 |
|---|---|
| 1 | WordPress のインストール（未インストールの場合のみ） |
| 2 | WordPress 本体の更新と DB の更新 |
| 3 | 日本語化、タイムゾーン・日付形式・URL 形式の設定 |
| 4 | テーマの有効化 |
| 5 | Contact Form 7・Flamingo のインストールと日本語化 |
| 6 | WordPress の見本記事・ページの削除 |
| 7 | 応募フォームの作成（作成済みなら設定を上書き） |
| 8 | 応募ページ（`/entry/`）の作成（なければ） |
| 9 | サンプル求人（`data/sample-jobs.csv`）の取り込み |
| 10 | サンプル求人の掲載日を1日ずつずらす |

何度実行しても同じ状態になるように作る（冪等性）。

### 10.3 アカウント（開発環境）

| 用途 | ユーザー | パスワード |
|---|---|---|
| WordPress 管理者 | `admin` | `password` |
| DB | `wordpress` | `wordpress` |

開発環境専用の値であり、本番環境では使わない。

---

## 11. 制約事項と今後の課題

| 分類 | 内容 | 対応案 |
|---|---|---|
| 性能 | 求人の項目を `wp_postmeta` に保存しているため、給与などで絞り込むと結合が増える。求人が数万件規模になると検索が遅くなる可能性がある | 検索に使う項目を専用テーブルに持つ、または検索プラグイン・全文検索エンジンを使う |
| 性能 | キーワード検索は WordPress 標準の LIKE 検索で、会社名などの項目は対象外 | 検索対象の拡張、全文検索の導入 |
| 機能 | 応募のステータス管理（未対応・選考中・不採用など）がない | 応募を独自の投稿タイプで管理する、または管理用プラグインを使う |
| 機能 | 掲載期限による自動非公開がない | 掲載終了日の項目を追加し、WP-Cron で非公開にする |
| 品質 | 自動テストがない | PHPUnit（WordPress のテスト環境）で、入力チェックと CSV 取り込みのテストを追加する |
| 品質 | コーディング規約のチェックを自動化していない | PHP_CodeSniffer（WordPress Coding Standards）を導入する |
| 運用 | CSV 取り込みは1回の処理で全件を登録するため、件数が非常に多いとタイムアウトする可能性がある | WP-CLI での取り込みを推奨する、または分割して処理する |
| 環境 | Windows でクローンすると、改行コードの設定によっては `setup.sh` が動かない | `.gitattributes` で `*.sh` を LF に固定する |
