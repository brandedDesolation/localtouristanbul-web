<?php
/**
 * Main plugin class. Modules (tours, redirects, schema, booking) are registered here.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Plugin {

	private static ?LTIST_Plugin $instance = null;

	public static function instance(): LTIST_Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'load_textdomain' ), 0 );
		add_action( 'change_locale', array( $this, 'load_textdomain' ) );
		LTIST_Company::init();
		LTIST_Languages::init();
		LTIST_Legal::init();
		LTIST_Images::init();
		LTIST_Guides::init();
		LTIST_Requests::init();
		LTIST_SEO::init();
		LTIST_Staging::init();
		LTIST_Mail::init();
		LTIST_Speed::init();
		if ( class_exists( 'WooCommerce' ) ) {
			LTIST_Tours::init();
			LTIST_Reviews::init();
			LTIST_Booking::init();
			LTIST_Elementor::init();
		}
	}

	/** The theme shares this text domain, and WordPress would look for the files there, so they are loaded by path. */
	public function load_textdomain(): void {
		$file = LTIST_PATH . 'languages/localtour-' . determine_locale() . '.mo';
		if ( is_readable( $file ) ) {
			load_textdomain( 'localtour', $file, determine_locale() );
		}
	}
}
