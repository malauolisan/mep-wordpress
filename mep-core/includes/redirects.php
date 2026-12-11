<?php
/**
 * Links antigos continuam funcionando:
 *  - /artigos/{id do Firebase} redireciona para o endereço novo do artigo;
 *  - /login vai para o login do WordPress e /admin para o painel.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'template_redirect', function () {
	if ( ! is_404() ) {
		return;
	}
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore
	$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
	if ( $home && 0 === strpos( $path, $home ) ) {
		$path = trim( substr( $path, strlen( $home ) ), '/' );
	}

	if ( 'login' === $path ) {
		wp_safe_redirect( wp_login_url(), 301 );
		exit;
	}
	if ( 'admin' === $path || 0 === strpos( $path, 'admin/' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mep-painel' ), 301 );
		exit;
	}
	if ( preg_match( '#^(artigos|noticias|eventos|instituicoes)/([^/]+)$#', $path, $m ) ) {
		$types = array( 'artigos' => 'mep_artigo', 'noticias' => 'post', 'eventos' => 'mep_evento', 'instituicoes' => 'mep_instituicao' );
		$found = get_posts( array(
			'post_type'      => $types[ $m[1] ],
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_mep_firebase_id',
			'meta_value'     => sanitize_text_field( $m[2] ),
		) );
		if ( $found ) {
			wp_safe_redirect( get_permalink( $found[0] ), 301 );
			exit;
		}
	}
} );
