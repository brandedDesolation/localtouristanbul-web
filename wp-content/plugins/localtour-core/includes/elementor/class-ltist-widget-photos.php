<?php
/**
 * A row of photos to swipe through. The description of each photo comes from the media library.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Photos extends LTIST_Widget {

	public function get_name() {
		return 'ltist-photos';
	}

	public function get_title() {
		return __( 'Photo row', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$items = new \Elementor\Repeater();
		$items->add_control( 'image', self::field( __( 'Photo', 'localtour' ), 'media' ) );
		$this->add_control(
			'items',
			array(
				'label'  => __( 'Photos', 'localtour' ),
				'type'   => \Elementor\Controls_Manager::REPEATER,
				'fields' => $items->get_controls(),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s      = $this->get_settings_for_display();
		$title  = $this->dom_id( 'title' );
		$track  = $this->dom_id( 'track' );
		$photos = array_filter( array_map( static fn( array $item ): string => self::image( $item['image'] ?? null, 'ltist-card', array( 'sizes' => '(min-width: 72rem) 22rem, (min-width: 48rem) 40vw, 82vw' ) ), (array) $s['items'] ) );
		if ( ! $photos ) {
			return;
		}
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
					<div class="ltist-carousel__controls" data-ltist-controls="<?php echo esc_attr( $track ); ?>">
						<button class="ltist-icon-btn" type="button" data-ltist-prev aria-controls="<?php echo esc_attr( $track ); ?>"><svg class="ltist-icon" aria-hidden="true"><use href="#i-prev"/></svg><span class="ltist-visually-hidden"><?php esc_html_e( 'Previous photos', 'localtour' ); ?></span></button>
						<button class="ltist-icon-btn" type="button" data-ltist-next aria-controls="<?php echo esc_attr( $track ); ?>"><svg class="ltist-icon" aria-hidden="true"><use href="#i-next"/></svg><span class="ltist-visually-hidden"><?php esc_html_e( 'Next photos', 'localtour' ); ?></span></button>
					</div>
				</div>
				<div class="ltist-carousel">
					<ul class="ltist-carousel__track ltist-photos" id="<?php echo esc_attr( $track ); ?>" aria-labelledby="<?php echo esc_attr( $title ); ?>" tabindex="0">
						<?php foreach ( $photos as $photo ) : ?>
							<li><?php echo $photo; // phpcs:ignore WordPress.Security.EscapeOutput -- from wp_get_attachment_image(). ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</section>
		<?php
	}
}
