<?php
/**
 * Um download não tem página própria: vai direto para o arquivo (ou para a lista).
 */

$mep_file = mep_t_meta( 'arquivo', get_queried_object_id() );
wp_redirect( $mep_file ? $mep_file : get_post_type_archive_link( 'mep_download' ), 302 ); // phpcs:ignore
exit;
