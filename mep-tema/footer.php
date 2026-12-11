</main>
<?php
$mep_footer_menu = mep_menu_tree( 'footer' );
if ( ! $mep_footer_menu ) {
	$mep_footer_menu = array(
		array( 'title' => 'Quem Somos', 'url' => home_url( '/sobre/' ) ),
		array( 'title' => 'Instituições Parceiras', 'url' => home_url( '/instituicoes/' ) ),
		array( 'title' => 'Notícias', 'url' => home_url( '/noticias/' ) ),
		array( 'title' => 'Artigos', 'url' => home_url( '/artigos/' ) ),
		array( 'title' => 'Contato', 'url' => home_url( '/contato/' ) ),
	);
}
$mep_email    = mep_t_option( 'contact_email', 'mepbrasilnet@gmail.com' );
$mep_facebook = mep_t_option( 'facebook_url' );
$mep_ig_user  = mep_t_option( 'instagram_user', 'mepbrasilnet' );
$mep_youtube  = mep_t_option( 'youtube_url', 'https://www.youtube.com/@mepbrasilnet' );
$mep_partners = get_posts( array(
	'post_type'      => 'mep_instituicao',
	'posts_per_page' => 6,
	'orderby'        => 'rand',
	'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
) );
?>
<footer class="mep-footer">
	<div class="mep-container mep-footer__grid">
		<div class="mep-footer__brand">
			<div class="mep-footer__logo">
				<img src="<?php echo esc_url( mep_logo_url() ); ?>" alt="MEP Logo" width="48" height="48" />
				<span>MEP</span>
			</div>
			<p><?php echo esc_html( mep_t_option( 'footer_text', 'Movimento Espírita Progressista: Agregando instituições para um mundo mais fraterno e consciente.' ) ); ?></p>
			<div class="mep-footer__social">
				<?php if ( $mep_facebook ) : ?>
					<a href="<?php echo esc_url( $mep_facebook ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><?php mep_the_icon( 'facebook', 20 ); ?></a>
				<?php endif; ?>
				<?php if ( $mep_ig_user ) : ?>
					<a href="<?php echo esc_url( 'https://www.instagram.com/' . $mep_ig_user . '/' ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><?php mep_the_icon( 'instagram', 20 ); ?></a>
				<?php endif; ?>
				<?php if ( $mep_youtube ) : ?>
					<a href="<?php echo esc_url( $mep_youtube ); ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><?php mep_the_icon( 'youtube', 20 ); ?></a>
				<?php endif; ?>
			</div>
		</div>

		<div>
			<h4 class="mep-footer__title">Menu</h4>
			<ul class="mep-footer__links">
				<?php foreach ( $mep_footer_menu as $item ) : ?>
					<li><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></li>
				<?php endforeach; ?>
				<li><a class="mep-footer__admin" href="<?php echo esc_url( admin_url( 'admin.php?page=mep-painel' ) ); ?>"><?php mep_the_icon( 'edit', 12 ); ?> Gestão de Conteúdo</a></li>
			</ul>
		</div>

		<div>
			<h4 class="mep-footer__title">Contato</h4>
			<ul class="mep-footer__contact">
				<li><?php mep_the_icon( 'mail', 20 ); ?> <a href="mailto:<?php echo esc_attr( $mep_email ); ?>"><?php echo esc_html( $mep_email ); ?></a></li>
			</ul>
		</div>

		<div>
			<h4 class="mep-footer__title">Parceiros</h4>
			<div class="mep-footer__partners">
				<?php if ( $mep_partners ) : ?>
					<?php foreach ( $mep_partners as $p ) : ?>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'mep_instituicao' ) ); ?>" title="<?php echo esc_attr( get_the_title( $p ) ); ?>">
							<?php echo get_the_post_thumbnail( $p, 'thumbnail', array( 'alt' => esc_attr( get_the_title( $p ) ) ) ); ?>
						</a>
					<?php endforeach; ?>
				<?php else : ?>
					<?php for ( $i = 1; $i <= 6; $i++ ) : ?>
						<span class="mep-footer__partner-placeholder">LOGO <?php echo (int) $i; ?></span>
					<?php endfor; ?>
				<?php endif; ?>
			</div>
		</div>
	</div>

	<div class="mep-container mep-footer__bottom">
		<p>© <?php echo esc_html( gmdate( 'Y' ) ); ?> Movimento Espírita Progressista. Todos os direitos reservados.</p>
	</div>
</footer>

<div class="mep-modal" data-mep-modal hidden>
	<div class="mep-modal__backdrop" data-mep-close></div>
	<div class="mep-modal__dialog" role="dialog" aria-modal="true">
		<button type="button" class="mep-modal__close" data-mep-close aria-label="Fechar"><?php mep_the_icon( 'x', 20 ); ?></button>
		<div class="mep-modal__content" data-mep-modal-content></div>
	</div>
</div>

<?php wp_footer(); ?>
</body>
</html>
