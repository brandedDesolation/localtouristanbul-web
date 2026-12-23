<?php
/**
 * One large photo beside a few short points.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Why extends LTIST_Widget {

	public function get_name() {
		return 'ltist-why';
	}

	public function get_title() {
		return __( 'Photo with points', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$this->control( 'text', __( 'Text', 'localtour' ), 'textarea' );
		$this->control( 'image', __( 'Photo', 'localtour' ), 'media' );
		$points = new \Elementor\Repeater();
		$points->add_control( 'title', self::field( __( 'Title', 'localtour' ) ) );
		$points->add_control( 'text', self::field( __( 'Text', 'localtour' ), 'textarea' ) );
		$this->add_control(
			'points',
			array(
				'label'       => __( 'Points', 'localtour' ),
				'type'        => \Elementor\Controls_Manager::REPEATER,
				'fields'      => $points->get_controls(),
				'title_field' => '{{{ title }}}',
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container ltist-why">
				<figure class="ltist-why__media"><?php echo self::image( $s['image'], 'ltist-tall', array( 'sizes' => '(min-width: 64rem) 50vw, 100vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></figure>
				<div>
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
					<p class="ltist-why__lede"><?php echo self::rich( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
					<ul class="ltist-why__list">
						<?php foreach ( (array) $s['points'] as $point ) : ?>
							<li>
								<h3><?php echo esc_html( $point['title'] ); ?></h3>
								<p><?php echo self::rich( $point['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</section>
		<?php
	}
}
