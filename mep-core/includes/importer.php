<?php
/**
 * Importação do site antigo (Firebase/Firestore) para o WordPress.
 *
 * Duas formas:
 *  1. Login com o e-mail e a senha de admin do painel antigo: o WordPress lê o Firestore direto.
 *  2. Envio de um arquivo JSON exportado do Firebase.
 *
 * O trabalho é feito em lotes pequenos (a página se recarrega sozinha) para não estourar o tempo
 * limite de hospedagens compartilhadas. Rodar de novo não duplica: cada item guarda o ID antigo.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MEP_IMPORT_BATCH', 4 );

function mep_import_collections() {
	return array(
		'news'            => 'Notícias',
		'events'          => 'Eventos',
		'institutions'    => 'Instituições',
		'articles'        => 'Artigos',
		'downloads'       => 'Downloads',
		'slides'          => 'Slides',
		'featuredModules' => 'Módulos da Home',
		'users'           => 'Usuários',
	);
}

function mep_import_defaults() {
	return array(
		'api_key'     => 'AIzaSyB4IbEvGk2NBXn0ZeQUV864v6dTO-JK9lw',
		'project_id'  => 'gen-lang-client-0334135256',
		'database_id' => 'ai-studio-74ddc354-42b8-4030-aa3e-6c7004ef9699',
		'source_url'  => 'https://mep.org.br',
	);
}

function mep_import_file_path() {
	$dir = wp_upload_dir();
	return trailingslashit( $dir['basedir'] ) . 'mep-import/dados.json';
}

function mep_import_state() {
	return get_option( 'mep_import_state', array() );
}

/* -------------------------------------------------------------------------
 * Página do importador
 * ---------------------------------------------------------------------- */

