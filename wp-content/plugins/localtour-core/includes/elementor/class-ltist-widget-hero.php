<?php
/**
 * Home hero: title, trip finder and photo.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Hero extends LTIST_Widget {

	public function get_name() {
		return 'ltist-hero';
	}

	public function get_title() {
		return __( 'Hero with trip finder', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title (<em> makes a phrase italic)', 'localtour' ), 'textarea' );
		$this->control( 'text', __( 'Text', 'localtour' ), 'textarea' );
		$this->control( 'image', __( 'Photo', 'localtour' ), 'media' );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'localtour' ),
				'type'    => \Elementor\Controls_Manager::SELECT,
				'default' => 'split',
				'options' => array(
					'split' => __( 'Photo beside the text', 'localtour' ),
					'cover' => __( 'Cover: photo across the page', 'localtour' ),
				),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		$phone = ltist_company( 'phone' );
		$tours = LTIST_Languages::page( 'tours' );
		$media = (int) ( $s['image']['id'] ?? 0 );
		$cover = $media && 'cover' === ( $s['layout'] ?? '' );
		?>
		<section class="ltist-hero-split<?php echo $cover ? ' ltist-hero-split--cover' : ''; ?>" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container ltist-hero-split__grid">
				<?php // Photo first, as on phones, so the text does not jump down when the photo arrives. ?>
				<?php if ( $media ) : ?>
					<figure class="ltist-hero-split__media">
						<picture>
							<?php if ( $cover ) : ?>
								<source media="(min-width: 64rem)" srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $media, 'full' ) ); ?>" sizes="124vw">
								<source srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $media, 'ltist-tall' ) ); ?>" sizes="100vw" width="1000" height="1200">
							<?php else : ?>
								<source media="(min-width: 64rem)" srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $media, 'ltist-tall' ) ); ?>" sizes="46vw" width="1000" height="1200">
							<?php endif; ?>
							<?php
							echo self::image( // phpcs:ignore WordPress.Security.EscapeOutput
								$s['image'],
								'ltist-wide',
								array(
									'sizes'         => '100vw',
									'loading'       => false,
									'fetchpriority' => 'high',
								)
							);
							?>
						</picture>
					</figure>
					<?php if ( $cover ) : ?>
						<?php // Hold the opening until the photo has arrived; the text waits a second at most. ?>
						<script>
							(function (hero) {
								var img = hero && hero.querySelector('.ltist-hero-split__media img');
								if (!img || !img.decode) {
									return;
								}
								var go = function (name) {
									return function () {
										hero.removeAttribute(name);
									};
								};
								hero.setAttribute('data-ltist-wait-photo', '');
								hero.setAttribute('data-ltist-wait-text', '');
								img.decode().catch(function () {}).then(function () {
									requestAnimationFrame(function () {
										go('data-ltist-wait-photo')();
										go('data-ltist-wait-text')();
									});
								});
								setTimeout(go('data-ltist-wait-text'), 1000);
							})(document.currentScript && document.currentScript.closest('.ltist-hero-split'));
						</script>
					<?php endif; ?>
				<?php endif; ?>
				<div>
					<h1 id="<?php echo esc_attr( $title ); ?>"><?php echo self::rich( $s['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1>
					<p class="ltist-hero-split__lede"><?php echo self::rich( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<form class="ltist-finder__form" action="<?php echo esc_url( $tours ? get_permalink( $tours ) : LTIST_Languages::home() ); ?>" method="get" aria-label="<?php esc_attr_e( 'Find a tour', 'localtour' ); ?>">
						<div class="ltist-field">
							<label for="<?php echo esc_attr( $this->dom_id( 'type' ) ); ?>"><?php esc_html_e( 'Trip type', 'localtour' ); ?></label>
							<select id="<?php echo esc_attr( $this->dom_id( 'type' ) ); ?>" name="type">
								<option value=""><?php esc_html_e( 'All tours', 'localtour' ); ?></option>
								<?php foreach ( LTIST_Tours::categories() as $term ) : ?>
									<option value="<?php echo esc_attr( LTIST_Languages::term_key( $term ) ); ?>"><?php echo esc_html( $term->name ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="ltist-field">
							<label for="<?php echo esc_attr( $this->dom_id( 'date' ) ); ?>"><?php esc_html_e( 'Date', 'localtour' ); ?></label>
							<input id="<?php echo esc_attr( $this->dom_id( 'date' ) ); ?>" name="date" type="date" min="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>">
						</div>
						<button class="ltist-btn ltist-btn--primary ltist-btn--lg" type="submit"><?php esc_html_e( 'Find tours', 'localtour' ); ?></button>
					</form>
					<?php if ( $phone ) : ?>
						<p class="ltist-hero-split__contact">
							<?php
							printf(
								/* translators: 1: opening WhatsApp link, 2: closing link, 3: phone number link. */
								esc_html__( 'Prefer to talk first? %1$sMessage us on WhatsApp%2$s or call %3$s.', 'localtour' ),
								'<a href="' . esc_url( ltist_whatsapp_url( $phone ) ) . '">',
								'</a>',
								'<a href="' . esc_url( ltist_tel_url( $phone ) ) . '">' . esc_html( $phone ) . '</a>'
							);
							?>
						</p>
					<?php endif; ?>
					<?php if ( ltist_company( 'licence_no' ) ) : ?>
						<?php /* translators: %s: licence number. */ ?>
						<p class="ltist-licence ltist-hero-split__licence"><?php ltist_icon( 'i-shield' ); ?><?php echo esc_html( sprintf( __( 'TÜRSAB A Group licence %s', 'localtour' ), ltist_company( 'licence_no' ) ) ); ?></p>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}
}
