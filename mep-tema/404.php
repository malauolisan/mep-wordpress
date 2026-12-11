<?php
get_header();
?>
<div class="mep-page mep-page--tall mep-bg-white">
	<div class="mep-container mep-narrow mep-center">
		<div class="mep-empty__icon"><?php mep_the_icon( 'search', 32 ); ?></div>
		<h1 class="mep-page-title">Página não encontrada</h1>
		<p class="mep-muted">O conteúdo que você procura não foi encontrado ou foi removido.</p>
		<p><a class="mep-btn-pill" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php mep_the_icon( 'arrow-left', 18 ); ?> Voltar para o início</a></p>
	</div>
</div>
<?php
get_footer();
