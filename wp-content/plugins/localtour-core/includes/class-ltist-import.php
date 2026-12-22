<?php
/**
 * First content for a new site: tours, guides, photos and the home page.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Import {

	const PHOTO_URL = 'https://imgcdn.bokun.tools/%s?w=2000';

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
		$terms = self::categories( $data['categories'] );
		foreach ( $data['tours'] as $i => $tour ) {
			self::tour( $tour, $i + 1, $terms );
		}
		foreach ( $data['guides'] as $i => $guide ) {
			self::guide( $guide, $i + 1 );
		}
		self::home( $data['home'], $data['photos'] );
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
		if ( get_page_by_path( $tour['slug'], OBJECT, 'product' ) ) {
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
			'_ltist_price_basis'   => $tour['basis'],
			'_ltist_group_max'     => $tour['group_max'] ? $tour['group_max'] : '',
		) as $key => $value ) {
			$product->update_meta_data( $key, $value );
		}
		$product->save();
		WP_CLI::log( 'Tour: ' . $tour['name'] );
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

	/** Photo from Bókun, downloaded once and reused. */
	private static function photo( string $source, string $alt, string $name ): int {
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
		if ( $found ) {
			return $found[0];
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

	/** Build the home page in Elementor, unless someone has already worked on it. */
	private static function home( array $sections, array $photos ): void {
		$page = (int) get_option( 'page_on_front' );
		if ( ! $page || ! class_exists( '\Elementor\Plugin' ) || get_post_meta( $page, '_elementor_data', true ) ) {
			WP_CLI::log( 'Home page left as it is.' );
			return;
		}
		$media = array();
		foreach ( $photos as $name => $photo ) {
			$id = self::photo( $photo['photo'], $photo['alt'], 'home-' . $name );
			$media[ '@' . $name ] = array(
				'id'  => $id,
				'url' => (string) wp_get_attachment_url( $id ),
			);
		}
		$elements = array();
		foreach ( $sections as $section ) {
			$elements[] = array(
				'id'         => self::id(),
				'elType'     => 'widget',
				'widgetType' => $section['widget'],
				'settings'   => self::settings( $section['settings'], $media ),
				'elements'   => array(),
			);
		}
		$zero = array(
			'unit'     => 'px',
			'top'      => '0',
			'right'    => '0',
			'bottom'   => '0',
			'left'     => '0',
			'isLinked' => true,
		);
		$main = array(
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
			'elements' => $elements,
		);
		$document = \Elementor\Plugin::$instance->documents->get( $page, false );
		$document->set_is_built_with_elementor( true );
		update_post_meta( $page, '_wp_page_template', 'elementor_header_footer' );
		update_post_meta( $page, '_elementor_version', ELEMENTOR_VERSION );
		update_post_meta( $page, '_elementor_data', wp_slash( wp_json_encode( array( $main ) ) ) );
		\Elementor\Plugin::$instance->files_manager->clear_cache();
		WP_CLI::log( 'Home page built.' );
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
