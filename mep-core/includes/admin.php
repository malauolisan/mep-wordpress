<?php
/**
 * Painel MEP: visão geral do conteúdo, atalhos e menus.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_menu', function () {
	add_menu_page( 'Painel MEP', 'Painel MEP', 'edit_posts', 'mep-painel', 'mep_render_dashboard', 'dashicons-heart', 2 );
	add_submenu_page( 'mep-painel', 'Painel MEP', 'Visão geral', 'edit_posts', 'mep-painel', 'mep_render_dashboard' );
	add_submenu_page( 'mep-painel', 'Configurações MEP', 'Configurações', 'manage_options', 'mep-configuracoes', 'mep_render_settings_page' );
	add_submenu_page( 'mep-painel', 'Importar do site antigo', 'Importar do site antigo', 'manage_options', 'mep-importar', 'mep_render_importer_page' );
} );

/**
 * Após o login, quem edita conteúdo cai direto no Painel MEP.
 */
add_filter( 'login_redirect', function ( $redirect_to, $requested, $user ) {
	if ( $user instanceof WP_User && $user->has_cap( 'edit_posts' ) && ( ! $requested || admin_url() === $redirect_to ) ) {
		return admin_url( 'admin.php?page=mep-painel' );
	}
	return $redirect_to;
}, 10, 3 );

function mep_dashboard_stats() {
	$types = array(
		'post'            => array( 'Notícias', 'dashicons-megaphone', '#3b82f6' ),
		'mep_evento'      => array( 'Eventos', 'dashicons-calendar-alt', '#10b981' ),
		'mep_instituicao' => array( 'Instituições', 'dashicons-building', '#f59e0b' ),
		'mep_artigo'      => array( 'Artigos', 'dashicons-book-alt', '#a855f7' ),
		'mep_download'    => array( 'Downloads', 'dashicons-download', '#14b8a6' ),
		'mep_slide'       => array( 'Slides', 'dashicons-images-alt2', '#f43f5e' ),
		'mep_modulo'      => array( 'Módulos', 'dashicons-grid-view', '#6366f1' ),
	);
	$out = array();
	foreach ( $types as $type => $info ) {
		$count  = wp_count_posts( $type );
		$out[]  = array(
			'type'  => $type,
			'label' => $info[0],
			'icon'  => $info[1],
			'color' => $info[2],
			'count' => isset( $count->publish ) ? (int) $count->publish : 0,
			'url'   => admin_url( 'post' === $type ? 'edit.php' : 'edit.php?post_type=' . $type ),
		);
	}
	return $out;
}

