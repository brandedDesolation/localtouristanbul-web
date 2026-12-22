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
		add_action( 'woocommerce_admin_process_product_object', array( __CLASS__, 'save' ) );
		// No sales until tours can be booked for a date (docs/decisions.md). Remove with the booking step.
		add_filter( 'woocommerce_is_purchasable', '__return_false' );
	}

	/** Extra product fields as meta key => array( label, options or input type ). */
	private static function meta_fields(): array {
		return array(
			'_ltist_label'         => array( __( 'Label on the photo', 'localtour' ), 'text' ),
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
			'_ltist_price_basis'   => array(
				__( 'Price is', 'localtour' ),
				array(
					''       => __( 'Not confirmed (shows only "from")', 'localtour' ),
					'person' => __( 'Per person', 'localtour' ),
					'group'  => __( 'Per group', 'localtour' ),
				),
			),
			'_ltist_group_max'     => array( __( 'Group price covers up to (guests)', 'localtour' ), 'number' ),
		);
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

	/** "per person", "per group (up to 8)", or empty while the client has not confirmed it. */
	public static function basis( WC_Product $tour ): string {
		$max = (int) $tour->get_meta( '_ltist_group_max' );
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
		$currency = get_woocommerce_currency();
		$symbol   = 'USD' === $currency ? 'US$' : html_entity_decode( get_woocommerce_currency_symbol( $currency ) );
		return $symbol . number_format_i18n( (float) $tour->get_price() );
	}

	/**
	 * Print one tour card as a list item.
	 *
	 * @param WC_Product $tour Tour.
	 * @param array      $args heading: h2 or h3; hidden: start hidden.
	 */
	public static function card( WC_Product $tour, array $args = array() ): void {
		$tag      = 'h2' === ( $args['heading'] ?? 'h3' ) ? 'h2' : 'h3';
		$label    = $tour->get_meta( '_ltist_label' );
		$tagline  = $tour->get_meta( '_ltist_tagline' );
		$pickup   = $tour->get_meta( '_ltist_pickup' );
		$duration = self::duration( $tour );
		$basis    = self::basis( $tour );
		$slugs    = wp_list_pluck( wc_get_product_terms( $tour->get_id(), 'product_cat' ), 'slug' );
		?>
		<li data-filters="<?php echo esc_attr( implode( ' ', $slugs ) ); ?>" data-price="<?php echo esc_attr( $tour->get_price() ); ?>"<?php echo empty( $args['hidden'] ) ? '' : ' hidden'; ?>>
			<article class="ltist-card">
				<a class="ltist-card__link" href="<?php echo esc_url( $tour->get_permalink() ); ?>">
					<div class="ltist-card__media">
						<?php echo wp_get_attachment_image( (int) $tour->get_image_id(), 'ltist-card', false, array( 'sizes' => '(min-width: 72rem) 22rem, (min-width: 48rem) 40vw, 82vw' ) ); ?>
						<?php if ( $label ) : ?>
							<span class="ltist-pill"><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
					</div>
					<div class="ltist-card__body">
						<p class="ltist-meta">
							<?php if ( $duration ) : ?>
								<span><svg class="ltist-icon" aria-hidden="true" focusable="false"><use href="#i-clock"/></svg><?php echo esc_html( $duration ); ?></span>
							<?php endif; ?>
							<span><?php esc_html_e( 'Private', 'localtour' ); ?></span>
							<?php if ( $pickup ) : ?>
								<span><?php echo esc_html( $pickup ); ?></span>
							<?php endif; ?>
						</p>
						<<?php echo esc_html( $tag ); ?> class="ltist-card__title"><?php echo esc_html( $tour->get_name() ); ?></<?php echo esc_html( $tag ); ?>>
						<?php if ( $tagline ) : ?>
							<p class="ltist-card__tagline"><?php echo esc_html( $tagline ); ?></p>
						<?php endif; ?>
						<?php if ( '' !== $tour->get_price() ) : ?>
							<p class="ltist-price">
								<?php
								/* translators: %s: price. */
								echo wp_kses( sprintf( __( 'from %s', 'localtour' ), '<strong>' . esc_html( self::price( $tour ) ) . '</strong>' ), array( 'strong' => array() ) );
								if ( $basis ) {
									echo ' <span>' . esc_html( $basis ) . '</span>';
								}
								?>
							</p>
						<?php endif; ?>
					</div>
				</a>
			</article>
		</li>
		<?php
	}
}
