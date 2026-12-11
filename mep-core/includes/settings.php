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
		'instagram_token'    => array( 'Token da API do Instagram (opcional)', 'Se preenchido, os posts vêm pela API oficial, que é mais estável.' ),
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
			<?php submit_button( 'Salvar' ); ?>
		</form>
		<p>O logo do site é trocado em <a href="<?php echo esc_url( admin_url( 'customize.php' ) ); ?>">Aparência &rsaquo; Personalizar &rsaquo; Identidade do site</a>.</p>
	</div>
	<?php
}
