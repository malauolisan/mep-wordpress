<?php
/**
 * Página de um evento (o site antigo só tinha a janela; esta página serve para compartilhar o link).
 */

get_header();
while ( have_posts() ) :
	the_post();
	$mep_d = function_exists( 'mep_event_date_parts' ) ? mep_event_date_parts() : array( 'label' => '', 'year' => '' );
	?>
	<article class="mep-page mep-bg-white">
		<div class="mep-container mep-narrow">
			<div class="mep-article-top">
				<a class="mep-back" href="<?php echo esc_url( get_post_type_archive_link( 'mep_evento' ) ); ?>"><?php mep_the_icon( 'arrow-left', 18 ); ?> Voltar para Eventos</a>
				<button type="button" class="mep-share" data-mep-share><?php mep_the_icon( 'share', 14 ); ?> <span>Compartilhar</span></button>
			</div>
			<header class="mep-article-header">
				<div class="mep-meta-row">
					<span class="mep-pill mep-pill--strong"><?php echo esc_html( trim( $mep_d['label'] . ' ' . $mep_d['year'] ) ); ?></span>
					<?php if ( mep_t_meta( 'horario' ) ) : ?><span class="mep-muted-inline"><?php mep_the_icon( 'clock', 14 ); ?> <?php echo esc_html( mep_t_meta( 'horario' ) ); ?></span><?php endif; ?>
				</div>
				<h1 class="mep-article-title"><?php the_title(); ?></h1>
				<?php if ( mep_t_meta( 'subtitulo' ) ) : ?><p class="mep-article-subtitle"><?php echo esc_html( mep_t_meta( 'subtitulo' ) ); ?></p><?php endif; ?>
				<div class="mep-event-info">
					<?php if ( mep_t_meta( 'local' ) ) : ?><span class="mep-event-info__place"><?php mep_the_icon( 'map-pin', 16 ); ?> <?php echo esc_html( mep_t_meta( 'local' ) ); ?></span><?php endif; ?>
					<?php if ( mep_t_meta( 'autor' ) ) : ?><span><?php mep_the_icon( 'user', 16 ); ?> <?php echo esc_html( mep_t_meta( 'autor' ) ); ?></span><?php endif; ?>
				</div>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="mep-article-image"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<div class="mep-prose mep-prose--lg"><?php the_content(); ?></div>
		</div>
	</article>
	<?php
endwhile;
get_footer();
