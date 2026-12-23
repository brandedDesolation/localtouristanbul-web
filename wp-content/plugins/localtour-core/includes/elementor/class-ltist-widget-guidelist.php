<?php
/**
 * Guides page: every guide with photo, languages and bio.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Guidelist extends LTIST_Widget {

	public function get_name() {
		return 'ltist-guidelist';
	}

	public function get_title() {
		return __( 'Guide list', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ), 'text', __( 'Guides', 'localtour' ) );
		$this->control( 'text', __( 'Text', 'localtour' ), 'textarea' );
		$this->end_controls_section();
	}

	protected function render() {
		$s = $this->get_settings_for_display();
		?>
		<div class="ltist-container">
			<header class="ltist-page-head">
				<h1><?php echo esc_html( $s['title'] ); ?></h1>
				<?php if ( $s['text'] ) : ?>
					<p><?php echo self::rich( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</header>
			<ul class="ltist-guides ltist-guides--page">
				<?php
				foreach ( LTIST_Guides::all() as $guide ) {
					LTIST_Guides::item( $guide, true );
				}
				?>
			</ul>
		</div>
		<?php
	}
}
