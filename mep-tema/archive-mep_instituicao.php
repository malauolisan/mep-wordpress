<?php
/**
 * Instituições Agregadas (/instituicoes): busca, ordem, filtro por letra e detalhes ao clicar.
 */

get_header();
$mep_count = (int) $wp_query->found_posts;
?>
<div class="mep-page mep-bg-faint" data-mep-institutions>
	<div class="mep-container">
		<header class="mep-page-header-center">
			<h1 class="mep-page-title mep-page-title--lg">Instituições Agregadas</h1>
			<p class="mep-page-lead">Conheça as casas e grupos que compõem o Movimento Espírita Progressista.</p>
		</header>

		<div class="mep-filters">
			<div class="mep-filters__top">
				<div class="mep-search">
					<?php mep_the_icon( 'search', 18, 'mep-search__icon' ); ?>
					<input type="text" data-mep-inst-search placeholder="Buscar instituição por nome ou descrição..." />
					<button type="button" class="mep-search__clear" data-mep-inst-clear-search title="Limpar busca" hidden><?php mep_the_icon( 'x', 15 ); ?></button>
				</div>
				<div class="mep-sort">
					<span class="mep-filters__label"><?php mep_the_icon( 'filter', 14 ); ?> Ordem:</span>
					<button type="button" class="mep-chip is-active" data-mep-sort="asc"><?php mep_the_icon( 'sort-az', 15 ); ?> <span>Alfabética (A - Z)</span></button>
					<button type="button" class="mep-chip" data-mep-sort="desc"><?php mep_the_icon( 'sort-za', 15 ); ?> <span>Alfabética (Z - A)</span></button>
					<button type="button" class="mep-chip" data-mep-sort="default"><span>Padrão</span></button>
				</div>
			</div>
			<div class="mep-letters">
				<span class="mep-filters__label">Letra inicial:</span>
				<button type="button" class="mep-letter-all is-active" data-mep-letter="">Todas</button>
				<?php foreach ( range( 'A', 'Z' ) as $mep_letter ) : ?>
					<button type="button" class="mep-letter" data-mep-letter="<?php echo esc_attr( $mep_letter ); ?>"><?php echo esc_html( $mep_letter ); ?></button>
				<?php endforeach; ?>
			</div>
			<div class="mep-filters__status">
				<div>Exibindo <strong data-mep-inst-count><?php echo (int) $mep_count; ?></strong> <span data-mep-inst-word><?php echo 1 === $mep_count ? 'instituição' : 'instituições'; ?></span><span class="mep-filters__total" data-mep-inst-total hidden> (de um total de <?php echo (int) $mep_count; ?>)</span></div>
				<button type="button" class="mep-reset" data-mep-inst-reset hidden><?php mep_the_icon( 'rotate-ccw', 13 ); ?> Limpar filtros</button>
			</div>
		</div>

		<div class="mep-empty" data-mep-inst-empty hidden>
			<div class="mep-empty__icon"><?php mep_the_icon( 'search', 28 ); ?></div>
			<h3>Nenhuma instituição encontrada</h3>
			<p>Não encontramos nenhuma instituição correspondente aos filtros selecionados.</p>
			<button type="button" class="mep-btn-pill" data-mep-inst-reset><?php mep_the_icon( 'rotate-ccw', 16 ); ?> Restaurar todas as instituições</button>
		</div>

		<div class="mep-inst-grid" data-mep-inst-grid>
			<?php
			$mep_i = 0;
			while ( have_posts() ) :
				the_post();
				$mep_name     = get_the_title();
				$mep_text     = wp_strip_all_tags( get_the_content() );
				$mep_order    = strtotime( get_post_field( 'post_date_gmt' ) );
				$mep_email    = mep_t_meta( 'email' );
				$mep_website  = mep_t_meta( 'website' );
				$mep_networks = array(
					'instagram' => mep_t_meta( 'instagram' ),
					'facebook'  => mep_t_meta( 'facebook' ),
					'twitter'   => mep_t_meta( 'twitter' ),
					'youtube'   => mep_t_meta( 'youtube' ),
				);
				?>
				<div class="mep-inst" id="instituicao-<?php echo esc_attr( get_post_field( 'post_name' ) ); ?>" data-mep-inst data-name="<?php echo esc_attr( $mep_name ); ?>" data-text="<?php echo esc_attr( wp_html_excerpt( $mep_text, 600 ) ); ?>" data-order="<?php echo (int) $mep_order; ?>">
					<div class="mep-inst__inner">
						<div class="mep-inst__img">
							<?php if ( has_post_thumbnail() ) : ?>
								<?php the_post_thumbnail( 'mep-card' ); ?>
							<?php else : ?>
								<div class="mep-inst__noimg"><?php echo esc_html( $mep_name ); ?></div>
							<?php endif; ?>
						</div>
						<div class="mep-inst__body">
							<h3><?php echo esc_html( $mep_name ); ?></h3>
							<p class="mep-inst__short mep-clamp-3"><?php echo esc_html( $mep_text ); ?></p>
							<div class="mep-inst__full">
								<div class="mep-prose"><?php the_content(); ?></div>
								<div class="mep-inst__contacts">
									<?php if ( $mep_email ) : ?>
										<div><?php mep_the_icon( 'mail', 16 ); ?> <a href="mailto:<?php echo esc_attr( $mep_email ); ?>"><?php echo esc_html( $mep_email ); ?></a></div>
									<?php endif; ?>
									<?php foreach ( $mep_networks as $mep_net => $mep_val ) : ?>
										<?php if ( $mep_val ) : ?>
											<div><?php mep_the_icon( $mep_net, 16 ); ?> <a href="<?php echo esc_url( function_exists( 'mep_social_url' ) ? mep_social_url( $mep_net, $mep_val ) : $mep_val ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $mep_val ); ?></a></div>
										<?php endif; ?>
									<?php endforeach; ?>
								</div>
								<div class="mep-inst__actions">
									<?php if ( $mep_website ) : ?>
										<a class="mep-btn-pill" href="<?php echo esc_url( function_exists( 'mep_external_url' ) ? mep_external_url( $mep_website ) : $mep_website ); ?>" target="_blank" rel="noopener noreferrer">Visitar Site <?php mep_the_icon( 'globe', 14 ); ?></a>
									<?php endif; ?>
									<button type="button" class="mep-btn-outline" data-mep-inst-close>Fechar</button>
								</div>
							</div>
							<button type="button" class="mep-inst__more" data-mep-inst-open>Ver detalhes <?php mep_the_icon( 'arrow-right', 16 ); ?></button>
						</div>
					</div>
				</div>
				<?php
			endwhile;
			?>
		</div>
		<?php if ( 0 === $mep_count ) : ?>
			<p class="mep-muted mep-center">Nenhuma instituição cadastrada ainda.</p>
		<?php endif; ?>
	</div>
</div>
<?php
get_footer();
