<?php
/**
 * Look of the booking emails, and a monthly check that emails still go out (not on local sites).
 *
 * Brevo switches off an API key that has not been used for 90 days, which could happen in a quiet winter.
 * One email a month keeps the key alive, and the agency notices when it does not arrive.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Mail {

	const HOOK = 'ltist_mail_check';

	/** Settings of the emails: WooCommerce's own values => ours. A value somebody has chosen in WooCommerce stays. */
	const LOOK = array(
		'woocommerce_email_base_color'            => array( array( '#720eec', '#8526ff' ), '#A94D2B' ),
		'woocommerce_email_background_color'      => array( array( '#f7f7f7', '#ffffff' ), '#F3ECE1' ),
		'woocommerce_email_body_background_color' => array( array( '#ffffff' ), '#FBF8F3' ),
		'woocommerce_email_text_color'            => array( array( '#3c3c3c', '#1e1e1e' ), '#1F1D1A' ),
		'woocommerce_email_footer_text_color'     => array( array( '#3c3c3c', '#787c82' ), '#5E5A54' ),
		'woocommerce_email_header_image_width'    => array( array( '120' ), '240' ),
	);

	/** Hook the look of the emails. */
	private static function look(): void {
		add_filter( 'pre_option_woocommerce_feature_email_improvements_enabled', static fn(): string => 'yes' );
		foreach ( self::LOOK as $option => $values ) {
			add_filter( "option_$option", static fn( $value ) => in_array( strtolower( (string) $value ), $values[0], true ) ? $values[1] : $value );
			add_filter( "default_option_$option", static fn() => $values[1] );
		}
		$logo = static fn( $value ) => $value ? $value : set_url_scheme( get_stylesheet_directory_uri() . '/assets/img/logo.png', (string) wp_parse_url( get_option( 'home' ), PHP_URL_SCHEME ) ); // Emails sent in the background would get http.
		add_filter( 'option_woocommerce_email_header_image', $logo );
		add_filter( 'default_option_woocommerce_email_header_image', $logo );
		add_filter( 'option_woocommerce_email_footer_text', array( __CLASS__, 'footer' ) );
		// "Process your orders on the go. Get the app."
		add_filter( 'wc_get_template', static fn( $file, $name ) => 'emails/email-mobile-messaging.php' === $name ? LTIST_PATH . 'includes/empty.php' : $file, 10, 2 );
	}

	/**
	 * Company and licence under the emails, unless another text is set in WooCommerce.
	 *
	 * @param mixed $text Footer text.
	 */
	public static function footer( $text ): string {
		if ( ! str_contains( (string) $text, '{store_address}' ) && ! str_contains( (string) $text, 'Built with' ) && '' !== $text ) {
			return (string) $text;
		}
		return implode(
			'<br />',
			array(
				LTIST_Company::get( 'legal_name' ),
				/* translators: %s: licence number. */
				sprintf( __( 'TÜRSAB A Group licence %s', 'localtour' ), LTIST_Company::get( 'licence_no' ) ),
				LTIST_Company::address(),
			)
		);
	}

	public static function init(): void {
		if ( class_exists( 'WooCommerce' ) ) {
			self::look();
		}
		if ( 'local' === wp_get_environment_type() ) {
			return;
		}
		add_action( self::HOOK, array( __CLASS__, 'send' ) );
		add_action( 'wp_loaded', array( __CLASS__, 'schedule' ) );
	}

	/** Next check at 10:00 on the first day of a month, in the time zone of the site. */
	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_single_event( current_datetime()->modify( 'first day of next month' )->setTime( 10, 0 )->getTimestamp(), self::HOOK );
		}
	}

	public static function send(): bool {
		$text = __( "This email is sent on the first day of every month to show that the website can send emails.\n\nIf it does not arrive one month, booking confirmations may not arrive either: please tell the person who looks after the website.\n\nNothing else to do.", 'localtour' );
		return wp_mail( LTIST_Company::get( 'email' ), __( 'Monthly check: website emails work', 'localtour' ), $text );
	}
}
