<?php
/**
 * WP-CLI: wp ltist setup, wp ltist import, wp ltist languages, wp ltist seo
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_CLI {

	/**
	 * Create the pages and menus the theme expects and set the Elementor colours.
	 *
	 * Safe to run again: existing pages are left as they are, and menus only get links to new pages once.
	 *
	 * @when after_wp_load
	 */
	public function setup(): void {
		$pages = array();
		foreach ( array(
			'home'           => 'Home',
			'tours'          => 'Tours',
			'guides'         => 'Guides',
			'terms'          => 'Terms and conditions',
			'about'          => 'About us',
			'contact'        => 'Contact',
			'privacy'        => 'Privacy policy',
			'distance-sales' => 'Distance sales agreement',
			'cancellation'   => 'Cancellation and refund policy',
		) as $slug => $title ) {
			$page = get_page_by_path( $slug );
			if ( ! $page ) {
				$id = wp_insert_post(
					array(
						'post_type'   => 'page',
						// The legal pages wait for the lawyer's texts.
						'post_status' => isset( LTIST_Legal::PAGES[ $slug ] ) ? 'draft' : 'publish',
						'post_name'   => $slug,
						'post_title'  => $title,
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					WP_CLI::error( $id );
				}
				WP_CLI::log( "Page created: $slug" );
				$page = get_post( $id );
			}
			$pages[ $slug ] = $page->ID;
		}

		if ( 'page' !== get_option( 'show_on_front' ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $pages['home'] );
			WP_CLI::log( 'Front page set.' );
		}
		if ( ! get_option( 'permalink_structure' ) ) {
			$GLOBALS['wp_rewrite']->set_permalink_structure( '/%postname%/' );
			flush_rewrite_rules();
		}

		// Without the domain, so the links survive a move from local to staging to live.
		$tours = wp_make_link_relative( get_permalink( $pages['tours'] ) );
		$this->menu(
			'Main menu',
			'ltist_main',
			array(
				array( 'Tours', $pages['tours'] ),
				array( 'Shore excursions', add_query_arg( 'type', 'shore', $tours ) ),
				array( 'Layover', add_query_arg( 'type', 'layover', $tours ) ),
				array( 'Guides', $pages['guides'] ),
				array( 'Custom tour', '#custom-tour' ),
				array( 'Contact', $pages['contact'] ),
			)
		);
		$this->menu(
			'Policies',
			'ltist_policies',
			array(
				array( 'Terms and conditions', $pages['terms'] ),
				array( 'Privacy', $pages['privacy'] ),
				array( 'Cancellation policy', $pages['cancellation'] ),
				array( 'Distance sales agreement', $pages['distance-sales'] ),
			)
		);
		$this->woocommerce();
		$this->elementor();
		WP_CLI::success( 'Site set up.' );
	}

	/**
	 * Create a menu and assign it, unless the location already has one.
	 *
	 * @param string $name     Menu name.
	 * @param string $location Theme location.
	 * @param array  $items    Items as array( title, page ID or URL ).
	 */
	private function menu( string $name, string $location, array $items ): void {
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		if ( ! empty( $locations[ $location ] ) && wp_get_nav_menu_object( $locations[ $location ] ) ) {
			LTIST_Menus::pages( (int) $locations[ $location ], $location );
			return;
		}
		$menu = wp_get_nav_menu_object( $name );
		$id   = $menu ? $menu->term_id : wp_create_nav_menu( $name );
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id );
		}
		if ( ! $menu ) {
			foreach ( $items as $item ) {
				$args = is_int( $item[1] )
					? array(
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => 'page',
						'menu-item-object-id' => $item[1],
					)
					: array(
						'menu-item-type' => 'custom',
						'menu-item-url'  => $item[1],
					);
				wp_update_nav_menu_item(
					$id,
					0,
					$args + array(
						'menu-item-title'  => $item[0],
						'menu-item-status' => 'publish',
					)
				);
			}
		}
		LTIST_Menus::pages( (int) $id, $location );
		$locations[ $location ] = $id;
		set_theme_mod( 'nav_menu_locations', $locations );
		WP_CLI::log( "Menu ready: $name" );
	}

	/**
	 * Import the tours, guides and home page. Run "wp ltist setup" first.
	 *
	 * Safe to run again: tours, guides and pages that exist are left as they are.
	 *
	 * @when after_wp_load
	 */
	public function import(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			WP_CLI::error( 'WooCommerce is not active.' );
		}
		LTIST_Import::run();
		WP_CLI::success( 'Import finished.' );
	}

	/**
	 * Add Spanish, German, Portuguese and Japanese with their first translations. Needs Polylang.
	 *
	 * Safe to run again: translations that exist are left as they are.
	 *
	 * @when after_wp_load
	 */
	public function languages(): void {
		LTIST_Import_Languages::run();
		WP_CLI::success( 'Languages ready.' );
	}

	/**
	 * First Yoast SEO settings, titles and descriptions. Run after "wp ltist languages".
	 *
	 * Safe to run again: titles and descriptions that exist are left as they are.
	 *
	 * @when after_wp_load
	 */
	public function seo(): void {
		LTIST_SEO::setup();
		WP_CLI::success( 'SEO settings ready.' );
	}

	/** Prices in whole US dollars, and tour pages at /tour/<slug> like on the old site. */
	private function woocommerce(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			WP_CLI::log( 'WooCommerce is not active, shop settings skipped.' );
			return;
		}
		// WooCommerce hides products behind a "coming soon" page on new sites; staging has its own password.
		if ( 'no' !== get_option( 'woocommerce_coming_soon' ) ) {
			update_option( 'woocommerce_coming_soon', 'no' );
			WP_CLI::log( 'WooCommerce "coming soon" page switched off.' );
		}
		// Bookings are for days in Istanbul, and the shop is in Türkiye.
		if ( ! get_option( 'timezone_string' ) && ! (float) get_option( 'gmt_offset' ) ) {
			update_option( 'timezone_string', 'Europe/Istanbul' );
		}
		if ( 'US:CA' === get_option( 'woocommerce_default_country' ) ) {
			update_option( 'woocommerce_default_country', 'TR' );
			update_option( 'woocommerce_default_customer_address', '' );
		}
		$terms = get_page_by_path( 'terms' );
		if ( $terms && ! get_option( 'woocommerce_terms_page_id' ) ) {
			update_option( 'woocommerce_terms_page_id', $terms->ID );
		}
		// The classic checkout works with our payment method and needs far less script than the block.
		$checkout = get_post( (int) get_option( 'woocommerce_checkout_page_id' ) );
		if ( $checkout && has_block( 'woocommerce/checkout', $checkout ) ) {
			wp_update_post(
				array(
					'ID'           => $checkout->ID,
					'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
				)
			);
			WP_CLI::log( 'Checkout page set.' );
		}
		$links = (array) get_option( 'woocommerce_permalinks', array() );
		if ( '/tour' !== ( $links['product_base'] ?? '' ) ) {
			$links['product_base'] = '/tour';
			update_option( 'woocommerce_permalinks', $links );
			update_option( 'woocommerce_currency', 'USD' );
			update_option( 'woocommerce_price_num_decimals', '0' );
			update_option( 'woocommerce_enable_coupons', 'no' );
			delete_option( 'rewrite_rules' );
			WP_CLI::log( 'Shop currency and tour addresses set.' );
		}
	}

	/** Brand colours and fonts as Elementor globals; the theme, not Elementor, sets the default fonts and colours. */
	private function elementor(): void {
		if ( ! class_exists( '\Elementor\Plugin' ) ) {
			WP_CLI::log( 'Elementor is not active, colours skipped.' );
			return;
		}
		update_option( 'elementor_disable_color_schemes', 'yes' );
		update_option( 'elementor_disable_typography_schemes', 'yes' );

		$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
		if ( ! $kit || ! $kit->get_id() ) {
			WP_CLI::warning( 'No Elementor kit found, colours skipped.' );
			return;
		}
		$color = static fn( string $id, string $title, string $hex ): array => array(
			'_id'   => $id,
			'title' => $title,
			'color' => $hex,
		);
		$font  = static fn( string $id, string $title, string $family, string $weight ): array => array(
			'_id'                    => $id,
			'title'                  => $title,
			'typography_typography'  => 'custom',
			'typography_font_family' => $family,
			'typography_font_weight' => $weight,
		);
		$kit->update_settings(
			array(
				'system_typography' => array(
					$font( 'primary', 'Headings', 'Spectral', '300' ),
					$font( 'secondary', 'Small headings', 'Spectral', '400' ),
					$font( 'text', 'Text', 'Hanken Grotesk', '400' ),
					$font( 'accent', 'Buttons', 'Hanken Grotesk', '600' ),
				),
				'system_colors'     => array(
					$color( 'primary', 'Ink', '#1F1D1A' ),
					$color( 'secondary', 'Sea', '#1F4E4F' ),
					$color( 'text', 'Ink soft', '#5E5A54' ),
					$color( 'accent', 'Brick', '#A94D2B' ),
				),
				'custom_colors'     => array(
					$color( 'ltstone', 'Stone', '#F3ECE1' ),
					$color( 'ltpaper', 'Paper', '#FBF8F3' ),
					$color( 'ltline', 'Line', '#E2D9CB' ),
					$color( 'ltsaffr', 'Saffron', '#D9B45A' ),
				),
			)
		);
		\Elementor\Plugin::$instance->files_manager->clear_cache();
		WP_CLI::log( 'Elementor colours and fonts set.' );
	}
}
