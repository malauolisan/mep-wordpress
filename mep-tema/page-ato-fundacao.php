<?php
/**
 * Ato de Fundação: o título já vem dentro do texto.
 */

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="mep-page mep-page--tall mep-bg-white">
		<div class="mep-container mep-narrow">
			<div class="mep-prose mep-prose--doc"><?php the_content(); ?></div>
		</div>
	</div>
	<?php
endwhile;
get_footer();
