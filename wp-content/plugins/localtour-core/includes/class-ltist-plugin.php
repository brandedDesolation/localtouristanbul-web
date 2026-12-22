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
		add_action( 'init', array( $this, 'load_textdomain' ) );
		LTIST_Company::init();
		LTIST_Images::init();
		LTIST_Guides::init();
		LTIST_Requests::init();
		if ( class_exists( 'WooCommerce' ) ) {
			LTIST_Tours::init();
			LTIST_Booking::init();
			LTIST_Elementor::init();
		}
	}

	public function load_textdomain(): void {
		load_plugin_textdomain( 'localtour', false, dirname( plugin_basename( LTIST_PATH . 'localtour-core.php' ) ) . '/languages' );
	}
}
