<?php
/**
 * Lista de notícias (/noticias).
 */

get_header();
?>
<div class="mep-page mep-bg-white">
	<div class="mep-container">
		<h1 class="mep-page-title">Todas as Notícias</h1>
		<?php if ( have_posts() ) : ?>
			<div class="mep-news-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<a class="mep-news-card" href="<?php the_permalink(); ?>" data-mep-modal-open="<?php the_ID(); ?>">
						<div class="mep-news-card__img"><?php echo mep_card_image( get_the_ID(), 'mep-card', 'MEP Notícias' ); // phpcs:ignore ?></div>
						<span class="mep-kicker"><?php echo esc_html( mep_display_date() ); ?></span>
						<h2><?php the_title(); ?></h2>
						<p><?php echo esc_html( has_excerpt() ? get_the_excerpt() : wp_trim_words( wp_strip_all_tags( get_the_content() ), 25 ) ); ?></p>
					</a>
					<?php mep_news_modal( get_the_ID() ); ?>
				<?php endwhile; ?>
			</div>
			<?php mep_pagination(); ?>
		<?php else : ?>
			<p class="mep-muted">Nenhuma notícia publicada ainda.</p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
