<?php
/**
 * Contact page: WhatsApp, phone and email beside the company details, all from Settings > Local Tour.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Widget_Contact extends LTIST_Widget {

	public function get_name() {
		return 'ltist-contact';
	}

	public function get_title() {
		return __( 'Contact', 'localtour' );
	}

	protected function register_controls() {
		$this->start();
		$this->control( 'title', __( 'Title', 'localtour' ) );
		$this->control( 'text', __( 'Text', 'localtour' ), 'textarea' );
		$this->control( 'channels', __( 'Heading above phone and email', 'localtour' ) );
		$this->control( 'company', __( 'Heading above the company details', 'localtour' ) );
		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$phone = LTIST_Company::get( 'phone' );
		$email = LTIST_Company::get( 'email' );
		?>
		<div class="ltist-container ltist-contact">
			<header class="ltist-page-head">
				<h1><?php echo esc_html( $s['title'] ); ?></h1>
				<?php if ( $s['text'] ) : ?>
					<p><?php echo self::rich( $s['text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p>
				<?php endif; ?>
			</header>
			<div class="ltist-contact__grid">
				<section>
					<h2><?php echo esc_html( $s['channels'] ); ?></h2>
					<div class="ltist-contact__actions">
						<a class="ltist-btn ltist-btn--primary ltist-btn--lg" href="<?php echo esc_url( ltist_whatsapp_url( $phone ) ); ?>"><svg class="ltist-brand-icon" aria-hidden="true" focusable="false"><use href="#i-whatsapp"/></svg><?php esc_html_e( 'Message us on WhatsApp', 'localtour' ); ?></a>
						<a class="ltist-btn ltist-btn--secondary ltist-btn--lg" href="<?php echo esc_url( ltist_tel_url( $phone ) ); ?>"><svg class="ltist-icon" aria-hidden="true" focusable="false"><use href="#i-phone"/></svg><?php echo esc_html( $phone ); ?></a>
						<a class="ltist-btn ltist-btn--secondary ltist-btn--lg" href="<?php echo esc_url( 'mailto:' . $email ); ?>"><?php echo esc_html( $email ); ?></a>
					</div>
					<?php
					if ( function_exists( 'ltist_backup_number' ) ) {
						ltist_backup_number();
					}
					?>
				</section>
				<section>
					<h2><?php echo esc_html( $s['company'] ); ?></h2>
					<?php echo LTIST_Company::table(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</section>
			</div>
		</div>
		<?php
	}
}
