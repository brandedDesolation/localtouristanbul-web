<?php
/**
 * First content for a new site: tours, guides, photos and the home page.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Import {

	const PHOTO_URL = 'https://imgcdn.bokun.tools/%s?w=2000';

	/** Number of rounds under "tours" in data/updates.json. A tour remembers how many it has had. */
	const ROUNDS = 7;

	/** Sections that came to the home page later => in which round. */
	const ADDED = array(
		'ltist-steps'   => 1,
		'ltist-photos'  => 1,
		'ltist-videos'  => 2,
		'ltist-reviews' => 3,
	);

	/** Photos of the tour pages as name => photo and alt text. */
	private static array $photos = array();

	/** Import data/import.json. Anything that already exists is left alone. */
	public static function run(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( file_get_contents( LTIST_PATH . 'data/import.json' ), true );
		if ( ! is_array( $data ) ) {
			WP_CLI::error( 'data/import.json cannot be read.' );
		}
		$terms        = self::categories( $data['categories'] );
		self::$photos = $data['tour_photos'];
		foreach ( $data['tours'] as $i => $tour ) {
			self::tour( $tour, $i + 1, $terms );
		}
		foreach ( $data['guides'] as $i => $guide ) {
			self::guide( $guide, $i + 1 );
		}
		self::prices( $data['tours'] );
		self::videos( $data['tour_videos'] );
		self::update_tours( $data['tours'] );
		self::vehicle( $data['tour_photos']['vehicle'], $data['custom_photo'] );
		self::page( (int) get_option( 'page_on_front' ), 'Home page', $data['home'], $data['photos'] );
		foreach ( array(
			'tours'   => 'ltist-list',
			'guides'  => 'ltist-guidelist',
			'terms'   => 'ltist-terms',
			'contact' => 'ltist-contact',
		) as $slug => $widget ) {
			$page    = get_page_by_path( $slug );
			$section = array(
				'widget'   => $widget,
				'settings' => $data[ $slug . '_page' ],
			);
			self::page( $page ? $page->ID : 0, ucfirst( $slug ) . ' page', array( $section ), array() );
		}
		$about = get_page_by_path( 'about' );
		self::page( $about ? $about->ID : 0, 'About page', $data['about_page'], $data['about_photos'] );
		foreach ( array_keys( LTIST_Legal::PAGES ) as $slug ) {
			$page = get_page_by_path( $slug );
			self::page( $page ? $page->ID : 0, "Legal page $slug", self::legal( $page ? $page->post_title : '' ), array() );
		}
		self::update_page( (int) get_option( 'page_on_front' ), 'en' );
		self::add_sections( (int) get_option( 'page_on_front' ), $data['home'] );
		self::add_sections( $about ? $about->ID : 0, $data['about_page'], 'about_photos' );
		self::update_page( $about ? $about->ID : 0, 'en' );
		self::update_settings();
	}

	/** An empty legal page: title and one section for the lawyer's text. */
	public static function legal( string $title ): array {
		return array(
			array(
				'widget'   => 'ltist-terms',
				'settings' => array(
					'title'    => $title,
					'text'     => '',
					'sections' => array(
						array(
							'title'  => '',
							'text'   => '',
							'anchor' => '',
						),
					),
				),
			),
		);
	}

	/**
	 * Prices as the booking calendar of the old site has them, read on 2026-12-23. Runs once.
	 * Tours whose price basis somebody has changed since the first import are left alone.
	 */
	private static function prices( array $tours ): void {
		if ( (int) get_option( 'ltist_prices_set' ) >= 2 ) {
			return;
		}
		foreach ( $tours as $row ) {
			$post = get_page_by_path( $row['slug'], OBJECT, 'product' );
			$tour = $post ? wc_get_product( $post->ID ) : null;
			$now  = $tour ? $tour->get_meta( '_ltist_price_basis' ) : 'group';
			if ( ! $tour || ( 'group' === $now && $tour->get_meta( '_ltist_group_max' ) ) ) {
				continue;
			}
			foreach ( array(
				'_ltist_price_basis' => $row['basis'],
				'_ltist_group_max'   => $row['group_max'],
				'_ltist_extra'       => $row['extra'],
				'_ltist_tiers'       => $row['tiers'],
				'_ltist_child_price' => $row['child'],
				'_ltist_child_ages'  => $row['child_ages'],
				'_ltist_guests'      => $row['details']['guests'],
				'_ltist_type'        => $row['details']['type'],
			) as $key => $value ) {
				$tour->update_meta_data( $key, $value ? $value : '' );
			}
			if ( 285.0 === (float) $tour->get_regular_price() ) { // Private Shopping: the smallest group was missing.
				$tour->set_regular_price( (string) $row['price'] );
			}
			$tour->save();
			WP_CLI::log( 'Price updated: ' . $tour->get_name() );
		}
		update_option( 'ltist_prices_set', 2, false );
	}

	/**
	 * Bring a page made by an earlier import up to date with data/updates.json. Whatever somebody has edited is left alone.
	 *
	 * @param int    $page Page ID.
	 * @param string $lang Language of the page.
	 */
	public static function update_page( int $page, string $lang ): void {
		$elements = json_decode( (string) get_post_meta( $page, '_elementor_data', true ), true );
		if ( ! is_array( $elements ) ) {
			return;
		}
		// phpcs:disable WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$updates = json_decode( file_get_contents( LTIST_PATH . 'data/updates.json' ), true );
		$photos  = json_decode( file_get_contents( LTIST_PATH . 'data/import.json' ), true )['photos'];
		// phpcs:enable
		$swap       = self::swap( $updates['photos'], $photos );
		$small_swap = self::swap( $updates['small_swap'], $photos );
		$small = array();
		foreach ( $updates['small_photos'] as $large => $names ) {
			$id = self::found( $large );
			foreach ( $id ? $names : array() as $i => $name ) {
				$photo = self::home_photo( $name, $photos[ $name ] );
				if ( $photo ) {
					$small[ $id ][ 'image' . ( $i + 2 ) ] = array(
						'id'  => $photo,
						'url' => (string) wp_get_attachment_url( $photo ),
					);
				}
			}
		}
		$new = self::update_elements( $elements, $updates['texts'][ $lang ] ?? array(), $swap, get_post_meta( $page, '_ltist_small_photos', true ) ? array() : $small, $small_swap );
		update_post_meta( $page, '_ltist_small_photos', 1 ); // Once, so that photos the client takes out stay out.
		if ( ! get_post_meta( $page, '_ltist_photo_row', true ) ) {
			$row = array_filter( array_map( static fn( string $name ): int => self::home_photo( $name, $photos[ $name ] ), $updates['photo_row'] ) );
			if ( count( $row ) === count( $updates['photo_row'] ) ) {
				$new = self::add_to_photo_row( $new, $row );
				update_post_meta( $page, '_ltist_photo_row', 1 );
			}
		}
		if ( ! get_post_meta( $page, '_ltist_cover', true ) ) {
			$new = self::cover( $new );
			update_post_meta( $page, '_ltist_cover', 1 ); // Once, so that the other layout can be chosen again.
		}
		if ( $new !== $elements ) {
			update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( $new ) ) );
			\Elementor\Plugin::$instance->files_manager->clear_cache();
			WP_CLI::log( 'Texts or photos updated: ' . get_the_title( $page ) . " ($lang)" );
		}
	}

	/**
	 * Photos to replace: ID of the old one => the new one, as Elementor stores it.
	 *
	 * @param array $names  Source of the old photo => name of the new one.
	 * @param array $photos Photos of data/import.json.
	 */
	private static function swap( array $names, array $photos ): array {
		$swap = array();
		foreach ( $names as $old => $name ) {
			$from = self::found( $old );
			$to   = $from ? self::home_photo( $name, $photos[ $name ] ) : 0;
			if ( $to ) {
				$swap[ $from ] = array(
					'id'  => $to,
					'url' => (string) wp_get_attachment_url( $to ),
				);
			}
		}
		return $swap;
	}

	/** The hero with its photo across the first screen. */
	private static function cover( array $elements ): array {
		foreach ( $elements as $i => $element ) {
			$elements[ $i ]['elements'] = self::cover( (array) ( $element['elements'] ?? array() ) );
			if ( 'ltist-hero' === ( $element['widgetType'] ?? '' ) ) {
				$elements[ $i ]['settings']['layout'] = 'cover';
			}
		}
		return $elements;
	}

	/** More photos at the end of the photo row, except those it already has. */
	private static function add_to_photo_row( array $elements, array $photos ): array {
		foreach ( $elements as $i => $element ) {
			$elements[ $i ]['elements'] = self::add_to_photo_row( (array) ( $element['elements'] ?? array() ), $photos );
			if ( 'ltist-photos' !== ( $element['widgetType'] ?? '' ) ) {
				continue;
			}
			$have = array_map( static fn( array $item ): int => (int) ( $item['image']['id'] ?? 0 ), (array) ( $element['settings']['items'] ?? array() ) );
			foreach ( array_diff( $photos, $have ) as $id ) {
				$elements[ $i ]['settings']['items'][] = array(
					'_id'   => self::id(),
					'image' => array(
						'id'  => $id,
						'url' => (string) wp_get_attachment_url( $id ),
					),
				);
			}
		}
		return $elements;
	}

	private static function update_elements( array $elements, array $texts, array $swap, array $small, array $small_swap ): array {
		foreach ( $elements as $i => $element ) {
			$elements[ $i ]['elements'] = self::update_elements( (array) ( $element['elements'] ?? array() ), $texts, $swap, $small, $small_swap );
			$type                       = $element['widgetType'] ?? '';
			$text                       = $element['settings']['text'] ?? '';
			if ( str_starts_with( $type, 'ltist-' ) && is_string( $text ) && isset( $texts[ $text ] ) ) {
				$elements[ $i ]['settings']['text'] = $texts[ $text ];
			}
			foreach ( 'ltist-why' === $type ? (array) ( $element['settings']['points'] ?? array() ) : array() as $n => $point ) {
				if ( isset( $texts[ $point['text'] ?? '' ] ) ) {
					$elements[ $i ]['settings']['points'][ $n ]['text'] = $texts[ $point['text'] ];
				}
			}
			foreach ( in_array( $type, array( 'ltist-faq', 'ltist-band', 'ltist-steps', 'ltist-photos' ), true ) ? (array) ( $element['settings']['items'] ?? array() ) : array() as $n => $item ) {
				foreach ( array( 'answer', 'title', 'text' ) as $key ) {
					if ( is_string( $item[ $key ] ?? null ) && isset( $texts[ $item[ $key ] ] ) ) {
						$elements[ $i ]['settings']['items'][ $n ][ $key ] = $texts[ $item[ $key ] ];
					}
				}
				if ( isset( $swap[ $item['image']['id'] ?? 0 ] ) ) {
					$elements[ $i ]['settings']['items'][ $n ]['image'] = $swap[ $item['image']['id'] ];
				}
				foreach ( 'ltist-band' === $type ? array( 'image2', 'image3' ) : array() as $key ) {
					if ( isset( $small_swap[ $item[ $key ]['id'] ?? 0 ] ) ) {
						$elements[ $i ]['settings']['items'][ $n ][ $key ] = $small_swap[ $item[ $key ]['id'] ];
					}
				}
				if ( 'ltist-band' === $type && empty( $item['image2']['id'] ) && empty( $item['image3']['id'] ) ) {
					$large = $elements[ $i ]['settings']['items'][ $n ]['image']['id'] ?? 0;
					$elements[ $i ]['settings']['items'][ $n ] = array_merge( $elements[ $i ]['settings']['items'][ $n ], $small[ $large ] ?? array() );
				}
			}
		}
		return $elements;
	}

	/**
	 * Lists of a tour that changed since it was last updated: one array per round, as field => old value.
	 *
	 * @param string $slug English address of the tour.
	 * @param int    $done Rounds the tour has had.
	 */
	public static function old_lists( string $slug, int $done ): array {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$rounds = array_slice( json_decode( file_get_contents( LTIST_PATH . 'data/updates.json' ), true )['tours'], $done );
		return array_filter( array_column( $rounds, $slug ) );
	}

	/**
	 * Whether a list on a tour page is still the given one. Photos and minutes are not compared.
	 *
	 * @param WC_Product $tour Tour.
	 * @param string     $key  Field without "_ltist_".
	 * @param array      $old  Old value.
	 */
	public static function same_list( WC_Product $tour, string $key, array $old ): bool {
		$text = static fn( array $row ): array => array( trim( $row['title'] ), trim( $row['text'] ) );
		if ( 'text' === $key ) {
			return self::description( $tour ) === $old;
		}
		return in_array( $key, array( 'stops', 'reviews' ), true )
			? array_map( $text, LTIST_Tours::rows( $tour, "_ltist_$key" ) ) === array_map( $text, $old )
			: LTIST_Tours::lines( $tour, "_ltist_$key" ) === $old;
	}

	/** Paragraphs of the description as plain text. */
	public static function description( WC_Product $tour ): array {
		return LTIST_Tours::split( html_entity_decode( wp_strip_all_tags( str_replace( '</p>', "</p>\n", wpautop( $tour->get_description( 'edit' ) ) ) ), ENT_QUOTES, 'UTF-8' ) );
	}

	/** Names of the fields in the given rounds. */
	public static function fields( array $rounds ): array {
		return array_keys( array_merge( ...array_values( $rounds ) ) );
	}

	/** Bring itineraries, notes and prices of earlier imports up to date. What somebody has edited is left alone. */
	private static function update_tours( array $tours ): void {
		foreach ( $tours as $row ) {
			$post = get_page_by_path( $row['slug'], OBJECT, 'product' );
			$tour = $post ? wc_get_product( $post->ID ) : null;
			$old  = $tour ? self::old_lists( $row['slug'], (int) $tour->get_meta( '_ltist_updated' ) ) : array();
			if ( ! $old ) {
				continue;
			}
			foreach ( self::fields( $old ) as $key ) {
				$known = array_filter( $old, static fn( array $round ): bool => isset( $round[ $key ] ) && self::same_list( $tour, $key, $round[ $key ] ) );
				if ( ! $known ) {
					continue;
				}
				$new = (array) ( $row['details'][ $key ] ?? $row[ $key ] );
				if ( 'text' === $key ) {
					$tour->set_description( '<p>' . implode( "</p>\n<p>", array_map( 'esc_html', $new ) ) . '</p>' );
					continue;
				}
				if ( 'stops' === $key ) {
					foreach ( $new as $i => $stop ) {
						$new[ $i ]['photo'] = empty( $stop['photo'] ) ? 0 : self::tour_photo( $stop['photo'] );
					}
				}
				$tour->update_meta_data( "_ltist_$key", in_array( $key, array( 'stops', 'reviews' ), true ) ? LTIST_Tours::clean_rows( $new ) : implode( "\n", $new ) );
			}
			if ( '' === (string) $tour->get_meta( '_ltist_price_basis' ) && $row['basis'] ) { // Private Shopping: the group size was unknown.
				$tour->update_meta_data( '_ltist_price_basis', $row['basis'] );
				$tour->update_meta_data( '_ltist_group_max', $row['group_max'] );
				$tour->update_meta_data( '_ltist_guests', $row['details']['guests'] );
			}
			$tour->update_meta_data( '_ltist_updated', self::ROUNDS );
			$tour->save();
			WP_CLI::log( 'Tour updated: ' . $tour->get_name() );
		}
	}

	/** First videos of the tour pages, as tour => YouTube link. A tour that has had a video before is left alone. */
	private static function videos( array $videos ): void {
		foreach ( $videos as $slug => $link ) {
			$post = get_page_by_path( $slug, OBJECT, 'product' );
			$tour = $post ? wc_get_product( $post->ID ) : null;
			if ( $tour && ! $tour->meta_exists( '_ltist_video' ) ) {
				$tour->update_meta_data( '_ltist_video', $link );
				$tour->save();
				WP_CLI::log( 'Video added: ' . $tour->get_name() );
			}
		}
	}

	/** Drop texts that were saved with the settings while they were our default, so that the new default shows. */
	private static function update_settings(): void {
		$saved = (array) get_option( LTIST_Company::OPTION, array() );
		$new   = $saved;
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		foreach ( json_decode( file_get_contents( LTIST_PATH . 'data/updates.json' ), true )['settings'] as $key => $old ) {
			if ( isset( $saved[ $key ] ) && in_array( str_replace( "\r", '', $saved[ $key ] ), $old, true ) ) {
				unset( $new[ $key ] );
			}
		}
		if ( $new !== $saved ) {
			update_option( LTIST_Company::OPTION, $new );
			WP_CLI::log( 'Settings updated.' );
		}
	}

	private static function vehicle( array $photo, array $custom ): void {
		$saved = (array) get_option( LTIST_Company::OPTION, array() );
		if ( ! isset( $saved['custom_img'] ) ) {
			$saved['custom_img'] = (string) self::photo( $custom['photo'], $custom['alt'], 'custom-tour' );
			update_option( LTIST_Company::OPTION, $saved );
		}
		if ( ! isset( $saved['vehicle_img'] ) ) {
			$saved['vehicle_img'] = (string) self::named_photo( 'vehicle', $photo );
			update_option( LTIST_Company::OPTION, $saved );
		}
	}

	/** Photo of the home page: from Bókun or a file, see file_photo(). */
	private static function home_photo( string $name, array $photo ): int {
		return empty( $photo['file'] ) ? self::photo( $photo['photo'], $photo['alt'], 'home-' . $name ) : self::file_photo( $photo );
	}

	/** Photo from data/photos/ or from Bókun. */
	private static function named_photo( string $name, array $photo ): int {
		if ( empty( $photo['file'] ) ) {
			return self::photo( $photo['photo'], $photo['alt'], 'istanbul-' . $name );
		}
		return self::file_photo( $photo );
	}

	/** Photo from data/photos/, or from wp-content/ltist-photos/ for guest photos, which are not in the repository. */
	private static function file_photo( array $photo ): int {
		$source = 'photos/' . $photo['file'];
		$found  = self::found( $source );
		if ( $found ) {
			return $found;
		}
		$path = is_file( LTIST_PATH . 'data/' . $source ) ? LTIST_PATH . 'data/' . $source : WP_CONTENT_DIR . '/ltist-photos/' . $photo['file'];
		if ( ! is_file( $path ) ) {
			WP_CLI::warning( "Photo {$photo['file']} is missing. Put it into wp-content/ltist-photos/." );
			return 0;
		}
		$file = wp_tempnam( $photo['file'] );
		copy( $path, $file );
		return self::sideload( $file, 'istanbul-' . $photo['file'], $photo['alt'], $source );
	}

	private static function categories( array $categories ): array {
		$ids = array();
		foreach ( $categories as $i => list( $slug, $name ) ) {
			$term = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $term ) {
				$new = wp_insert_term( $name, 'product_cat', array( 'slug' => $slug ) );
				if ( is_wp_error( $new ) ) {
					WP_CLI::error( $new );
				}
				$term = get_term( $new['term_id'] );
				update_term_meta( $term->term_id, 'order', $i + 1 );
			}
			$ids[ $slug ] = $term->term_id;
		}
		return $ids;
	}

	private static function tour( array $tour, int $order, array $terms ): void {
		$existing = get_page_by_path( $tour['slug'], OBJECT, 'product' );
		if ( $existing ) {
			self::details( wc_get_product( $existing ), $tour['details'] );
			return;
		}
		$product = new WC_Product_Simple();
		$product->set_name( $tour['name'] );
		$product->set_slug( $tour['slug'] );
		$product->set_status( 'publish' );
		$product->set_virtual( true );
		$product->set_regular_price( (string) $tour['price'] );
		$product->set_menu_order( $order );
		$product->set_category_ids( array_values( array_intersect_key( $terms, array_flip( $tour['categories'] ) ) ) );
		$product->set_image_id( self::photo( $tour['photo'], $tour['alt'], $tour['slug'] ) );
		foreach ( array(
			'_ltist_label'         => $tour['label'],
			'_ltist_tagline'       => $tour['tagline'],
			'_ltist_duration'      => $tour['duration'],
			'_ltist_duration_unit' => $tour['unit'],
			'_ltist_pickup'        => $tour['pickup'],
			'_ltist_spoken'        => $tour['spoken'] ?? '',
			'_ltist_price_basis'   => $tour['basis'],
			'_ltist_group_max'     => $tour['group_max'] ? $tour['group_max'] : '',
			'_ltist_extra'         => $tour['extra'] ? $tour['extra'] : '',
			'_ltist_tiers'         => $tour['tiers'],
			'_ltist_child_price'   => $tour['child'] ? $tour['child'] : '',
			'_ltist_child_ages'    => $tour['child_ages'],
		) as $key => $value ) {
			$product->update_meta_data( $key, $value );
		}
		$product->save();
		WP_CLI::log( 'Tour: ' . $tour['name'] );
		self::details( $product, $tour['details'] );
	}

	/** Fill the tour page once. Afterwards the client edits it. */
	private static function details( WC_Product $product, array $details ): void {
		if ( $product->meta_exists( '_ltist_included' ) ) {
			return;
		}
		if ( '' === $product->get_description() ) {
			$product->set_description( '<p>' . implode( "</p>\n<p>", array_map( 'esc_html', $details['text'] ) ) . '</p>' );
		}
		if ( ! $product->get_gallery_image_ids() ) {
			$product->set_gallery_image_ids( array_filter( array_map( array( __CLASS__, 'tour_photo' ), $details['gallery'] ) ) );
		}
		foreach ( array( 'type', 'guide', 'vehicle' ) as $key ) {
			$product->update_meta_data( '_ltist_' . $key, $details[ $key ] );
		}
		$product->update_meta_data( '_ltist_guests', $details['guests'] ? $details['guests'] : '' );
		$product->update_meta_data( '_ltist_reviews', LTIST_Tours::clean_rows( $details['reviews'] ?? array() ) );
		foreach ( array( 'stops', 'faq' ) as $key ) {
			foreach ( $details[ $key ] as $i => $row ) {
				$details[ $key ][ $i ]['photo'] = empty( $row['photo'] ) ? 0 : self::tour_photo( $row['photo'] );
			}
			$product->update_meta_data( '_ltist_' . $key, LTIST_Tours::clean_rows( $details[ $key ] ) );
		}
		foreach ( array( 'excluded', 'meeting', 'bring', 'know', 'included' ) as $key ) {
			$product->update_meta_data( '_ltist_' . $key, implode( "\n", $details[ $key ] ) );
		}
		$product->save();
		WP_CLI::log( 'Tour page filled: ' . $product->get_name() );
	}

	private static function tour_photo( string $name ): int {
		return self::named_photo( $name, self::$photos[ $name ] );
	}

	private static function guide( array $guide, int $order ): void {
		if ( get_page_by_path( $guide['slug'], OBJECT, LTIST_Guides::TYPE ) ) {
			return;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => LTIST_Guides::TYPE,
				'post_status'  => 'publish',
				'post_name'    => $guide['slug'],
				'post_title'   => $guide['name'],
				'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html( $guide['bio'] ) . "</p>\n<!-- /wp:paragraph -->",
				'menu_order'   => $order,
				'meta_input'   => array( '_ltist_languages' => $guide['languages'] ),
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			WP_CLI::error( $id );
		}
		$file = wp_tempnam( $guide['slug'] );
		copy( LTIST_PATH . 'data/guides/' . $guide['slug'] . '.webp', $file );
		$photo = self::sideload( $file, $guide['slug'] . '.webp', $guide['alt'], 'guides/' . $guide['slug'] );
		if ( $photo ) {
			set_post_thumbnail( $id, $photo );
		}
		WP_CLI::log( 'Guide: ' . $guide['name'] );
	}

	/** A photo imported before, or 0. Adds image sizes that did not exist then. */
	private static function found( string $source ): int {
		$found = get_posts(
			array(
				'post_type'   => 'attachment',
				'post_status' => 'inherit',
				'numberposts' => 1,
				'fields'      => 'ids',
				'meta_key'    => '_ltist_source', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'  => $source, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( ! $found ) {
			return 0;
		}
		if ( ! image_get_intermediate_size( $found[0], 'ltist-wide-sm' ) ) {
			wp_update_image_subsizes( $found[0] );
		}
		return $found[0];
	}

	/** Photo from Bókun, downloaded once and reused. */
	private static function photo( string $source, string $alt, string $name ): int {
		$found = self::found( $source );
		if ( $found ) {
			return $found;
		}
		$file = download_url( sprintf( self::PHOTO_URL, $source ), 60 );
		if ( is_wp_error( $file ) ) {
			WP_CLI::warning( "Photo for $name not downloaded: " . $file->get_error_message() );
			return 0;
		}
		return self::sideload( $file, substr( $name, 0, 60 ) . '.jpg', $alt, $source );
	}

	private static function sideload( string $file, string $name, string $alt, string $source ): int {
		$id = media_handle_sideload(
			array(
				'name'     => $name,
				'tmp_name' => $file,
			)
		);
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $file );
			WP_CLI::warning( "Photo $name not saved: " . $id->get_error_message() );
			return 0;
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
		update_post_meta( $id, '_ltist_source', $source );
		return $id;
	}

	/** Home or about page of another language, with the photos of the English one. */
	public static function with_photos( int $page, string $label, array $sections, string $photos ): void {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$data = json_decode( file_get_contents( LTIST_PATH . 'data/import.json' ), true );
		self::page( $page, $label, $sections, $data[ $photos ] );
	}

	/** Build a page in Elementor, unless someone has already worked on it. */
	public static function page( int $page, string $label, array $sections, array $photos ): void {
		if ( ! $page || ! class_exists( '\Elementor\Plugin' ) || get_post_meta( $page, '_elementor_data', true ) ) {
			WP_CLI::log( "$label left as it is." );
			return;
		}
		$zero     = array(
			'unit'     => 'px',
			'top'      => '0',
			'right'    => '0',
			'bottom'   => '0',
			'left'     => '0',
			'isLinked' => true,
		);
		$main     = array(
			'id'       => self::id(),
			'elType'   => 'container',
			'settings' => array(
				'content_width' => 'full',
				'html_tag'      => 'main',
				'_element_id'   => 'content',
				'padding'       => $zero,
				'flex_gap'      => array(
					'unit'     => 'px',
					'size'     => 0,
					'column'   => '0',
					'row'      => '0',
					'isLinked' => true,
				),
			),
			'elements' => self::widgets( $sections, $photos ),
		);
		$document = \Elementor\Plugin::$instance->documents->get( $page, false );
		$document->set_is_built_with_elementor( true );
		update_post_meta( $page, '_wp_page_template', 'elementor_header_footer' );
		update_post_meta( $page, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( $main ) ) ) );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
		WP_CLI::log( "$label built." );
	}

	/** Sections as Elementor widgets. Only the photos they use are downloaded. */
	private static function widgets( array $sections, array $photos ): array {
		$used  = (string) wp_json_encode( $sections );
		$media = array();
		foreach ( $photos as $name => $photo ) {
			if ( ! str_contains( $used, '"@' . $name . '"' ) ) {
				continue;
			}
			$id                   = self::home_photo( $name, $photo );
			$media[ '@' . $name ] = array(
				'id'  => $id,
				'url' => (string) wp_get_attachment_url( $id ),
			);
		}
		$widgets = array();
		foreach ( $sections as $section ) {
			$widgets[] = array(
				'id'         => self::id(),
				'elType'     => 'widget',
				'widgetType' => $section['widget'],
				'settings'   => self::settings( $section['settings'], $media ),
				'elements'   => array(),
			);
		}
		return $widgets;
	}

	/**
	 * Put the sections of ADDED into a home or about page made before they existed. Each runs once per page,
	 * so a section the client removes does not come back.
	 *
	 * @param int    $page     Page ID.
	 * @param array  $sections Sections of the page in its language.
	 * @param string $photos   Key of the photos in data/import.json.
	 */
	public static function add_sections( int $page, array $sections, string $photos = 'photos' ): void {
		$elements = json_decode( (string) get_post_meta( $page, '_elementor_data', true ), true );
		if ( ! $page || empty( $elements[0]['elements'] ) ) {
			return;
		}
		$done = (int) get_post_meta( $page, '_ltist_sections', true );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$photos = json_decode( file_get_contents( LTIST_PATH . 'data/import.json' ), true )[ $photos ];
		$before = '';
		$added  = false;
		foreach ( $sections as $section ) {
			$types = array_map( static fn( array $element ): string => (string) ( $element['widgetType'] ?? '' ), $elements[0]['elements'] );
			if ( ( self::ADDED[ $section['widget'] ] ?? 0 ) > $done && ! in_array( $section['widget'], $types, true ) ) {
				$at = array_search( $before, $types, true );
				array_splice( $elements[0]['elements'], false === $at ? count( $types ) : $at + 1, 0, self::widgets( array( $section ), $photos ) );
				$added = true;
			}
			$before = $section['widget'];
		}
		if ( $added ) {
			update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( $elements ) ) );
			\Elementor\Plugin::$instance->files_manager->clear_cache();
			WP_CLI::log( 'Sections added: ' . get_the_title( $page ) );
		}
		update_post_meta( $page, '_ltist_sections', max( self::ADDED ) );
	}

	/** Replace "@name" with the photo, and give repeater rows the id Elementor needs. */
	private static function settings( array $settings, array $media ): array {
		foreach ( $settings as $key => $value ) {
			if ( is_string( $value ) && isset( $media[ $value ] ) ) {
				$settings[ $key ] = $media[ $value ];
			} elseif ( is_array( $value ) && array_is_list( $value ) ) {
				$settings[ $key ] = array_map(
					static fn( array $row ): array => array( '_id' => self::id() ) + self::settings( $row, $media ),
					$value
				);
			}
		}
		return $settings;
	}

	private static function id(): string {
		return substr( md5( wp_generate_uuid4() ), 0, 7 );
	}
}
