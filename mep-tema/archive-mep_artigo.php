<?php
/**
 * Artigos e Reflexões (/artigos): 10 mais recentes + arquivo na lateral.
 */

get_header();
$mep_all = get_posts( array( 'post_type' => 'mep_artigo', 'posts_per_page' => 200 ) );
?>
<div class="mep-page mep-bg-white">
	<div class="mep-container">
		<header class="mep-page-header-left">
			<h1 class="mep-page-title">Artigos e Reflexões</h1>
			<div class="mep-bar"></div>
		</header>
		<div class="mep-articles-layout">
			<div class="mep-articles-list">
				<?php
				while ( have_posts() ) :
					the_post();
					$mep_author = function_exists( 'mep_author_name' ) ? mep_author_name() : get_the_author();
					?>
					<article class="mep-article-row">
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="mep-article-row__img" href="<?php the_permalink(); ?>"><?php the_post_thumbnail( 'mep-card' ); ?></a>
						<?php endif; ?>
						<div class="mep-article-row__text">
							<div class="mep-meta-row mep-meta-row--wide">
								<span><?php echo esc_html( mep_display_date() ); ?></span>
								<?php if ( $mep_author ) : ?><span class="mep-dot mep-dot--sm"></span><span><?php echo esc_html( $mep_author ); ?></span><?php endif; ?>
							</div>
							<a href="<?php the_permalink(); ?>"><h2><?php the_title(); ?></h2></a>
							<?php if ( mep_t_meta( 'subtitulo' ) ) : ?><h3><?php echo esc_html( mep_t_meta( 'subtitulo' ) ); ?></h3><?php endif; ?>
							<p class="mep-clamp-3"><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_content() ), 50 ) ); ?></p>
							<a class="mep-link-strong mep-link-strong--sm" href="<?php the_permalink(); ?>">Continuar lendo <?php mep_the_icon( 'arrow-right', 16 ); ?></a>
						</div>
					</article>
				<?php endwhile; ?>
				<?php if ( ! have_posts() ) : ?><p class="mep-muted">Nenhum artigo publicado ainda.</p><?php endif; ?>
				<?php mep_pagination(); ?>
			</div>

			<aside class="mep-articles-aside">
				<div class="mep-sticky">
					<div class="mep-archive-box">
						<h4>Arquivo</h4>
						<ul>
							<?php foreach ( $mep_all as $a ) : ?>
								<li><a href="<?php echo esc_url( get_permalink( $a ) ); ?>"><span><?php echo esc_html( mep_display_date( $a ) ); ?></span><?php echo esc_html( get_the_title( $a ) ); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
					<div class="mep-contribute">
						<h4>Contribua</h4>
						<p>Tem um artigo ou reflexão que gostaria de compartilhar com o movimento?</p>
						<a href="<?php echo esc_url( home_url( '/contato/' ) ); ?>">Enviar Artigo</a>
					</div>
				</div>
			</aside>
		</div>
	</div>
</div>
<?php
get_footer();
