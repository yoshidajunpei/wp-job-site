<?php
/**
 * 応募フォーム（Contact Form 7）を作成し、ID を kyujin_entry_form_id に保存する。
 * すでに作成済みなら、フォームとメールの設定を最新の内容で上書きする。
 * 実行：wp eval-file /scripts/create-entry-form.php
 */

$existing = (int) get_option( 'kyujin_entry_form_id' );
$form     = ( $existing && 'wpcf7_contact_form' === get_post_type( $existing ) )
	? wpcf7_contact_form( $existing )
	: WPCF7_ContactForm::get_template( array( 'title' => '求人応募フォーム', 'locale' => 'ja' ) );
$props = $form->get_properties();

$props['form'] = <<<'FORM'
<p><label>お名前<span class="required">必須</span>[text* your-name autocomplete:name placeholder "例：山田 太郎"]</label></p>
<p><label>フリガナ<span class="required">必須</span>[text* your-kana placeholder "例：ヤマダ タロウ"]</label></p>
<p><label>メールアドレス<span class="required">必須</span>[email* your-email autocomplete:email]</label></p>
<p><label>電話番号<span class="required">必須</span>[tel* your-tel autocomplete:tel]</label></p>
<p><label>現在の状況[select your-status "在職中" "離職中" "学生" "その他"]</label></p>
<p><label>志望動機・自己PR[textarea your-message 40x6]</label></p>
[hidden job_code default:get]
<p>[acceptance privacy] 個人情報の取り扱いに同意する [/acceptance]</p>
<p>[submit "この内容で応募する"]</p>
FORM;

$props['mail'] = array_merge( $props['mail'], array(
	'subject'   => '[_site_title] 応募がありました：[job-title]',
	'sender'    => '[_site_title] <noreply@example.com>',
	'recipient' => '[_site_admin_email]',
	'body'      => "求人への応募がありました。\n\n■ 求人\n[job-title]（[job-company]）\n求人番号：[job_code]\n\n■ 応募者\nお名前：[your-name]（[your-kana]）\nメール：[your-email]\n電話番号：[your-tel]\n現在の状況：[your-status]\n\n■ 志望動機・自己PR\n[your-message]\n\n--\n応募の一覧は、管理画面の「Flamingo > 受信メッセージ」で確認できます。",
	'additional_headers' => 'Reply-To: [your-email]',
) );

$props['mail_2'] = array_merge( $props['mail_2'], array(
	'active'    => true,
	'subject'   => '[_site_title] ご応募ありがとうございます',
	'sender'    => '[_site_title] <noreply@example.com>',
	'recipient' => '[your-email]',
	'body'      => "[your-name] 様\n\nこのたびは「[job-title]」にご応募いただき、ありがとうございます。\n内容を確認のうえ、担当者より3営業日以内にご連絡いたします。\n\n--\n[_site_title]\n[_site_url]",
	'additional_headers' => '',
) );

$props['messages']['mail_sent_ok'] = 'ご応募ありがとうございました。確認のメールをお送りしました。';
$props['messages']['validation_error'] = '入力内容に誤りがあります。ご確認ください。';

$form->set_properties( $props );
$id = $form->save();
update_option( 'kyujin_entry_form_id', $id );
WP_CLI::success( ( $existing ? '応募フォームを更新しました' : '応募フォームを作成しました' ) . '（ID: ' . $id . '）' );