function mep_render_dashboard() {
	$stats      = mep_dashboard_stats();
	$configured = get_option( 'mep_site_configured' );
	?>
	<style>
		.mep-dash h1{font-family:Georgia,serif;font-size:32px;color:#022c22;margin-bottom:4px}
		.mep-dash .mep-sub{color:#6b7280;margin-top:0}
		.mep-actions{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0 28px}
		.mep-actions a{background:#059669;color:#fff;border-radius:10px;padding:8px 14px;text-decoration:none;font-weight:600}
		.mep-actions a:hover{background:#047857;color:#fff}
		.mep-stats{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px}
		.mep-stat{background:#fff;border:1px solid #d1fae5;border-radius:18px;padding:20px;display:flex;align-items:center;gap:16px;text-decoration:none;color:inherit;transition:box-shadow .2s}
		.mep-stat:hover{box-shadow:0 8px 20px rgba(0,0,0,.06)}
		.mep-stat .ic{width:48px;height:48px;border-radius:14px;display:flex;align-items:center;justify-content:center;color:#fff}
		.mep-stat .ic .dashicons{font-size:24px;width:24px;height:24px}
		.mep-stat .n{font-size:28px;font-weight:700;color:#022c22;line-height:1}
		.mep-stat .l{color:#6b7280;font-size:13px;margin-top:4px}
		.mep-box{background:#ecfdf5;border:1px solid #a7f3d0;border-radius:18px;padding:20px 24px;margin:28px 0;max-width:900px}
		.mep-box h2{margin-top:0}
		.mep-recent{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:16px;margin-top:28px}
		.mep-recent .card{max-width:none;border-radius:18px;padding:16px 20px}
	</style>
	<div class="wrap mep-dash">
		<h1>Bem-vindo ao Painel</h1>
		<p class="mep-sub">Visão geral do conteúdo do portal.</p>

		<?php if ( current_user_can( 'manage_options' ) && ! $configured ) : ?>
			<div class="mep-box">
				<h2>Primeiro passo: configurar o site</h2>
				<p>Cria as páginas (Sobre, Como Surgiu, Ato de Fundação, Contato, Notícias), o menu principal, os endereços (/noticias, /artigos...) e define a página inicial. Pode ser executado de novo sem duplicar nada.</p>
				<?php mep_setup_button(); ?>
			</div>
		<?php endif; ?>

		<div class="mep-actions">
			<a href="<?php echo esc_url( admin_url( 'post-new.php' ) ); ?>">+ Notícia</a>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=mep_evento' ) ); ?>">+ Evento</a>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=mep_artigo' ) ); ?>">+ Artigo</a>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=mep_instituicao' ) ); ?>">+ Instituição</a>
			<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=mep_download' ) ); ?>">+ Download</a>
		</div>

		<div class="mep-stats">
			<?php foreach ( $stats as $s ) : ?>
				<a class="mep-stat" href="<?php echo esc_url( $s['url'] ); ?>">
					<span class="ic" style="background:<?php echo esc_attr( $s['color'] ); ?>"><span class="dashicons <?php echo esc_attr( $s['icon'] ); ?>"></span></span>
					<span><span class="n"><?php echo (int) $s['count']; ?></span><br><span class="l"><?php echo esc_html( $s['label'] ); ?></span></span>
				</a>
			<?php endforeach; ?>
		</div>

		<div class="mep-recent">
			<?php
			foreach ( array( 'post' => 'Últimas notícias', 'mep_artigo' => 'Últimos artigos', 'mep_evento' => 'Últimos eventos cadastrados' ) as $type => $title ) :
				$items = get_posts( array( 'post_type' => $type, 'posts_per_page' => 5, 'post_status' => array( 'publish', 'draft', 'pending' ) ) );
				?>
				<div class="card">
					<h2><?php echo esc_html( $title ); ?></h2>
					<?php if ( ! $items ) : ?>
						<p>Nada cadastrado ainda.</p>
					<?php else : ?>
						<ul>
							<?php foreach ( $items as $item ) : ?>
								<li><a href="<?php echo esc_url( get_edit_post_link( $item->ID ) ); ?>"><?php echo esc_html( get_the_title( $item ) ); ?></a>
								<?php if ( 'publish' !== $item->post_status ) : ?><em>(rascunho)</em><?php endif; ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if ( current_user_can( 'manage_options' ) && $configured ) : ?>
			<div class="mep-box">
				<h2>Ferramentas</h2>
				<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=mep-importar' ) ); ?>">Importar conteúdo do site antigo</a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=mep-configuracoes' ) ); ?>">Configurações MEP</a></p>
				<?php mep_setup_button( 'Configurar o site novamente' ); ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Atalho para o Painel MEP no painel inicial do WordPress.
 */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'mep_dashboard_widget', 'Portal MEP', function () {
		echo '<ul>';
		foreach ( mep_dashboard_stats() as $s ) {
			echo '<li><a href="' . esc_url( $s['url'] ) . '">' . esc_html( $s['label'] ) . '</a>: ' . (int) $s['count'] . '</li>';
		}
		echo '</ul><p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=mep-painel' ) ) . '">Abrir o Painel MEP</a></p>';
	} );
} );
