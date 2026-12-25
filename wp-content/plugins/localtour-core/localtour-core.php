<?php
/**
 * Plugin Name: Local Tour Istanbul Core
 * Description: Custom functionality for localtouristanbul.com (tours, redirects, schema).
 * Version:     0.1.0
 * Requires PHP: 8.2
 * Requires Plugins: woocommerce, elementor
 * Text Domain: localtour
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

define( 'LTIST_VERSION', '0.1.0' );
define( 'LTIST_PATH', plugin_dir_path( __FILE__ ) );
define( 'LTIST_URL', plugin_dir_url( __FILE__ ) );

// The theme defines empty versions while this plugin is off; they are still loaded in the request that activates it.
if ( ! function_exists( 'ltist_company' ) ) {
	require_once LTIST_PATH . 'includes/functions.php';
}
require_once LTIST_PATH . 'includes/class-ltist-company.php';
require_once LTIST_PATH . 'includes/class-ltist-languages.php';
require_once LTIST_PATH . 'includes/class-ltist-legal.php';
require_once LTIST_PATH . 'includes/class-ltist-images.php';
require_once LTIST_PATH . 'includes/class-ltist-video.php';
require_once LTIST_PATH . 'includes/class-ltist-tours.php';
require_once LTIST_PATH . 'includes/class-ltist-guides.php';
require_once LTIST_PATH . 'includes/class-ltist-requests.php';
require_once LTIST_PATH . 'includes/class-ltist-reviews.php';
require_once LTIST_PATH . 'includes/class-ltist-iyzico.php';
require_once LTIST_PATH . 'includes/class-ltist-booking.php';
require_once LTIST_PATH . 'includes/class-ltist-seo.php';
require_once LTIST_PATH . 'includes/class-ltist-staging.php';
require_once LTIST_PATH . 'includes/class-ltist-mail.php';
require_once LTIST_PATH . 'includes/class-ltist-speed.php';
require_once LTIST_PATH . 'includes/class-ltist-elementor.php';
require_once LTIST_PATH . 'includes/class-ltist-plugin.php';

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	require_once LTIST_PATH . 'includes/class-ltist-menus.php';
	require_once LTIST_PATH . 'includes/class-ltist-import.php';
	require_once LTIST_PATH . 'includes/class-ltist-import-languages.php';
	require_once LTIST_PATH . 'includes/class-ltist-cli.php';
	WP_CLI::add_command( 'ltist', 'LTIST_CLI' );
}

add_action( 'plugins_loaded', array( 'LTIST_Plugin', 'instance' ) );
