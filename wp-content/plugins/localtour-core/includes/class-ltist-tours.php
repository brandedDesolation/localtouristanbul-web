<?php
/**
 * Tours are WooCommerce products with a few extra fields. Filters are product categories.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Tours {

	public static function init(): void {
		add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'fields' ) );
		add_filter( 'woocommerce_product_data_tabs', array( __CLASS__, 'tab' ) );
		add_action( 'woocommerce_product_data_panels', array( __CLASS__, 'panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_script' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_shop' ) );
	}

	/** Extra product fields as meta key => array( label, options or input type ). */
	private static function meta_fields(): array {
		return array(
			'_ltist_label'         => array( __( 'Label on the photo', 'localtour' ), 'text' ),
			'_ltist_type'          => array(
				__( 'Tour type', 'localtour' ),
				array(
					''        => __( 'Not stated', 'localtour' ),
					'private' => __( 'Private', 'localtour' ),
					'group'   => __( 'Small group', 'localtour' ),
				),
			),
			'_ltist_guests'        => array( __( 'Guests, up to', 'localtour' ), 'number' ),
			'_ltist_tagline'       => array( __( 'Tagline', 'localtour' ), 'text' ),
			'_ltist_duration'      => array( __( 'Duration', 'localtour' ), 'number' ),
			'_ltist_duration_unit' => array(
				__( 'Duration in', 'localtour' ),
				array(
					'hours' => __( 'Hours', 'localtour' ),
					'days'  => __( 'Days', 'localtour' ),
				),
			),
			'_ltist_pickup'        => array( __( 'Pickup', 'localtour' ), 'text' ),
			'_ltist_spoken'        => array( __( 'Tour languages, if not all languages of our guides', 'localtour' ), 'text' ),
			'_ltist_guide'         => array(
				__( 'With a guide', 'localtour' ),
				array(
					'yes' => __( 'Yes', 'localtour' ),
					'no'  => __( 'No', 'localtour' ),
				),
			),
			'_ltist_vehicle'       => array(
				__( 'Show our van', 'localtour' ),
				array(
					''    => __( 'No', 'localtour' ),
					'yes' => __( 'Yes', 'localtour' ),
				),
			),
			'_ltist_price_basis'   => array(
				__( 'Price is', 'localtour' ),
				array(
					''       => __( 'Not confirmed (cannot be booked online)', 'localtour' ),
					'person' => __( 'Per person', 'localtour' ),
					'group'  => __( 'Per group', 'localtour' ),
				),
			),
			'_ltist_group_max'     => array( __( 'Group price covers up to (guests)', 'localtour' ), 'number' ),
			'_ltist_tiers'         => array( __( 'Group prices by size, if they differ (US$), e.g. 3 = 990, 8 = 1290', 'localtour' ), 'text' ),
			'_ltist_child_price'   => array( __( 'Price per child (US$), if children pay less', 'localtour' ), 'number' ),
			'_ltist_child_ages'    => array( __( 'Ages that count as a child, e.g. 3–17', 'localtour' ), 'text' ),
			'_ltist_extra'         => array( __( 'Each guest above that, paid during the tour (US$). Empty = no more guests', 'localtour' ), 'number' ),
			'_ltist_video'         => array( __( 'YouTube video. For a part of it add ?t=260&end=390 (seconds) to the link', 'localtour' ), 'text' ),
		);
	}

	/** Lists on the tour page, one item per line. An empty list hides its section. */
	private static function list_fields(): array {
		return array(
			'_ltist_included' => __( 'Included', 'localtour' ),
			'_ltist_excluded' => __( 'Not included', 'localtour' ),
			'_ltist_meeting'  => __( 'Meeting and pickup', 'localtour' ),
			'_ltist_bring'    => __( 'What to bring', 'localtour' ),
			'_ltist_know'     => __( 'Good to know', 'localtour' ),
		);
	}

	/** Lists with a title and a text per row, as meta key => array( label, title label, text label, extra fields: "photo" (with minutes), "review" (date and source) or none ). */
	private static function row_fields(): array {
		return array(
			'_ltist_stops'   => array( __( 'Itinerary', 'localtour' ), __( 'Stop', 'localtour' ), __( 'Text', 'localtour' ), 'photo' ),
			'_ltist_reviews' => array( __( 'Reviews (word for word, also shown on the home page)', 'localtour' ), __( 'Name of the guest', 'localtour' ), __( 'Review', 'localtour' ), 'review' ),
			'_ltist_faq'     => array( __( 'FAQ', 'localtour' ), __( 'Question', 'localtour' ), __( 'Answer', 'localtour' ), '' ),
		);
	}

	public static function tab( array $tabs ): array {
		$tabs['ltist'] = array(
			'label'    => __( 'Tour page', 'localtour' ),
			'target'   => 'ltist_tour_page',
			'class'    => array(),
			'priority' => 15,
		);
		return $tabs;
	}

	public static function panel(): void {
		$tour = wc_get_product( get_the_ID() );
		echo '<div id="ltist_tour_page" class="panel woocommerce_options_panel"><div class="options_group">';
		echo '<p>' . esc_html__( 'The overview is the product description, and the photos are the product image and gallery. Write one item per line. Sections left empty are not shown.', 'localtour' ) . '</p>';
		foreach ( self::list_fields() as $key => $label ) {
			woocommerce_wp_textarea_input(
				array(
					'id'    => $key,
					'label' => $label,
					'rows'  => 4,
					'style' => 'height:auto',
				)
			);
		}
		echo '</div>';
		foreach ( self::row_fields() as $key => $field ) {
			$rows = $tour ? self::rows( $tour, $key ) : array();
			printf( '<div class="options_group" data-ltist-rows><p><strong>%s</strong></p><input type="hidden" name="%s" value="1"><div data-ltist-list>', esc_html( $field[0] ), esc_attr( $key . '_sent' ) );
			foreach ( $rows as $i => $row ) {
				self::row( $key, $field, (string) $i, $row );
			}
			echo '</div><template>';
			self::row( $key, $field, '__i__', array() );
			printf( '</template><p><button type="button" class="button" data-ltist-add>%s</button></p></div>', esc_html__( 'Add', 'localtour' ) );
		}
		echo '</div>';
	}

	/** One editable row with title, text and an optional photo. */
	private static function row( string $key, array $field, string $i, array $row ): void {
		$name  = $key . '[' . $i . ']';
		$photo = (int) ( $row['photo'] ?? 0 );
		?>
		<div class="ltist-row" data-ltist-row style="display:grid;grid-template-columns:90px 1fr auto;gap:10px;padding:10px 12px;border-top:1px solid #eee">
			<div>
				<?php if ( 'photo' === $field[3] ) : ?>
					<input type="hidden" name="<?php echo esc_attr( $name ); ?>[photo]" value="<?php echo esc_attr( $photo ? $photo : '' ); ?>" data-ltist-photo>
					<span data-ltist-preview><?php echo wp_get_attachment_image( $photo, 'ltist-thumb', false, array( 'style' => 'width:90px;height:auto' ) ); ?></span>
					<button type="button" class="button-link" data-ltist-pick><?php esc_html_e( 'Choose photo', 'localtour' ); ?></button>
				<?php endif; ?>
			</div>
			<div>
				<input type="text" style="width:100%;float:none" name="<?php echo esc_attr( $name ); ?>[title]" value="<?php echo esc_attr( $row['title'] ?? '' ); ?>" placeholder="<?php echo esc_attr( $field[1] ); ?>" aria-label="<?php echo esc_attr( $field[1] ); ?>">
				<textarea style="width:100%;float:none;height:auto;margin-top:6px" rows="2" name="<?php echo esc_attr( $name ); ?>[text]" placeholder="<?php echo esc_attr( $field[2] ); ?>" aria-label="<?php echo esc_attr( $field[2] ); ?>"><?php echo esc_textarea( $row['text'] ?? '' ); ?></textarea>
				<?php if ( 'photo' === $field[3] ) : ?>
					<label style="float:none;width:auto;margin:6px 0 0"><?php esc_html_e( 'Minutes at this stop', 'localtour' ); ?> <input type="number" min="0" step="5" style="width:80px;float:none" name="<?php echo esc_attr( $name ); ?>[minutes]" value="<?php echo esc_attr( $row['minutes'] ?? '' ); ?>"></label>
				<?php elseif ( 'review' === $field[3] ) : ?>
					<label style="float:none;width:auto;margin:6px 12px 0 0"><?php esc_html_e( 'Month', 'localtour' ); ?> <input type="month" style="width:auto;float:none" name="<?php echo esc_attr( $name ); ?>[date]" value="<?php echo esc_attr( $row['date'] ?? '' ); ?>"></label>
					<label style="float:none;width:auto;margin:6px 0 0"><?php esc_html_e( 'Where it was written, e.g. Viator', 'localtour' ); ?> <input type="text" style="width:160px;float:none" name="<?php echo esc_attr( $name ); ?>[source]" value="<?php echo esc_attr( $row['source'] ?? '' ); ?>"></label>
				<?php endif; ?>
			</div>
			<div>
				<button type="button" class="button" data-ltist-up aria-label="<?php esc_attr_e( 'Move up', 'localtour' ); ?>">↑</button>
				<button type="button" class="button" data-ltist-down aria-label="<?php esc_attr_e( 'Move down', 'localtour' ); ?>">↓</button>
				<button type="button" class="button" data-ltist-remove aria-label="<?php esc_attr_e( 'Remove', 'localtour' ); ?>">×</button>
			</div>
		</div>
		<?php
	}

	/** Script for the rows on the product screen and the photo on the settings page. */
	public static function admin_script( string $hook ): void {
		if ( 'product' !== get_current_screen()->post_type && 'settings_page_ltist-company' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_script( 'ltist-admin', plugins_url( 'assets/admin.js', LTIST_PATH . 'localtour-core.php' ), array(), (string) filemtime( LTIST_PATH . 'assets/admin.js' ), true );
	}

	/** The Tours page replaces the WooCommerce shop and category pages. */
	public static function redirect_shop(): void {
		if ( ! is_shop() && ! is_product_taxonomy() ) {
			return;
		}
		$url = self::list_url( is_product_category() ? LTIST_Languages::term_key( get_queried_object() ) : '' );
		if ( $url ) {
			wp_safe_redirect( $url, 301 );
			exit;
		}
	}

	/** Address of the Tours page, optionally with a filter chosen. */
	public static function list_url( string $type = '' ): string {
		$page = LTIST_Languages::page( 'tours' );
		if ( ! $page ) {
			return '';
		}
		$url = get_permalink( $page );
		return $type ? add_query_arg( 'type', $type, $url ) : $url;
	}

	public static function fields(): void {
		echo '<div class="options_group">';
		foreach ( self::meta_fields() as $key => $field ) {
			if ( is_array( $field[1] ) ) {
				woocommerce_wp_select(
					array(
						'id'      => $key,
						'label'   => $field[0],
						'options' => $field[1],
					)
				);
				continue;
			}
			woocommerce_wp_text_input(
				array(
					'id'                => $key,
					'label'             => $field[0],
					'type'              => $field[1],
					'custom_attributes' => 'number' === $field[1] ? array(
						'min'  => '0',
						'step' => '0.5',
					) : array(),
				)
			);
		}
		echo '</div>';
	}

	/**
	 * Save the extra fields. WooCommerce has already checked the nonce and the user.
	 *
	 * @param WC_Product $product Product being saved.
	 */
	public static function save( WC_Product $product ): void {
		foreach ( self::meta_fields() as $key => $field ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			$value = isset( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : null;
			if ( null === $value || ( is_array( $field[1] ) && ! isset( $field[1][ $value ] ) ) ) {
				continue;
			}
			$product->update_meta_data( $key, $value );
		}
		// phpcs:disable WordPress.Security.NonceVerification.Missing
		foreach ( array_keys( self::list_fields() ) as $key ) {
			if ( isset( $_POST[ $key ] ) ) {
				$product->update_meta_data( $key, sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) );
			}
		}
		foreach ( array_keys( self::row_fields() ) as $key ) {
			if ( isset( $_POST[ $key . '_sent' ] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- clean_rows() does it.
				$product->update_meta_data( $key, self::clean_rows( wp_unslash( $_POST[ $key ] ?? array() ) ) );
			}
		}
		// phpcs:enable
	}

	/**
	 * Keep only complete, clean rows.
	 *
	 * @param mixed $rows Submitted rows.
	 */
	public static function clean_rows( $rows ): array {
		$clean = array();
		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$title = sanitize_text_field( $row['title'] ?? '' );
			if ( '' !== $title ) {
				$clean[] = array(
					'title' => $title,
					'text'  => sanitize_textarea_field( $row['text'] ?? '' ),
					'photo' => absint( $row['photo'] ?? 0 ),
				) + array_filter(
					array(
						'minutes' => absint( $row['minutes'] ?? 0 ),
						'date'    => preg_match( '/^\d{4}-\d{2}$/', $row['date'] ?? '' ) ? $row['date'] : '',
						'source'  => sanitize_text_field( $row['source'] ?? '' ),
					)
				);
			}
		}
		return $clean;
	}

	/** Rows of an itinerary or FAQ field. */
	public static function rows( WC_Product $tour, string $key ): array {
		$rows = $tour->get_meta( $key );
		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Reviews of all tours, newest first, for the home page.
	 *
	 * @param int $number Most reviews to return.
	 * @param int $length Longer reviews are only on the tour page.
	 */
	public static function reviews( int $number, int $length ): array {
		$all = array();
		foreach ( wc_get_products( array( 'limit' => -1, 'status' => 'publish' ) ) as $tour ) { // phpcs:ignore WordPress.Arrays
			foreach ( self::rows( $tour, '_ltist_reviews' ) as $review ) {
				if ( mb_strlen( $review['text'] ) <= $length ) {
					$all[ md5( $review['title'] . $review['text'] ) ] = $review;
				}
			}
		}
		foreach ( LTIST_Reviews::published() as $review ) {
			if ( mb_strlen( $review['text'] ) <= $length ) {
				$all[ md5( $review['title'] . $review['text'] ) ] = $review;
			}
		}
		usort( $all, static fn( array $a, array $b ): int => strcmp( $b['date'] ?? '', $a['date'] ?? '' ) );
		return array_slice( $all, 0, $number );
	}

	/** Print reviews: the guest's words, then name, month and where it was written. */
	public static function review_list( array $reviews ): void {
		echo '<ul class="ltist-quotes" tabindex="0" aria-label="' . esc_attr__( 'Reviews', 'localtour' ) . '">';
		foreach ( $reviews as $review ) {
			$month = empty( $review['date'] ) ? '' : wp_date( _x( 'F Y', 'month of a review', 'localtour' ), strtotime( $review['date'] . '-15' ) );
			printf(
				'<li><blockquote>%s</blockquote><p class="ltist-quotes__by"><strong>%s</strong> %s</p></li>',
				wp_kses_post( wpautop( esc_html( $review['text'] ) ) ),
				esc_html( $review['title'] ),
				esc_html( implode( ' · ', array_filter( array( $month, $review['source'] ?? '' ) ) ) )
			);
		}
		echo '</ul>';
	}

	/** Items of a one-per-line field. */
	public static function lines( WC_Product $tour, string $key ): array {
		return self::split( (string) $tour->get_meta( $key ) );
	}

	public static function split( string $text ): array {
		return array_values( array_filter( array_map( 'trim', explode( "\n", $text ) ) ) );
	}

	/** "Private, up to 8 guests", "Small group, up to 12 guests", or what is known of it. */
	public static function group( WC_Product $tour ): string {
		$type   = self::type( $tour );
		$guests = (int) $tour->get_meta( '_ltist_guests' );
		if ( ! $guests ) {
			return $type;
		}
		/* translators: %d: number of guests. */
		$text = sprintf( _n( 'up to %d guest', 'up to %d guests', $guests, 'localtour' ), $guests );
		/* translators: between two facts, e.g. "Private, up to 8 guests". */
		return $type ? $type . __( ', ', 'localtour' ) . $text : ucfirst( $text );
	}

	public static function type( WC_Product $tour ): string {
		$types = array(
			'private' => __( 'Private', 'localtour' ),
			'group'   => __( 'Small group', 'localtour' ),
		);
		return $types[ $tour->get_meta( '_ltist_type' ) ] ?? '';
	}

	/** Tours that share a category, then others, without the tour itself. */
	public static function related( WC_Product $tour, int $limit = 6 ): array {
		$near = array();
		$far  = array();
		foreach ( self::all() as $other ) {
			if ( $other->get_id() === $tour->get_id() ) {
				continue;
			}
			if ( array_intersect( $other->get_category_ids(), $tour->get_category_ids() ) ) {
				$near[] = $other;
			} else {
				$far[] = $other;
			}
		}
		return array_slice( count( $near ) < 3 ? array_merge( $near, $far ) : $near, 0, $limit );
	}

	/** Tour categories in the order set in the admin, without empty ones and "Uncategorized". */
	public static function categories(): array {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => true,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
				'menu_order' => 'asc',
			)
		);
		return is_wp_error( $terms ) ? array() : $terms;
	}

	/** Published tours in "Recommended" order (Products > Sorting). */
	public static function all(): array {
		return wc_get_products(
			array(
				'status'  => 'publish',
				'limit'   => -1,
				'orderby' => 'menu_order',
				'order'   => 'ASC',
			)
		);
	}

	/** "30 min" or "2 hours" for a stop of the itinerary. */
	public static function minutes( int $minutes ): string {
		if ( $minutes >= 60 && 0 === $minutes % 60 ) {
			/* translators: %s: number of hours, may be a fraction such as 1.5. */
			return sprintf( _n( '%s hour', '%s hours', $minutes / 60, 'localtour' ), $minutes / 60 );
		}
		/* translators: %d: number of minutes. */
		return sprintf( __( '%d min', 'localtour' ), $minutes );
	}

	/** "8 hours", "3 days", or an empty string. */
	public static function duration( WC_Product $tour ): string {
		$number = (float) $tour->get_meta( '_ltist_duration' );
		if ( ! $number ) {
			return '';
		}
		$text = number_format_i18n( $number, floor( $number ) === $number ? 0 : 1 );
		$n    = (int) ceil( $number );
		return 'days' === $tour->get_meta( '_ltist_duration_unit' )
			/* translators: %s: number of days. */
			? sprintf( _n( '%s day', '%s days', $n, 'localtour' ), $text )
			/* translators: %s: number of hours, may be a fraction such as 1.5. */
			: sprintf( _n( '%s hour', '%s hours', $n, 'localtour' ), $text );
	}

	/** Group prices by size as most guests => price, smallest group first. Empty when one price covers every group. */
	public static function tiers( WC_Product $tour ): array {
		if ( 'group' !== $tour->get_meta( '_ltist_price_basis' ) || ! preg_match_all( '/(\d+)\s*=\s*(\d+(?:\.\d+)?)/', (string) $tour->get_meta( '_ltist_tiers' ), $m ) ) {
			return array();
		}
		$tiers = array_combine( array_map( 'intval', $m[1] ), array_map( 'floatval', $m[2] ) );
		ksort( $tiers );
		return $tiers;
	}

	/** Most guests one group price covers, or 0 when that is not stated. */
	public static function group_max( WC_Product $tour ): int {
		$tiers = self::tiers( $tour );
		return $tiers ? (int) array_key_last( $tiers ) : (int) $tour->get_meta( '_ltist_group_max' );
	}

	/** "per person", "per group (up to 8)", or empty while the client has not confirmed it. With several group prices: the size of the first one, because it stands next to the lowest price. */
	public static function basis( WC_Product $tour ): string {
		$tiers = self::tiers( $tour );
		$max   = $tiers ? (int) array_key_first( $tiers ) : self::group_max( $tour );
		switch ( $tour->get_meta( '_ltist_price_basis' ) ) {
			case 'person':
				return __( 'per person', 'localtour' );
			case 'group':
				/* translators: %d: number of guests. */
				return $max ? sprintf( __( 'per group (up to %d)', 'localtour' ), $max ) : __( 'per group', 'localtour' );
		}
		return '';
	}

	/** Price as "US$540", so it is clear which dollar it is. */
	public static function price( WC_Product $tour ): string {
		return self::amount( (float) $tour->get_price() );
	}

	private static function amount( float $price ): string {
		$currency = get_woocommerce_currency();
		$symbol   = 'USD' === $currency ? 'US$' : html_entity_decode( get_woocommerce_currency_symbol( $currency ) );
		return $symbol . number_format( $price, 0, wc_get_price_decimal_separator(), wc_get_price_thousand_separator() );
	}

	/** Print the group prices by size, if a tour has several. */
	public static function tier_list( WC_Product $tour ): void {
		$tiers = self::tiers( $tour );
		if ( count( $tiers ) < 2 ) {
			return;
		}
		echo '<ul class="ltist-tiers">';
		foreach ( $tiers as $max => $price ) {
			/* translators: %d: number of guests. */
			printf( '<li><span>%s</span> <strong>%s</strong></li>', esc_html( sprintf( __( 'Up to %d guests', 'localtour' ), $max ) ), esc_html( self::amount( $price ) ) );
		}
		echo '</ul>';
	}

	/** Print "from US$540 per group". Nothing without a price. */
	public static function price_line( WC_Product $tour ): void {
		if ( '' === $tour->get_price() ) {
			return;
		}
		$basis = self::basis( $tour );
		/* translators: %s: price. */
		$price = sprintf( __( 'from %s', 'localtour' ), '<strong>' . esc_html( self::price( $tour ) ) . '</strong>' );
		echo '<p class="ltist-price"><span>' . wp_kses( $price, array( 'strong' => array() ) ) . '</span>';
		if ( $basis ) {
			echo ' <span>' . esc_html( $basis ) . '</span>';
		}
		echo '</p>';
	}

	/**
	 * Print one tour card as a list item.
	 *
	 * @param WC_Product $tour Tour.
	 * @param array      $args heading: h2 or h3; hidden: start hidden; sizes: image sizes attribute; first: photo is on the first screen.
	 */
	public static function card( WC_Product $tour, array $args = array() ): void {
		$tag      = 'h2' === ( $args['heading'] ?? 'h3' ) ? 'h2' : 'h3';
		$label    = $tour->get_meta( '_ltist_label' );
		$tagline  = $tour->get_meta( '_ltist_tagline' );
		$pickup   = $tour->get_meta( '_ltist_pickup' );
		$duration = self::duration( $tour );
		$type     = self::type( $tour );
		$sizes    = $args['sizes'] ?? '(min-width: 72rem) 22rem, (min-width: 48rem) 40vw, 82vw';
		$hours    = (float) $tour->get_meta( '_ltist_duration' ) * ( 'days' === $tour->get_meta( '_ltist_duration_unit' ) ? 24 : 1 );
		// Said for every photo, because WordPress would load the first ones at once wherever they are.
		$loading = empty( $args['first'] ) ? array( 'loading' => 'lazy' ) : array(
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		);
		$slugs   = array_map( array( 'LTIST_Languages', 'term_key' ), wc_get_product_terms( $tour->get_id(), 'product_cat' ) );
		?>
		<li data-filters="<?php echo esc_attr( implode( ' ', $slugs ) ); ?>" data-price="<?php echo esc_attr( $tour->get_price() ); ?>" data-hours="<?php echo esc_attr( $hours ); ?>"<?php echo empty( $args['hidden'] ) ? '' : ' hidden'; ?>>
			<article class="ltist-card">
				<a class="ltist-card__link" href="<?php echo esc_url( $tour->get_permalink() ); ?>">
					<div class="ltist-card__media">
						<?php echo wp_get_attachment_image( (int) $tour->get_image_id(), 'ltist-card', false, array( 'sizes' => $sizes ) + $loading ); ?>
						<?php if ( $label ) : ?>
							<span class="ltist-pill"><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
					</div>
					<div class="ltist-card__body">
						<p class="ltist-meta">
							<?php if ( $duration ) : ?>
								<span><svg class="ltist-icon" aria-hidden="true" focusable="false"><use href="#i-clock"/></svg><?php echo esc_html( $duration ); ?></span>
							<?php endif; ?>
							<?php if ( $type ) : ?>
								<span><?php echo esc_html( $type ); ?></span>
							<?php endif; ?>
							<?php if ( $pickup ) : ?>
								<span><?php echo esc_html( $pickup ); ?></span>
							<?php endif; ?>
						</p>
						<<?php echo esc_html( $tag ); ?> class="ltist-card__title"><?php echo esc_html( $tour->get_name() ); ?></<?php echo esc_html( $tag ); ?>>
						<?php if ( $tagline ) : ?>
							<p class="ltist-card__tagline"><?php echo esc_html( $tagline ); ?></p>
						<?php endif; ?>
						<?php self::price_line( $tour ); ?>
					</div>
				</a>
			</article>
		</li>
		<?php
	}
}
