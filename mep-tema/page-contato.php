<?php
/**
 * Entre em Contato (/contato).
 */

get_header();
$mep_email  = mep_t_option( 'contact_email', 'mepbrasilnet@gmail.com' );
$mep_status = isset( $_GET['contato'] ) ? sanitize_key( $_GET['contato'] ) : ''; // phpcs:ignore
?>
<div class="mep-page mep-page--tall mep-bg-white">
	<div class="mep-container mep-contact">
		<header class="mep-page-header-center">
			<h1 class="mep-page-title"><?php the_title(); ?></h1>
			<p class="mep-muted">Estamos à disposição para ouvir você. Mensagens enviadas seguem para <a href="mailto:<?php echo esc_attr( $mep_email ); ?>" class="mep-strong-link"><?php echo esc_html( $mep_email ); ?></a>.</p>
			<div class="mep-bar mep-bar--center"></div>
		</header>

		<div class="mep-contact__box">
			<?php if ( 'ok' === $mep_status ) : ?>
				<div class="mep-contact__success">
					<div class="mep-contact__success-icon"><?php mep_the_icon( 'mail', 40 ); ?></div>
					<h2>Mensagem Enviada!</h2>
					<p>Agradecemos o seu contato. Sua mensagem foi direcionada para <strong><?php echo esc_html( $mep_email ); ?></strong> e retornaremos em breve.</p>
					<div class="mep-contact__success-actions">
						<a class="mep-btn-solid" href="<?php echo esc_url( get_permalink() ); ?>">Enviar outra mensagem</a>
						<a class="mep-btn-white" href="mailto:<?php echo esc_attr( $mep_email ); ?>">Abrir no meu e-mail</a>
					</div>
				</div>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="mep-form" data-mep-contact-form>
					<?php if ( 'erro' === $mep_status ) : ?>
						<div class="mep-form__error">Não foi possível enviar agora. Tente de novo ou escreva direto para <a href="mailto:<?php echo esc_attr( $mep_email ); ?>"><?php echo esc_html( $mep_email ); ?></a>.</div>
					<?php elseif ( 'campos' === $mep_status ) : ?>
						<div class="mep-form__error">Preencha nome, e-mail e mensagem.</div>
					<?php endif; ?>
					<input type="hidden" name="action" value="mep_contact" />
					<?php wp_nonce_field( 'mep_contact', 'mep_contact_nonce' ); ?>
					<div class="mep-form__hp" aria-hidden="true"><label>Site <input type="text" name="website" tabindex="-1" autocomplete="off" /></label></div>
					<div class="mep-form__row">
						<div>
							<label for="mep-nome">Nome</label>
							<input required type="text" id="mep-nome" name="nome" placeholder="Seu nome completo" />
						</div>
						<div>
							<label for="mep-email">E-mail</label>
							<input required type="email" id="mep-email" name="email" placeholder="seu@email.com" />
						</div>
					</div>
					<div>
						<label for="mep-mensagem">Mensagem</label>
						<textarea required id="mep-mensagem" name="mensagem" placeholder="Como podemos ajudar?"></textarea>
					</div>
					<button type="submit" class="mep-form__submit" data-sending="Enviando para <?php echo esc_attr( $mep_email ); ?>...">Enviar Mensagem <?php mep_the_icon( 'arrow-right', 20 ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</div>
</div>
<?php
get_footer();
