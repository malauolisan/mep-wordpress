<?php
/**
 * Campos de cada tipo de conteúdo (os mesmos do painel antigo).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Definição dos campos por tipo de conteúdo.
 * type: text | url | email | date | time | color | file
 */
function mep_fields() {
	return array(
		'post'            => array(
			'subtitulo' => array( 'label' => 'Subtítulo', 'type' => 'text' ),
			'autor'     => array( 'label' => 'Autor (se vazio, usa o usuário)', 'type' => 'text' ),
		),
		'mep_evento'      => array(
			'subtitulo'  => array( 'label' => 'Subtítulo', 'type' => 'text' ),
			'data'       => array( 'label' => 'Data do evento', 'type' => 'date' ),
			'horario'    => array( 'label' => 'Horário (ex.: 19:30)', 'type' => 'text' ),
			'local'      => array( 'label' => 'Local', 'type' => 'text' ),
			'autor'      => array( 'label' => 'Organização / responsável', 'type' => 'text' ),
		),
		'mep_instituicao' => array(
			'email'     => array( 'label' => 'E-mail de contato', 'type' => 'email' ),
			'website'   => array( 'label' => 'Site oficial', 'type' => 'text' ),
			'instagram' => array( 'label' => 'Instagram (@usuario ou link)', 'type' => 'text' ),
			'facebook'  => array( 'label' => 'Facebook (link)', 'type' => 'text' ),
			'twitter'   => array( 'label' => 'X / Twitter (@usuario ou link)', 'type' => 'text' ),
			'youtube'   => array( 'label' => 'YouTube (link)', 'type' => 'text' ),
		),
		'mep_artigo'      => array(
			'subtitulo' => array( 'label' => 'Subtítulo', 'type' => 'text' ),
			'autor'     => array( 'label' => 'Autor (se vazio, usa o usuário)', 'type' => 'text' ),
		),
		'mep_download'    => array(
			'arquivo' => array( 'label' => 'Arquivo', 'type' => 'file' ),
		),
		'mep_slide'       => array(
			'subtitulo' => array( 'label' => 'Subtítulo', 'type' => 'text' ),
			'link'      => array( 'label' => 'Link do botão "Saiba Mais" (opcional, ex.: /sobre ou https://...)', 'type' => 'text' ),
		),
		'mep_modulo'      => array(
			'link' => array( 'label' => 'Link de destino (ex.: /instituicoes ou https://...)', 'type' => 'text' ),
			'cor'  => array( 'label' => 'Cor do detalhe', 'type' => 'color' ),
		),
	);
}

add_action( 'add_meta_boxes', function () {
	foreach ( mep_fields() as $post_type => $fields ) {
		add_meta_box( 'mep_campos', 'Informações', 'mep_render_meta_box', $post_type, 'normal', 'high' );
	}
} );

