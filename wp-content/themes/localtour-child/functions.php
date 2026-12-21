<?php
/**
 * Local Tour Istanbul child theme.
 * Keep this file small: custom functionality belongs in the localtour-core plugin.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'wp_enqueue_scripts', 'ltist_child_enqueue_styles' );

/**
 * Enqueue parent and child styles.
 */
function ltist_child_enqueue_styles() {
	wp_enqueue_style( 'hello-elementor', get_template_directory_uri() . '/style.css', array(), wp_get_theme( 'hello-elementor' )->get( 'Version' ) );
	wp_enqueue_style( 'localtour-child', get_stylesheet_uri(), array( 'hello-elementor' ), wp_get_theme()->get( 'Version' ) );
}
