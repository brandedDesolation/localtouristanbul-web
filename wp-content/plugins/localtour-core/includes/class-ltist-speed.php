<?php
/**
 * Speed: leave out scripts and styles our pages do not use.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Speed {

	/** Settings of the page container as "wp ltist import" builds it. */
	const CONTAINER = array( 'content_width', 'html_tag', '_element_id', 'padding', 'flex_gap' );

	public static function init(): void {
		// WordPress' emoji script and style; phones and computers have their own emoji.
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		add_filter( 'emoji_svg_url', '__return_false' );

		// WooCommerce follows each visitor with cookies to show where orders come from. Analytics does that, with consent.
		add_filter( 'pre_option_woocommerce_feature_order_attribution_enabled', static fn(): string => 'no' );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'trim' ), 1000 );
		add_action( 'wp_footer', array( __CLASS__, 'trim' ), 19 ); // Elementor adds its scripts late; they are printed at 20.
	}

	/** Remove what the current page does not need. */
	public static function trim(): void {
		// The language switcher is ours.
		wp_dequeue_style( 'pll-language-switcher' );
		wp_dequeue_style( 'pll-navigation-language-switcher' );

		if ( function_exists( 'is_product' ) && is_product() ) {
			wp_dequeue_style( 'wp-block-library' );
		}
		if ( ! is_singular() || ! self::plain( (int) get_queried_object_id() ) ) {
			return;
		}
		wp_dequeue_style( 'wp-block-library' );
		foreach ( array( wp_scripts(), wp_styles() ) as $assets ) {
			foreach ( $assets->queue as $handle ) {
				if ( str_contains( (string) ( $assets->registered[ $handle ]->src ?? '' ), '/elementor/' ) ) {
					$assets->dequeue( $handle );
				}
			}
		}
	}

	/**
	 * Built only from our own sections, without extra Elementor styling. Such a page needs nothing from Elementor
	 * on the site. As soon as somebody adds another widget, a background or an animation, it loads Elementor again.
	 */
	private static function plain( int $page ): bool {
		if ( is_admin() || is_preview() || ! class_exists( '\Elementor\Plugin' ) || \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
			return false;
		}
		$elements = json_decode( (string) get_post_meta( $page, '_elementor_data', true ), true );
		return is_array( $elements ) && $elements && self::plain_elements( $elements );
	}

	private static function plain_elements( array $elements ): bool {
		foreach ( $elements as $element ) {
			$settings = array_filter( (array) ( $element['settings'] ?? array() ) );
			if ( 'container' === $element['elType'] ) {
				$sides = array_intersect_key( (array) ( $settings['padding'] ?? array() ), array_flip( array( 'top', 'right', 'bottom', 'left' ) ) );
				if ( array_diff( array_keys( $settings ), self::CONTAINER ) || array_filter( $sides ) || ! self::plain_elements( $element['elements'] ) ) {
					return false;
				}
				continue;
			}
			if ( ! str_starts_with( (string) ( $element['widgetType'] ?? '' ), 'ltist-' ) || preg_grep( '/^_/', array_keys( $settings ) ) ) {
				return false;
			}
		}
		return true;
	}
}
