<?php
/**
 * Languages (Polylang). English is the source: price, duration, photos and status of a tour are
 * copied to its translations. Without Polylang everything here answers for one language.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Languages {

	/** Tour fields that are the same in every language. */
	const SHARED = array(
		'_ltist_type',
		'_ltist_guests',
		'_ltist_duration',
		'_ltist_duration_unit',
		'_ltist_guide',
		'_ltist_vehicle',
		'_ltist_price_basis',
		'_ltist_group_max',
		'_ltist_tiers',
		'_ltist_child_price',
		'_ltist_child_ages',
		'_ltist_extra',
		'_ltist_video',
		'_ltist_reviews',
	);

	/** Settings with text guests read. Translated under Languages > Translations. */
	const SETTINGS = array( 'custom', 'cancel', 'cancel_short', 'cancel_note', 'vehicle' );

	private static bool $copying = false;

	/** Order whose emails are being sent. */
	private static ?WC_Order $order = null;

	/** One entry per open setup_locale() call: whether the locale was really switched. */
	private static array $switched = array();

	private static bool $agency_email = false;

	public static function init(): void {
		add_filter( 'pll_get_post_types', array( __CLASS__, 'post_types' ), 10, 2 );
		add_filter( 'pll_get_taxonomies', array( __CLASS__, 'taxonomies' ), 10, 2 );
		add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'alt' ) );
		add_action( 'init', array( __CLASS__, 'register_settings' ), 20 );

		if ( ! class_exists( 'WooCommerce' ) ) {
			return;
		}
		foreach ( array( 'cart', 'checkout' ) as $page ) {
			add_filter( "woocommerce_get_{$page}_page_id", array( __CLASS__, 'page_id' ) );
		}
		add_filter( 'woocommerce_get_terms_page_id', array( __CLASS__, 'page_id' ) );
		add_filter( 'woocommerce_terms_and_conditions_page_id', array( __CLASS__, 'page_id' ) );
		add_filter( 'woocommerce_ajax_get_endpoint', array( __CLASS__, 'ajax_url' ), 10, 2 );
		add_filter( 'wc_get_price_thousand_separator', static fn( $mark ) => self::number_mark( 'thousands_sep', $mark ) );
		add_filter( 'wc_get_price_decimal_separator', static fn( $mark ) => self::number_mark( 'decimal_point', $mark ) );
		add_filter( 'woocommerce_date_format', array( __CLASS__, 'date_format' ) );

		add_action( 'woocommerce_update_product', array( __CLASS__, 'copy_shared' ) );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'copy_shared' ) );
		add_action( 'wp_trash_post', array( __CLASS__, 'hide_translations' ) );
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'notice' ), 1 );

		add_action( 'woocommerce_checkout_create_order', array( __CLASS__, 'remember_language' ) );
		add_filter( 'woocommerce_email_actions', array( __CLASS__, 'watch_emails' ) );
		add_action( 'woocommerce_before_resend_order_emails', array( __CLASS__, 'email_order' ) );
		add_filter( 'woocommerce_allow_switching_email_locale', array( __CLASS__, 'email_locale' ), 10, 2 );
		add_filter( 'woocommerce_allow_restoring_email_locale', array( __CLASS__, 'email_restore' ), 10, 2 );
		add_filter( 'woocommerce_order_item_name', array( __CLASS__, 'agency_item_name' ), 10, 2 );
		add_action( 'woocommerce_before_order_itemmeta', array( __CLASS__, 'admin_item_name' ), 10, 2 );
	}

	/** Polylang is there and has languages. */
	public static function active(): bool {
		return function_exists( 'pll_default_language' ) && pll_default_language();
	}

	/**
	 * Tours and guides are translated.
	 *
	 * @param array $types    Post types.
	 * @param bool  $settings True for the list on Polylang's settings page, where the choice is not offered.
	 */
	public static function post_types( $types, $settings ): array {
		$ours = array(
			'product'          => 'product',
			LTIST_Guides::TYPE => LTIST_Guides::TYPE,
		);
		return $settings ? array_diff_key( $types, $ours ) : array_merge( $types, $ours );
	}

	/**
	 * Tour categories are translated.
	 *
	 * @param array $taxonomies Taxonomies.
	 * @param bool  $settings   True for the list on Polylang's settings page.
	 */
	public static function taxonomies( $taxonomies, $settings ): array {
		$ours = array( 'product_cat' => 'product_cat' );
		return $settings ? array_diff_key( $taxonomies, $ours ) : array_merge( $taxonomies, $ours );
	}

	/* ---------- Finding the right version ---------- */

	/** Front page in the current language. */
	public static function home(): string {
		return self::active() && pll_current_language() ? pll_home_url() : home_url( '/' );
	}

	/** A page by its English address, in the current language if it is translated. */
	public static function page( string $slug ): ?WP_Post {
		$page = get_page_by_path( $slug );
		return $page ? get_post( self::page_id( $page->ID ) ) : null;
	}

	/**
	 * The same page in the current language.
	 *
	 * @param mixed $id Page ID.
	 */
	public static function page_id( $id ): int {
		$translation = $id && self::active() && pll_current_language() ? pll_get_post( (int) $id ) : 0;
		return $translation ? (int) $translation : (int) $id;
	}

	/** The English version of a tour, or the tour itself. */
	public static function source( int $id ): int {
		$source = self::active() ? pll_get_post( $id, pll_default_language() ) : 0;
		return $source ? (int) $source : $id;
	}

	/** English address of a category, used in filters such as ?type=shore in every language. */
	public static function term_key( WP_Term $term ): string {
		$id     = self::active() ? pll_get_term( $term->term_id, pll_default_language() ) : 0;
		$source = $id && (int) $id !== $term->term_id ? get_term( (int) $id ) : $term;
		return $source instanceof WP_Term ? $source->slug : $term->slug;
	}

	/* ---------- Texts ---------- */

	public static function register_settings(): void {
		if ( ! function_exists( 'pll_register_string' ) || ! is_admin() ) {
			return;
		}
		$fields = LTIST_Company::fields();
		foreach ( self::SETTINGS as $key ) {
			pll_register_string( $fields[ $key ][0], LTIST_Company::raw( $key ), 'Local Tour', true );
		}
	}

	/** A setting in the current language. */
	public static function setting( string $key, string $value ): string {
		return ! is_admin() && self::active() && in_array( $key, self::SETTINGS, true ) ? pll__( $value ) : $value;
	}

	/**
	 * Photo descriptions of the first import are in the translation files. Others stay as written.
	 *
	 * @param array $attr Image attributes.
	 */
	public static function alt( $attr ): array {
		if ( ! empty( $attr['alt'] ) && ! is_admin() ) {
			$attr['alt'] = translate( $attr['alt'], 'localtour' ); // phpcs:ignore WordPress.WP.I18n
		}
		return $attr;
	}

	/** Thousands and decimal marks of the visitor's language. */
	private static function number_mark( string $name, $mark ): string {
		return self::active() && ! is_admin() ? (string) ( $GLOBALS['wp_locale']->number_format[ $name ] ?? $mark ) : (string) $mark;
	}

	/**
	 * Date format of the visitor's language. English follows the site setting.
	 *
	 * @param string $format Date format.
	 */
	public static function date_format( $format ): string {
		$translated = __( 'F j, Y', 'localtour' );
		return 'F j, Y' === $translated ? (string) $format : $translated;
	}

	/**
	 * Checkout requests in the background keep the language.
	 *
	 * @param string $url     Address.
	 * @param string $request WooCommerce request name.
	 */
	public static function ajax_url( $url, $request ): string {
		if ( ! self::active() || ! pll_current_language() || pll_current_language() === pll_default_language() ) {
			return (string) $url;
		}
		return add_query_arg( 'wc-ajax', $request, wp_make_link_relative( pll_home_url() ) );
	}

	/* ---------- Tours: one price for every language ---------- */

	/**
	 * Copy the shared fields from the English tour to its translations, whichever of them was saved.
	 *
	 * @param int $id Product ID.
	 */
	public static function copy_shared( $id ): void {
		if ( self::$copying || ! self::active() || ! pll_get_post_language( $id ) ) {
			return;
		}
		$source = wc_get_product( self::source( (int) $id ) );
		if ( ! $source ) {
			return;
		}
		self::$copying = true;
		foreach ( pll_get_post_translations( $source->get_id() ) as $lang => $other ) {
			$tour = (int) $other === $source->get_id() ? null : wc_get_product( $other );
			if ( ! $tour ) {
				continue;
			}
			self::copy( $source, $tour, $lang );
			$tour->save();
		}
		self::$copying = false;
	}

	/** Set the shared fields of one translation. */
	public static function copy( WC_Product $source, WC_Product $tour, string $lang ): void {
		$tour->set_status( $source->get_status() );
		$tour->set_virtual( $source->get_virtual() );
		$tour->set_menu_order( $source->get_menu_order() );
		$tour->set_regular_price( $source->get_regular_price( 'edit' ) );
		$tour->set_sale_price( $source->get_sale_price( 'edit' ) );
		$tour->set_date_on_sale_from( $source->get_date_on_sale_from( 'edit' ) );
		$tour->set_date_on_sale_to( $source->get_date_on_sale_to( 'edit' ) );
		$tour->set_image_id( $source->get_image_id( 'edit' ) );
		$tour->set_gallery_image_ids( $source->get_gallery_image_ids( 'edit' ) );
		$tour->set_category_ids( array_filter( array_map( static fn( int $term ): int => (int) pll_get_term( $term, $lang ), $source->get_category_ids( 'edit' ) ) ) );
		foreach ( self::SHARED as $key ) {
			$tour->update_meta_data( $key, $source->get_meta( $key, true, 'edit' ) );
		}
	}

	/**
	 * A tour in the bin must not stay on sale in the other languages.
	 *
	 * @param int $id Post ID.
	 */
	public static function hide_translations( $id ): void {
		if ( 'product' !== get_post_type( $id ) || ! self::active() || self::source( (int) $id ) !== (int) $id ) {
			return;
		}
		foreach ( pll_get_post_translations( $id ) as $other ) {
			if ( (int) $other !== (int) $id && 'publish' === get_post_status( $other ) ) {
				wp_update_post(
					array(
						'ID'          => $other,
						'post_status' => 'draft',
					)
				);
			}
		}
	}

	/** Tell the editor where price and photos come from. */
	public static function notice(): void {
		$source = self::source( (int) get_the_ID() );
		if ( (int) get_the_ID() === $source ) {
			return;
		}
		printf(
			'<div class="options_group"><p><strong>%s</strong> <a href="%s">%s</a></p></div>',
			esc_html__( 'This is a translation. Price, duration, guests, photos, categories and status come from the English tour; change them there.', 'localtour' ),
			esc_url( (string) get_edit_post_link( $source ) ),
			esc_html__( 'Open the English tour', 'localtour' )
		);
	}

	/* ---------- Orders and emails ---------- */

	public static function remember_language( WC_Order $order ): void {
		if ( self::active() && pll_current_language() ) {
			$order->update_meta_data( '_ltist_lang', pll_current_language() );
		}
	}

	/** Use the language of an order for the rest of the request, e.g. when the guest returns from iyzico. */
	public static function use_order_language( WC_Order $order ): void {
		$language = self::active() ? PLL()->model->get_language( (string) $order->get_meta( '_ltist_lang' ) ) : null;
		if ( $language ) {
			PLL()->curlang = $language;
		}
	}

	/**
	 * Note the order before WooCommerce sends its emails.
	 *
	 * @param array $actions Actions that send emails.
	 */
	public static function watch_emails( $actions ): array {
		foreach ( $actions as $action ) {
			add_action( $action . '_notification', array( __CLASS__, 'email_order' ), 1 );
		}
		return $actions;
	}

	/**
	 * Order of the emails that follow.
	 *
	 * @param mixed $order Order, order ID, or arguments with an order_id.
	 */
	public static function email_order( $order ): void {
		if ( is_array( $order ) ) {
			$order = $order['order_id'] ?? 0;
		}
		$order       = $order instanceof WC_Order ? $order : ( is_numeric( $order ) ? wc_get_order( $order ) : null );
		self::$order = $order instanceof WC_Order ? $order : null;
	}

	/**
	 * Guests get emails in the language they booked in, the agency in English.
	 *
	 * @param bool     $allow WooCommerce may switch by itself.
	 * @param WC_Email $email Email.
	 */
	public static function email_locale( $allow, $email ): bool {
		if ( ! self::active() ) {
			return (bool) $allow;
		}
		$guest    = $email->is_customer_email();
		$language = $guest && self::$order ? PLL()->model->get_language( (string) self::$order->get_meta( '_ltist_lang' ) ) : null;

		self::$agency_email = ! $guest;
		self::$switched[]   = switch_to_locale( $language ? $language->locale : pll_default_language( 'locale' ) );
		$email->init_settings(); // WooCommerce keeps the subject and heading of the email it sent before, in that guest's language.
		return false;
	}

	/**
	 * Back to the language of the request.
	 *
	 * @param bool $allow WooCommerce may restore by itself.
	 */
	public static function email_restore( $allow ): bool {
		if ( ! self::$switched ) {
			return (bool) $allow;
		}
		self::restore( array_pop( self::$switched ) );
		self::$agency_email = false;
		return false;
	}

	/** Switch to English, the language of the agency. Give the answer to restore() afterwards. */
	public static function speak_english(): bool {
		return self::active() && switch_to_locale( pll_default_language( 'locale' ) );
	}

	/**
	 * Undo a switch of the locale. WordPress remembers the locale from before Polylang chose the language,
	 * so month names and other core texts are loaded again for the language of the page.
	 */
	public static function restore( bool $switched ): void {
		if ( ! $switched ) {
			return;
		}
		restore_previous_locale();
		if ( ! is_locale_switched() ) {
			$locale = determine_locale();
			load_default_textdomain( $locale );
			WP_Translation_Controller::get_instance()->set_locale( $locale );
			$GLOBALS['wp_locale'] = new WP_Locale(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- as in WP_Locale_Switcher.
		}
	}

	/** English name of the tour in an order line. */
	public static function agency_name( WC_Order_Item $item ): string {
		$id   = $item instanceof WC_Order_Item_Product ? $item->get_product_id() : 0;
		$tour = $id ? get_post( self::source( $id ) ) : null;
		return $tour ? $tour->post_title : $item->get_name();
	}

	/**
	 * English tour name in emails to the agency.
	 *
	 * @param string        $name Name, may hold a link.
	 * @param WC_Order_Item $item Order line.
	 */
	public static function agency_item_name( $name, $item ): string {
		return self::$agency_email ? esc_html( self::agency_name( $item ) ) : (string) $name;
	}

	/**
	 * English tour name on the order screen when the guest booked in another language.
	 *
	 * @param int           $item_id Order line ID.
	 * @param WC_Order_Item $item    Order line.
	 */
	public static function admin_item_name( $item_id, $item ): void {
		$name = self::agency_name( $item );
		if ( $name !== $item->get_name() ) {
			echo '<div>' . esc_html( $name ) . '</div>';
		}
	}
}