function mep_render_importer_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$state    = mep_import_state();
	$defaults = mep_import_defaults();
	$running  = ! empty( $state['running'] );
	?>
	<div class="wrap">
		<h1>Importar do site antigo</h1>

		<?php if ( ! empty( $_GET['mep_error'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-error"><p><?php echo esc_html( sanitize_text_field( wp_unslash( $_GET['mep_error'] ) ) ); // phpcs:ignore ?></p></div>
		<?php endif; ?>

		<?php if ( $running ) : ?>
			<?php mep_render_import_progress( $state ); ?>
		<?php else : ?>
			<?php if ( ! empty( $state['finished'] ) ) : ?>
				<div class="notice notice-success"><p><strong>Importação concluída.</strong></p><?php mep_render_import_summary( $state ); ?></div>
			<?php endif; ?>

			<p>Traz Notícias, Eventos, Instituições, Artigos, Downloads, Slides, Módulos da Home e Usuários do site antigo, com imagens e arquivos. Pode ser executado mais de uma vez: itens já importados são atualizados, não duplicados.</p>

			<h2>Opção 1: entrar com o login do painel antigo</h2>
			<p>Use o e-mail e a senha de administrador do painel atual (mep.org.br/login). A senha é usada só nesta importação e não é guardada.</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mep_import_start" />
				<input type="hidden" name="mode" value="firebase" />
				<?php wp_nonce_field( 'mep_import_start' ); ?>
				<table class="form-table"><tbody>
					<tr><th><label for="mep_email">E-mail</label></th><td><input type="email" class="regular-text" id="mep_email" name="email" required /></td></tr>
					<tr><th><label for="mep_password">Senha</label></th><td><input type="password" class="regular-text" id="mep_password" name="password" required autocomplete="off" /></td></tr>
				</tbody></table>
				<details style="margin-bottom:1em"><summary>Configurações avançadas do Firebase</summary>
					<table class="form-table"><tbody>
						<tr><th>API key</th><td><input type="text" class="regular-text" name="api_key" value="<?php echo esc_attr( $defaults['api_key'] ); ?>" /></td></tr>
						<tr><th>Project ID</th><td><input type="text" class="regular-text" name="project_id" value="<?php echo esc_attr( $defaults['project_id'] ); ?>" /></td></tr>
						<tr><th>Database ID</th><td><input type="text" class="large-text" name="database_id" value="<?php echo esc_attr( $defaults['database_id'] ); ?>" /></td></tr>
					</tbody></table>
				</details>
				<?php mep_render_import_common_fields( $defaults ); ?>
				<?php submit_button( 'Importar do Firebase' ); ?>
			</form>

			<hr />
			<h2>Opção 2: enviar um arquivo JSON exportado</h2>
			<p>Formato: um objeto com as coleções (<code>news</code>, <code>events</code>, <code>institutions</code>, <code>articles</code>, <code>downloads</code>, <code>slides</code>, <code>featuredModules</code>, <code>users</code>), cada uma com a lista de documentos (cada documento com o campo <code>id</code>).</p>
			<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mep_import_start" />
				<input type="hidden" name="mode" value="json" />
				<?php wp_nonce_field( 'mep_import_start' ); ?>
				<p><input type="file" name="json" accept=".json,application/json" required /></p>
				<p class="description">Limite de envio desta hospedagem: <strong><?php echo esc_html( size_format( wp_max_upload_size() ) ); ?></strong>. Se o arquivo for maior, use a Opção 3.</p>
				<?php mep_render_import_common_fields( $defaults ); ?>
				<?php submit_button( 'Importar arquivo' ); ?>
			</form>

			<hr />
			<h2>Opção 3: arquivo grande, enviado pela hospedagem</h2>
			<p>Pelo Gerenciador de Arquivos do painel da hospedagem (ou FTP), coloque o arquivo com o nome <code>mep-export.json</code> na pasta <code>wp-content/uploads/</code> do site e clique no botão abaixo.</p>
			<?php $mep_server_file = mep_import_server_file(); ?>
			<p><?php echo $mep_server_file ? '✅ Arquivo encontrado (' . esc_html( size_format( filesize( $mep_server_file ) ) ) . ').' : '⏳ Arquivo ainda não encontrado na pasta.'; ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="mep_import_start" />
				<input type="hidden" name="mode" value="server" />
				<?php wp_nonce_field( 'mep_import_start' ); ?>
				<?php mep_render_import_common_fields( $defaults ); ?>
				<?php submit_button( 'Importar o arquivo da pasta', 'primary', 'submit', true, $mep_server_file ? array() : array( 'disabled' => 'disabled' ) ); ?>
			</form>
		<?php endif; ?>
	</div>
	<?php
}

function mep_render_import_common_fields( $defaults ) {
	?>
	<table class="form-table"><tbody>
		<tr>
			<th><label>Endereço do site antigo</label></th>
			<td><input type="url" class="regular-text" name="source_url" value="<?php echo esc_attr( $defaults['source_url'] ); ?>" />
			<p class="description">De onde as imagens e arquivos (/uploads/...) são baixados. Precisa ser o site antigo ainda no ar.</p></td>
		</tr>
		<tr>
			<th>Opções</th>
			<td>
				<label><input type="checkbox" name="import_users" value="1" checked /> Importar usuários (recebem uma senha nova e entram com "Esqueceu sua senha?")</label><br />
				<label><input type="checkbox" name="skip_media" value="1" /> Não baixar imagens e arquivos (mais rápido, só para teste)</label>
			</td>
		</tr>
	</tbody></table>
	<?php
}

function mep_render_import_progress( $state ) {
	$total = max( 1, (int) $state['total'] );
	$done  = (int) $state['done'];
	$pct   = min( 100, round( $done * 100 / $total ) );
	// Sem esc_html: o link vai para o JavaScript (wp_nonce_url devolveria "&amp;" e o passo nunca andaria).
	$next  = add_query_arg( array( 'action' => 'mep_import_step', '_wpnonce' => wp_create_nonce( 'mep_import_step' ) ), admin_url( 'admin-post.php' ) );
	?>
	<h2>Importando… <?php echo (int) $pct; ?>%</h2>
	<div style="background:#e5e7eb;border-radius:8px;height:18px;max-width:600px;overflow:hidden"><div style="background:#059669;height:18px;width:<?php echo (int) $pct; ?>%"></div></div>
	<p><?php echo (int) $done; ?> de <?php echo (int) $total; ?> itens. Não feche esta página: ela continua sozinha.</p>
	<?php mep_render_import_summary( $state ); ?>
	<p><a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=mep_import_cancel' ), 'mep_import_cancel' ) ); ?>">Cancelar</a></p>
	<script>setTimeout(function(){ window.location.href = <?php echo wp_json_encode( $next ); ?>; }, 400);</script>
	<?php
}

function mep_render_import_summary( $state ) {
	if ( empty( $state['counts'] ) ) {
		return;
	}
	$names = mep_import_collections();
	echo '<ul style="list-style:disc;margin-left:20px">';
	foreach ( $state['counts'] as $col => $c ) {
		$label = isset( $names[ $col ] ) ? $names[ $col ] : $col;
		printf( '<li>%s: %d de %d</li>', esc_html( $label ), (int) $c['done'], (int) $c['total'] );
	}
	echo '</ul>';
	if ( ! empty( $state['fetch_errors'] ) ) {
		echo '<div class="notice notice-warning inline"><p><strong>Partes que não vieram do site antigo:</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( $state['fetch_errors'] as $err ) {
			echo '<li>' . esc_html( $err ) . '</li>';
		}
		echo '</ul></div>';
	}
	if ( ! empty( $state['errors'] ) ) {
		echo '<p><strong>Avisos:</strong></p><ul style="list-style:disc;margin-left:20px">';
		foreach ( array_slice( $state['errors'], -30 ) as $err ) {
			echo '<li>' . esc_html( $err ) . '</li>';
		}
		echo '</ul>';
	}
}

/* -------------------------------------------------------------------------
 * Início, passos e cancelamento
 * ---------------------------------------------------------------------- */

function mep_import_fail( $message ) {
	wp_safe_redirect( add_query_arg( 'mep_error', rawurlencode( $message ), admin_url( 'admin.php?page=mep-importar' ) ) );
	exit;
}

add_action( 'admin_post_mep_import_start', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão.' );
	}
	if ( ! isset( $_POST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'mep_import_start' ) ) {
		mep_import_fail( 'A página de importação estava aberta há muito tempo (ou você entrou de novo no painel). Ela foi recarregada: tente outra vez.' );
	}
	@set_time_limit( 300 ); // phpcs:ignore

	$mode         = isset( $_POST['mode'] ) ? sanitize_key( $_POST['mode'] ) : '';
	$data         = array();
	$fetch_errors = array();

	if ( 'firebase' === $mode ) {
		$defaults = mep_import_defaults();
		$cfg      = array();
		foreach ( array( 'api_key', 'project_id', 'database_id' ) as $k ) {
			$cfg[ $k ] = ! empty( $_POST[ $k ] ) ? sanitize_text_field( wp_unslash( $_POST[ $k ] ) ) : $defaults[ $k ];
		}
		$email    = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$password = isset( $_POST['password'] ) ? (string) wp_unslash( $_POST['password'] ) : ''; // phpcs:ignore
		$token    = mep_firebase_login( $cfg['api_key'], $email, $password );
		if ( is_wp_error( $token ) ) {
			mep_import_fail( $token->get_error_message() );
		}
		foreach ( array_keys( mep_import_collections() ) as $col ) {
			if ( 'users' === $col && empty( $_POST['import_users'] ) ) {
				continue;
			}
			$docs = mep_firestore_list( $cfg, $token, $col );
			if ( is_wp_error( $docs ) ) {
				$fetch_errors[] = 'Não foi possível ler ' . mep_import_collections()[ $col ] . ' (' . $col . '): ' . $docs->get_error_message();
				continue;
			}
			if ( ! $docs ) {
				$fetch_errors[] = 'Nenhum item encontrado em ' . mep_import_collections()[ $col ] . ' (' . $col . ') no Firebase.';
			}
			$data[ $col ] = $docs;
		}
	} elseif ( 'json' === $mode || 'server' === $mode ) {
		if ( 'server' === $mode ) {
			$path = mep_import_server_file();
			if ( ! $path ) {
				mep_import_fail( 'Arquivo mep-export.json não encontrado em wp-content/uploads/. Envie o arquivo para essa pasta pelo Gerenciador de Arquivos da hospedagem.' );
			}
		} else {
			$upload_error = isset( $_FILES['json']['error'] ) ? (int) $_FILES['json']['error'] : UPLOAD_ERR_NO_FILE;
			if ( in_array( $upload_error, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ) {
				mep_import_fail( 'O arquivo é maior que o limite de envio desta hospedagem (' . size_format( wp_max_upload_size() ) . '). Use a Opção 3 abaixo.' );
			}
			if ( UPLOAD_ERR_OK !== $upload_error || empty( $_FILES['json']['tmp_name'] ) ) {
				mep_import_fail( 'Nenhum arquivo enviado.' );
			}
			$path = $_FILES['json']['tmp_name']; // phpcs:ignore
		}
		$raw  = file_get_contents( $path ); // phpcs:ignore
		$json = json_decode( $raw, true );
		if ( ! is_array( $json ) ) {
			mep_import_fail( 'O arquivo não é um JSON válido.' );
		}
		$data = mep_normalize_export( $json );
		if ( empty( $_POST['import_users'] ) ) {
			unset( $data['users'] );
		}
		foreach ( mep_import_collections() as $col => $label ) {
			if ( 'users' !== $col && empty( $data[ $col ] ) ) {
				$fetch_errors[] = 'Nenhum item de ' . $label . ' (' . $col . ') no arquivo.';
			}
		}
	} else {
		mep_import_fail( 'Modo de importação inválido.' );
	}

	// Ordena cada coleção pela data de criação (mais antigos primeiro), para manter a ordem do site.
	$queue  = array();
	$counts = array();
	foreach ( mep_import_collections() as $col => $label ) {
		if ( empty( $data[ $col ] ) ) {
			continue;
		}
		$docs = array_values( $data[ $col ] );
		usort( $docs, function ( $a, $b ) {
			$ta = isset( $a['createdAt'] ) && is_string( $a['createdAt'] ) ? $a['createdAt'] : '';
			$tb = isset( $b['createdAt'] ) && is_string( $b['createdAt'] ) ? $b['createdAt'] : '';
			return strcmp( $ta, $tb );
		} );
		$counts[ $col ] = array( 'total' => count( $docs ), 'done' => 0 );
		foreach ( $docs as $i => $doc ) {
			$queue[] = array( 'col' => $col, 'index' => $i, 'doc' => $doc );
		}
	}
	if ( ! $queue ) {
		mep_import_fail( 'Nenhum conteúdo encontrado para importar. ' . implode( ' ', $fetch_errors ) );
	}

	$file = mep_import_file_path();
	wp_mkdir_p( dirname( $file ) );
	file_put_contents( dirname( $file ) . '/index.php', '<?php // Silêncio.' ); // phpcs:ignore
	file_put_contents( dirname( $file ) . '/.htaccess', "Require all denied\nDeny from all\n" ); // phpcs:ignore
	file_put_contents( $file, wp_json_encode( $queue ) ); // phpcs:ignore

	update_option( 'mep_import_state', array(
		'running'    => true,
		'total'      => count( $queue ),
		'done'       => 0,
		'counts'     => $counts,
		'errors'       => array(),
		'fetch_errors' => $fetch_errors,
		'source_url' => isset( $_POST['source_url'] ) ? untrailingslashit( esc_url_raw( wp_unslash( $_POST['source_url'] ) ) ) : '',
		'skip_media' => ! empty( $_POST['skip_media'] ),
	), false );

	wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) );
	exit;
} );

