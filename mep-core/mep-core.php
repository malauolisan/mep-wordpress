<?php
/**
 * Plugin Name: MEP Core
 * Description: Conteúdos do portal do Movimento Espírita Progressista: Eventos, Instituições, Artigos, Downloads, Slides e Módulos da Home, painel, configuração do site e importação do site antigo (Firebase).
 * Version: 1.0.2
 * Author: MEP
 * Text Domain: mep-core
 * Requires at least: 6.2
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEP_CORE_VERSION', '1.0.2' );
define( 'MEP_CORE_FILE', __FILE__ );
define( 'MEP_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'MEP_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once MEP_CORE_DIR . 'includes/helpers.php';
require_once MEP_CORE_DIR . 'includes/post-types.php';
require_once MEP_CORE_DIR . 'includes/meta-boxes.php';
require_once MEP_CORE_DIR . 'includes/settings.php';
require_once MEP_CORE_DIR . 'includes/admin.php';
require_once MEP_CORE_DIR . 'includes/setup.php';
require_once MEP_CORE_DIR . 'includes/importer.php';
require_once MEP_CORE_DIR . 'includes/social.php';
require_once MEP_CORE_DIR . 'includes/contact.php';
require_once MEP_CORE_DIR . 'includes/redirects.php';

register_activation_hook( __FILE__, function () {
	mep_register_post_types();
	mep_register_roles();
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );
