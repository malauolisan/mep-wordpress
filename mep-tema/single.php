<?php
/**
 * Página de uma notícia.
 */

get_header();
while ( have_posts() ) :
	the_post();
	$mep_subtitle = mep_t_meta( 'subtitulo' );
	$mep_author   = function_exists( 'mep_author_name' ) ? mep_author_name() : get_the_author();
	?>
	<article class="mep-page mep-bg-white">
		<div class="mep-container mep-narrow">
			<div class="mep-article-top">
				<a class="mep-back" href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>"><?php mep_the_icon( 'arrow-left', 18 ); ?> Voltar para Notícias</a>
				<button type="button" class="mep-share" data-mep-share><?php mep_the_icon( 'share', 14 ); ?> <span>Compartilhar</span></button>
			</div>
			<header class="mep-article-header">
				<div class="mep-meta-row">
					<span class="mep-pill"><?php echo esc_html( mep_display_date() ); ?></span>
					<?php if ( $mep_author ) : ?><span class="mep-dot"></span><span class="mep-meta-author">Por <?php echo esc_html( $mep_author ); ?></span><?php endif; ?>
				</div>
				<h1 class="mep-article-title"><?php the_title(); ?></h1>
				<?php if ( $mep_subtitle ) : ?><p class="mep-article-subtitle"><?php echo esc_html( $mep_subtitle ); ?></p><?php endif; ?>
				<?php if ( has_excerpt() ) : ?><p class="mep-modal__summary"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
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
