<?php
/**
 * Plugin Name: Local Mail (Mailpit)
 * Description: ローカル開発環境で、WordPress のメールを Mailpit（http://localhost:8025）に送る。
 */

add_action( 'phpmailer_init', function ( $phpmailer ) {
	$phpmailer->isSMTP();
	$phpmailer->Host     = 'mailpit';
	$phpmailer->Port     = 1025;
	$phpmailer->SMTPAuth = false;
} );
