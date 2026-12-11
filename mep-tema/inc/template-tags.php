<?php
/**
 * Funções de exibição do tema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Atalhos que funcionam mesmo se o plugin estiver desativado.
 */
function mep_t_meta( $key, $post_id = null ) {
	if ( function_exists( 'mep_meta' ) ) {
		return mep_meta( $key, $post_id );
	}
	return (string) get_post_meta( $post_id ? $post_id : get_the_ID(), '_mep_' . $key, true );
}

function mep_t_option( $key, $default = '' ) {
	return function_exists( 'mep_option' ) ? mep_option( $key, $default ) : $default;
}

function mep_logo_url() {
	$id = get_theme_mod( 'custom_logo' );
	if ( $id ) {
		$src = wp_get_attachment_image_url( $id, 'full' );
		if ( $src ) {
			return $src;
		}
	}
	return 'https://biteduc.com.br/download/logoMep130x130.png';
}

/**
 * Imagem do conteúdo ou um quadro verde com texto (como no site antigo).
 */
function mep_card_image( $post_id, $size, $fallback_text, $img_class = '' ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return get_the_post_thumbnail( $post_id, $size, array( 'class' => $img_class, 'loading' => 'lazy', 'alt' => esc_attr( get_the_title( $post_id ) ) ) );
	}
	return '<div class="mep-img-fallback">' . esc_html( $fallback_text ) . '</div>';
}

/**
 * Data exibida de notícias e artigos (ex.: 12/05/2026).
 */
function mep_display_date( $post_id = null ) {
	return get_the_date( '', $post_id );
}

/**
 * Menu principal como árvore (para montar o dropdown "Sobre Nós").
 */
function mep_menu_tree( $location ) {
	$locations = get_nav_menu_locations();
	if ( empty( $locations[ $location ] ) ) {
		return array();
	}
	$items = wp_get_nav_menu_items( $locations[ $location ] );
	if ( ! $items ) {
		return array();
	}
	$tree     = array();
	$children = array();
	foreach ( $items as $item ) {
		if ( $item->menu_item_parent ) {
			$children[ $item->menu_item_parent ][] = $item;
		}
	}
	foreach ( $items as $item ) {
		if ( ! $item->menu_item_parent ) {
			$tree[] = array(
				'title'    => $item->title,
				'url'      => $item->url,
				'children' => isset( $children[ $item->ID ] ) ? $children[ $item->ID ] : array(),
			);
		}
	}
	return $tree;
}

function mep_default_primary_menu() {
	$sub = array(
		(object) array( 'title' => 'Como Surgiu o MEP', 'url' => home_url( '/sobre/como-surgiu/' ) ),
		(object) array( 'title' => 'Ato de Fundação', 'url' => home_url( '/sobre/ato-fundacao/' ) ),
	);
	return array(
		array( 'title' => 'Início', 'url' => home_url( '/' ), 'children' => array() ),
		array( 'title' => 'Instituições', 'url' => home_url( '/instituicoes/' ), 'children' => array() ),
		array( 'title' => 'Notícias', 'url' => home_url( '/noticias/' ), 'children' => array() ),
		array( 'title' => 'Artigos', 'url' => home_url( '/artigos/' ), 'children' => array() ),
		array( 'title' => 'Eventos', 'url' => home_url( '/eventos/' ), 'children' => array() ),
		array( 'title' => 'Downloads', 'url' => home_url( '/downloads/' ), 'children' => array() ),
		array( 'title' => 'Sobre Nós', 'url' => home_url( '/sobre/' ), 'children' => $sub ),
		array( 'title' => 'Contato', 'url' => home_url( '/contato/' ), 'children' => array() ),
	);
}

/**
 * Link interno (/sobre) ou externo (https://...) do jeito certo.
 */
function mep_link_attrs( $link ) {
	$link = trim( (string) $link );
	if ( '' === $link ) {
		return 'href="#"';
	}
	if ( preg_match( '#^https?://#i', $link ) && 0 !== strpos( $link, home_url() ) ) {
		return 'href="' . esc_url( $link ) . '" target="_blank" rel="noopener noreferrer"';
	}
	if ( 0 === strpos( $link, '/' ) ) {
		$link = home_url( $link );
	}
	return 'href="' . esc_url( $link ) . '"';
}

