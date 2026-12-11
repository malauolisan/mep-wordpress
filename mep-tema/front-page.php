<?php
/**
 * Página inicial: slider, notícias + agenda, redes sociais e módulos.
 */

get_header();

$mep_slides  = mep_get_slides();
$mep_news    = get_posts( array( 'post_type' => 'post', 'posts_per_page' => 5 ) );
$mep_events  = function_exists( 'mep_get_events' ) ? mep_get_events( 4 ) : array( 'upcoming' => array(), 'past' => array() );
$mep_events  = array_merge( $mep_events['upcoming'], $mep_events['past'] );
$mep_videos  = function_exists( 'mep_get_youtube_videos' ) ? mep_get_youtube_videos() : array();
$mep_ig      = function_exists( 'mep_get_instagram_posts' ) ? mep_get_instagram_posts() : array();
$mep_ig_user = mep_t_option( 'instagram_user', 'mepbrasilnet' );
?>

<?php if ( $mep_slides ) : ?>
<section class="mep-hero" data-mep-slider>
	<?php foreach ( $mep_slides as $i => $slide ) : ?>
		<div class="mep-hero__slide<?php echo 0 === $i ? ' is-active' : ''; ?>" data-mep-slide>
			<?php if ( $slide['image'] ) : ?>
				<img class="mep-hero__img" src="<?php echo esc_url( $slide['image'] ); ?>" alt="<?php echo esc_attr( $slide['title'] ); ?>" <?php echo 0 === $i ? '' : 'loading="lazy"'; ?> />
			<?php else : ?>
				<div class="mep-hero__gradient"></div>
			<?php endif; ?>
			<div class="mep-hero__overlay"></div>
			<div class="mep-hero__text">
				<h1 class="mep-hero__title"><?php echo esc_html( $slide['title'] ); ?></h1>
				<p class="mep-hero__subtitle"><?php echo esc_html( $slide['subtitle'] ); ?></p>
				<?php if ( ! empty( $slide['link'] ) ) : ?>
					<a class="mep-hero__btn" <?php echo mep_link_attrs( $slide['link'] ); // phpcs:ignore ?>>Saiba Mais <?php mep_the_icon( 'arrow-right', 18 ); ?></a>
				<?php endif; ?>
			</div>
		</div>
	<?php endforeach; ?>
	<?php if ( count( $mep_slides ) > 1 ) : ?>
		<div class="mep-hero__dots">
			<?php foreach ( $mep_slides as $i => $slide ) : ?>
				<button type="button" class="<?php echo 0 === $i ? 'is-active' : ''; ?>" data-mep-dot="<?php echo (int) $i; ?>" aria-label="Slide <?php echo (int) $i + 1; ?>"></button>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</section>
<?php endif; ?>

<section class="mep-section mep-bg-white">
	<div class="mep-container mep-home-grid">
		<div class="mep-home-news">
			<div class="mep-section-head">
				<h2>Notícias</h2>
				<a href="<?php echo esc_url( home_url( '/noticias/' ) ); ?>" class="mep-link-more">Ver todas <?php mep_the_icon( 'chevron-right', 16 ); ?></a>
			</div>
			<div class="mep-news-list">
				<?php foreach ( $mep_news as $n ) : ?>
					<a class="mep-news-item" href="<?php echo esc_url( get_permalink( $n ) ); ?>" data-mep-modal-open="<?php echo (int) $n->ID; ?>">
						<div class="mep-news-item__thumb"><?php echo mep_card_image( $n->ID, 'thumbnail', 'MEP' ); // phpcs:ignore ?></div>
						<div class="mep-news-item__text">
							<h3><?php echo esc_html( get_the_title( $n ) ); ?></h3>
							<p><?php echo esc_html( has_excerpt( $n ) ? get_the_excerpt( $n ) : wp_trim_words( wp_strip_all_tags( $n->post_content ), 20 ) ); ?></p>
						</div>
					</a>
					<?php mep_news_modal( $n->ID ); ?>
				<?php endforeach; ?>
				<?php if ( ! $mep_news ) : ?>
					<p class="mep-muted">Nenhuma notícia publicada ainda.</p>
				<?php endif; ?>
			</div>
		</div>

		<aside class="mep-agenda">
			<div class="mep-agenda__head">
				<h2>Agenda</h2>
				<?php mep_the_icon( 'calendar', 24 ); ?>
			</div>
			<div class="mep-agenda__list">
				<?php foreach ( $mep_events as $e ) : ?>
					<a class="mep-agenda__item" href="<?php echo esc_url( get_permalink( $e ) ); ?>" data-mep-modal-open="<?php echo (int) $e->ID; ?>">
						<?php mep_event_date_box( $e->ID ); ?>
						<div>
							<h3><?php echo esc_html( get_the_title( $e ) ); ?></h3>
							<div class="mep-agenda__meta">
								<?php if ( mep_t_meta( 'horario', $e->ID ) ) : ?><span><?php mep_the_icon( 'clock', 14 ); ?> <?php echo esc_html( mep_t_meta( 'horario', $e->ID ) ); ?></span><?php endif; ?>
								<?php if ( mep_t_meta( 'local', $e->ID ) ) : ?><span><?php mep_the_icon( 'map-pin', 14 ); ?> <?php echo esc_html( mep_t_meta( 'local', $e->ID ) ); ?></span><?php endif; ?>
							</div>
						</div>
					</a>
					<?php mep_event_modal( $e->ID ); ?>
				<?php endforeach; ?>
				<?php if ( ! $mep_events ) : ?>
					<p class="mep-muted">Nenhum evento agendado.</p>
				<?php endif; ?>
			</div>
			<a href="<?php echo esc_url( home_url( '/eventos/' ) ); ?>" class="mep-btn-block">Ver Agenda Completa</a>
		</aside>
	</div>
