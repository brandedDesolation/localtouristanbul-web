<?php
/**
 * Pages for the legal texts: privacy, distance sales agreement, cancellation and refund.
 *
 * They stay drafts until the lawyer's texts are in. Until then links lead to the matching section
 * of the terms page, or are left out. Publishing a page is enough to put it into the footer and the checkout.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Legal {

	/** English address of each page => section of the terms page that stands in for it. */
	const PAGES = array(
		'privacy'        => 'privacy',
		'distance-sales' => '',
		'cancellation'   => 'cancellations',
	);

	public static function init(): void {
		add_filter( 'wp_nav_menu_objects', array( __CLASS__, 'menu' ) );
		add_filter( 'woocommerce_get_terms_and_conditions_checkbox_text', array( __CLASS__, 'checkbox' ) );
		add_filter( 'woocommerce_privacy_policy_page_id', array( __CLASS__, 'privacy_page' ) );
	}

	/**
	 * WooCommerce prints the privacy line at checkout only when a privacy page is set, and the one in
	 * Settings > Privacy has no translations. The text and link of the line are ours, see LTIST_Booking::privacy().
	 *
	 * @param int $id Page from Settings > Privacy.
	 */
	public static function privacy_page( $id ): int {
		$page = LTIST_Languages::page( 'privacy' );
		return $page ? $page->ID : (int) $id;
	}

	/** Address of a legal page: in the current language, else in English, else the section of the terms page, else empty. */
	public static function url( string $slug ): string {
		$page = get_page_by_path( $slug );
		foreach ( $page ? array( LTIST_Languages::page_id( $page->ID ), $page->ID ) : array() as $id ) {
			if ( 'publish' === get_post_status( $id ) ) {
				return (string) get_permalink( $id );
			}
		}
		$anchor = self::PAGES[ $slug ] ?? '';
		$terms  = $anchor ? LTIST_Languages::page( 'terms' ) : null;
		return $terms && 'publish' === $terms->post_status ? get_permalink( $terms ) . '#' . $anchor : '';
	}

	/**
	 * Menu links to pages that are not published go to what stands in for them, or are left out.
	 *
	 * @param array $items Menu items.
	 */
	public static function menu( $items ): array {
		foreach ( $items as $i => $item ) {
			if ( 'post_type' !== $item->type || 'page' !== $item->object || 'publish' === get_post_status( (int) $item->object_id ) ) {
				continue;
			}
			$slug = (string) get_post_field( 'post_name', LTIST_Languages::source( (int) $item->object_id ) );
			$url  = isset( self::PAGES[ $slug ] ) ? self::url( $slug ) : '';
			if ( $url ) {
				$item->url = $url;
			} else {
				unset( $items[ $i ] );
			}
		}
		return $items;
	}

	/**
	 * The box guests tick before paying also names the distance sales agreement once it is published.
	 *
	 * @param string $text WooCommerce's text, with [terms] for the link to the terms page.
	 */
	public static function checkbox( $text ): string {
		$url = self::url( 'distance-sales' );
		if ( ! $url ) {
			return (string) $text;
		}
		return sprintf(
			/* translators: 1: link "terms and conditions", 2: link "distance sales agreement". */
			__( 'I have read and agree to the %1$s and the %2$s', 'localtour' ),
			'[terms]',
			'<a href="' . esc_url( $url ) . '" target="_blank">' . esc_html__( 'distance sales agreement', 'localtour' ) . '</a>'
		);
	}
}