/**
 * Slides e módulos padrão (usados enquanto nada for cadastrado, como no site antigo).
 */
function mep_default_slides() {
	return array(
		array( 'image' => 'https://images.unsplash.com/photo-1517048676732-d65bc937f952?auto=format&fit=crop&q=80&w=2000', 'title' => 'Movimento Espírita Progressista', 'subtitle' => 'um espaço de convivência', 'link' => '/sobre' ),
		array( 'image' => 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&q=80&w=2000', 'title' => 'União e Fraternidade', 'subtitle' => 'Construindo pontes entre instituições', 'link' => '/instituicoes' ),
		array( 'image' => 'https://images.unsplash.com/photo-1469571486292-0ba58a3f068b?auto=format&fit=crop&q=80&w=2000', 'title' => 'Ação Social e Espiritualidade', 'subtitle' => 'Transformando vidas através do amor', 'link' => '/eventos' ),
	);
}

function mep_default_modules() {
	return array(
		array( 'title' => 'Nossas Instituições', 'desc' => 'Conheça as casas que fazem parte do nosso movimento.', 'img' => 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&q=80&w=800', 'color' => '#2563eb', 'link' => '/instituicoes' ),
		array( 'title' => 'Biblioteca Digital', 'desc' => 'Acesse obras raras e conteúdos exclusivos para estudo.', 'img' => 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?auto=format&fit=crop&q=80&w=800', 'color' => '#d97706', 'link' => '/artigos' ),
		array( 'title' => 'Seja um Voluntário', 'desc' => 'Descubra como você pode ajudar em nossas frentes de ação.', 'img' => 'https://images.unsplash.com/photo-1559027615-cd26736f5df4?auto=format&fit=crop&q=80&w=800', 'color' => '#e11d48', 'link' => '/contato' ),
	);
}

function mep_get_slides() {
	$posts = get_posts( array( 'post_type' => 'mep_slide', 'posts_per_page' => 20, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ) ) );
	if ( ! $posts ) {
		return mep_default_slides();
	}
	$out = array();
	foreach ( $posts as $p ) {
		$out[] = array(
			'image'    => get_the_post_thumbnail_url( $p, 'mep-hero' ) ? get_the_post_thumbnail_url( $p, 'mep-hero' ) : get_the_post_thumbnail_url( $p, 'full' ),
			'title'    => get_the_title( $p ),
			'subtitle' => mep_t_meta( 'subtitulo', $p->ID ),
			'link'     => mep_t_meta( 'link', $p->ID ),
		);
	}
	return $out;
}

function mep_get_modules() {
	$posts = get_posts( array( 'post_type' => 'mep_modulo', 'posts_per_page' => 12, 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'DESC' ) ) );
	if ( ! $posts ) {
		return mep_default_modules();
	}
	$out = array();
	foreach ( $posts as $p ) {
		$out[] = array(
			'title' => get_the_title( $p ),
			'desc'  => $p->post_excerpt,
			'img'   => get_the_post_thumbnail_url( $p, 'large' ),
			'color' => mep_t_meta( 'cor', $p->ID ) ? mep_t_meta( 'cor', $p->ID ) : '#059669',
			'link'  => mep_t_meta( 'link', $p->ID ),
		);
	}
	return $out;
}

/**
 * Janela (modal) com a notícia completa, aberta ao clicar no card.
 */
function mep_news_modal( $post_id ) {
	$subtitle = mep_t_meta( 'subtitulo', $post_id );
	$excerpt  = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : '';
	$author   = function_exists( 'mep_author_name' ) ? mep_author_name( $post_id ) : '';
	?>
	<template id="mep-modal-<?php echo (int) $post_id; ?>">
		<?php if ( has_post_thumbnail( $post_id ) ) : ?>
			<div class="mep-modal__image"><?php echo get_the_post_thumbnail( $post_id, 'large' ); ?></div>
		<?php endif; ?>
		<div class="mep-modal__body">
			<div class="mep-meta-row">
				<span class="mep-pill"><?php echo esc_html( mep_display_date( $post_id ) ); ?></span>
				<?php if ( $author ) : ?><span>Por <?php echo esc_html( $author ); ?></span><?php endif; ?>
			</div>
			<h2 class="mep-modal__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h2>
			<?php if ( $subtitle ) : ?><p class="mep-modal__subtitle"><?php echo esc_html( $subtitle ); ?></p><?php endif; ?>
			<?php if ( $excerpt ) : ?><p class="mep-modal__summary"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
			<div class="mep-prose"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) ); // phpcs:ignore ?></div>
			<div class="mep-modal__footer">
				<a class="mep-btn-light" href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">Abrir página da notícia</a>
				<button type="button" class="mep-btn-light" data-mep-close>Fechar</button>
			</div>
		</div>
	</template>
	<?php
}

