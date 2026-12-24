<?php
/**
 * Booking a tour: date and guests on the tour page, price, checkout fields and the booking on the order.
 * WooCommerce does the rest (orders, checkout, emails). There is no limit on tours per day.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Booking {

	/** Guests in one booking when the tour does not state a limit. */
	const MAX_GUESTS = 20;

	/** How far ahead a tour can be booked. */
	const MAX_DAYS = 540;

	public static function init(): void {
		add_filter( 'woocommerce_payment_gateways', array( __CLASS__, 'gateways' ) );
		LTIST_Iyzico::init();

		add_filter( 'woocommerce_is_purchasable', array( __CLASS__, 'purchasable' ), 10, 2 );
		add_filter( 'woocommerce_is_sold_individually', '__return_true' );
		add_filter( 'woocommerce_cart_needs_shipping', '__return_false' );
		add_filter( 'woocommerce_add_to_cart_validation', array( __CLASS__, 'validate' ), 10, 2 );
		add_filter( 'woocommerce_add_cart_item_data', array( __CLASS__, 'cart_data' ) );
		add_filter( 'woocommerce_add_to_cart_redirect', 'wc_get_checkout_url' );
		add_filter( 'wc_add_to_cart_message_html', '__return_empty_string' );
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'prices' ) );
		add_action( 'woocommerce_check_cart_items', array( __CLASS__, 'check_cart' ) );
		add_filter( 'woocommerce_get_item_data', array( __CLASS__, 'item_data' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_name', array( __CLASS__, 'remove_link' ), 10, 3 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( __CLASS__, 'order_item' ), 10, 3 );
		add_action( 'template_redirect', array( __CLASS__, 'skip_cart' ), 5 );
		add_filter( 'woocommerce_cart_totals_order_total_html', array( __CLASS__, 'total_html' ) );
		add_action( 'woocommerce_review_order_after_order_total', array( __CLASS__, 'rest_row' ) );
		add_filter( 'woocommerce_get_order_item_totals', array( __CLASS__, 'order_totals' ), 10, 2 );

		add_filter( 'woocommerce_checkout_fields', array( __CLASS__, 'checkout_fields' ) );
		// Our labels and required fields stay as they are when a country is chosen.
		add_filter( 'woocommerce_country_locale_field_selectors', '__return_empty_array' );
		add_filter( 'woocommerce_order_get_payment_method_title', array( __CLASS__, 'payment_title' ), 10, 2 );
		foreach ( array( 'processing', 'on_hold', 'completed', 'cancelled', 'failed', 'refunded' ) as $email ) {
			add_filter( "woocommerce_email_additional_content_customer_{$email}_order", array( __CLASS__, 'email_closing' ) );
		}
		add_filter( 'woocommerce_order_button_text', array( __CLASS__, 'pay_button' ) );
		add_filter( 'woocommerce_get_privacy_policy_text', array( __CLASS__, 'privacy' ) );
		add_filter( 'woocommerce_currency_symbol', array( __CLASS__, 'symbol' ), 10, 2 );
		foreach ( array( 'new_order', 'cancelled_order', 'failed_order' ) as $email ) {
			add_filter( "woocommerce_email_recipient_$email", array( __CLASS__, 'recipient' ) );
		}

		add_filter( 'woocommerce_order_item_display_meta_key', array( __CLASS__, 'meta_label' ), 10, 2 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( __CLASS__, 'meta_value' ), 10, 2 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	/** Payment methods. The test payment exists only on local and test sites without iyzico keys. */
	public static function gateways( array $gateways ): array {
		require_once LTIST_PATH . 'includes/class-ltist-gateway.php';
		$gateways[] = 'LTIST_Gateway';
		if ( self::test_payment() ) {
			require_once LTIST_PATH . 'includes/class-ltist-gateway-test.php';
			$gateways[] = 'LTIST_Gateway_Test';
		}
		return $gateways;
	}

	public static function test_payment(): bool {
		return in_array( wp_get_environment_type(), array( 'local', 'staging' ), true ) && ! LTIST_Iyzico::ready();
	}

	/* ---------- What can be booked, and for how much ---------- */

	/** Booking is open once payments work. Until then the tour page asks for a message. */
	public static function open( WC_Product $tour ): bool {
		return 'publish' === $tour->get_status() && (float) $tour->get_price() > 0 && $tour->get_meta( '_ltist_price_basis' )
			&& ( LTIST_Iyzico::ready() || self::test_payment() );
	}

	/**
	 * Only open tours can be bought.
	 *
	 * @param bool       $purchasable WooCommerce's answer.
	 * @param WC_Product $product     Product.
	 */
	public static function purchasable( $purchasable, $product ): bool {
		return $purchasable && self::open( $product );
	}

	/** Most guests in one booking. */
	public static function max_guests( WC_Product $tour ): int {
		if ( 'group' === $tour->get_meta( '_ltist_price_basis' ) ) {
			$max = LTIST_Tours::group_max( $tour );
			return $max && ! (float) $tour->get_meta( '_ltist_extra' ) ? $max : max( $max, self::MAX_GUESTS );
		}
		$max = (int) $tour->get_meta( '_ltist_guests' );
		return $max ? $max : self::MAX_GUESTS;
	}

	/** Price of a booking. */
	public static function total( WC_Product $tour, int $guests, int $children = 0 ): float {
		$price = (float) $tour->get_price( 'edit' );
		if ( 'group' !== $tour->get_meta( '_ltist_price_basis' ) ) {
			$children = self::child_price( $tour ) ? $children : 0;
			return $price * ( $guests - $children ) + self::child_price( $tour ) * $children;
		}
		foreach ( LTIST_Tours::tiers( $tour ) as $max => $tier ) {
			$price = $tier;
			if ( $guests <= $max ) {
				break;
			}
		}
		return $price;
	}

	/** Part of the price that is paid online, in percent. The rest is paid at the start of the tour. */
	public static function deposit(): int {
		$percent = (int) LTIST_Company::get( 'deposit' );
		return $percent > 0 && $percent < 100 ? $percent : 100;
	}

	/** Amount paid online. Rounded like every price, so that order, email and iyzico show the same number. */
	public static function online( float $total ): float {
		return round( $total * self::deposit() / 100, wc_get_price_decimals() );
	}

	/** Price per child, or 0 when children pay the same. Only for tours priced per person. */
	private static function child_price( WC_Product $tour ): float {
		return 'person' === $tour->get_meta( '_ltist_price_basis' ) ? (float) $tour->get_meta( '_ltist_child_price' ) : 0.0;
	}

	/** At least one guest of a booking is an adult. */
	private static function valid_guests( WC_Product $tour, int $guests, int $children ): bool {
		return $guests >= 1 && $guests <= self::max_guests( $tour ) && $children >= 0 && $children < $guests && ( ! $children || self::child_price( $tour ) );
	}

	/** Guests beyond the group price. They pay during the tour. */
	private static function extra_guests( WC_Product $tour, int $guests ): int {
		$max = LTIST_Tours::group_max( $tour );
		return 'group' === $tour->get_meta( '_ltist_price_basis' ) && $max ? max( 0, $guests - $max ) : 0;
	}

	/** "2 extra guests, US$50 each, paid during the tour". */
	private static function extra_text( int $extra, float $price ): string {
		return $extra ? sprintf(
			/* translators: 1: number of guests, 2: price per guest. */
			_n( '%1$d extra guest, %2$s, paid during the tour', '%1$d extra guests, %2$s each, paid during the tour', $extra, 'localtour' ),
			$extra,
			self::money( $price )
		) : '';
	}

	private static function money( float $amount ): string {
		return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ), ENT_QUOTES, 'UTF-8' );
	}

	/** First and last day that can be booked, in Istanbul time, as Y-m-d. */
	public static function days(): array {
		$today = current_datetime();
		$lead  = max( 0, (int) LTIST_Company::get( 'lead' ) );
		return array( $today->modify( "+$lead days" )->format( 'Y-m-d' ), $today->modify( '+' . self::MAX_DAYS . ' days' )->format( 'Y-m-d' ) );
	}

	private static function valid_day( string $day ): bool {
		$date                 = DateTime::createFromFormat( '!Y-m-d', $day );
		list( $first, $last ) = self::days();
		return $date && $date->format( 'Y-m-d' ) === $day && $day >= $first && $day <= $last;
	}

	/** Date in the site's format. */
	private static function day( string $day ): string {
		return (string) wp_date( LTIST_Languages::date_format( get_option( 'date_format' ) ), strtotime( $day . ' 12:00 UTC' ), new DateTimeZone( 'UTC' ) );
	}

	/* ---------- Tour page ---------- */

	public static function form( WC_Product $tour ): void {
		list( $first, $last ) = self::days();
		$group                = 'group' === $tour->get_meta( '_ltist_price_basis' );
		$max                  = self::max_guests( $tour );
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- shows the choice again after an error.
		$guests   = isset( $_POST['ltist_guests'] ) ? absint( $_POST['ltist_guests'] ) : min( 2, $max );
		$children = isset( $_POST['ltist_children'] ) ? absint( $_POST['ltist_children'] ) : 0;
		$total    = self::total( $tour, $guests, $children );
		$day      = isset( $_POST['ltist_date'] ) ? sanitize_text_field( wp_unslash( $_POST['ltist_date'] ) ) : '';
		// phpcs:enable
		?>
		<form class="ltist-book" method="post" action="<?php echo esc_url( $tour->get_permalink() . '#availability' ); ?>" data-ltist-book
			data-price="<?php echo esc_attr( $tour->get_price() ); ?>"
			data-group="<?php echo esc_attr( $group ? max( 1, LTIST_Tours::group_max( $tour ) ) : 0 ); ?>"
			data-tiers="<?php echo esc_attr( wp_json_encode( array_map( null, array_keys( LTIST_Tours::tiers( $tour ) ), LTIST_Tours::tiers( $tour ) ) ) ); ?>"
			data-child="<?php echo esc_attr( self::child_price( $tour ) ); ?>"
			data-extra="<?php echo esc_attr( (float) $tour->get_meta( '_ltist_extra' ) ); ?>"
			data-symbol="<?php echo esc_attr( html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ) ); ?>"
			data-thousands="<?php echo esc_attr( wc_get_price_thousand_separator() ); ?>"
			data-decimal="<?php echo esc_attr( wc_get_price_decimal_separator() ); ?>"
			data-deposit="<?php echo esc_attr( self::deposit() ); ?>"
			data-decimals="<?php echo esc_attr( wc_get_price_decimals() ); ?>"
			data-week="<?php echo esc_attr( get_option( 'start_of_week' ) ); ?>"
			data-missing="<?php esc_attr_e( 'Please choose a date for your tour.', 'localtour' ); ?>"
			data-previous="<?php esc_attr_e( 'Previous month', 'localtour' ); ?>"
			data-next="<?php esc_attr_e( 'Next month', 'localtour' ); ?>"
			<?php /* translators: 1: price, 2: number of guests. */ ?>
			data-each="<?php esc_attr_e( '%1$s × %2$s guests', 'localtour' ); ?>"
			<?php /* translators: 1: number of extra guests, 2: price for each. */ ?>
			data-extra-text="<?php esc_attr_e( 'Extra guests: %1$s × %2$s, paid during the tour', 'localtour' ); ?>">
			<input type="hidden" name="add-to-cart" value="<?php echo esc_attr( $tour->get_id() ); ?>">
			<div class="ltist-field ltist-book__date">
				<label for="ltist-date"><?php esc_html_e( 'Date', 'localtour' ); ?></label>
				<input id="ltist-date" name="ltist_date" type="date" required min="<?php echo esc_attr( $first ); ?>" max="<?php echo esc_attr( $last ); ?>" value="<?php echo esc_attr( $day ); ?>">
			</div>
			<div class="ltist-book__side">
				<div class="ltist-field">
					<label for="ltist-guests"><?php esc_html_e( 'Guests', 'localtour' ); ?></label>
					<select id="ltist-guests" name="ltist_guests">
						<?php for ( $i = 1; $i <= $max; $i++ ) : ?>
							<option value="<?php echo esc_attr( $i ); ?>"<?php selected( $i, $guests ); ?>><?php echo esc_html( $i ); ?></option>
						<?php endfor; ?>
					</select>
				</div>
				<?php if ( self::child_price( $tour ) ) : ?>
					<div class="ltist-field">
						<?php /* translators: %s: ages, e.g. 3–17. */ ?>
						<label for="ltist-children"><?php echo esc_html( sprintf( __( 'Of these, children aged %s', 'localtour' ), $tour->get_meta( '_ltist_child_ages' ) ) ); ?></label>
						<select id="ltist-children" name="ltist_children">
							<?php for ( $i = 0; $i < $max; $i++ ) : ?>
								<option value="<?php echo esc_attr( $i ); ?>"<?php selected( $i, $children ); ?>><?php echo esc_html( $i ); ?></option>
							<?php endfor; ?>
						</select>
					</div>
				<?php endif; ?>
				<div class="ltist-book__sum" aria-live="polite">
					<p class="ltist-book__chosen" data-ltist-chosen></p>
					<p class="ltist-book__total"><span><?php esc_html_e( 'Total', 'localtour' ); ?></span> <strong data-ltist-total><?php echo esc_html( self::money( $total ) ); ?></strong></p>
					<p class="ltist-book__note" data-ltist-how><?php echo esc_html( LTIST_Tours::tiers( $tour ) ? __( 'per group', 'localtour' ) : LTIST_Tours::basis( $tour ) ); ?></p>
					<p class="ltist-book__note" data-ltist-extra hidden></p>
					<?php if ( self::deposit() < 100 ) : ?>
						<dl class="ltist-book__split">
							<?php /* translators: %d: percent. */ ?>
							<div><dt><?php echo esc_html( sprintf( __( 'Now, online (%d%%)', 'localtour' ), self::deposit() ) ); ?></dt><dd data-ltist-online><?php echo esc_html( self::money( self::online( $total ) ) ); ?></dd></div>
							<div><dt><?php esc_html_e( 'At the start of the tour', 'localtour' ); ?></dt><dd data-ltist-rest><?php echo esc_html( self::money( $total - self::online( $total ) ) ); ?></dd></div>
						</dl>
					<?php endif; ?>
				</div>
				<button class="ltist-btn ltist-btn--primary ltist-btn--lg ltist-btn--block" type="submit"><?php esc_html_e( 'Book this tour', 'localtour' ); ?></button>
				<?php /* translators: %d: number of guests. */ ?>
				<p class="ltist-book__note"><?php echo esc_html( sprintf( __( 'You pay on the next page. More than %d guests? Message us.', 'localtour' ), $max ) ); ?></p>
			</div>
		</form>
		<?php
	}

	/* ---------- Cart ---------- */

	/**
	 * Check date and guests before a tour goes into the cart. Booking a tour again replaces the earlier choice.
	 *
	 * @param bool $passed  Result so far.
	 * @param int  $tour_id Product ID.
	 */
	public static function validate( $passed, $tour_id ): bool {
		$tour   = wc_get_product( $tour_id );
		$choice = self::posted();
		if ( ! $passed || ! $tour ) {
			return false;
		}
		if ( ! self::valid_day( $choice['ltist_date'] ) ) {
			wc_add_notice( __( 'Please choose a date for your tour.', 'localtour' ), 'error' );
			return false;
		}
		if ( ! self::valid_guests( $tour, $choice['ltist_guests'], $choice['ltist_children'] ) ) {
			wc_add_notice( __( 'Please check the number of guests.', 'localtour' ), 'error' );
			return false;
		}
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			if ( (int) $item['product_id'] === (int) $tour_id ) {
				WC()->cart->remove_cart_item( $key );
			}
		}
		return true;
	}

	/** Date and guests from the form. */
	private static function posted(): array {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- adding to one's own cart, as in WooCommerce.
		return array(
			'ltist_date'     => isset( $_POST['ltist_date'] ) && is_string( $_POST['ltist_date'] ) ? sanitize_text_field( wp_unslash( $_POST['ltist_date'] ) ) : '',
			'ltist_guests'   => isset( $_POST['ltist_guests'] ) && is_scalar( $_POST['ltist_guests'] ) ? absint( $_POST['ltist_guests'] ) : 0,
			'ltist_children' => isset( $_POST['ltist_children'] ) && is_scalar( $_POST['ltist_children'] ) ? absint( $_POST['ltist_children'] ) : 0,
		);
		// phpcs:enable
	}

	public static function cart_data( array $data ): array {
		return array_merge( $data, self::posted() );
	}

	/** Full price of a tour in the cart. */
	private static function item_total( WC_Product $tour, array $item ): float {
		return self::total( $tour, max( 1, (int) ( $item['ltist_guests'] ?? 1 ) ), (int) ( $item['ltist_children'] ?? 0 ) );
	}

	/** Rest that is paid at the start of the tours in the cart. */
	private static function cart_rest(): float {
		$rest = 0.0;
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
			$tour  = wc_get_product( $item['product_id'] );
			$total = $tour ? self::item_total( $tour, $item ) : 0.0;
			$rest += $total - self::online( $total );
		}
		return $rest;
	}

	/** The price always comes from the tour, never from the browser. It is the deposit, so that is what iyzico charges. */
	public static function prices( WC_Cart $cart ): void {
		foreach ( $cart->get_cart() as $item ) {
			// A fresh product, because set_price() changes the one in the cart and this can run more than once.
			$tour = wc_get_product( $item['product_id'] );
			if ( $tour ) {
				$item['data']->set_price( self::online( self::item_total( $tour, $item ) ) );
			}
		}
	}

	/** A cart can be days old: take out tours whose date has passed or whose limit has changed. */
	public static function check_cart(): void {
		foreach ( WC()->cart->get_cart() as $key => $item ) {
			$tour   = wc_get_product( $item['product_id'] );
			$guests = (int) ( $item['ltist_guests'] ?? 0 );
			if ( $tour && self::valid_day( (string) ( $item['ltist_date'] ?? '' ) ) && self::valid_guests( $tour, $guests, (int) ( $item['ltist_children'] ?? 0 ) ) ) {
				continue;
			}
			WC()->cart->remove_cart_item( $key );
			/* translators: %s: tour name. */
			wc_add_notice( sprintf( __( 'Please choose a new date for %s.', 'localtour' ), $tour ? $tour->get_name() : __( 'your tour', 'localtour' ) ), 'error' );
		}
	}

	/** Date, guests and full price as label => text. */
	private static function details( WC_Product $tour, string $day, int $guests, int $children ): array {
		$total = self::total( $tour, $guests, $children );
		return array_filter(
			array(
				__( 'Tour date', 'localtour' )    => self::day( $day ),
				__( 'Guests', 'localtour' )       => (string) $guests,
				__( 'Children', 'localtour' )     => $children ? (string) $children : '',
				__( 'Tour price', 'localtour' )   => self::online( $total ) < $total ? self::money( $total ) : '',
				__( 'Extra guests', 'localtour' ) => self::extra_text( self::extra_guests( $tour, $guests ), (float) $tour->get_meta( '_ltist_extra' ) ),
			)
		);
	}

	public static function item_data( array $data, array $item ): array {
		$tour = wc_get_product( $item['product_id'] );
		if ( ! $tour || empty( $item['ltist_date'] ) ) {
			return $data;
		}
		foreach ( self::details( $tour, $item['ltist_date'], (int) $item['ltist_guests'], (int) ( $item['ltist_children'] ?? 0 ) ) as $label => $value ) {
			$data[] = array(
				'key'   => $label,
				'value' => $value,
			);
		}
		return $data;
	}

	/**
	 * "Remove" after the tour name at checkout, because there is no cart page.
	 *
	 * @param string $name Item name.
	 * @param array  $item Cart item.
	 * @param string $key  Cart item key.
	 */
	public static function remove_link( $name, $item, $key ): string {
		return is_checkout() ? sprintf(
			'%s <a class="ltist-order__remove" href="%s" aria-label="%s">%s</a>',
			$name,
			esc_url( wc_get_cart_remove_url( $key ) ),
			/* translators: %s: tour name. */
			esc_attr( sprintf( __( 'Remove %s', 'localtour' ), $item['data']->get_name() ) ),
			esc_html__( 'Remove', 'localtour' )
		) : $name;
	}

	/** The checkout shows the whole order, so the cart page is not needed. */
	public static function skip_cart(): void {
		if ( is_cart() ) {
			$tours = LTIST_Tours::list_url();
			wp_safe_redirect( WC()->cart->is_empty() ? ( $tours ? $tours : LTIST_Languages::home() ) : wc_get_checkout_url() );
			exit;
		}
	}

	/* ---------- Deposit at checkout and on orders ---------- */

	private static function deposit_label(): string {
		/* translators: %d: percent. */
		return sprintf( __( '%d%% deposit', 'localtour' ), self::deposit() );
	}

	/**
	 * "US$135 25% deposit" as the total at checkout.
	 *
	 * @param string $html Total.
	 */
	public static function total_html( $html ): string {
		return self::cart_rest() > 0 ? $html . ' <small class="ltist-deposit">' . esc_html( self::deposit_label() ) . '</small>' : (string) $html;
	}

	/** What is paid at the start of the tour, under the total at checkout. */
	public static function rest_row(): void {
		$rest = self::cart_rest();
		if ( $rest > 0 ) {
			echo '<tr class="ltist-rest"><th>' . esc_html__( 'At the start of the tour', 'localtour' ) . '</th><td>' . esc_html( self::money( $rest ) ) . '</td></tr>';
		}
	}

	/** Rest that is paid at the start of the tours of an order, as agreed when it was booked. */
	public static function order_rest( WC_Order $order ): float {
		return array_sum( array_map( static fn( WC_Order_Item $item ): float => (float) $item->get_meta( 'ltist_rest' ), $order->get_items() ) );
	}

	/**
	 * Totals on the confirmation page, in emails and on the payment page of an order with a deposit.
	 *
	 * @param array    $rows  Rows as array( label, value ).
	 * @param WC_Order $order Order.
	 */
	public static function order_totals( $rows, $order ): array {
		$rest = $order instanceof WC_Order ? self::order_rest( $order ) : 0.0;
		if ( $rest <= 0 ) {
			return $rows;
		}
		$out = array();
		foreach ( $rows as $key => $row ) {
			if ( 'cart_subtotal' === $key ) {
				continue; // The same as the deposit.
			}
			if ( 'order_total' === $key ) {
				$row['label'] = __( 'Deposit, paid online:', 'localtour' );
			}
			$out[ $key ] = $row;
			if ( 'order_total' === $key ) {
				$out['ltist_rest'] = array(
					'label' => __( 'At the start of the tour:', 'localtour' ),
					'value' => esc_html( self::money( $rest ) ),
				);
			}
		}
		return $out;
	}

	/* ---------- Checkout ---------- */

	/** Only what the tour and iyzico need. */
	public static function checkout_fields( array $fields ): array {
		unset( $fields['billing']['billing_company'], $fields['billing']['billing_address_2'], $fields['billing']['billing_state'], $fields['billing']['billing_postcode'] );
		$fields['billing']['billing_phone']['required'] = true;
		$fields['billing']['billing_phone']['label']    = __( 'Phone or WhatsApp, with country code', 'localtour' );
		$order = array( 'first_name', 'last_name', 'email', 'phone', 'country', 'city', 'address_1' );
		foreach ( $order as $i => $name ) {
			$fields['billing'][ 'billing_' . $name ]['priority'] = 10 * ( $i + 1 );
		}
		$fields['order']['order_comments']['label']       = __( 'Hotel, ship or flight, and anything we should know', 'localtour' );
		$fields['order']['order_comments']['placeholder'] = '';
		return $fields;
	}

	/**
	 * The order keeps the title in the guest's language; show it in the language of the page or email.
	 *
	 * @param string   $title Stored title.
	 * @param WC_Order $order Order.
	 */
	public static function payment_title( $title, $order ): string {
		return 'ltist_iyzico' === $order->get_payment_method( 'edit' ) ? __( 'Credit or debit card', 'localtour' ) : (string) $title;
	}

	/**
	 * Last line of the emails to guests, unless another text is set in WooCommerce.
	 *
	 * @param string $text Text set in WooCommerce, or its default.
	 */
	public static function email_closing( $text ): string {
		if ( $text && ! str_starts_with( $text, 'Thanks' ) && ! str_starts_with( $text, 'We hope' ) ) {
			return (string) $text;
		}
		/* translators: 1: email address, 2: phone number. */
		return sprintf( __( 'Questions? Write to %1$s or message us on WhatsApp: %2$s.', 'localtour' ), LTIST_Company::get( 'email' ), LTIST_Company::get( 'phone' ) );
	}

	/** Same promise as under the custom tour form, linked to our own privacy page or section. */
	public static function privacy(): string {
		$url = LTIST_Legal::url( 'privacy' );
		return esc_html__( 'We use your details only for your booking.', 'localtour' )
			. ( $url ? ' <a href="' . esc_url( $url ) . '" target="_blank">' . esc_html__( 'Privacy policy', 'localtour' ) . '</a>' : '' );
	}

	public static function pay_button(): string {
		return __( 'Pay now', 'localtour' );
	}

	/**
	 * "US$", so it is clear which dollar it is.
	 *
	 * @param string $symbol   Symbol.
	 * @param string $currency Currency code.
	 */
	public static function symbol( $symbol, $currency ): string {
		return 'USD' === $currency ? 'US$' : $symbol;
	}

	/**
	 * New bookings go to the agency's address unless another one is set in WooCommerce.
	 *
	 * @param string $recipient Address set in WooCommerce.
	 */
	public static function recipient( $recipient ): string {
		return get_option( 'admin_email' ) === $recipient ? LTIST_Company::get( 'email' ) : (string) $recipient;
	}

	/* ---------- Order ---------- */

	public static function order_item( WC_Order_Item_Product $line, string $key, array $item ): void {
		$tour = wc_get_product( $item['product_id'] );
		if ( ! $tour || empty( $item['ltist_date'] ) ) {
			return;
		}
		$extra = self::extra_guests( $tour, (int) $item['ltist_guests'] );
		$line->add_meta_data( 'ltist_date', $item['ltist_date'] );
		$line->add_meta_data( 'ltist_guests', (int) $item['ltist_guests'] );
		if ( ! empty( $item['ltist_children'] ) ) {
			$line->add_meta_data( 'ltist_children', (int) $item['ltist_children'] );
		}
		$total = self::item_total( $tour, $item );
		if ( self::online( $total ) < $total ) {
			$line->add_meta_data( 'ltist_price', $total );
			$line->add_meta_data( 'ltist_rest', $total - self::online( $total ) );
		}
		if ( $extra ) {
			$line->add_meta_data( 'ltist_extra', $extra . ' x ' . (float) $tour->get_meta( '_ltist_extra' ) );
		}
	}

	/**
	 * Labels of the booking data on orders and in emails.
	 *
	 * @param string       $label Label.
	 * @param WC_Meta_Data $meta  Order line data.
	 */
	public static function meta_label( $label, $meta ): string {
		$labels = array(
			'ltist_date'     => __( 'Tour date', 'localtour' ),
			'ltist_guests'   => __( 'Guests', 'localtour' ),
			'ltist_children' => __( 'Children', 'localtour' ),
			'ltist_price'    => __( 'Tour price', 'localtour' ),
			'ltist_rest'     => __( 'At the start of the tour', 'localtour' ),
			'ltist_extra'    => __( 'Extra guests', 'localtour' ),
		);
		return $labels[ $meta->key ] ?? (string) $label;
	}

	/**
	 * Booking data as text in the language of the page or email.
	 *
	 * @param string       $value Value.
	 * @param WC_Meta_Data $meta  Order line data.
	 */
	public static function meta_value( $value, $meta ): string {
		if ( 'ltist_date' === $meta->key && DateTime::createFromFormat( '!Y-m-d', $meta->value ) ) {
			return esc_html( self::day( $meta->value ) );
		}
		if ( in_array( $meta->key, array( 'ltist_price', 'ltist_rest' ), true ) ) {
			return esc_html( self::money( (float) $meta->value ) );
		}
		if ( 'ltist_extra' === $meta->key && preg_match( '/^(\d+) x ([\d.]+)$/', $meta->value, $m ) ) {
			return esc_html( self::extra_text( (int) $m[1], (float) $m[2] ) );
		}
		return (string) $value;
	}

	public static function columns( array $columns ): array {
		$out = array();
		foreach ( $columns as $id => $label ) {
			$out[ $id ] = $label;
			if ( 'order_number' === $id ) {
				$out['ltist_tour'] = __( 'Tour', 'localtour' );
			}
		}
		return $out;
	}

	/**
	 * Tour, date and the rest still to collect in the order list.
	 *
	 * @param string   $column Column.
	 * @param WC_Order $order  Order.
	 */
	public static function column( $column, $order ): void {
		if ( 'ltist_tour' !== $column ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			echo '<strong>' . esc_html( (string) $item->get_meta( 'ltist_date' ) ) . '</strong> ' . esc_html( LTIST_Languages::agency_name( $item ) ) . '<br>';
		}
		$rest = self::order_rest( $order );
		if ( $rest > 0 ) {
			/* translators: %s: amount. */
			echo esc_html( sprintf( __( '%s due at the start of the tour', 'localtour' ), self::money( $rest ) ) );
		}
	}
}
