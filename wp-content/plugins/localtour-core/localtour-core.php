<?php
/**
 * Plugin Name: Local Tour Istanbul Core
 * Description: Custom functionality for localtouristanbul.com (tours, redirects, schema).
 * Version:     0.1.0
 * Requires PHP: 8.2
 * Text Domain: localtour
 */

defined( 'ABSPATH' ) || exit;

define( 'LTIST_VERSION', '0.1.0' );
define( 'LTIST_PATH', plugin_dir_path( __FILE__ ) );
define( 'LTIST_URL', plugin_dir_url( __FILE__ ) );

require_once LTIST_PATH . 'includes/class-ltist-plugin.php';

add_action( 'plugins_loaded', array( 'LTIST_Plugin', 'instance' ) );
