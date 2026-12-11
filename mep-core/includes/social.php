<?php
/**
 * Últimos vídeos do YouTube e posts do Instagram para a Home.
 * Os dados são atualizados de hora em hora (WP-Cron) e guardados, para a página abrir rápido.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'mep_refresh_social' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'mep_refresh_social' );
	}
} );
add_action( 'mep_refresh_social', 'mep_refresh_social' );

function mep_refresh_social() {
	$videos = mep_fetch_youtube_videos();
	if ( $videos ) {
		update_option( 'mep_youtube_videos', $videos, false );
	}
	$posts = mep_fetch_instagram_posts();
	if ( $posts ) {
		update_option( 'mep_instagram_posts', $posts, false );
	}
	update_option( 'mep_social_checked', time(), false );
}

/**
 * Usado pelo tema. Na primeira visita (ainda sem dados), busca na hora.
 */
function mep_get_youtube_videos() {
	mep_maybe_refresh_social_now();
	$videos = get_option( 'mep_youtube_videos', array() );
	return is_array( $videos ) ? array_slice( $videos, 0, 3 ) : array();
}

function mep_get_instagram_posts() {
	mep_maybe_refresh_social_now();
	$posts = get_option( 'mep_instagram_posts', array() );
	return is_array( $posts ) ? array_slice( $posts, 0, 3 ) : array();
}

function mep_maybe_refresh_social_now() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done    = true;
	$checked = (int) get_option( 'mep_social_checked', 0 );
	if ( ! $checked || ( time() - $checked ) > 3 * HOUR_IN_SECONDS ) {
		update_option( 'mep_social_checked', time(), false ); // Evita várias buscas ao mesmo tempo.
		mep_refresh_social();
	}
}

/* ---------------------------------------------------------------- YouTube */

