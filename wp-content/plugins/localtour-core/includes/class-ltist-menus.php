<?php
/**
 * Adds the contact and legal pages to menus that were made before these pages existed.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Menus {

	/** Set on a menu once it has the pages, so that links the client removes later do not come back. */
	const DONE = '_ltist_pages';

	/** Old link => page that replaces it. */
	const REPLACE = array(
		'#contact'       => 'contact',
		'#privacy'       => 'privacy',
		'#cancellations' => 'cancellation',
	);

	/**
	 * Update one menu.
	 *
	 * @param int    $menu     Menu ID.
	 * @param string $location ltist_main or ltist_policies.
	 * @param string $lang     Language, or an empty string for the pages as they are.
	 * @param array  $titles   Titles as English => translation.
	 */
	public static function pages( int $menu, string $location, string $lang = '', array $titles = array() ): void {
		if ( get_term_meta( $menu, self::DONE, true ) ) {
			return;
		}
		$items = wp_get_nav_menu_items( $menu );
		$pages = array();
		foreach ( $items ? $items : array() as $item ) {
			$slug = 'custom' === $item->type ? ( self::REPLACE[ (string) strrchr( $item->url, '#' ) ] ?? '' ) : '';
			$id   = $slug ? self::page( $slug, $lang ) : 0;
			if ( $id ) {
				self::save( $menu, $item->ID, $id, $item->title, $item->menu_order );
			}
			$pages[] = $id ? $id : (int) $item->object_id;
		}
		$id = 'ltist_policies' === $location ? self::page( 'distance-sales', $lang ) : 0;
		if ( $id && ! in_array( $id, $pages, true ) ) {
			self::save( $menu, 0, $id, $titles['Distance sales agreement'] ?? 'Distance sales agreement', count( $pages ) + 1 );
		}
		update_term_meta( $menu, self::DONE, 1 );
		WP_CLI::log( 'Menu has the new pages: ' . wp_get_nav_menu_object( $menu )->name );
	}

	private static function page( string $slug, string $lang ): int {
		$page = get_page_by_path( $slug );
		return $page && $lang ? (int) pll_get_post( $page->ID, $lang ) : (int) ( $page->ID ?? 0 );
	}

	private static function save( int $menu, int $item, int $page, string $title, int $position ): void {
		$saved = wp_update_nav_menu_item(
			$menu,
			$item,
			array(
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $page,
				'menu-item-title'     => wp_slash( $title ),
				'menu-item-position'  => $position,
				'menu-item-status'    => 'publish',
			)
		);
		if ( is_wp_error( $saved ) ) {
			WP_CLI::error( $saved );
		}
	}
}
