<?php
/**
 * Funções auxiliares usadas pelo plugin e pelo tema.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lê um campo personalizado de um conteúdo.
 */
function mep_meta( $key, $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return (string) get_post_meta( $post_id, '_mep_' . $key, true );
}

/**
 * Lê uma configuração do MEP (página Configurações MEP).
 */
function mep_option( $key, $default = '' ) {
	$opts = get_option( 'mep_settings', array() );
	if ( isset( $opts[ $key ] ) && '' !== $opts[ $key ] ) {
		return $opts[ $key ];
	}
	$defaults = mep_default_settings();
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : $default;
}

function mep_default_settings() {
	return array(
		'contact_email'      => 'mepbrasilnet@gmail.com',
		'youtube_channel_id' => 'UChchw2cv66MeQZhzG7XKWaA',
		'youtube_url'        => 'https://www.youtube.com/@mepbrasilnet',
		'instagram_user'     => 'mepbrasilnet',
		'instagram_token'    => '',
		'facebook_url'       => '',
		'footer_text'        => 'Movimento Espírita Progressista: Agregando instituições para um mundo mais fraterno e consciente.',
	);
}

/**
 * Converte Markdown (formato do site antigo) em HTML.
 */
function mep_markdown_to_html( $markdown ) {
	if ( ! class_exists( 'Parsedown' ) ) {
		require_once MEP_CORE_DIR . 'lib/Parsedown.php';
	}
	$parser = new Parsedown();
	$parser->setBreaksEnabled( true );
	return @$parser->text( (string) $markdown ); // phpcs:ignore -- Parsedown 1.7 emite avisos de depreciação no PHP 8.
}

/**
 * Abreviações de mês em português, maiúsculas, como no site antigo ("20 MAI").
 */
function mep_month_abbr( $month_number ) {
	$months = array( 1 => 'JAN', 'FEV', 'MAR', 'ABR', 'MAI', 'JUN', 'JUL', 'AGO', 'SET', 'OUT', 'NOV', 'DEZ' );
	$month_number = (int) $month_number;
	return isset( $months[ $month_number ] ) ? $months[ $month_number ] : '';
}

/**
 * Data do evento separada em dia e mês. Usa a data (AAAA-MM-DD) ou, se não houver, o texto livre.
 */
function mep_event_date_parts( $post_id = null ) {
	$date = mep_meta( 'data', $post_id );
	if ( $date && preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m ) ) {
		return array(
			'day'   => $m[3],
			'month' => mep_month_abbr( $m[2] ),
			'year'  => $m[1],
			'label' => $m[3] . ' ' . mep_month_abbr( $m[2] ),
		);
	}
	$text  = mep_meta( 'data_texto', $post_id );
	$parts = preg_split( '/\s+/', trim( $text ) );
	return array(
		'day'   => isset( $parts[0] ) ? $parts[0] : '',
		'month' => isset( $parts[1] ) ? strtoupper( $parts[1] ) : '',
		'year'  => '',
		'label' => $text,
	);
}

/**
 * Converte "20 MAI" ou "20/05" ou "2026-05-20" em AAAA-MM-DD. O ano vem de $reference_ts.
 */
function mep_parse_event_date( $text, $reference_ts = null ) {
	$text = trim( (string) $text );
	if ( '' === $text ) {
		return '';
	}
	if ( preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $text, $m ) ) {
		return "{$m[1]}-{$m[2]}-{$m[3]}";
	}
	$reference_ts = $reference_ts ? $reference_ts : time();
	$ref_year     = (int) gmdate( 'Y', $reference_ts );
	$ref_month    = (int) gmdate( 'n', $reference_ts );
	$day          = 0;
	$month        = 0;
	$year         = 0;

	if ( preg_match( '/^(\d{1,2})\/(\d{1,2})(?:\/(\d{2,4}))?/', $text, $m ) ) {
		$day   = (int) $m[1];
		$month = (int) $m[2];
		$year  = isset( $m[3] ) ? (int) $m[3] : 0;
	} elseif ( preg_match( '/^(\d{1,2})\s*(?:de\s+)?([A-Za-zçÇ]{3,})\.?(?:\s+(?:de\s+)?(\d{4}))?/u', $text, $m ) ) {
		$day   = (int) $m[1];
		$key   = strtoupper( remove_accents( substr( $m[2], 0, 3 ) ) );
		$names = array( 'JAN' => 1, 'FEV' => 2, 'MAR' => 3, 'ABR' => 4, 'MAI' => 5, 'JUN' => 6, 'JUL' => 7, 'AGO' => 8, 'SET' => 9, 'OUT' => 10, 'NOV' => 11, 'DEZ' => 12, 'FEB' => 2, 'APR' => 4, 'MAY' => 5, 'AUG' => 8, 'SEP' => 9, 'OCT' => 10, 'DEC' => 12 );
		$month = isset( $names[ $key ] ) ? $names[ $key ] : 0;
		$year  = isset( $m[3] ) ? (int) $m[3] : 0;
	}
	if ( ! $day || ! $month || $day > 31 || $month > 12 ) {
		return '';
	}
	if ( $year && $year < 100 ) {
		$year += 2000;
	}
	if ( ! $year ) {
		// Evento cadastrado em novembro para "10 FEV" é do ano seguinte.
		$year = ( $month < $ref_month - 2 ) ? $ref_year + 1 : $ref_year;
	}
	return sprintf( '%04d-%02d-%02d', $year, $month, $day );
}