add_action( 'admin_post_mep_import_step', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão.' );
	}
	if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mep_import_step' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) ); // A página gera um link novo e continua.
		exit;
	}
	@set_time_limit( 300 ); // phpcs:ignore

	$state = mep_import_state();
	if ( empty( $state['running'] ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) );
		exit;
	}
	$queue = json_decode( (string) @file_get_contents( mep_import_file_path() ), true ); // phpcs:ignore
	if ( ! is_array( $queue ) ) {
		$state['running']  = false;
		$state['errors'][] = 'Arquivo temporário da importação não encontrado. Comece de novo.';
		update_option( 'mep_import_state', $state, false );
		wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) );
		exit;
	}

	$end     = min( count( $queue ), $state['done'] + MEP_IMPORT_BATCH );
	$started = microtime( true );
	for ( $i = $state['done']; $i < $end; $i++ ) {
		// Hospedagens compartilhadas cortam pedidos longos: pelo menos 1 item por vez, até ~20 s.
		if ( $i > $state['done'] && microtime( true ) - $started > 20 ) {
			break;
		}
		$item = $queue[ $i ];
		try {
			$result = mep_import_item( $item['col'], $item['doc'], $item['index'], $state );
			if ( is_wp_error( $result ) ) {
				$state['errors'][] = $result->get_error_message();
			}
		} catch ( Throwable $e ) {
			$state['errors'][] = 'Erro em ' . $item['col'] . ': ' . $e->getMessage();
		}
		$state['counts'][ $item['col'] ]['done']++;
		$state['done'] = $i + 1;
	}

	if ( $state['done'] >= count( $queue ) ) {
		$state['running']  = false;
		$state['finished'] = time();
		@unlink( mep_import_file_path() ); // phpcs:ignore
		if ( mep_import_server_file() ) {
			@unlink( mep_import_server_file() ); // phpcs:ignore -- Contém dados dos usuários: não deixar público.
		}
		flush_rewrite_rules();
	}
	update_option( 'mep_import_state', $state, false );
	wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) );
	exit;
} );

