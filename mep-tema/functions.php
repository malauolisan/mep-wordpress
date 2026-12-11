<?php
/**
 * Tema MEP.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEP_THEME_VERSION', '1.0.0' );

require_once get_template_directory() . '/inc/icons.php';
require_once get_template_directory() . '/inc/template-tags.php';

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'custom-logo', array( 'height' => 130, 'width' => 130, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	register_nav_menus( array(
		'primary' => 'Menu principal',
		'footer'  => 'Menu do rodapé',
	) );
	add_image_size( 'mep-card', 800, 450, true );
	add_image_size( 'mep-hero', 2000, 1200, true );
} );

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_style( 'mep-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Libre+Baskerville:ital,wght@0,400;0,700;1,400&display=swap', array(), null );
	wp_enqueue_style( 'mep-main', get_template_directory_uri() . '/assets/css/main.css', array(), MEP_THEME_VERSION );
	wp_enqueue_script( 'mep-main', get_template_directory_uri() . '/assets/js/main.js', array(), MEP_THEME_VERSION, true );
} );

add_filter( 'body_class', function ( $classes ) {
	if ( is_front_page() ) {
		$classes[] = 'mep-is-home';
	}
	return $classes;
} );

/**
 * Aviso no painel se o plugin MEP Core não estiver ativo.
 */
add_action( 'admin_notices', function () {
	if ( ! function_exists( 'mep_meta' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p><strong>Tema MEP:</strong> ative o plugin <em>MEP Core</em> em Plugins para o site funcionar.</p></div>';
	}
} );

/**
 * Resumo padrão mais curto.
 */
add_filter( 'excerpt_length', function () {
	return 30;
} );
add_filter( 'excerpt_more', function () {
	return '…';
} );
