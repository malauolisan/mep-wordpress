<?php
/**
 * Formulário de contato: envia para o e-mail configurado (padrão mepbrasilnet@gmail.com).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_post_nopriv_mep_contact', 'mep_handle_contact' );
add_action( 'admin_post_mep_contact', 'mep_handle_contact' );

function mep_handle_contact() {
	$back = wp_get_referer() ? wp_get_referer() : home_url( '/contato/' );
	$back = remove_query_arg( array( 'contato' ), $back );

	if ( ! isset( $_POST['mep_contact_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mep_contact_nonce'] ) ), 'mep_contact' ) ) {
		wp_safe_redirect( add_query_arg( 'contato', 'erro', $back ) );
		exit;
	}
	// Campo invisível: robôs preenchem, pessoas não.
	if ( ! empty( $_POST['website'] ) ) {
		wp_safe_redirect( add_query_arg( 'contato', 'ok', $back ) );
		exit;
	}

	$nome     = isset( $_POST['nome'] ) ? sanitize_text_field( wp_unslash( $_POST['nome'] ) ) : '';
	$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$mensagem = isset( $_POST['mensagem'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mensagem'] ) ) : '';

	if ( ! $nome || ! is_email( $email ) || ! $mensagem ) {
		wp_safe_redirect( add_query_arg( 'contato', 'campos', $back ) );
		exit;
	}

	$to      = mep_option( 'contact_email' );
	$subject = 'Mensagem enviada via Portal MEP - ' . $nome;
	$body    = "Nome: {$nome}\nE-mail: {$email}\n\nMensagem:\n{$mensagem}\n";
	$headers = array( 'Reply-To: ' . $nome . ' <' . $email . '>' );

	$sent = wp_mail( $to, $subject, $body, $headers );
	wp_safe_redirect( add_query_arg( 'contato', $sent ? 'ok' : 'erro', $back ) );
	exit;
}
