<?php
/**
 * First translations: wp ltist languages. Reads data/i18n/<language>.json.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Import_Languages {

	/** Texts of one language, English => translation. */
	private static array $strings = array();

	/** Texts without a translation. */
	private static array $missing = array();

	/** Create languages and translations. What exists is left alone. */
	public static function run(): void {
		if ( ! function_exists( 'PLL' ) ) {
			WP_CLI::error( 'Polylang is not active.' );
		}
		$files = array();
		foreach ( array( 'es', 'de', 'pt', 'ja' ) as $lang ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$files[ $lang ] = json_decode( file_get_contents( LTIST_PATH . "data/i18n/$lang.json" ), true );
			if ( ! is_array( $files[ $lang ] ) ) {
				WP_CLI::error( "data/i18n/$lang.json cannot be read." );
			}
		}
		self::languages( $files );
		self::english();
		foreach ( $files as $lang => $data ) {
			self::$strings = $data['strings'];
			self::$missing = array();
			self::categories( $lang, $data['categories'] );
			self::tours( $lang, $data['tours'] );
			self::guides( $lang, $data['guides'] );
			self::pages( $lang, $data['pages'] );
			foreach ( array( (int) get_option( 'page_on_front' ), (int) ( get_page_by_path( 'about' )->ID ?? 0 ) ) as $page ) {
				LTIST_Import::update_page( $page ? (int) pll_get_post( $page, $lang ) : 0, $lang );
			}
			LTIST_Import::add_sections( (int) pll_get_post( (int) get_option( 'page_on_front' ), $lang ), $data['pages']['home']['sections'] );
			LTIST_Import::add_sections( (int) pll_get_post( (int) ( get_page_by_path( 'about' )->ID ?? 0 ), $lang ), $data['pages']['about']['sections'], 'about_photos' );
			self::settings( $lang, $data['settings'] );
			self::menus( $lang, $data['menu'] );
			WP_CLI::log( $data['name'] . ' ready.' );
			foreach ( array_unique( self::$missing ) as $text ) {
				WP_CLI::warning( "No $lang translation, English kept: $text" );
			}
		}
		delete_option( 'rewrite_rules' );
		if ( class_exists( '\Elementor\Plugin' ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}

	private static function languages( array $files ): void {
		$model = PLL()->model;
		$all   = array(
			'en' => array(
				'locale' => 'en_US',
				'name'   => 'English',
				'flag'   => 'us',
			),
		) + $files;
		$order = 0;
		foreach ( $all as $slug => $language ) {
			if ( ! $model->get_language( $slug ) ) {
				$new = $model->languages->add(
					array(
						'name'       => $language['name'],
						'slug'       => $slug,
						'locale'     => $language['locale'],
						'flag'       => $language['flag'],
						'term_group' => $order,
					)
				);
				if ( is_wp_error( $new ) ) {
					WP_CLI::error( $new );
				}
				WP_CLI::log( "Language added: $slug" );
			}
			++$order;
		}
		$model->clean_languages_cache();
		$options                  = PLL()->options;
		$options['default_lang']  = 'en';
		$options['force_lang']    = 1; // Language in the address: /es/.
		$options['hide_default']  = true;
		$options['rewrite']       = true;
		$options['redirect_lang'] = true; // /es/ instead of /es/<home page>/.
		$options['browser']       = false;
		$options['media_support'] = false;
		$options->save();
	}

	/** Everything without a language is English. */
	private static function english(): void {
		$posts = get_posts(
			array(
				'post_type'   => array( 'page', 'post', 'product', LTIST_Guides::TYPE ),
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
				'lang'        => '',
			)
		);
		foreach ( $posts as $id ) {
			if ( ! pll_get_post_language( $id ) ) {
				pll_set_post_language( $id, 'en' );
			}
		}
		$terms = get_terms(
			array(
				'taxonomy'   => array( 'product_cat', 'category', 'post_tag' ),
				'hide_empty' => false,
				'fields'     => 'ids',
				'lang'       => '',
			)
		);
		foreach ( $terms as $id ) {
			if ( ! pll_get_term_language( $id ) ) {
				pll_set_term_language( $id, 'en' );
			}
		}
	}

	private static function text( string $text ): string {
		$text = trim( $text );
		if ( '' === $text ) {
			return '';
		}
		if ( ! isset( self::$strings[ $text ] ) ) {
			self::$missing[] = $text;
		}
		return self::$strings[ $text ] ?? $text;
	}

	private static function link_post( int $source, int $id, string $lang ): void {
		pll_set_post_language( $id, $lang );
		pll_save_post_translations( array_merge( pll_get_post_translations( $source ), array( $lang => $id ) ) );
	}

	private static function categories( string $lang, array $names ): void {
		foreach ( $names as $slug => $name ) {
			$source = get_term_by( 'slug', $slug, 'product_cat' );
			if ( ! $source || pll_get_term( $source->term_id, $lang ) ) {
				continue;
			}
			$new = wp_insert_term( $name, 'product_cat', array( 'slug' => "$slug-$lang" ) );
			if ( is_wp_error( $new ) ) {
				WP_CLI::error( $new );
			}
			update_term_meta( $new['term_id'], 'order', get_term_meta( $source->term_id, 'order', true ) );
			pll_set_term_language( $new['term_id'], $lang );
			pll_save_term_translations( array_merge( pll_get_term_translations( $source->term_id ), array( $lang => $new['term_id'] ) ) );
		}
	}

	private static function tours( string $lang, array $tours ): void {
		foreach ( $tours as $slug => $texts ) {
			$post = get_page_by_path( $slug, OBJECT, 'product' );
			if ( $post && pll_get_post( $post->ID, $lang ) ) {
				self::update_tour( $slug, wc_get_product( $post->ID ), wc_get_product( pll_get_post( $post->ID, $lang ) ) );
				continue;
			}
			if ( ! $post ) {
				continue;
			}
			$source = wc_get_product( $post->ID );
			$tour   = new WC_Product_Simple();
			$tour->set_name( $texts['name'] );
			$tour->set_slug( $texts['slug'] );
			$tour->set_description( self::paragraphs( $source->get_description() ) );
			$tour->update_meta_data( '_ltist_tagline', $texts['tagline'] );
			foreach ( array( 'label', 'pickup', 'spoken' ) as $key ) {
				$tour->update_meta_data( "_ltist_$key", self::text( (string) $source->get_meta( "_ltist_$key" ) ) );
			}
			foreach ( array( 'included', 'excluded', 'meeting', 'bring', 'know' ) as $key ) {
				$tour->update_meta_data( "_ltist_$key", implode( "\n", array_map( array( __CLASS__, 'text' ), LTIST_Tours::lines( $source, "_ltist_$key" ) ) ) );
			}
			foreach ( array( 'stops', 'faq' ) as $key ) {
				$tour->update_meta_data( "_ltist_$key", self::rows( LTIST_Tours::rows( $source, "_ltist_$key" ) ) );
			}
			LTIST_Languages::copy( $source, $tour, $lang );
			$tour->save();
			self::link_post( $source->get_id(), $tour->get_id(), $lang );
			$tour->update_meta_data( '_ltist_updated', LTIST_Import::ROUNDS );
			// Again, because categories can only be matched once the tour has its language.
			LTIST_Languages::copy( $source, $tour, $lang );
			$tour->save();
		}
	}

	private static function rows( array $rows ): array {
		foreach ( $rows as $i => $row ) {
			$rows[ $i ]['title'] = self::text( $row['title'] );
			$rows[ $i ]['text']  = self::text( $row['text'] );
		}
		return $rows;
	}

	/** Lists of an existing translation that are still the translation of the old English ones follow the English tour. */
	private static function update_tour( string $slug, WC_Product $source, ?WC_Product $tour ): void {
		$old = $tour ? LTIST_Import::old_lists( $slug, (int) $tour->get_meta( '_ltist_updated' ) ) : array();
		if ( ! $old || LTIST_Import::ROUNDS !== (int) $source->get_meta( '_ltist_updated' ) ) {
			return;
		}
		// These are shared fields: they follow the English tour by themselves.
		foreach ( array_diff( LTIST_Import::fields( $old ), array( 'duration', 'guests', 'group_max', 'tiers', 'reviews' ) ) as $key ) {
			$translate = static fn( array $value ): array => 'stops' === $key ? self::rows( $value ) : array_map( array( __CLASS__, 'text' ), $value );
			$known     = array_filter( $old, static fn( array $round ): bool => isset( $round[ $key ] ) && LTIST_Import::same_list( $tour, $key, $translate( $round[ $key ] ) ) );
			$new       = match ( $key ) {
				'stops' => array_merge( ...array_map( static fn( array $row ): array => array( $row['title'], $row['text'] ), LTIST_Tours::rows( $source, '_ltist_stops' ) ) ),
				'text'  => LTIST_Import::description( $source ),
				default => LTIST_Tours::lines( $source, "_ltist_$key" ),
			};
			if ( array_filter( $new, static fn( string $line ): bool => '' !== $line && ! isset( self::$strings[ $line ] ) ) ) {
				continue; // Somebody has edited the English text, so there is no translation of it.
			}
			if ( $known && 'stops' === $key ) {
				$tour->update_meta_data( '_ltist_stops', self::rows( LTIST_Tours::rows( $source, '_ltist_stops' ) ) );
			} elseif ( $known && 'text' === $key ) {
				$tour->set_description( self::paragraphs( $source->get_description( 'edit' ) ) );
			} elseif ( $known ) {
				$tour->update_meta_data( "_ltist_$key", implode( "\n", array_map( array( __CLASS__, 'text' ), LTIST_Tours::lines( $source, "_ltist_$key" ) ) ) );
			}
		}
		$tour->update_meta_data( '_ltist_updated', LTIST_Import::ROUNDS );
		$tour->save();
	}

	/** Translate each paragraph of a description. The editor saves paragraphs as blank lines. */
	private static function paragraphs( string $html ): string {
		return (string) preg_replace_callback(
			'#<p>(.*?)</p>#s',
			static fn( array $m ): string => '<p>' . esc_html( self::text( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) ) . '</p>',
			wpautop( $html )
		);
	}

	private static function guides( string $lang, array $guides ): void {
		foreach ( $guides as $slug => $texts ) {
			$source = get_page_by_path( $slug, OBJECT, LTIST_Guides::TYPE );
			if ( ! $source || pll_get_post( $source->ID, $lang ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => LTIST_Guides::TYPE,
					'post_status'  => $source->post_status,
					'post_name'    => "$slug-$lang",
					'post_title'   => wp_slash( $source->post_title ),
					'post_content' => "<!-- wp:paragraph -->\n<p>" . esc_html( $texts['bio'] ) . "</p>\n<!-- /wp:paragraph -->",
					'menu_order'   => $source->menu_order,
					'meta_input'   => array( '_ltist_languages' => $texts['languages'] ),
				)
			);
			set_post_thumbnail( $id, (int) get_post_thumbnail_id( $source ) );
			self::link_post( $source->ID, $id, $lang );
		}
	}

	private static function pages( string $lang, array $pages ): void {
		$sources = array(
			'home'     => (int) get_option( 'page_on_front' ),
			'checkout' => (int) get_option( 'woocommerce_checkout_page_id' ),
			'cart'     => (int) get_option( 'woocommerce_cart_page_id' ),
		);
		$widgets = array(
			'tours'   => 'ltist-list',
			'guides'  => 'ltist-guidelist',
			'terms'   => 'ltist-terms',
			'contact' => 'ltist-contact',
		);
		foreach ( $pages as $slug => $page ) {
			$source = get_post( $sources[ $slug ] ?? (int) ( get_page_by_path( $slug )->ID ?? 0 ) );
			if ( ! $source || pll_get_post( $source->ID, $lang ) ) {
				continue;
			}
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					// Each legal page is published when its own text is in, whatever the English one says.
					'post_status'  => isset( LTIST_Legal::PAGES[ $slug ] ) ? 'draft' : 'publish',
					'post_name'    => $page['slug'],
					'post_title'   => $page['title'],
					'post_content' => in_array( $slug, array( 'checkout', 'cart' ), true ) ? wp_slash( $source->post_content ) : '',
				)
			);
			self::link_post( $source->ID, $id, $lang );
			if ( 'home' === $slug || 'about' === $slug ) {
				LTIST_Import::with_photos( $id, ucfirst( $slug ) . " page ($lang)", $page['sections'], 'home' === $slug ? 'photos' : 'about_photos' );
			} elseif ( isset( LTIST_Legal::PAGES[ $slug ] ) ) {
				LTIST_Import::page( $id, "Legal page $slug ($lang)", LTIST_Import::legal( $page['title'] ), array() );
			} elseif ( isset( $widgets[ $slug ] ) ) {
				$section = array(
					'widget'   => $widgets[ $slug ],
					'settings' => $page['settings'],
				);
				LTIST_Import::page( $id, ucfirst( $slug ) . " page ($lang)", array( $section ), array() );
			}
		}
	}

	/** Texts from Settings > Local Tour, stored where Languages > Translations keeps them. */
	private static function settings( string $lang, array $texts ): void {
		$language = PLL()->model->get_language( $lang );
		$mo       = new PLL_MO();
		$mo->import_from_db( $language );
		foreach ( $texts as $key => $text ) {
			$english = LTIST_Company::raw( $key );
			// Only for the text the translation was made from.
			if ( str_replace( "\r", '', $english ) === LTIST_Company::fields()[ $key ][2] && $english === $mo->translate( $english ) ) {
				$mo->add_entry( $mo->make_entry( $english, $text ) );
			}
		}
		$mo->export_to_db( $language );
	}

	private static function menus( string $lang, array $titles ): void {
		$theme     = get_option( 'stylesheet' );
		$options   = PLL()->options;
		$assigned  = $options['nav_menus'];
		$locations = get_theme_mod( 'nav_menu_locations', array() );
		foreach ( array( 'ltist_main', 'ltist_policies' ) as $location ) {
			$source = (int) ( $assigned[ $theme ][ $location ]['en'] ?? $locations[ $location ] ?? 0 );
			if ( ! $source ) {
				continue;
			}
			if ( ! empty( $assigned[ $theme ][ $location ][ $lang ] ) ) {
				LTIST_Menus::pages( (int) $assigned[ $theme ][ $location ][ $lang ], $location, $lang, $titles );
				continue;
			}
			$name = wp_get_nav_menu_object( $source )->name . " ($lang)";
			$id   = wp_create_nav_menu( $name );
			if ( is_wp_error( $id ) ) {
				WP_CLI::error( $id );
			}
			foreach ( wp_get_nav_menu_items( $source ) as $item ) {
				$args = 'post_type' === $item->type
					? array(
						'menu-item-type'      => 'post_type',
						'menu-item-object'    => $item->object,
						'menu-item-object-id' => (int) pll_get_post( (int) $item->object_id, $lang ),
					)
					: array(
						'menu-item-type' => 'custom',
						'menu-item-url'  => self::address( $item->url, $lang ),
					);
				wp_update_nav_menu_item(
					$id,
					0,
					$args + array(
						'menu-item-title'  => $titles[ $item->title ] ?? $item->title,
						'menu-item-status' => 'publish',
					)
				);
			}
			LTIST_Menus::pages( (int) $id, $location, $lang, $titles );
			$assigned[ $theme ][ $location ]['en']    = $source;
			$assigned[ $theme ][ $location ][ $lang ] = $id;
		}
		$options['nav_menus'] = $assigned;
		$options->save();
	}

	/** "/tours/?type=shore" with the address of the translated page. */
	private static function address( string $url, string $lang ): string {
		if ( ! preg_match( '#^/([a-z-]+)/(.*)$#', $url, $m ) ) {
			return $url;
		}
		$page = get_page_by_path( $m[1] );
		$id   = $page ? pll_get_post( $page->ID, $lang ) : 0;
		return $id ? wp_make_link_relative( home_url( "/$lang/" . get_post_field( 'post_name', $id ) . '/' ) ) . $m[2] : $url;
	}
}
