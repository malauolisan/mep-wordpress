<?php
/**
 * Tipos de conteúdo: Notícias (posts do WordPress), Eventos, Instituições, Artigos, Downloads, Slides e Módulos da Home.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', 'mep_register_post_types' );

function mep_cpt_labels( $singular, $plural, $female = false ) {
	$new = $female ? 'Nova' : 'Novo';
	return array(
		'name'               => $plural,
		'singular_name'      => $singular,
		'menu_name'          => $plural,
		'add_new'            => 'Adicionar ' . strtolower( $female ? 'nova' : 'novo' ),
		'add_new_item'       => 'Adicionar ' . strtolower( $singular ),
		'edit_item'          => 'Editar ' . strtolower( $singular ),
		'new_item'           => $new . ' ' . strtolower( $singular ),
		'view_item'          => 'Ver ' . strtolower( $singular ),
		'view_items'         => 'Ver ' . strtolower( $plural ),
		'search_items'       => 'Buscar ' . strtolower( $plural ),
		'not_found'          => 'Nada encontrado',
		'not_found_in_trash' => 'Nada na lixeira',
		'all_items'          => 'Todos os itens',
		'featured_image'     => 'Imagem',
		'set_featured_image' => 'Definir imagem',
		'remove_featured_image' => 'Remover imagem',
		'use_featured_image' => 'Usar como imagem',
	);
}

function mep_register_post_types() {
	register_post_type( 'mep_evento', array(
		'labels'        => mep_cpt_labels( 'Evento', 'Eventos' ),
		'public'        => true,
		'has_archive'   => 'eventos',
		'rewrite'       => array( 'slug' => 'eventos', 'with_front' => false ),
		'menu_icon'     => 'dashicons-calendar-alt',
		'menu_position' => 6,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'author', 'revisions' ),
		'show_in_rest'  => true,
	) );

	register_post_type( 'mep_instituicao', array(
		'labels'        => mep_cpt_labels( 'Instituição', 'Instituições', true ),
		'public'        => true,
		'has_archive'   => 'instituicoes',
		'rewrite'       => array( 'slug' => 'instituicoes', 'with_front' => false ),
		'menu_icon'     => 'dashicons-building',
		'menu_position' => 7,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'revisions' ),
		'show_in_rest'  => true,
	) );

	register_post_type( 'mep_artigo', array(
		'labels'        => mep_cpt_labels( 'Artigo', 'Artigos' ),
		'public'        => true,
		'has_archive'   => 'artigos',
		'rewrite'       => array( 'slug' => 'artigos', 'with_front' => false ),
		'menu_icon'     => 'dashicons-book-alt',
		'menu_position' => 8,
		'supports'      => array( 'title', 'editor', 'thumbnail', 'author', 'revisions' ),
		'show_in_rest'  => true,
	) );

	register_post_type( 'mep_download', array(
		'labels'        => mep_cpt_labels( 'Download', 'Downloads' ),
		'public'        => true,
		'has_archive'   => 'downloads',
		'rewrite'       => array( 'slug' => 'downloads', 'with_front' => false ),
		'menu_icon'     => 'dashicons-download',
		'menu_position' => 9,
		'supports'      => array( 'title', 'excerpt' ),
		'show_in_rest'  => true,
	) );

	register_post_type( 'mep_slide', array(
		'labels'        => mep_cpt_labels( 'Slide', 'Slides' ),
		'public'        => false,
		'show_ui'       => true,
		'menu_icon'     => 'dashicons-images-alt2',
		'menu_position' => 10,
		'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
	) );

	register_post_type( 'mep_modulo', array(
		'labels'        => mep_cpt_labels( 'Módulo da Home', 'Módulos da Home' ),
		'public'        => false,
		'show_ui'       => true,
		'menu_icon'     => 'dashicons-grid-view',
		'menu_position' => 11,
		'supports'      => array( 'title', 'excerpt', 'thumbnail', 'page-attributes' ),
	) );
}

/**
 * "Posts" passam a se chamar "Notícias".
 */
add_action( 'init', function () {
	$post_type = get_post_type_object( 'post' );
	if ( ! $post_type ) {
		return;
	}
	$labels                = $post_type->labels;
	$labels->name          = 'Notícias';
	$labels->singular_name = 'Notícia';
	$labels->menu_name     = 'Notícias';
	$labels->name_admin_bar = 'Notícia';
	$labels->add_new       = 'Adicionar nova';
	$labels->add_new_item  = 'Adicionar notícia';
	$labels->edit_item     = 'Editar notícia';
	$labels->new_item      = 'Nova notícia';
	$labels->view_item     = 'Ver notícia';
	$labels->search_items  = 'Buscar notícias';
	$labels->all_items     = 'Todas as notícias';
	$post_type->menu_icon  = 'dashicons-megaphone';
}, 20 );

add_action( 'admin_menu', function () {
	global $menu;
	foreach ( (array) $menu as $key => $item ) {
		if ( isset( $item[2] ) && 'edit.php' === $item[2] ) {
			$menu[ $key ][0] = 'Notícias'; // phpcs:ignore
			$menu[ $key ][6] = 'dashicons-megaphone'; // phpcs:ignore
		}
	}
}, 99 );

/**
 * Papéis: admin = Administrador, editor = Editor, colaborador = Colaborador (pode criar e publicar os próprios conteúdos).
 */
function mep_register_roles() {
	$author = get_role( 'author' );
	if ( $author && ! get_role( 'colaborador' ) ) {
		add_role( 'colaborador', 'Colaborador', $author->capabilities );
	}
}

/**
 * Listagens do site seguem a mesma ordem do site antigo.
 */
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}
	if ( $query->is_post_type_archive( 'mep_instituicao' ) ) {
		$query->set( 'posts_per_page', -1 );
		$query->set( 'orderby', 'title' );
		$query->set( 'order', 'ASC' );
	} elseif ( $query->is_post_type_archive( 'mep_artigo' ) ) {
		$query->set( 'posts_per_page', 10 );
	} elseif ( $query->is_post_type_archive( 'mep_download' ) ) {
		$query->set( 'posts_per_page', -1 );
	} elseif ( $query->is_post_type_archive( 'mep_evento' ) ) {
		$query->set( 'posts_per_page', 1 ); // A página monta a lista com mep_get_events().
	} elseif ( $query->is_home() ) {
		$query->set( 'posts_per_page', 9 );
	}
} );

/**
 * Próximos eventos (a partir de hoje) e, depois, os já realizados.
 */
function mep_get_events( $limit = -1 ) {
	$today    = current_time( 'Y-m-d' );
	$upcoming = get_posts( array(
		'post_type'      => 'mep_evento',
		'posts_per_page' => $limit,
		'meta_key'       => '_mep_data',
		'orderby'        => 'meta_value',
		'order'          => 'ASC',
		'meta_query'     => array(
			array( 'key' => '_mep_data', 'value' => $today, 'compare' => '>=', 'type' => 'DATE' ),
		),
	) );
	$remaining = ( -1 === $limit ) ? -1 : $limit - count( $upcoming );
	$past      = array();
	if ( -1 === $remaining || $remaining > 0 ) {
		$past = get_posts( array(
			'post_type'      => 'mep_evento',
			'posts_per_page' => $remaining,
			'post__not_in'   => wp_list_pluck( $upcoming, 'ID' ),
			'meta_key'       => '_mep_data',
			'orderby'        => array( 'meta_value' => 'DESC', 'date' => 'DESC' ),
		) );
	}
	return array( 'upcoming' => $upcoming, 'past' => $past );
}
