<?php
/**
 * Image sizes used by the design, and WebP for every generated size.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Images {

	public static function init(): void {
		add_action( 'after_setup_theme', array( __CLASS__, 'sizes' ) );
		add_filter( 'image_editor_output_format', array( __CLASS__, 'webp' ) );
		add_filter( 'wp_editor_set_quality', array( __CLASS__, 'quality' ), 10, 2 );
	}

	/** Pairs share a shape, so WordPress puts both in srcset. */
	public static function sizes(): void {
		add_image_size( 'ltist-thumb', 240, 180, true );
		add_image_size( 'ltist-card', 640, 480, true );
		add_image_size( 'ltist-card-lg', 960, 720, true );
		add_image_size( 'ltist-wide', 1200, 600, true );
		add_image_size( 'ltist-wide-sm', 800, 400, true );
		add_image_size( 'ltist-tall', 1000, 1200, true );
		add_image_size( 'ltist-tall-sm', 760, 912, true );
		add_image_size( 'ltist-feature', 1200, 800, true );
		add_image_size( 'ltist-feature-sm', 780, 520, true );
		add_image_size( 'ltist-square', 480, 480, true );
	}

	public static function webp( array $formats ): array {
		$formats['image/jpeg'] = 'image/webp';
		return $formats;
	}

	public static function quality( int $quality, string $mime ): int {
		return 'image/webp' === $mime ? 72 : $quality;
	}
}