/**
 * Cores dos Módulos da Home. O site antigo guardava classes do Tailwind.
 */
function mep_module_colors() {
	return array(
		'#059669' => 'Verde (esmeralda)',
		'#2563eb' => 'Azul',
		'#d97706' => 'Âmbar',
		'#e11d48' => 'Rosa',
		'#9333ea' => 'Roxo',
		'#4f46e5' => 'Índigo',
		'#0d9488' => 'Verde-azulado',
		'#dc2626' => 'Vermelho',
		'#ea580c' => 'Laranja',
		'#4b5563' => 'Cinza',
	);
}

function mep_tailwind_color_to_hex( $class ) {
	$class = trim( (string) $class );
	if ( preg_match( '/#([0-9a-fA-F]{6}|[0-9a-fA-F]{3})/', $class, $m ) ) {
		return '#' . strtolower( $m[1] );
	}
	$map = array(
		'emerald' => '#059669', 'green' => '#16a34a', 'blue' => '#2563eb', 'sky' => '#0284c7', 'amber' => '#d97706',
		'yellow' => '#ca8a04', 'rose' => '#e11d48', 'pink' => '#db2777', 'purple' => '#9333ea', 'violet' => '#7c3aed',
		'indigo' => '#4f46e5', 'teal' => '#0d9488', 'cyan' => '#0891b2', 'red' => '#dc2626', 'orange' => '#ea580c',
		'gray' => '#4b5563', 'slate' => '#475569', 'lime' => '#65a30d', 'fuchsia' => '#c026d3',
	);
	if ( preg_match( '/bg-([a-z]+)-/', $class, $m ) && isset( $map[ $m[1] ] ) ) {
		return $map[ $m[1] ];
	}
	return '#059669';
}

/**
 * Corrige endereços digitados sem http (ex.: "www.site.org").
 */
function mep_external_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return '';
	}
	if ( preg_match( '#^(https?:)?//#i', $url ) || 0 === strpos( $url, '/' ) || 0 === strpos( $url, 'mailto:' ) ) {
		return $url;
	}
	return 'https://' . $url;
}

function mep_social_url( $network, $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( preg_match( '#^https?://#i', $value ) ) {
		return $value;
	}
	$handle = ltrim( $value, '@' );
	switch ( $network ) {
		case 'instagram':
			return 'https://instagram.com/' . $handle;
		case 'twitter':
			return 'https://twitter.com/' . $handle;
		default:
			return mep_external_url( $value );
	}
}

/**
 * Formata tamanho de arquivo como no site antigo.
 */
function mep_format_file_size( $bytes ) {
	$bytes = (int) $bytes;
	if ( $bytes <= 0 ) {
		return '';
	}
	$units = array( 'B', 'KB', 'MB', 'GB' );
	$i     = (int) floor( log( $bytes, 1024 ) );
	$i     = min( $i, count( $units ) - 1 );
	return number_format_i18n( $bytes / pow( 1024, $i ), $i ? 1 : 0 ) . ' ' . $units[ $i ];
}

/**
 * Nome do autor exibido: campo "Autor" ou o nome do usuário.
 */
function mep_author_name( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$name    = mep_meta( 'autor', $post_id );
	if ( '' !== $name ) {
		return $name;
	}
	$post = get_post( $post_id );
	return $post ? get_the_author_meta( 'display_name', $post->post_author ) : '';
}
