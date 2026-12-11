<?php
/**
 * Páginas comuns (ex.: Sobre / Como Surgiu).
 */

get_header();
while ( have_posts() ) :
	the_post();
	?>
	<div class="mep-page mep-page--tall mep-bg-white">
		<div class="mep-container mep-narrow">
			<header class="mep-page-header-center">
				<h1 class="mep-page-title mep-page-title--upper"><?php the_title(); ?></h1>
				<div class="mep-bar mep-bar--center"></div>
			</header>
			<div class="mep-prose mep-prose--lg"><?php the_content(); ?></div>
		</div>
	</div>
	<?php
endwhile;
get_footer();