function mep_event_modal( $post_id ) {
	$d        = function_exists( 'mep_event_date_parts' ) ? mep_event_date_parts( $post_id ) : array( 'label' => '' );
	$subtitle = mep_t_meta( 'subtitulo', $post_id );
	$author   = mep_t_meta( 'autor', $post_id );
	?>
	<template id="mep-modal-<?php echo (int) $post_id; ?>">
		<?php if ( has_post_thumbnail( $post_id ) ) : ?>
			<div class="mep-modal__image"><?php echo get_the_post_thumbnail( $post_id, 'large' ); ?></div>
		<?php endif; ?>
		<div class="mep-modal__body">
			<div class="mep-meta-row">
				<span class="mep-pill mep-pill--strong"><?php echo esc_html( $d['label'] ); ?></span>
				<?php if ( mep_t_meta( 'horario', $post_id ) ) : ?>
					<span class="mep-muted-inline"><?php mep_the_icon( 'clock', 14 ); ?> <?php echo esc_html( mep_t_meta( 'horario', $post_id ) ); ?></span>
				<?php endif; ?>
			</div>
			<h2 class="mep-modal__title"><?php echo esc_html( get_the_title( $post_id ) ); ?></h2>
			<?php if ( $subtitle ) : ?><p class="mep-modal__subtitle"><?php echo esc_html( $subtitle ); ?></p><?php endif; ?>
			<div class="mep-event-info">
				<?php if ( mep_t_meta( 'local', $post_id ) ) : ?>
					<span class="mep-event-info__place"><?php mep_the_icon( 'map-pin', 16 ); ?> <?php echo esc_html( mep_t_meta( 'local', $post_id ) ); ?></span>
				<?php endif; ?>
				<?php if ( $author ) : ?><span><?php mep_the_icon( 'user', 16 ); ?> <?php echo esc_html( $author ); ?></span><?php endif; ?>
			</div>
			<div class="mep-prose"><?php echo apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) ); // phpcs:ignore ?></div>
			<div class="mep-modal__footer">
				<button type="button" class="mep-btn-light" data-mep-close>Fechar</button>
			</div>
		</div>
	</template>
	<?php
}

/**
 * Bloco de data do evento (dia grande, mês pequeno).
 */
function mep_event_date_box( $post_id ) {
	$d = function_exists( 'mep_event_date_parts' ) ? mep_event_date_parts( $post_id ) : array( 'day' => '', 'month' => '' );
	printf(
		'<div class="mep-datebox"><span class="mep-datebox__month">%s</span><span class="mep-datebox__day">%s</span></div>',
		esc_html( $d['month'] ),
		esc_html( $d['day'] )
	);
}

/**
 * Paginação no estilo do site antigo.
 */
function mep_pagination() {
	global $wp_query;
	$total = (int) $wp_query->max_num_pages;
	if ( $total < 2 ) {
		return;
	}
	$current = max( 1, (int) get_query_var( 'paged' ) );
	echo '<nav class="mep-pagination" aria-label="Paginação">';
	if ( $current > 1 ) {
		echo '<a class="mep-pagination__arrow" href="' . esc_url( get_pagenum_link( $current - 1 ) ) . '" aria-label="Anterior">' . mep_icon( 'chevron-left', 20 ) . '</a>'; // phpcs:ignore
	}
	for ( $i = 1; $i <= $total; $i++ ) {
		printf( '<a class="mep-pagination__num%s" href="%s">%d</a>', $i === $current ? ' is-active' : '', esc_url( get_pagenum_link( $i ) ), (int) $i );
	}
	if ( $current < $total ) {
		echo '<a class="mep-pagination__arrow" href="' . esc_url( get_pagenum_link( $current + 1 ) ) . '" aria-label="Próxima">' . mep_icon( 'chevron-right', 20 ) . '</a>'; // phpcs:ignore
	}
	echo '</nav>';
}
