<?php
/**
 * Dark band with photo links, e.g. cruise and layover tours.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Band extends LTIST_Widget {

	public function get_name() {
		return 'ltist-band';
	}

	public function get_title() {
		return __( 'Dark band with photo links', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$this->control( 'text', __( 'Text', 'localtour' ), 'textarea' );
		$items = new \Elementor\Repeater();
		$items->add_control( 'image', self::field( __( 'Photo', 'localtour' ), 'media' ) );
		$items->add_control( 'image2', self::field( __( 'Small photo', 'localtour' ), 'media' ) );
		$items->add_control( 'image3', self::field( __( 'Second small photo', 'localtour' ), 'media' ) );
		$items->add_control( 'title', self::field( __( 'Title', 'localtour' ) ) );
		$items->add_control( 'text', self::field( __( 'Text', 'localtour' ), 'textarea' ) );
		$items->add_control( 'link_text', self::field( __( 'Link text', 'localtour' ) ) );
		$items->add_control( 'link', self::field( __( 'Link', 'localtour' ), 'url' ) );
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Links', 'localtour' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $items->get_controls(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		?>
		<section class="ltist-band ltist-on-dark ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				<p class="ltist-band__lede"><?php echo self::rich( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<div class="ltist-band__grid">
					<?php
					foreach ( (array) $s['items'] as $item ) :
						$small = array_filter( array( self::image( $item['image2'] ?? null, 'ltist-feature-sm', array( 'sizes' => '(min-width: 48rem) 20vw, 50vw' ) ), self::image( $item['image3'] ?? null, 'ltist-feature-sm', array( 'sizes' => '(min-width: 48rem) 20vw, 50vw' ) ) ) );
						?>
						<a class="ltist-feature" href="<?php echo esc_url( $item['link']['url'] ?? '' ); ?>">
							<span class="ltist-feature__media"><?php echo self::image( $item['image'], 'ltist-feature', array( 'sizes' => '(min-width: 48rem) 50vw, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
							<?php if ( $small ) : ?>
								<span class="ltist-feature__more">
									<?php foreach ( $small as $photo ) : ?>
										<span class="ltist-feature__media"><?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput -- from wp_get_attachment_image(). ?></span>
									<?php endforeach; ?>
								</span>
							<?php endif; ?>
							<div class="ltist-feature__text">
								<h3><?php echo esc_html( $item['title'] ); ?></h3>
								<p><?php echo esc_html( $item['text'] ); ?></p>
								<span class="ltist-feature__cta"><?php echo esc_html( $item['link_text'] ); ?></span>
							</div>
						</a>
					<?php endforeach; ?>
				</div>
			</div>
		</section>
		<?php
	}
}