add_action( 'admin_post_mep_import_cancel', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão.' );
	}
	if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'mep_import_cancel' ) ) {
		wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) );
		exit;
	}
	delete_option( 'mep_import_state' );
	@unlink( mep_import_file_path() ); // phpcs:ignore
	wp_safe_redirect( admin_url( 'admin.php?page=mep-importar' ) );
	exit;
} );

function mep_import_server_file() {
	$dir  = wp_upload_dir();
	$path = trailingslashit( $dir['basedir'] ) . 'mep-export.json';
	return file_exists( $path ) ? $path : '';
}

/**
 * Envio maior que o limite do PHP: o PHP descarta o formulário inteiro e o WordPress chega aqui sem "action".
 */
add_action( 'admin_post', function () {
	$length = isset( $_SERVER['CONTENT_LENGTH'] ) ? (int) $_SERVER['CONTENT_LENGTH'] : 0;
	if ( $length > 0 && empty( $_POST ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore
		mep_import_fail( 'O arquivo (' . size_format( $length ) . ') é maior que o limite de envio desta hospedagem (' . size_format( wp_max_upload_size() ) . '). Use a Opção 3 abaixo.' );
	}
} );

/* -------------------------------------------------------------------------
 * Firebase
 * ---------------------------------------------------------------------- */

function mep_firebase_login( $api_key, $email, $password ) {
	$res = wp_remote_post( 'https://identitytoolkit.googleapis.com/v1/accounts:signInWithPassword?key=' . rawurlencode( $api_key ), array(
		'timeout' => 30,
		'headers' => array( 'Content-Type' => 'application/json' ),
		'body'    => wp_json_encode( array( 'email' => $email, 'password' => $password, 'returnSecureToken' => true ) ),
	) );
	if ( is_wp_error( $res ) ) {
		return new WP_Error( 'mep_login', 'Não foi possível conectar ao Firebase: ' . $res->get_error_message() );
	}
	$body = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( empty( $body['idToken'] ) ) {
		$code = isset( $body['error']['message'] ) ? $body['error']['message'] : 'desconhecido';
		return new WP_Error( 'mep_login', 'Login no painel antigo recusado (' . $code . '). Confira o e-mail e a senha.' );
	}
	return $body['idToken'];
}

function mep_firestore_list( $cfg, $token, $collection ) {
	$base = sprintf(
		'https://firestore.googleapis.com/v1/projects/%s/databases/%s/documents/%s',
		rawurlencode( $cfg['project_id'] ),
		rawurlencode( $cfg['database_id'] ),
		rawurlencode( $collection )
	);
	$docs      = array();
	$pageToken = '';
	do {
		$url = add_query_arg( array_filter( array( 'pageSize' => 300, 'pageToken' => $pageToken ) ), $base );
		$res = wp_remote_get( $url, array(
			'timeout' => 60,
			'headers' => array( 'Authorization' => 'Bearer ' . $token ),
		) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$body = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( isset( $body['error'] ) ) {
			return new WP_Error( 'mep_firestore', isset( $body['error']['message'] ) ? $body['error']['message'] : 'erro' );
		}
		foreach ( isset( $body['documents'] ) ? $body['documents'] : array() as $doc ) {
			$id = substr( $doc['name'], strrpos( $doc['name'], '/' ) + 1 );
			if ( '_initialized' === $id ) {
				continue;
			}
			$fields = array();
			foreach ( isset( $doc['fields'] ) ? $doc['fields'] : array() as $k => $v ) {
				$fields[ $k ] = mep_firestore_value( $v );
			}
			$fields['id'] = $id;
			$docs[]       = $fields;
		}
		$pageToken = isset( $body['nextPageToken'] ) ? $body['nextPageToken'] : '';
	} while ( $pageToken );
	return $docs;
}

/**
 * Converte um valor no formato REST do Firestore em valor PHP.
 */
function mep_firestore_value( $v ) {
	if ( ! is_array( $v ) ) {
		return $v;
	}
	if ( array_key_exists( 'stringValue', $v ) ) {
		return (string) $v['stringValue'];
	}
	if ( array_key_exists( 'integerValue', $v ) ) {
		return (int) $v['integerValue'];
	}
	if ( array_key_exists( 'doubleValue', $v ) ) {
		return (float) $v['doubleValue'];
	}
	if ( array_key_exists( 'booleanValue', $v ) ) {
		return (bool) $v['booleanValue'];
	}
	if ( array_key_exists( 'timestampValue', $v ) ) {
		return (string) $v['timestampValue'];
	}
	if ( array_key_exists( 'nullValue', $v ) ) {
		return null;
	}
	if ( array_key_exists( 'mapValue', $v ) ) {
		$out = array();
		foreach ( isset( $v['mapValue']['fields'] ) ? $v['mapValue']['fields'] : array() as $k => $sub ) {
			$out[ $k ] = mep_firestore_value( $sub );
		}
		return $out;
	}
	if ( array_key_exists( 'arrayValue', $v ) ) {
		$out = array();
		foreach ( isset( $v['arrayValue']['values'] ) ? $v['arrayValue']['values'] : array() as $sub ) {
			$out[] = mep_firestore_value( $sub );
		}
		return $out;
	}
	if ( array_key_exists( 'referenceValue', $v ) ) {
		return (string) $v['referenceValue'];
	}
	return $v;
}

/**
 * Aceita exportações em formatos comuns e devolve array( coleção => lista de documentos com 'id' ).
 */
function mep_normalize_export( $json ) {
	if ( isset( $json['__collections__'] ) && is_array( $json['__collections__'] ) ) {
		$json = $json['__collections__'];
	}
	$out = array();
	foreach ( array_keys( mep_import_collections() ) as $col ) {
		if ( empty( $json[ $col ] ) || ! is_array( $json[ $col ] ) ) {
			continue;
		}
		$docs = array();
		foreach ( $json[ $col ] as $key => $doc ) {
			if ( ! is_array( $doc ) ) {
				continue;
			}
			// Formato REST do Firestore.
			if ( isset( $doc['fields'] ) && isset( $doc['name'] ) ) {
				$fields = array();
				foreach ( $doc['fields'] as $k => $v ) {
					$fields[ $k ] = mep_firestore_value( $v );
				}
				$fields['id'] = substr( $doc['name'], strrpos( $doc['name'], '/' ) + 1 );
				$doc          = $fields;
			}
			unset( $doc['__collections__'] );
			if ( empty( $doc['id'] ) ) {
				$doc['id'] = is_string( $key ) ? $key : md5( wp_json_encode( $doc ) );
			}
			if ( '_initialized' === $doc['id'] ) {
				continue;
			}
			// Timestamps exportados como objeto {_seconds} ou {seconds}.
			foreach ( array( 'createdAt', 'updatedAt' ) as $tk ) {
				if ( isset( $doc[ $tk ] ) && is_array( $doc[ $tk ] ) ) {
					$sec        = isset( $doc[ $tk ]['_seconds'] ) ? $doc[ $tk ]['_seconds'] : ( isset( $doc[ $tk ]['seconds'] ) ? $doc[ $tk ]['seconds'] : 0 );
					$doc[ $tk ] = $sec ? gmdate( 'c', (int) $sec ) : '';
				}
			}
			$docs[] = $doc;
		}
		$out[ $col ] = $docs;
	}
	return $out;
}

/* -------------------------------------------------------------------------
 * Importação de cada item
 * ---------------------------------------------------------------------- */

function mep_doc( $doc, $key, $default = '' ) {
	return isset( $doc[ $key ] ) && null !== $doc[ $key ] && ! is_array( $doc[ $key ] ) ? trim( (string) $doc[ $key ] ) : $default;
}

function mep_find_imported( $post_type, $firebase_id ) {
	$found = get_posts( array(
		'post_type'      => $post_type,
		'post_status'    => 'any',
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_key'       => '_mep_firebase_id',
		'meta_value'     => $firebase_id,
	) );
	return $found ? (int) $found[0] : 0;
}

/**
 * Data do conteúdo a partir de createdAt (ISO, UTC).
 */
function mep_import_dates( $doc ) {
	$created = mep_doc( $doc, 'createdAt' );
	$ts      = $created ? strtotime( $created ) : false;
	if ( ! $ts ) {
		return array();
	}
	$gmt = gmdate( 'Y-m-d H:i:s', $ts );
	return array(
		'post_date'     => get_date_from_gmt( $gmt ),
		'post_date_gmt' => $gmt,
	);
}

function mep_import_item( $col, $doc, $index, $state ) {
	$fid = mep_doc( $doc, 'id' );

	if ( 'users' === $col ) {
		return mep_import_user( $doc );
	}

	$map = array(
		'news'            => 'post',
		'events'          => 'mep_evento',
		'institutions'    => 'mep_instituicao',
		'articles'        => 'mep_artigo',
		'downloads'       => 'mep_download',
		'slides'          => 'mep_slide',
		'featuredModules' => 'mep_modulo',
	);
	if ( ! isset( $map[ $col ] ) ) {
		return null;
	}
	$post_type = $map[ $col ];
	$existing  = mep_find_imported( $post_type, $fid );
	$title     = 'institutions' === $col ? mep_doc( $doc, 'name' ) : mep_doc( $doc, 'title' );
	if ( '' === $title ) {
		$title = '(sem título)';
	}

	$postarr = array_merge( array(
		'ID'          => $existing,
		'post_type'   => $post_type,
		'post_status' => 'publish',
		'post_title'  => $title,
		'post_author' => get_current_user_id(),
	), mep_import_dates( $doc ) );

	$meta  = array();
	$image = '';
	$body  = '';

	switch ( $col ) {
		case 'news':
			$body                    = mep_doc( $doc, 'content' );
			$postarr['post_excerpt'] = mep_doc( $doc, 'summary' );
			$meta['subtitulo']       = mep_doc( $doc, 'subtitle' );
			$meta['autor']           = mep_doc( $doc, 'author' );
			$meta['data_texto']      = mep_doc( $doc, 'date' );
			$image                   = mep_doc( $doc, 'image' );
			break;
		case 'events':
			$body               = mep_doc( $doc, 'description' );
			$meta['subtitulo']  = mep_doc( $doc, 'subtitle' );
			$meta['data_texto'] = mep_doc( $doc, 'date' );
			$created            = mep_doc( $doc, 'createdAt' );
			$meta['data']       = mep_parse_event_date( $meta['data_texto'], $created ? strtotime( $created ) : null );
			$meta['horario']    = mep_doc( $doc, 'time' );
			$meta['local']      = mep_doc( $doc, 'location' );
			$meta['autor']      = mep_doc( $doc, 'author' );
			$image              = mep_doc( $doc, 'image' );
			break;
		case 'institutions':
			$body            = mep_doc( $doc, 'description' );
			$meta['email']   = mep_doc( $doc, 'email' );
			$meta['website'] = mep_doc( $doc, 'website' );
			$socials         = isset( $doc['socials'] ) && is_array( $doc['socials'] ) ? $doc['socials'] : array();
			foreach ( array( 'instagram', 'facebook', 'twitter', 'youtube' ) as $net ) {
				$meta[ $net ] = isset( $socials[ $net ] ) ? trim( (string) $socials[ $net ] ) : '';
			}
			$image = mep_doc( $doc, 'image' );
			break;
		case 'articles':
			$body               = mep_doc( $doc, 'content' );
			$meta['subtitulo']  = mep_doc( $doc, 'subtitle' );
			$meta['autor']      = mep_doc( $doc, 'author' );
			$meta['data_texto'] = mep_doc( $doc, 'date' );
			$image              = mep_doc( $doc, 'image' );
			break;
		case 'downloads':
			$postarr['post_excerpt'] = mep_doc( $doc, 'description' );
			break;
		case 'slides':
			$meta['subtitulo']     = mep_doc( $doc, 'subtitle' );
			$meta['link']          = mep_doc( $doc, 'link' );
			$postarr['menu_order'] = $index;
			$image                 = mep_doc( $doc, 'image' );
			break;
		case 'featuredModules':
			$postarr['post_excerpt'] = mep_doc( $doc, 'desc' );
			$meta['link']            = mep_doc( $doc, 'link' );
			$meta['cor']             = mep_tailwind_color_to_hex( mep_doc( $doc, 'color' ) );
			$postarr['menu_order']   = isset( $doc['order'] ) && is_numeric( $doc['order'] ) ? (int) $doc['order'] : $index;
			$image                   = mep_doc( $doc, 'img' );
			break;
	}

	if ( '' !== $body ) {
		$postarr['post_content'] = mep_markdown_to_html( $body );
	}

	$post_id = wp_insert_post( wp_slash( $postarr ), true );
	if ( is_wp_error( $post_id ) ) {
		return new WP_Error( 'mep_import', $title . ': ' . $post_id->get_error_message() );
	}
	update_post_meta( $post_id, '_mep_firebase_id', $fid );
	update_post_meta( $post_id, '_mep_firebase_collection', $col );
	foreach ( $meta as $k => $v ) {
		update_post_meta( $post_id, '_mep_' . $k, $v );
	}

	if ( ! empty( $state['skip_media'] ) ) {
		return null;
	}

	$warnings = array();

	// Imagem destacada.
	if ( $image && ! has_post_thumbnail( $post_id ) ) {
		$att = mep_import_media( $image, $post_id, $title, $state );
		if ( $att ) {
			set_post_thumbnail( $post_id, $att );
		} else {
			$warnings[] = 'imagem não baixada (' . mep_short_url( $image ) . ')';
		}
	}

	// Imagens dentro do texto.
	if ( ! empty( $postarr['post_content'] ) ) {
		$content = $postarr['post_content'];
		$changed = false;
		if ( preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $content, $m ) ) {
			foreach ( array_unique( $m[1] ) as $src ) {
				if ( 0 === strpos( $src, home_url() ) ) {
					continue;
				}
				$att = mep_import_media( html_entity_decode( $src ), $post_id, $title, $state );
				if ( $att ) {
					$content = str_replace( $src, wp_get_attachment_url( $att ), $content );
					$changed = true;
				} else {
					$warnings[] = 'imagem do texto não baixada (' . mep_short_url( $src ) . ')';
				}
			}
		}
		// Links para arquivos do site antigo (/uploads/...).
		if ( preg_match_all( '/href=["\'](\/(?:uploads|downloads|download)\/[^"\']+)["\']/i', $content, $m ) ) {
			foreach ( array_unique( $m[1] ) as $href ) {
				$att = mep_import_media( html_entity_decode( $href ), $post_id, $title, $state );
				if ( $att ) {
					$content = str_replace( $href, wp_get_attachment_url( $att ), $content );
					$changed = true;
				}
			}
		}
		if ( $changed ) {
			wp_update_post( wp_slash( array( 'ID' => $post_id, 'post_content' => $content ) ) );
		}
	}

	// Arquivo do download.
	if ( 'downloads' === $col ) {
		$file_url = mep_doc( $doc, 'fileUrl' );
		$att      = $file_url ? mep_import_media( $file_url, $post_id, $title, $state ) : 0;
		if ( $att ) {
			$path = get_attached_file( $att );
			update_post_meta( $post_id, '_mep_arquivo', wp_get_attachment_url( $att ) );
			update_post_meta( $post_id, '_mep_arquivo_id', $att );
			update_post_meta( $post_id, '_mep_arquivo_nome', mep_doc( $doc, 'fileName', wp_basename( $path ) ) );
			update_post_meta( $post_id, '_mep_arquivo_tamanho', $path && file_exists( $path ) ? filesize( $path ) : (int) mep_doc( $doc, 'fileSize', 0 ) );
		} else {
			update_post_meta( $post_id, '_mep_arquivo', mep_absolute_source_url( $file_url, $state ) );
			update_post_meta( $post_id, '_mep_arquivo_nome', mep_doc( $doc, 'fileName' ) );
			update_post_meta( $post_id, '_mep_arquivo_tamanho', (int) mep_doc( $doc, 'fileSize', 0 ) );
			if ( $file_url ) {
				$warnings[] = 'arquivo não baixado, mantido o link antigo (' . mep_short_url( $file_url ) . ')';
			}
		}
	}

	if ( $warnings ) {
		return new WP_Error( 'mep_import_media', $title . ': ' . implode( '; ', $warnings ) );
	}
	return null;
}

function mep_short_url( $url ) {
	return 0 === strpos( $url, 'data:' ) ? 'imagem embutida' : wp_html_excerpt( $url, 90, '…' );
}

function mep_absolute_source_url( $url, $state ) {
	$url = trim( (string) $url );
	if ( 0 === strpos( $url, '//' ) ) {
		return 'https:' . $url;
	}
	if ( 0 === strpos( $url, '/' ) && ! empty( $state['source_url'] ) ) {
		return $state['source_url'] . $url;
	}
	return $url;
}

/**
 * Baixa uma imagem ou arquivo (link absoluto, caminho /uploads do site antigo ou data:URI).
 */
function mep_import_media( $url, $post_id, $title, $state ) {
	$url = trim( (string) $url );
	if ( '' === $url ) {
		return 0;
	}
	if ( preg_match( '#^data:([a-z]+/[a-z0-9.+-]+);base64,(.+)$#is', $url, $m ) ) {
		$exts = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf' );
		$ext  = isset( $exts[ strtolower( $m[1] ) ] ) ? $exts[ strtolower( $m[1] ) ] : '';
		if ( ! $ext ) {
			return 0;
		}
		$hash     = md5( $m[2] );
		$existing = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_mep_source_url', 'meta_value' => 'data:' . $hash ) );
		if ( $existing ) {
			return (int) $existing[0];
		}
		$bits = wp_upload_bits( sanitize_title( $title ) . '-' . substr( $hash, 0, 8 ) . '.' . $ext, null, base64_decode( $m[2] ) ); // phpcs:ignore
		if ( ! empty( $bits['error'] ) ) {
			return 0;
		}
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$att = wp_insert_attachment( array(
			'post_mime_type' => strtolower( $m[1] ),
			'post_title'     => $title,
			'post_status'    => 'inherit',
		), $bits['file'], $post_id );
		if ( is_wp_error( $att ) || ! $att ) {
			return 0;
		}
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $bits['file'] ) );
		update_post_meta( $att, '_mep_source_url', 'data:' . $hash );
		return (int) $att;
	}
	$url = mep_absolute_source_url( $url, $state );
	if ( ! preg_match( '#^https?://#i', $url ) ) {
		return 0;
	}
	return mep_sideload( $url, $post_id, $title );
}

