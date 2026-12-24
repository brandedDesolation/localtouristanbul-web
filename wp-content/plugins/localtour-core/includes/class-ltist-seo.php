<?php
/**
 * Search engines: descriptions for tours and guides, redirects from the old site and no indexing of test sites.
 * Titles, descriptions of other pages and the sitemap come from Yoast SEO.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_SEO {

	/** Addresses of the old site. They redirect once these domains point to this host. */
	const OLD_HOSTS = array( 'localtouristanbul1.com', 'www.localtouristanbul1.com' );

	public static function init(): void {
		if ( 'production' !== wp_get_environment_type() ) {
			add_filter( 'pre_option_blog_public', static fn(): string => '0' );
		}
		add_action( 'template_redirect', array( __CLASS__, 'redirect' ), 1 );
		foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description' ) as $filter ) {
			add_filter( $filter, array( __CLASS__, 'description' ) );
		}
		foreach ( array( 'wpseo_title', 'wpseo_opengraph_title' ) as $filter ) {
			add_filter( $filter, array( __CLASS__, 'title' ) );
		}
		// The shop page only redirects to the tour list.
		add_filter( 'wpseo_sitemap_post_type_first_links', static fn( $links, $type ) => 'product' === $type ? array() : $links, 10, 2 );
		// The tour and guide pages print their own breadcrumbs.
		add_filter( 'wpseo_schema_needs_breadcrumb', '__return_false' );
	}

	/**
	 * "Celal Akgül, Istanbul tour guide" on guide pages, unless a title is written in the Yoast box.
	 *
	 * @param mixed $title Title from Yoast.
	 */
	public static function title( $title ): string {
		$name = is_singular( LTIST_Guides::TYPE ) ? get_the_title( get_queried_object_id() ) : '';
		if ( ! $name || get_post_meta( get_queried_object_id(), '_yoast_wpseo_title', true ) ) {
			return (string) $title;
		}
		/* translators: %s: name of the guide. */
		return sprintf( __( '%s, Istanbul tour guide', 'localtour' ), $name ) . ' | ' . get_bloginfo( 'name' );
	}

	/** Text cut after a whole word to the length search results show. */
	private static function cut( string $text, int $length = 155 ): string {
		if ( mb_strlen( $text ) <= $length + 5 ) {
			return $text;
		}
		$short = mb_substr( $text, 0, $length );
		$space = mb_strrpos( $short, ' ' );
		return rtrim( $space ? mb_substr( $short, 0, $space ) : $short, ' ,.;' ) . '…';
	}

	/**
	 * Description of a tour or guide, unless one is written in the Yoast box.
	 *
	 * @param mixed $text Description from Yoast.
	 */
	public static function description( $text ): string {
		if ( $text ) {
			return (string) $text;
		}
		if ( is_singular( LTIST_Guides::TYPE ) ) {
			return self::cut( wp_strip_all_tags( do_blocks( get_queried_object()->post_content ), true ) );
		}
		$tour = is_singular( 'product' ) && function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
		return $tour ? self::tour( $tour ) : '';
	}

	/** "Out of the terminal and into the old city. 6 hours · Private · Airport pickup. From US$540 per group (up to 8). Book online." */
	private static function tour( WC_Product $tour ): string {
		/* translators: %s: price. */
		$price = '' === $tour->get_price() ? '' : ucfirst( sprintf( __( 'from %s', 'localtour' ), LTIST_Tours::price( $tour ) ) ) . ' ' . LTIST_Tours::basis( $tour );
		$parts = array_filter(
			array(
				$tour->get_meta( '_ltist_tagline' ),
				implode( ' · ', array_filter( array( LTIST_Tours::duration( $tour ), LTIST_Tours::type( $tour ), $tour->get_meta( '_ltist_pickup' ) ) ) ),
				trim( $price ),
				LTIST_Booking::open( $tour ) ? __( 'Book online', 'localtour' ) : '',
			)
		);
		/* translators: full stop between two sentences, with a space after it where the language uses one. */
		$stop = __( '. ', 'localtour' );
		return str_replace( ' （', '（', trim( implode( $stop, $parts ) . $stop ) );
	}

	/** Send visitors of old addresses to the same page here. */
	public static function redirect(): void {
		$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
		$old  = in_array( $host, self::OLD_HOSTS, true );
		if ( ! $old && ! is_404() ) {
			return;
		}
		$path   = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		$target = self::target( trim( $path, '/' ) );
		if ( ! $target && $old ) {
			$target = home_url( '/' );
		}
		if ( $target ) {
			wp_safe_redirect( $target, 301 );
			exit;
		}
	}

	/** New address of an old path, or an empty string. */
	public static function target( string $path ): string {
		$lang = 'en';
		if ( preg_match( '#^(es|de|pt-br)(?:/(.*))?$#', $path, $m ) ) {
			$lang = 'pt-br' === $m[1] ? 'pt' : $m[1];
			$path = $m[2] ?? '';
			if ( '' === $path ) {
				return self::home( $lang );
			}
		}
		if ( preg_match( '#^tour/([^/]+)$#', $path, $m ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$map  = json_decode( file_get_contents( LTIST_PATH . 'data/redirects.json' ), true );
			$slug = $map[ $lang ][ $m[1] ] ?? $m[1];
			$tour = get_page_by_path( $slug, OBJECT, 'product' );
			return $tour ? self::link( $tour->ID, $lang ) : '';
		}
		switch ( $path ) {
			case 'tours':
			case 'terms-and-conditions':
				$page = get_page_by_path( 'tours' === $path ? 'tours' : 'terms' );
				return $page ? self::link( $page->ID, $lang ) : '';
			case 'contact':
				$page = get_page_by_path( 'contact' );
				return $page ? self::link( $page->ID, $lang ) : self::home( $lang ) . '#contact';
		}
		return '';
	}

	private static function home( string $lang ): string {
		return LTIST_Languages::active() ? pll_home_url( $lang ) : home_url( '/' );
	}

	/** Address of a page in a language, or its English address when it is not translated. */
	private static function link( int $id, string $lang ): string {
		$translation = LTIST_Languages::active() ? pll_get_post( $id, $lang ) : 0;
		return (string) get_permalink( $translation ? $translation : $id );
	}

	/* ---------- First settings: wp ltist seo ---------- */

	public static function setup(): void {
		if ( ! class_exists( 'WPSEO_Options' ) ) {
			WP_CLI::error( 'Yoast SEO is not active.' );
		}
		// The name was the folder name of the local site.
		if ( 'localtouristanbul' === get_option( 'blogname' ) ) {
			update_option( 'blogname', LTIST_Company::get( 'brand' ) );
			WP_CLI::log( 'Site name set.' );
		}
		foreach ( array(
			'separator'               => 'sc-pipe',
			'company_or_person'       => 'company',
			'company_name'            => LTIST_Company::get( 'brand' ),
			'disable-author'          => true,
			'disable-date'            => true,
			'disable-post_format'     => true,
			'noindex-tax-category'    => true,
			'noindex-tax-post_tag'    => true,
			'noindex-tax-product_cat' => true, // Category pages redirect to the tour list.
			'noindex-tax-product_tag' => true,
		) as $key => $value ) {
			WPSEO_Options::set( $key, $value );
		}
		self::share_image();
		self::tidy();

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( file_get_contents( LTIST_PATH . 'data/seo.json' ), true );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$old = json_decode( file_get_contents( LTIST_PATH . 'data/updates.json' ), true )['seo'];
		foreach ( $data as $slug => $texts ) {
			$source = 'home' === $slug ? (int) get_option( 'page_on_front' ) : (int) ( get_page_by_path( $slug )->ID ?? 0 );
			foreach ( $source ? $texts : array() as $lang => $text ) {
				$id = 'en' === $lang ? $source : ( LTIST_Languages::active() ? (int) pll_get_post( $source, $lang ) : 0 );
				if ( ! $id ) {
					continue;
				}
				foreach ( array(
					'_yoast_wpseo_title'    => $text[0],
					'_yoast_wpseo_metadesc' => $text[1],
				) as $key => $value ) {
					$now = (string) get_post_meta( $id, $key, true );
					if ( '' === $now || ( $old[ $now ] ?? '' ) === $value ) {
						update_post_meta( $id, $key, wp_slash( $value ) );
					}
				}
			}
		}
		foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
			$id = (int) get_option( "woocommerce_{$page}_page_id" );
			foreach ( $id ? array_merge( array( $id ), LTIST_Languages::active() ? pll_get_post_translations( $id ) : array() ) : array() as $post ) {
				update_post_meta( $post, '_yoast_wpseo_meta-robots-noindex', '1' );
			}
		}
		WP_CLI::runcommand( 'yoast index --reindex --skip-confirmation', array( 'exit_error' => false ) );
	}

	/** Photo shown when a page without its own photo is shared. */
	private static function share_image(): void {
		if ( WPSEO_Options::get( 'og_default_image' ) ) {
			return;
		}
		$photo = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_ltist_source', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => '20ad7566-d8ab-452e-8ef7-3cf7c91440ab.jpeg', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- the home page photo.
			)
		);
		if ( $photo ) {
			WPSEO_Options::set( 'og_default_image', (string) wp_get_attachment_image_url( $photo[0], 'large' ) );
			WPSEO_Options::set( 'og_default_image_id', (string) $photo[0] );
		}
	}

	/** Put WordPress' own example post and page in the bin, if nobody has edited them. */
	private static function tidy(): void {
		foreach ( array(
			'hello-world' => 'post',
			'sample-page' => 'page',
		) as $slug => $type ) {
			$post = get_page_by_path( $slug, OBJECT, $type );
			if ( $post && 'publish' === $post->post_status && $post->post_date === $post->post_modified ) {
				wp_trash_post( $post->ID );
				WP_CLI::log( "Example content in the bin: $slug" );
			}
		}
	}
}
