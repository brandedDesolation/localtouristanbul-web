<?php
/**
 * Guides with photo, name and languages. The content comes from Guides in the admin.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Guides extends LTIST_Widget {

	public function get_name() {
		return 'ltist-guides';
	}

	public function get_title() {
		return __( 'Guides', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ), 'text', __( 'Our guides', 'localtour' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$guides = LTIST_Guides::all();
		if ( ! $guides ) {
			return;
		}
		$s     = $this->get_settings_for_display();
		$title = $this->dom_id( 'title' );
		$page  = LTIST_Languages::page( 'guides' );
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				</div>
				<ul class="ltist-guides ltist-guides--wide">
					<?php foreach ( $guides as $guide ) : ?>
						<?php LTIST_Guides::item( $guide ); ?>
					<?php endforeach; ?>
				</ul>
				<?php if ( $page ) : ?>
					<p><a class="ltist-link-arrow" href="<?php echo esc_url( get_permalink( $page ) ); ?>"><span><?php esc_html_e( 'All guides', 'localtour' ); ?></span><svg class="ltist-icon" aria-hidden="true"><use href="#i-next"/></svg></a></p>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}
}
