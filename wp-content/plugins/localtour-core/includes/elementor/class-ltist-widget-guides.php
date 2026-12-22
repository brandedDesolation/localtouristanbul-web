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
		$page  = get_page_by_path( 'guides' );
		?>
		<section class="ltist-section" aria-labelledby="<?php echo esc_attr( $title ); ?>">
			<div class="ltist-container">
				<div class="ltist-section__head">
					<h2 id="<?php echo esc_attr( $title ); ?>"><?php echo esc_html( $s['title'] ); ?></h2>
				</div>
				<ul class="ltist-guides">
					<?php foreach ( $guides as $guide ) : ?>
						<li class="ltist-guide">
							<a class="ltist-guide__link" href="<?php echo esc_url( get_permalink( $guide ) ); ?>">
								<div class="ltist-guide__photo ltist-guide__photo--img"><?php echo get_the_post_thumbnail( $guide, 'ltist-square', array( 'sizes' => '11rem' ) ); ?></div>
								<div class="ltist-guide__text">
									<h3 class="ltist-guide__name"><?php echo esc_html( get_the_title( $guide ) ); ?></h3>
									<p><?php echo esc_html( get_post_meta( $guide->ID, '_ltist_languages', true ) ); ?></p>
								</div>
							</a>
						</li>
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