</section>

<section class="mep-section mep-bg-soft">
	<div class="mep-container mep-social-grid">
		<div class="mep-social-col">
			<div class="mep-section-head">
				<div class="mep-section-head--icon">
					<span class="mep-yt-icon"><?php mep_the_icon( 'youtube', 32 ); ?></span>
					<h2>Últimos Vídeos</h2>
				</div>
			</div>
			<div class="mep-videos">
				<?php foreach ( $mep_videos as $v ) : ?>
					<a class="mep-video" href="<?php echo esc_url( $v['link'] ); ?>" target="_blank" rel="noopener noreferrer">
						<div class="mep-video__thumb">
							<?php if ( ! empty( $v['thumbnail'] ) ) : ?>
								<img src="<?php echo esc_url( $v['thumbnail'] ); ?>" alt="<?php echo esc_attr( $v['title'] ); ?>" loading="lazy" />
							<?php else : ?>
								<div class="mep-img-fallback">Vídeo</div>
							<?php endif; ?>
						</div>
						<div class="mep-video__text">
							<h3><?php echo esc_html( $v['title'] ); ?></h3>
							<p><?php echo esc_html( $v['description'] ); ?></p>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
			<a href="<?php echo esc_url( mep_t_option( 'youtube_url', 'https://www.youtube.com/@mepbrasilnet' ) ); ?>" target="_blank" rel="noopener noreferrer" class="mep-link-strong">Ver canal no Youtube <?php mep_the_icon( 'arrow-right', 16 ); ?></a>
		</div>

		<div class="mep-social-col">
			<div class="mep-section-head">
				<div class="mep-section-head--icon">
					<span class="mep-ig-icon"><?php mep_the_icon( 'instagram', 32 ); ?></span>
					<h2>Instagram</h2>
				</div>
				<span class="mep-handle">@<?php echo esc_html( $mep_ig_user ); ?></span>
			</div>
			<div class="mep-ig-grid">
				<?php foreach ( $mep_ig as $p ) : ?>
					<a class="mep-ig-post" href="<?php echo esc_url( $p['link'] ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( wp_html_excerpt( $p['caption'], 120, '…' ) ); ?>">
						<?php if ( $p['image'] ) : ?>
							<img src="<?php echo esc_url( $p['image'] ); ?>" alt="<?php echo esc_attr( wp_html_excerpt( $p['caption'], 80, '' ) ); ?>" loading="lazy" referrerpolicy="no-referrer" />
						<?php else : ?>
							<div class="mep-img-fallback">Post</div>
						<?php endif; ?>
						<div class="mep-ig-post__overlay">
							<span class="mep-ig-post__handle"><?php mep_the_icon( 'instagram', 12 ); ?> @<?php echo esc_html( $mep_ig_user ); ?></span>
							<p><?php echo esc_html( wp_html_excerpt( $p['caption'], 140, '…' ) ); ?></p>
						</div>
					</a>
				<?php endforeach; ?>
			</div>
			<a href="<?php echo esc_url( 'https://www.instagram.com/' . $mep_ig_user . '/' ); ?>" target="_blank" rel="noopener noreferrer" class="mep-link-strong">Seguir @<?php echo esc_html( $mep_ig_user ); ?> no Instagram <?php mep_the_icon( 'arrow-right', 16 ); ?></a>
		</div>
	</div>
</section>

<section class="mep-section mep-bg-white">
	<div class="mep-container mep-modules">
		<?php foreach ( mep_get_modules() as $m ) : ?>
			<a class="mep-module" <?php echo mep_link_attrs( $m['link'] ); // phpcs:ignore ?>>
				<?php if ( $m['img'] ) : ?>
					<img src="<?php echo esc_url( $m['img'] ); ?>" alt="<?php echo esc_attr( $m['title'] ); ?>" loading="lazy" />
				<?php endif; ?>
				<div class="mep-module__shade"></div>
				<div class="mep-module__text">
					<h3><?php echo esc_html( $m['title'] ); ?></h3>
					<p><?php echo esc_html( $m['desc'] ); ?></p>
					<span class="mep-module__bar" style="background:<?php echo esc_attr( $m['color'] ); ?>"></span>
				</div>
			</a>
		<?php endforeach; ?>
	</div>
</section>

<?php
get_footer();
