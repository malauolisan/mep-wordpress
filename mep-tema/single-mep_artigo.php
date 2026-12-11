<?php
/**
 * Página de um artigo (/artigos/titulo).
 */

get_header();
while ( have_posts() ) :
	the_post();
	$mep_subtitle = mep_t_meta( 'subtitulo' );
	$mep_author   = function_exists( 'mep_author_name' ) ? mep_author_name() : get_the_author();
	$mep_others   = get_posts( array( 'post_type' => 'mep_artigo', 'posts_per_page' => 4, 'post__not_in' => array( get_the_ID() ) ) );
	?>
	<article class="mep-page mep-bg-white">
		<div class="mep-container mep-narrow">
			<div class="mep-article-top">
				<a class="mep-back" href="<?php echo esc_url( get_post_type_archive_link( 'mep_artigo' ) ); ?>"><?php mep_the_icon( 'arrow-left', 18 ); ?> Voltar para Artigos</a>
				<button type="button" class="mep-share" data-mep-share><?php mep_the_icon( 'share', 14 ); ?> <span>Compartilhar</span></button>
			</div>
			<header class="mep-article-header">
				<div class="mep-meta-row">
					<span class="mep-pill"><?php echo esc_html( mep_display_date() ); ?></span>
					<?php if ( $mep_author ) : ?><span class="mep-dot"></span><span class="mep-meta-author">Por <?php echo esc_html( $mep_author ); ?></span><?php endif; ?>
				</div>
				<h1 class="mep-article-title"><?php the_title(); ?></h1>
				<?php if ( $mep_subtitle ) : ?><p class="mep-article-subtitle"><?php echo esc_html( $mep_subtitle ); ?></p><?php endif; ?>
			</header>
			<?php if ( has_post_thumbnail() ) : ?>
				<div class="mep-article-image"><?php the_post_thumbnail( 'large' ); ?></div>
			<?php endif; ?>
			<div class="mep-prose mep-prose--lg mep-article-body"><?php the_content(); ?></div>

			<?php if ( $mep_others ) : ?>
				<div class="mep-others">
					<h3>Outros Artigos e Reflexões</h3>
					<div class="mep-others__grid">
						<?php foreach ( $mep_others as $o ) : ?>
							<a class="mep-others__card" href="<?php echo esc_url( get_permalink( $o ) ); ?>">
								<div>
									<span class="mep-kicker"><?php echo esc_html( mep_display_date( $o ) ); ?></span>
									<h4><?php echo esc_html( get_the_title( $o ) ); ?></h4>
									<?php if ( mep_t_meta( 'subtitulo', $o->ID ) ) : ?><p><?php echo esc_html( mep_t_meta( 'subtitulo', $o->ID ) ); ?></p><?php endif; ?>
								</div>
								<span class="mep-link-small">Ler artigo <?php mep_the_icon( 'arrow-right', 14 ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
