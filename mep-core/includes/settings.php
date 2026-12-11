<?php
/**
 * Página "Configurações MEP": e-mail do contato, redes sociais e textos do rodapé.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_init', function () {
	register_setting( 'mep_settings_group', 'mep_settings', array(
		'type'              => 'array',
		'sanitize_callback' => function ( $input ) {
			$out = array();
			foreach ( mep_default_settings() as $key => $default ) {
				$value = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
				if ( 'contact_email' === $key ) {
					$value = sanitize_email( $value );
				} elseif ( substr( $key, -4 ) === '_url' ) {
					$value = esc_url_raw( $value );
				} elseif ( 'footer_text' === $key ) {
					$value = sanitize_textarea_field( $value );
				} else {
					$value = sanitize_text_field( $value );
				}
				$out[ $key ] = $value;
			}
			for ( $i = 1; $i <= 3; $i++ ) {
				$out[ "ig_manual_{$i}_link" ]    = isset( $input[ "ig_manual_{$i}_link" ] ) ? esc_url_raw( trim( $input[ "ig_manual_{$i}_link" ] ) ) : '';
				$out[ "ig_manual_{$i}_img" ]     = isset( $input[ "ig_manual_{$i}_img" ] ) ? absint( $input[ "ig_manual_{$i}_img" ] ) : 0;
				$out[ "ig_manual_{$i}_caption" ] = isset( $input[ "ig_manual_{$i}_caption" ] ) ? sanitize_textarea_field( $input[ "ig_manual_{$i}_caption" ] ) : '';
			}
			delete_transient( 'mep_youtube_videos' );
			delete_transient( 'mep_instagram_posts' );
			return $out;
		},
	) );
} );

function mep_render_settings_page() {
	$labels = array(
		'contact_email'      => array( 'E-mail que recebe o formulário de contato', '' ),
		'youtube_channel_id' => array( 'ID do canal do YouTube', 'Começa com "UC". Usado para mostrar os 3 últimos vídeos na Home.' ),
		'youtube_url'        => array( 'Link do canal do YouTube', '' ),
		'instagram_user'     => array( 'Usuário do Instagram (sem @)', 'Usado para mostrar os 3 últimos posts na Home.' ),
		'instagram_token'    => array( 'Token da API do Instagram (opcional)', 'Se preenchido, os posts vêm pela API oficial, que é a forma estável. O token é renovado sozinho toda semana.' ),
		'facebook_url'       => array( 'Link do Facebook', 'Se vazio, o ícone não aparece no rodapé.' ),
		'footer_text'        => array( 'Texto do rodapé', '' ),
	);
	$opts = wp_parse_args( get_option( 'mep_settings', array() ), mep_default_settings() );
	?>
	<div class="wrap">
		<h1>Configurações MEP</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'mep_settings_group' ); ?>
			<table class="form-table"><tbody>
			<?php foreach ( $labels as $key => $info ) : ?>
				<tr>
					<th><label for="mep_<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $info[0] ); ?></label></th>
					<td>
						<?php if ( 'footer_text' === $key ) : ?>
							<textarea class="large-text" rows="3" id="mep_<?php echo esc_attr( $key ); ?>" name="mep_settings[<?php echo esc_attr( $key ); ?>]"><?php echo esc_textarea( $opts[ $key ] ); ?></textarea>
						<?php else : ?>
							<input class="regular-text" type="text" id="mep_<?php echo esc_attr( $key ); ?>" name="mep_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $opts[ $key ] ); ?>" />
						<?php endif; ?>
						<?php if ( $info[1] ) : ?><p class="description"><?php echo esc_html( $info[1] ); ?></p><?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
			<h2>Instagram na Home</h2>
			<?php
			$status = get_option( 'mep_instagram_status' );
			if ( $status ) {
				printf(
					'<div class="notice notice-%s inline"><p><strong>Última atualização automática (%s):</strong> %s</p></div>',
					'ok' === $status['type'] ? 'success' : 'warning',
					esc_html( wp_date( 'd/m/Y H:i', $status['time'] ) ),
					esc_html( $status['message'] )
				);
			}
			?>
			<p>Os 3 posts são buscados sozinhos de hora em hora. Se a busca não funcionar na hospedagem, a Home mostra os posts escolhidos abaixo (link do post, imagem e legenda).</p>
			<table class="form-table"><tbody>
			<?php for ( $i = 1; $i <= 3; $i++ ) : ?>
				<?php $img = isset( $opts[ "ig_manual_{$i}_img" ] ) ? (int) $opts[ "ig_manual_{$i}_img" ] : 0; ?>
				<tr>
					<th>Post <?php echo (int) $i; ?></th>
					<td>
						<input class="large-text" type="url" placeholder="https://www.instagram.com/p/..." name="mep_settings[ig_manual_<?php echo (int) $i; ?>_link]" value="<?php echo esc_attr( isset( $opts[ "ig_manual_{$i}_link" ] ) ? $opts[ "ig_manual_{$i}_link" ] : '' ); ?>" />
						<p style="margin:8px 0">
							<input type="hidden" id="mep_ig_img_<?php echo (int) $i; ?>" name="mep_settings[ig_manual_<?php echo (int) $i; ?>_img]" value="<?php echo (int) $img; ?>" />
							<span id="mep_ig_prev_<?php echo (int) $i; ?>"><?php echo $img ? wp_get_attachment_image( $img, array( 80, 80 ), false, array( 'style' => 'width:80px;height:80px;object-fit:cover;border-radius:8px;vertical-align:middle' ) ) : ''; ?></span>
							<button type="button" class="button mep-ig-pick" data-n="<?php echo (int) $i; ?>">Escolher imagem</button>
						</p>
						<textarea class="large-text" rows="2" placeholder="Legenda (opcional)" name="mep_settings[ig_manual_<?php echo (int) $i; ?>_caption]"><?php echo esc_textarea( isset( $opts[ "ig_manual_{$i}_caption" ] ) ? $opts[ "ig_manual_{$i}_caption" ] : '' ); ?></textarea>
					</td>
				</tr>
			<?php endfor; ?>
			</tbody></table>
			<?php submit_button( 'Salvar' ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="mep_refresh_social_now" />
			<?php wp_nonce_field( 'mep_refresh_social_now' ); ?>
			<?php submit_button( 'Buscar vídeos e posts agora', 'secondary', 'submit', false ); ?>
		</form>
		<script>
		jQuery(function ($) {
			$('.mep-ig-pick').on('click', function () {
				var n = $(this).data('n');
				var frame = wp.media({ title: 'Imagem do post', button: { text: 'Usar esta imagem' }, library: { type: 'image' }, multiple: false });
				frame.on('select', function () {
					var a = frame.state().get('selection').first().toJSON();
					$('#mep_ig_img_' + n).val(a.id);
					var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
					$('#mep_ig_prev_' + n).html('<img src="' + url + '" style="width:80px;height:80px;object-fit:cover;border-radius:8px;vertical-align:middle" />');
				});
				frame.open();
			});
		});
		</script>
		<p>O logo do site é trocado em <a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Aparência &rsaquo; Personalizar &rsaquo; Identidade do site</a>.</p>
	</div>
	<?php
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( false !== strpos( $hook, 'mep-configuracoes' ) ) {
		wp_enqueue_media();
	}
} );

add_action( 'admin_post_mep_refresh_social_now', function () {
	if ( ! current_user_can( 'manage_options' ) || ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mep_refresh_social_now' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mep-configuracoes' ) );
		exit;
	}
	mep_refresh_social();
	wp_safe_redirect( admin_url( 'admin.php?page=mep-configuracoes' ) );
	exit;
} );
