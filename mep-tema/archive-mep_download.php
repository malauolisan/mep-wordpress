<?php
/**
 * Downloads (/downloads): busca e cartões com botão Baixar.
 */

get_header();
?>
<div class="mep-page mep-bg-slate" data-mep-downloads>
	<div class="mep-container">
		<div class="mep-downloads-head">
			<div class="mep-badge"><?php mep_the_icon( 'download', 14 ); ?> Arquivos &amp; Documentos</div>
			<h1 class="mep-page-title mep-page-title--lg mep-page-title--dark">Downloads</h1>
			<p class="mep-page-lead mep-page-lead--plain">Acesse e baixe gratuitamente cartilhas, estatutos, artigos doutrinários e documentos informativos do Movimento Espírita Progressista.</p>
			<div class="mep-search mep-search--round">
				<?php mep_the_icon( 'search', 18, 'mep-search__icon' ); ?>
				<input type="text" data-mep-dl-search placeholder="Buscar por título ou descrição..." />
			</div>
		</div>

		<div class="mep-dl-grid" data-mep-dl-grid>
			<?php
			while ( have_posts() ) :
				the_post();
				$mep_file = mep_t_meta( 'arquivo' );
				$mep_name = mep_t_meta( 'arquivo_nome' );
				$mep_size = function_exists( 'mep_format_file_size' ) ? mep_format_file_size( mep_t_meta( 'arquivo_tamanho' ) ) : '';
				?>
				<div class="mep-dl" data-mep-dl data-search="<?php echo esc_attr( strtolower( get_the_title() . ' ' . get_the_excerpt() . ' ' . $mep_name ) ); ?>">
					<div>
						<div class="mep-dl__icon"><?php mep_the_icon( 'file-text', 28 ); ?></div>
						<h2><?php the_title(); ?></h2>
						<p class="mep-clamp-4"><?php echo esc_html( get_the_excerpt() ); ?></p>
					</div>
					<div class="mep-dl__foot">
						<div class="mep-dl__file">
							<strong><?php echo esc_html( $mep_name ? $mep_name : 'Arquivo' ); ?></strong>
							<span><?php echo esc_html( $mep_size ); ?></span>
						</div>
						<?php if ( $mep_file ) : ?>
							<a class="mep-btn-download" href="<?php echo esc_url( $mep_file ); ?>" download="<?php echo esc_attr( $mep_name ? $mep_name : get_the_title() ); ?>" target="_blank" rel="noopener noreferrer"><?php mep_the_icon( 'download', 14 ); ?> Baixar</a>
						<?php endif; ?>
					</div>
				</div>
			<?php endwhile; ?>
		</div>

		<?php $mep_has = $wp_query->post_count > 0; ?>
		<div class="mep-empty" data-mep-dl-empty <?php echo $mep_has ? 'hidden' : ''; ?>>
			<div class="mep-empty__icon mep-empty__icon--gray"><?php mep_the_icon( 'file-text', 48 ); ?></div>
			<h3>Nenhum arquivo encontrado</h3>
			<p data-mep-dl-empty-text><?php echo $mep_has ? 'Nenhum resultado corresponde à sua pesquisa.' : 'Nenhum arquivo disponível para download no momento.'; ?></p>
		</div>
	</div>
</div>
<?php
get_footer();
