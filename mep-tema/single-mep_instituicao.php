<?php
/**
 * Uma instituição: abre a lista já com os detalhes dela visíveis.
 */

wp_safe_redirect( get_post_type_archive_link( 'mep_instituicao' ) . '#instituicao-' . get_post_field( 'post_name', get_queried_object_id() ), 302 );
exit;
