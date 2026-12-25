<?php
/**
 * Guest reviews from the tour pages, newest first.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Reviews extends LTIST_Widget {

	public function get_name() {
		return 'ltist-reviews';
	}

	public function get_title() {
		return __( 'Reviews', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$this->add_control(
			'note',
			array(
				'type' => \Elementor\Controls_Manager::RAW_HTML,
				'raw'  => esc_html__( 'The reviews are on the product screen of each tour and in the menu Reviews. Very long ones are only shown on the tour page.', 'localtour' ),
			)
		);
		$this->end_controls_section();
	}

	protected function render() {
		$s       = $this->get_settings_for_display();
		$title   = $this->dom_id( 'title' );
		$reviews = LTIST_Tours::reviews( 6, 650 );
		if ( ! $reviews ) {
			return;
		}
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				</div>
				<?php LTIST_Tours::review_list( $reviews ); ?>
				<?php LTIST_Reviews::button(); ?>
			</div>
		</section>
		<?php
	}
}
