<?php
/**
 * How a booking works, in a few short steps.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Steps extends LTIST_Widget {

	public function get_name() {
		return 'ltist-steps';
	}

	public function get_title() {
		return __( 'Steps', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$items = new \Elementor\Repeater();
		$items->add_control( 'title', self::field( __( 'Title', 'localtour' ) ) );
		$items->add_control( 'text', self::field( __( 'Text', 'localtour' ), 'textarea' ) );
		$this->add_control(
			'items',
			array(
				'label'       => __( 'Steps', 'localtour' ),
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
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				</div>
				<ol class="ltist-steps">
					<?php foreach ( (array) $s['items'] as $item ) : ?>
						<li>
							<h3><?php echo esc_html( LTIST_Company::fill( (string) $item['title'] ) ); ?></h3>
							<p><?php echo self::rich( $item['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
						</li>
					<?php endforeach; ?>
				</ol>
			</div>
		</section>
		<?php
	}
}
