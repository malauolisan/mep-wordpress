<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0" />
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php
$mep_menu = mep_menu_tree( 'primary' );
if ( ! $mep_menu ) {
	$mep_menu = mep_default_primary_menu();
}
?>
<header class="mep-header<?php echo is_front_page() ? '' : ' is-solid'; ?>" data-mep-header>
	<div class="mep-container mep-header__inner">
		<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="mep-header__logo">
			<img src="<?php echo esc_url( mep_logo_url() ); ?>" alt="MEP Logo" width="100" />
		</a>

		<nav class="mep-nav" aria-label="Menu principal">
			<?php foreach ( $mep_menu as $item ) : ?>
				<div class="mep-nav__item<?php echo $item['children'] ? ' has-children' : ''; ?>">
					<a href="<?php echo esc_url( $item['url'] ); ?>" class="mep-nav__link">
						<?php echo esc_html( $item['title'] ); ?>
						<?php if ( $item['children'] ) : ?><?php mep_the_icon( 'chevron-down', 14, 'mep-nav__chevron' ); ?><?php endif; ?>
					</a>
					<?php if ( $item['children'] ) : ?>
						<div class="mep-nav__dropdown">
							<?php foreach ( $item['children'] as $sub ) : ?>
								<a href="<?php echo esc_url( $sub->url ); ?>"><?php echo esc_html( $sub->title ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( is_user_logged_in() ) : ?>
				<div class="mep-nav__user">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=mep-painel' ) ); ?>" class="mep-nav__panel">Painel</a>
					<a href="<?php echo esc_url( wp_logout_url( home_url( '/' ) ) ); ?>" class="mep-nav__logout" title="Sair"><?php mep_the_icon( 'log-out', 18 ); ?></a>
				</div>
			<?php else : ?>
				<a href="<?php echo esc_url( wp_login_url( admin_url( 'admin.php?page=mep-painel' ) ) ); ?>" class="mep-btn-login">Entrar</a>
			<?php endif; ?>
		</nav>

		<button type="button" class="mep-header__toggle" data-mep-menu-toggle aria-label="Abrir menu" aria-expanded="false">
			<span class="mep-toggle-open"><?php mep_the_icon( 'menu', 24 ); ?></span>
			<span class="mep-toggle-close"><?php mep_the_icon( 'x', 24 ); ?></span>
		</button>
	</div>

	<div class="mep-mobile-menu" data-mep-mobile-menu>
		<?php foreach ( $mep_menu as $item ) : ?>
			<div class="mep-mobile-menu__item">
				<div class="mep-mobile-menu__row">
					<a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a>
					<?php if ( $item['children'] ) : ?>
						<button type="button" data-mep-submenu-toggle aria-label="Abrir submenu"><?php mep_the_icon( 'chevron-down', 22 ); ?></button>
					<?php endif; ?>
				</div>
				<?php if ( $item['children'] ) : ?>
					<div class="mep-mobile-menu__sub">
						<?php foreach ( $item['children'] as $sub ) : ?>
							<a href="<?php echo esc_url( $sub->url ); ?>"><?php echo esc_html( $sub->title ); ?></a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
		<?php if ( is_user_logged_in() ) : ?>
			<a class="mep-mobile-menu__panel" href="<?php echo esc_url( admin_url( 'admin.php?page=mep-painel' ) ); ?>">Painel</a>
		<?php else : ?>
			<a class="mep-mobile-menu__panel" href="<?php echo esc_url( wp_login_url( admin_url( 'admin.php?page=mep-painel' ) ) ); ?>">Entrar</a>
		<?php endif; ?>
	</div>
</header>
<main class="mep-main">
