<?php
/**
 * Modelo padrão (busca e listas sem modelo próprio).
 */

get_header();
?>
<div class="mep-page mep-bg-white">
	<div class="mep-container">
		<h1 class="mep-page-title"><?php echo is_search() ? 'Busca: ' . esc_html( get_search_query() ) : esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
		<?php if ( have_posts() ) : ?>
			<div class="mep-news-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<a class="mep-news-card" href="<?php the_permalink(); ?>">
						<div class="mep-news-card__img"><?php echo mep_card_image( get_the_ID(), 'mep-card', 'MEP' ); // phpcs:ignore ?></div>
						<span class="mep-kicker"><?php echo esc_html( mep_display_date() ); ?></span>
						<h2><?php the_title(); ?></h2>
						<p><?php echo esc_html( wp_trim_words( wp_strip_all_tags( get_the_content() ), 25 ) ); ?></p>
					</a>
				<?php endwhile; ?>
			</div>
			<?php mep_pagination(); ?>
		<?php else : ?>
			<p class="mep-muted">Nada encontrado.</p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