function mep_fetch_youtube_videos() {
	$channel = mep_option( 'youtube_channel_id' );
	if ( ! $channel || ! function_exists( 'simplexml_load_string' ) ) {
		return array();
	}
	$res = wp_remote_get( 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $channel ), array( 'timeout' => 8 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	$prev = libxml_use_internal_errors( true );
	$xml  = simplexml_load_string( wp_remote_retrieve_body( $res ) );
	libxml_use_internal_errors( $prev );
	if ( ! $xml ) {
		return array();
	}
	$videos = array();
	foreach ( $xml->entry as $entry ) {
		$yt    = $entry->children( 'http://www.youtube.com/xml/schemas/2015' );
		$media = $entry->children( 'http://search.yahoo.com/mrss/' );
		$id    = (string) $yt->videoId;
		$desc  = '';
		if ( isset( $media->group ) ) {
			$desc = (string) $media->group->children( 'http://search.yahoo.com/mrss/' )->description;
		}
		$link = '';
		foreach ( $entry->link as $l ) {
			$link = (string) $l['href'];
		}
		$videos[] = array(
			'id'          => $id,
			'title'       => (string) $entry->title,
			'link'        => $link ? $link : 'https://www.youtube.com/watch?v=' . $id,
			'description' => wp_trim_words( $desc, 30, '…' ),
			'thumbnail'   => 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/hqdefault.jpg',
		);
		if ( count( $videos ) >= 3 ) {
			break;
		}
	}
	return $videos;
}

/* -------------------------------------------------------------- Instagram */

function mep_fetch_instagram_posts() {
	$token = mep_option( 'instagram_token' );
	return $token ? mep_fetch_instagram_api( $token ) : mep_fetch_instagram_embed( mep_option( 'instagram_user' ) );
}

/**
 * API oficial (token de longa duração do Instagram).
 */
function mep_fetch_instagram_api( $token ) {
	$url = add_query_arg( array(
		'fields'       => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp',
		'limit'        => 3,
		'access_token' => $token,
	), 'https://graph.instagram.com/me/media' );
	$res = wp_remote_get( $url, array( 'timeout' => 8 ) );
	if ( is_wp_error( $res ) ) {
		return array();
	}
	$body  = json_decode( wp_remote_retrieve_body( $res ), true );
	$posts = array();
	foreach ( isset( $body['data'] ) ? $body['data'] : array() as $item ) {
		$img = 'VIDEO' === $item['media_type'] && ! empty( $item['thumbnail_url'] ) ? $item['thumbnail_url'] : ( isset( $item['media_url'] ) ? $item['media_url'] : '' );
		$posts[] = array(
			'id'      => $item['id'],
			'link'    => $item['permalink'],
			'image'   => mep_cache_instagram_image( $img, $item['id'] ),
			'caption' => isset( $item['caption'] ) ? $item['caption'] : '',
		);
	}
	return $posts;
}

/**
 * Sem token: lê a página pública de incorporação do perfil (mesma técnica do site antigo).
 */
function mep_fetch_instagram_embed( $user ) {
	if ( ! $user ) {
		return array();
	}
	$res = wp_remote_get( 'https://www.instagram.com/' . rawurlencode( $user ) . '/embed', array(
		'timeout' => 10,
		'headers' => array(
			'User-Agent'      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
			'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
			'Accept-Language' => 'pt-BR,pt;q=0.9,en;q=0.8',
		),
	) );
	if ( is_wp_error( $res ) ) {
		return array();
	}
	$body = wp_remote_retrieve_body( $res );
	if ( false === strpos( $body, 'shortcode_media' ) ) {
		return array();
	}
	if ( ! preg_match_all( '/\{\\\\"shortcode_media\\\\":\{\\\\"__typename\\\\":\\\\"([^\\\\"]+)\\\\",\\\\"id\\\\":\\\\"(\d+)\\\\",\\\\"shortcode\\\\":\\\\"([A-Za-z0-9_-]+)\\\\"/', $body, $matches, PREG_SET_ORDER ) ) {
		return array();
	}
	$posts = array();
	foreach ( array_slice( $matches, 0, 3 ) as $m ) {
		$shortcode = $m[3];
		$pos       = strpos( $body, '\\"shortcode\\":\\"' . $shortcode . '\\"' );
		$chunk     = false !== $pos ? substr( $body, $pos, 25000 ) : '';

		$display = '';
		$d       = strpos( $chunk, 'display_url' );
		if ( false !== $d ) {
			$start = strpos( $chunk, 'http', $d );
			$end   = false !== $start ? strpos( $chunk, '\\"', $start ) : false;
			if ( false !== $start && false !== $end ) {
				$display = substr( $chunk, $start, $end - $start );
				$display = str_replace( array( '\\\\/', '\\/' ), '/', $display );
				$display = preg_replace_callback( '/\\\\\\\\u([0-9a-fA-F]{4})|\\\\u([0-9a-fA-F]{4})/', function ( $x ) {
					return mb_convert_encoding( pack( 'H*', $x[1] ? $x[1] : $x[2] ), 'UTF-8', 'UTF-16BE' );
				}, $display );
			}
		}

		$caption = '';
		if ( preg_match( '/\\\\"edge_media_to_caption\\\\":\{\\\\"edges\\\\":\[\{\\\\"node\\\\":\{\\\\"text\\\\":\\\\"([^"]+?)\\\\"\}\}\]/', $chunk, $cm ) ) {
			$decoded = json_decode( '"' . str_replace( '\\\\', '\\', $cm[1] ) . '"' );
			$caption = is_string( $decoded ) ? $decoded : str_replace( '\\n', "\n", $cm[1] );
		}
		if ( '' === trim( $caption ) ) {
			$caption = 'Publicação no perfil oficial do Instagram @' . $user;
		}

		$posts[] = array(
			'id'      => $shortcode,
			'link'    => 'https://www.instagram.com/p/' . $shortcode . '/',
			'image'   => $display ? mep_cache_instagram_image( $display, $shortcode ) : '',
			'caption' => trim( $caption ),
		);
	}
	return count( $posts ) >= 1 ? $posts : array();
}

/**
 * As imagens do Instagram expiram: guarda uma cópia local em /wp-content/uploads/mep-instagram/.
 */
function mep_cache_instagram_image( $url, $id ) {
	if ( ! $url ) {
		return '';
	}
	$dir  = wp_upload_dir();
	$base = trailingslashit( $dir['basedir'] ) . 'mep-instagram';
	$name = sanitize_file_name( $id ) . '.jpg';
	if ( file_exists( $base . '/' . $name ) ) {
		return trailingslashit( $dir['baseurl'] ) . 'mep-instagram/' . $name;
	}
	$res = wp_remote_get( $url, array( 'timeout' => 10 ) );
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return $url;
	}
	wp_mkdir_p( $base );
	file_put_contents( $base . '/' . $name, wp_remote_retrieve_body( $res ) ); // phpcs:ignore
	return trailingslashit( $dir['baseurl'] ) . 'mep-instagram/' . $name;
}