function mep_render_meta_box( $post ) {
	$fields = mep_fields();
	$fields = isset( $fields[ $post->post_type ] ) ? $fields[ $post->post_type ] : array();
	wp_nonce_field( 'mep_save_fields', 'mep_fields_nonce' );

	echo '<table class="form-table mep-fields"><tbody>';
	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, '_mep_' . $key, true );
		$id    = 'mep_' . $key;
		echo '<tr><th><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label></th><td>';
		switch ( $field['type'] ) {
			case 'date':
				printf( '<input type="date" id="%1$s" name="%1$s" value="%2$s" />', esc_attr( $id ), esc_attr( $value ) );
				$text = get_post_meta( $post->ID, '_mep_data_texto', true );
				if ( ! $value && $text ) {
					echo '<p class="description">Data no site antigo: <strong>' . esc_html( $text ) . '</strong>. Escolha a data para o evento aparecer na ordem certa.</p>';
				}
				break;
			case 'color':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $id ) . '">';
				$colors = mep_module_colors();
				if ( $value && ! isset( $colors[ $value ] ) ) {
					$colors[ $value ] = 'Cor atual (' . $value . ')';
				}
				foreach ( $colors as $hex => $label ) {
					printf( '<option value="%1$s" %3$s>%2$s</option>', esc_attr( $hex ), esc_html( $label ), selected( $value ? $value : '#059669', $hex, false ) );
				}
				echo '</select>';
				break;
			case 'file':
				$name = get_post_meta( $post->ID, '_mep_arquivo_nome', true );
				printf(
					'<input type="url" class="large-text" id="%1$s" name="%1$s" value="%2$s" placeholder="Envie um arquivo ou cole o link" />
					<p><button type="button" class="button mep-upload-file" data-target="%1$s">Enviar / escolher arquivo</button></p>
					<input type="hidden" id="mep_arquivo_id" name="mep_arquivo_id" value="%3$s" />',
					esc_attr( $id ),
					esc_attr( $value ),
					esc_attr( get_post_meta( $post->ID, '_mep_arquivo_id', true ) )
				);
				if ( $name ) {
					echo '<p class="description">Arquivo: ' . esc_html( $name ) . ' ' . esc_html( mep_format_file_size( get_post_meta( $post->ID, '_mep_arquivo_tamanho', true ) ) ) . '</p>';
				}
				echo '<p class="description">A descrição do arquivo vai no campo "Resumo", abaixo.</p>';
				break;
			default:
				printf(
					'<input type="%3$s" class="regular-text" id="%1$s" name="%1$s" value="%2$s" />',
					esc_attr( $id ),
					esc_attr( $value ),
					esc_attr( 'email' === $field['type'] ? 'email' : 'text' )
				);
		}
		echo '</td></tr>';
	}
	echo '</tbody></table>';

	$hints = array(
		'post'            => 'O resumo da notícia vai no campo "Resumo" (painel lateral). A imagem vai em "Imagem destacada".',
		'mep_evento'      => 'A descrição do evento vai no editor acima. A imagem vai em "Imagem".',
		'mep_instituicao' => 'O nome vai no título e a história/missão no editor acima. O logo ou foto vai em "Imagem".',
		'mep_slide'       => 'A imagem de fundo vai em "Imagem". A ordem dos slides é definida em "Ordem" (Atributos).',
		'mep_modulo'      => 'A descrição curta vai em "Resumo". A imagem vai em "Imagem". A ordem é definida em "Ordem" (Atributos).',
	);
	if ( isset( $hints[ $post->post_type ] ) ) {
		echo '<p class="description">' . esc_html( $hints[ $post->post_type ] ) . '</p>';
	}
}

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! isset( $_POST['mep_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mep_fields_nonce'] ) ), 'mep_save_fields' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$fields = mep_fields();
	if ( ! isset( $fields[ $post->post_type ] ) ) {
		return;
	}
	foreach ( $fields[ $post->post_type ] as $key => $field ) {
		$name = 'mep_' . $key;
		if ( ! isset( $_POST[ $name ] ) ) {
			continue;
		}
		$raw = wp_unslash( $_POST[ $name ] ); // phpcs:ignore
		switch ( $field['type'] ) {
			case 'email':
				$value = sanitize_email( $raw );
				break;
			case 'file':
				$value = esc_url_raw( $raw );
				break;
			case 'date':
				$value = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
				break;
			case 'color':
				$value = sanitize_hex_color( $raw );
				break;
			default:
				$value = sanitize_text_field( $raw );
		}
		update_post_meta( $post_id, '_' . $name, $value );
	}

	if ( 'mep_download' === $post->post_type ) {
		$attachment_id = isset( $_POST['mep_arquivo_id'] ) ? absint( $_POST['mep_arquivo_id'] ) : 0;
		$url           = get_post_meta( $post_id, '_mep_arquivo', true );
		if ( $attachment_id && wp_get_attachment_url( $attachment_id ) === $url ) {
			update_post_meta( $post_id, '_mep_arquivo_id', $attachment_id );
			$path = get_attached_file( $attachment_id );
			update_post_meta( $post_id, '_mep_arquivo_nome', wp_basename( $path ) );
			update_post_meta( $post_id, '_mep_arquivo_tamanho', $path && file_exists( $path ) ? filesize( $path ) : 0 );
		} elseif ( $url ) {
			$attachment_id = attachment_url_to_postid( $url );
			update_post_meta( $post_id, '_mep_arquivo_id', $attachment_id );
			if ( $attachment_id ) {
				$path = get_attached_file( $attachment_id );
				update_post_meta( $post_id, '_mep_arquivo_tamanho', $path && file_exists( $path ) ? filesize( $path ) : 0 );
			}
			update_post_meta( $post_id, '_mep_arquivo_nome', wp_basename( wp_parse_url( $url, PHP_URL_PATH ) ) );
		}
	}
}, 10, 2 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	if ( 'mep_download' !== get_post_type() ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script( 'mep-admin', MEP_CORE_URL . 'assets/admin.js', array( 'jquery' ), MEP_CORE_VERSION, true );
} );

/**
 * Colunas úteis nas listas do painel.
 */
add_filter( 'manage_mep_evento_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( 'title' === $k ) {
			$new['mep_data']  = 'Data do evento';
			$new['mep_local'] = 'Local';
		}
	}
	return $new;
} );
add_action( 'manage_mep_evento_posts_custom_column', function ( $col, $post_id ) {
	if ( 'mep_data' === $col ) {
		$p = mep_event_date_parts( $post_id );
		echo esc_html( trim( $p['label'] . ' ' . $p['year'] ) );
	} elseif ( 'mep_local' === $col ) {
		echo esc_html( mep_meta( 'local', $post_id ) );
	}
}, 10, 2 );
add_filter( 'manage_edit-mep_evento_sortable_columns', function ( $cols ) {
	$cols['mep_data'] = 'mep_data';
	return $cols;
} );
add_action( 'pre_get_posts', function ( $query ) {
	if ( is_admin() && $query->is_main_query() && 'mep_data' === $query->get( 'orderby' ) ) {
		$query->set( 'meta_key', '_mep_data' );
		$query->set( 'orderby', 'meta_value' );
	}
} );

foreach ( array( 'mep_slide', 'mep_modulo', 'mep_instituicao' ) as $mep_pt ) {
	add_filter( "manage_{$mep_pt}_posts_columns", function ( $cols ) {
		return array_slice( $cols, 0, 1, true ) + array( 'mep_thumb' => 'Imagem' ) + array_slice( $cols, 1, null, true );
	} );
	add_action( "manage_{$mep_pt}_posts_custom_column", function ( $col, $post_id ) {
		if ( 'mep_thumb' === $col ) {
			echo get_the_post_thumbnail( $post_id, array( 80, 60 ), array( 'style' => 'width:80px;height:60px;object-fit:cover;border-radius:6px' ) );
		}
	}, 10, 2 );
}