/**
 * Usuários: admin → Administrador, editor → Editor, colaborador → Colaborador.
 */
function mep_import_user( $doc ) {
	$email = sanitize_email( mep_doc( $doc, 'email' ) );
	if ( ! $email ) {
		return null;
	}
	$roles = array( 'admin' => 'administrator', 'editor' => 'editor', 'colaborador' => 'colaborador' );
	$role  = isset( $roles[ mep_doc( $doc, 'role' ) ] ) ? $roles[ mep_doc( $doc, 'role' ) ] : 'colaborador';
	$name  = mep_doc( $doc, 'displayName', strstr( $email, '@', true ) );

	$user = get_user_by( 'email', $email );
	if ( $user ) {
		// Não rebaixa ninguém que já existe no WordPress.
		update_user_meta( $user->ID, '_mep_firebase_id', mep_doc( $doc, 'id' ) );
		return null;
	}
	$login = sanitize_user( strstr( $email, '@', true ), true );
	if ( ! $login || username_exists( $login ) ) {
		$login = sanitize_user( str_replace( array( '@', '.' ), '_', $email ), true );
	}
	$user_id = wp_insert_user( array(
		'user_login'   => $login,
		'user_email'   => $email,
		'display_name' => $name,
		'first_name'   => $name,
		'user_pass'    => wp_generate_password( 24 ),
		'role'         => $role,
	) );
	if ( is_wp_error( $user_id ) ) {
		return new WP_Error( 'mep_user', 'Usuário ' . $email . ': ' . $user_id->get_error_message() );
	}
	update_user_meta( $user_id, '_mep_firebase_id', mep_doc( $doc, 'id' ) );
	return null;
}
