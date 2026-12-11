<?php
/**
 * Botão "Configurar o site": cria páginas, menus, endereços e página inicial.
 * Pode ser executado várias vezes sem duplicar nada.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once MEP_CORE_DIR . 'includes/page-content.php';

function mep_setup_button( $label = 'Configurar o site' ) {
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="mep_setup" />
		<?php wp_nonce_field( 'mep_setup' ); ?>
		<?php submit_button( $label, 'primary large', 'submit', false ); ?>
	</form>
	<?php
}

add_action( 'admin_post_mep_setup', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão.' );
	}
	check_admin_referer( 'mep_setup' );
	mep_run_setup();
	wp_safe_redirect( admin_url( 'admin.php?page=mep-painel&mep_setup=ok' ) );
	exit;
} );

add_action( 'admin_notices', function () {
	if ( isset( $_GET['mep_setup'] ) && 'ok' === $_GET['mep_setup'] ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p><strong>Site configurado.</strong> Páginas, menu e endereços prontos. <a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">Ver o site</a></p></div>';
	}
} );

/**
 * Cria (ou encontra) uma página pelo caminho.
 */
function mep_ensure_page( $path, $title, $content = '', $parent = 0 ) {
	$existing = get_page_by_path( $path );
	if ( $existing ) {
		return $existing->ID;
	}
	$slug = basename( $path );
	return wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $title,
		'post_name'    => $slug,
		'post_content' => $content,
		'post_parent'  => $parent,
	) );
}

function mep_run_setup() {
	mep_register_post_types();
	mep_register_roles();

	// Idioma, fuso e formato de data.
	update_option( 'timezone_string', 'America/Sao_Paulo' );
	update_option( 'date_format', 'd/m/Y' );
	update_option( 'time_format', 'H:i' );
	if ( 'Just another WordPress site' === get_option( 'blogdescription' ) || 'Mais um site WordPress' === get_option( 'blogdescription' ) ) {
		update_option( 'blogdescription', 'Movimento Espírita Progressista' );
	}
	if ( in_array( get_option( 'blogname' ), array( '', 'My WordPress Website', 'Meu site WordPress', 'WordPress' ), true ) ) {
		update_option( 'blogname', 'MEP - Movimento Espírita Progressista' );
	}

	// Páginas.
	$home_id     = mep_ensure_page( 'inicio', 'Início' );
	$news_id     = mep_ensure_page( 'noticias', 'Notícias' );
	$about_html  = mep_markdown_to_html( mep_page_markdown_como_surgiu() );
	$about_id    = mep_ensure_page( 'sobre', 'Como Surgiu', $about_html );
	$origin_id   = mep_ensure_page( 'sobre/como-surgiu', 'Como Surgiu o MEP', $about_html, $about_id );
	$act_id      = mep_ensure_page( 'sobre/ato-fundacao', 'Ato de Fundação', mep_markdown_to_html( mep_page_markdown_ato_fundacao() ), $about_id );
	$contact_id  = mep_ensure_page( 'contato', 'Entre em Contato' );

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home_id );
	update_option( 'page_for_posts', $news_id );
	update_option( 'posts_per_page', 9 );

	// Endereços iguais aos do site antigo: /noticias/titulo, /artigos/titulo...
	global $wp_rewrite;
	$wp_rewrite->set_permalink_structure( '/noticias/%postname%/' );

	// Menus.
	$primary = mep_ensure_menu( 'Menu principal', array(
		array( 'Início', home_url( '/' ) ),
		array( 'Instituições', home_url( '/instituicoes/' ) ),
		array( 'Notícias', home_url( '/noticias/' ) ),
		array( 'Artigos', home_url( '/artigos/' ) ),
		array( 'Eventos', home_url( '/eventos/' ) ),
		array( 'Downloads', home_url( '/downloads/' ) ),
		array( 'Sobre Nós', home_url( '/sobre/' ), array(
			array( 'Como Surgiu o MEP', home_url( '/sobre/como-surgiu/' ) ),
			array( 'Ato de Fundação', home_url( '/sobre/ato-fundacao/' ) ),
		) ),
		array( 'Contato', home_url( '/contato/' ) ),
	) );
	$footer = mep_ensure_menu( 'Menu do rodapé', array(
		array( 'Quem Somos', home_url( '/sobre/' ) ),
		array( 'Instituições Parceiras', home_url( '/instituicoes/' ) ),
		array( 'Notícias', home_url( '/noticias/' ) ),
		array( 'Artigos', home_url( '/artigos/' ) ),
		array( 'Contato', home_url( '/contato/' ) ),
	) );
	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $primary;
	$locations['footer']  = $footer;
	set_theme_mod( 'nav_menu_locations', $locations );

	// Logo do MEP (o mesmo do site antigo), se ainda não houver um.
	if ( ! get_theme_mod( 'custom_logo' ) ) {
		$logo_id = mep_sideload( 'https://biteduc.com.br/download/logoMep130x130.png', 0, 'Logo MEP' );
		if ( $logo_id ) {
			set_theme_mod( 'custom_logo', $logo_id );
		}
	}

	// Comentários desligados, como no site antigo.
	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );

	flush_rewrite_rules();
	update_option( 'mep_site_configured', time() );
}

/**
 * Cria um menu (se ainda não existir) com os itens dados.
 * Item: array( título, url, [subitens] ).
 */
function mep_ensure_menu( $name, $items ) {
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu ) {
		return $menu->term_id;
	}
	$menu_id = wp_create_nav_menu( $name );
	if ( is_wp_error( $menu_id ) ) {
		return 0;
	}
	foreach ( $items as $i => $item ) {
		$parent = wp_update_nav_menu_item( $menu_id, 0, array(
			'menu-item-title'    => $item[0],
			'menu-item-url'      => $item[1],
			'menu-item-type'     => 'custom',
			'menu-item-status'   => 'publish',
			'menu-item-position' => $i + 1,
		) );
		if ( ! empty( $item[2] ) && ! is_wp_error( $parent ) ) {
			foreach ( $item[2] as $j => $sub ) {
				wp_update_nav_menu_item( $menu_id, 0, array(
					'menu-item-title'     => $sub[0],
					'menu-item-url'       => $sub[1],
					'menu-item-type'      => 'custom',
					'menu-item-status'    => 'publish',
					'menu-item-parent-id' => $parent,
					'menu-item-position'  => $j + 1,
				) );
			}
		}
	}
	return $menu_id;
}

/**
 * Baixa um arquivo da internet para a Biblioteca de Mídia. Retorna o ID do anexo ou 0.
 */
function mep_sideload( $url, $post_id = 0, $desc = '' ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$existing = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_mep_source_url',
		'meta_value'     => $url,
	) );
	if ( $existing ) {
		return (int) $existing[0];
	}

	$tmp = download_url( $url, 60 );
	if ( is_wp_error( $tmp ) ) {
		return 0;
	}
	$name = wp_basename( wp_parse_url( $url, PHP_URL_PATH ) );
	$name = $name ? rawurldecode( $name ) : 'arquivo';
	if ( ! preg_match( '/\.[a-z0-9]{2,5}$/i', $name ) ) {
		$type = wp_get_image_mime( $tmp );
		$ext  = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif' );
		$name .= '.' . ( isset( $ext[ $type ] ) ? $ext[ $type ] : 'jpg' );
	}
	$id = media_handle_sideload( array( 'name' => sanitize_file_name( $name ), 'tmp_name' => $tmp ), $post_id, $desc );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp ); // phpcs:ignore
		return 0;
	}
	update_post_meta( $id, '_mep_source_url', $url );
	return (int) $id;
}
