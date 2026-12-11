<?php
/**
 * Calendário de Eventos (/eventos): próximos eventos e, abaixo, os já realizados.
 */

get_header();
$mep_events = function_exists( 'mep_get_events' ) ? mep_get_events( -1 ) : array( 'upcoming' => array(), 'past' => array() );

if ( ! function_exists( 'mep_render_event_row' ) ) {
	function mep_render_event_row( $e ) {
		$d      = function_exists( 'mep_event_date_parts' ) ? mep_event_date_parts( $e->ID ) : array( 'label' => '' );
		$author = mep_t_meta( 'autor', $e->ID );
		?>
		<div class="mep-event-row" data-mep-modal-open="<?php echo (int) $e->ID; ?>" tabindex="0" role="button">
			<div class="mep-event-row__img"><?php echo mep_card_image( $e->ID, 'mep-card', 'MEP Evento' ); // phpcs:ignore ?></div>
			<div class="mep-event-row__text">
				<div class="mep-meta-row">
					<span class="mep-pill mep-pill--strong"><?php echo esc_html( trim( $d['label'] ) ); ?></span>
					<?php if ( mep_t_meta( 'horario', $e->ID ) ) : ?><span class="mep-muted-inline"><?php mep_the_icon( 'clock', 14 ); ?> <?php echo esc_html( mep_t_meta( 'horario', $e->ID ) ); ?></span><?php endif; ?>
				</div>
				<h2><?php echo esc_html( get_the_title( $e ) ); ?></h2>
				<?php if ( mep_t_meta( 'subtitulo', $e->ID ) ) : ?><p class="mep-event-row__subtitle"><?php echo esc_html( mep_t_meta( 'subtitulo', $e->ID ) ); ?></p><?php endif; ?>
				<p class="mep-clamp-3"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( $e->post_content ), 40 ) ); ?></p>
				<div class="mep-event-row__info">
					<?php if ( mep_t_meta( 'local', $e->ID ) ) : ?><span class="mep-event-info__place"><?php mep_the_icon( 'map-pin', 16 ); ?> <?php echo esc_html( mep_t_meta( 'local', $e->ID ) ); ?></span><?php endif; ?>
					<?php if ( $author ) : ?><span><?php mep_the_icon( 'user', 16 ); ?> <?php echo esc_html( $author ); ?></span><?php endif; ?>
				</div>
			</div>
			<span class="mep-btn-solid">Participar</span>
		</div>
		<?php
		mep_event_modal( $e->ID );
	}
}
?>
<div class="mep-page mep-bg-faint">
	<div class="mep-container">
		<h1 class="mep-page-title">Calendário de Eventos</h1>
		<div class="mep-events-list">
			<?php
			foreach ( $mep_events['upcoming'] as $e ) {
				mep_render_event_row( $e );
			}
			if ( ! $mep_events['upcoming'] && ! $mep_events['past'] ) {
				echo '<p class="mep-muted">Nenhum evento cadastrado.</p>';
			}
			?>
		</div>
		<?php if ( $mep_events['past'] ) : ?>
			<?php if ( $mep_events['upcoming'] ) : ?><h2 class="mep-subtitle-section">Eventos anteriores</h2><?php endif; ?>
			<div class="mep-events-list<?php echo $mep_events['upcoming'] ? ' mep-events-list--past' : ''; ?>">
				<?php
				foreach ( $mep_events['past'] as $e ) {
					mep_render_event_row( $e );
				}
				?>
			</div>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
