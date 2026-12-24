<?php
/**
 * Company details from Settings > Local Tour.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Company extends LTIST_Widget {

	public function get_name() {
		return 'ltist-company';
	}

	public function get_title() {
		return __( 'Company details', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$title = $this->dom_id( 'title' );
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $this->get_settings_for_display( 'title' ) ); ?></h2>
				</div>
				<div class="ltist-prose">
					<?php echo LTIST_Company::table(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>
			</div>
		</section>
		<?php
	}
}
