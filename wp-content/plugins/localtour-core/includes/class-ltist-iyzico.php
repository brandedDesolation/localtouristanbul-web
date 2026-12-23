<?php
/**
 * Connection to iyzico. The guest pays on iyzico's own page, so card data never reaches this site.
 *
 * Constants in wp-config.php: IYZICO_API_KEY, IYZICO_SECRET_KEY and, on the live site only,
 * IYZICO_BASE_URL (https://api.iyzipay.com). Every other site always uses the sandbox.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Iyzico {

	const SANDBOX = 'https://sandbox-api.iyzipay.com';
	const LIVE    = 'https://api.iyzipay.com';
	const TOKENS  = '_ltist_iyzico_tokens';
	const CHECK   = 'ltist_iyzico_check';

	public static function init(): void {
		add_action( 'woocommerce_api_ltist_iyzico', array( __CLASS__, 'returned' ) );
		add_action( self::CHECK, array( __CLASS__, 'check' ), 10, 2 );
		add_action( 'template_redirect', array( __CLASS__, 'message' ), 5 );
	}

	/** Address of the API, or an empty string when the site must not take payments. */
	private static function base(): string {
		if ( 'production' !== wp_get_environment_type() ) {
			return self::SANDBOX;
		}
		// The live site with sandbox settings would accept test cards.
		return defined( 'IYZICO_BASE_URL' ) && self::LIVE === untrailingslashit( IYZICO_BASE_URL ) ? self::LIVE : '';
	}

	public static function ready(): bool {
		return defined( 'IYZICO_API_KEY' ) && IYZICO_API_KEY && defined( 'IYZICO_SECRET_KEY' ) && IYZICO_SECRET_KEY && self::base();
	}

	/* ---------- Requests ---------- */

	/**
	 * Send a signed request. Returns the answer, or an array with status "failure".
	 *
	 * @param string $path API path.
	 * @param array  $data Request body.
	 */
	private static function request( string $path, array $data ): array {
		$body      = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$random    = bin2hex( random_bytes( 12 ) );
		$signature = hash_hmac( 'sha256', $random . $path . $body, IYZICO_SECRET_KEY );
		$response  = wp_remote_post(
			self::base() . $path,
			array(
				'timeout' => 30,
				'headers' => array(
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
					'x-iyzi-rnd'    => $random,
					// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- iyzico's header format.
					'Authorization' => 'IYZWSv2 ' . base64_encode( 'apiKey:' . IYZICO_API_KEY . "&randomKey:$random&signature:$signature" ),
				),
				'body'    => $body,
			)
		);
		$answer    = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $answer ) || 'success' !== ( $answer['status'] ?? '' ) ) {
			// Only the reason; never the request, which holds personal data.
			$reason = is_wp_error( $response ) ? $response->get_error_message() : ( $answer['errorCode'] ?? wp_remote_retrieve_response_code( $response ) ) . ' ' . ( $answer['errorMessage'] ?? '' );
			wc_get_logger()->error( "$path order {$data['conversationId']}: $reason", array( 'source' => 'iyzico' ) );
			$answer           = is_array( $answer ) ? $answer : array();
			$answer['status'] = 'failure';
		}
		return $answer;
	}

	/**
	 * Check the signature of an answer.
	 *
	 * @param array $answer Answer.
	 * @param array $keys   Signed fields in iyzico's order.
	 */
	private static function signed( array $answer, array $keys ): bool {
		$values = array_map( static fn( string $key ): string => (string) ( $answer[ $key ] ?? '' ), $keys );
		return hash_equals( hash_hmac( 'sha256', implode( ':', $values ), IYZICO_SECRET_KEY ), (string) ( $answer['signature'] ?? '' ) );
	}

	private static function amount( float $amount ): string {
		return number_format( $amount, 2, '.', '' );
	}

	/* ---------- Payment ---------- */

	/** Start a payment. Returns the address of iyzico's payment page, or an empty string. */
	public static function start( WC_Order $order ): string {
		$name    = trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() );
		$country = WC()->countries->countries[ $order->get_billing_country() ] ?? $order->get_billing_country();
		$address = array(
			'contactName' => $name,
			'city'        => $order->get_billing_city(),
			'country'     => $country,
			'address'     => $order->get_billing_address_1(),
		);
		$items   = array();
		foreach ( $order->get_items() as $item ) {
			$items[] = array(
				'id'        => (string) $item->get_product_id(),
				'name'      => $item->get_name(),
				'category1' => 'Tour',
				'itemType'  => 'VIRTUAL',
				'price'     => self::amount( (float) $item->get_total() + (float) $item->get_total_tax() ),
			);
		}
		$answer = self::request(
			'/payment/iyzipos/checkoutform/initialize/auth/ecom',
			array(
				'locale'              => str_starts_with( get_locale(), 'tr' ) ? 'tr' : 'en',
				'conversationId'      => (string) $order->get_id(),
				'price'               => self::amount( array_sum( array_column( $items, 'price' ) ) ),
				'paidPrice'           => self::amount( (float) $order->get_total() ),
				'currency'            => $order->get_currency(),
				'basketId'            => (string) $order->get_id(),
				'paymentGroup'        => 'PRODUCT',
				'callbackUrl'         => add_query_arg(
					array(
						'order' => $order->get_id(),
						'key'   => $order->get_order_key(),
					),
					WC()->api_request_url( 'ltist_iyzico' )
				),
				'enabledInstallments' => array( 1 ),
				'buyer'               => array(
					'id'                  => 'order-' . $order->get_id(),
					'name'                => $order->get_billing_first_name(),
					'surname'             => $order->get_billing_last_name(),
					// Guests from abroad have no Turkish identity number; iyzico accepts this value for them.
					'identityNumber'      => '11111111111',
					'email'               => $order->get_billing_email(),
					'gsmNumber'           => (string) preg_replace( '/[^\d+]/', '', $order->get_billing_phone() ),
					'registrationAddress' => $order->get_billing_address_1(),
					'city'                => $order->get_billing_city(),
					'country'             => $country,
					'ip'                  => $order->get_customer_ip_address(),
				),
				'billingAddress'      => $address,
				'shippingAddress'     => $address,
				'basketItems'         => $items,
			)
		);
		$url    = (string) ( $answer['paymentPageUrl'] ?? '' );
		if ( 'success' !== $answer['status'] || ! $url || empty( $answer['token'] ) || ! self::signed( $answer, array( 'conversationId', 'token' ) ) ) {
			return '';
		}
		$order->update_meta_data( self::TOKENS, array_merge( self::tokens( $order ), array( $answer['token'] ) ) );
		$order->save();
		// The guest may close the page after paying, before iyzico sends them back here.
		foreach ( array( 10, 40 ) as $minutes ) {
			as_schedule_single_action( time() + $minutes * MINUTE_IN_SECONDS, self::CHECK, array( $order->get_id(), $answer['token'] ), 'localtour' );
		}
		return $url;
	}

	private static function tokens( WC_Order $order ): array {
		$tokens = $order->get_meta( self::TOKENS );
		return is_array( $tokens ) ? $tokens : array();
	}

	/** The guest comes back from iyzico with a token. What happened is asked from iyzico, not read from the browser. */
	public static function returned(): void {
		// phpcs:disable WordPress.Security.NonceVerification -- the order key, the token and iyzico's own answer are checked.
		$order = wc_get_order( absint( $_GET['order'] ?? 0 ) );
		$key   = sanitize_text_field( wp_unslash( $_GET['key'] ?? '' ) );
		$token = sanitize_text_field( wp_unslash( $_POST['token'] ?? '' ) );
		// phpcs:enable
		if ( ! $order instanceof WC_Order || ! $order->key_is_valid( $key ) || ! in_array( $token, self::tokens( $order ), true ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
		LTIST_Languages::use_order_language( $order );
		$done = self::settle( $order, $token );
		wp_safe_redirect( $done ? $order->get_checkout_order_received_url() : add_query_arg( 'ltist_payment', 'failed', $order->get_checkout_payment_url() ) );
		exit;
	}

	/**
	 * Scheduled check of a payment whose guest did not come back.
	 *
	 * @param int    $order_id Order ID.
	 * @param string $token    Payment token.
	 */
	public static function check( $order_id, $token ): void {
		$order = wc_get_order( $order_id );
		if ( $order instanceof WC_Order && self::ready() ) {
			self::settle( $order, (string) $token );
		}
	}

	/** Ask iyzico for the result and record it on the order. True when the order is paid or waits for a review. */
	private static function settle( WC_Order $order, string $token ): bool {
		$answer  = self::request(
			'/payment/iyzipos/checkoutform/auth/ecom/detail',
			array(
				'locale'         => 'en',
				'conversationId' => (string) $order->get_id(),
				'token'          => $token,
			)
		);
		$payment = (string) ( $answer['paymentId'] ?? '' );
		if ( $order->is_paid() || $order->has_status( array( 'on-hold', 'refunded' ) ) ) {
			$paid = 'success' === $answer['status'] && 'SUCCESS' === ( $answer['paymentStatus'] ?? '' );
			if ( $paid && $payment && $payment !== $order->get_transaction_id() && $payment !== $order->get_meta( '_ltist_second_payment' ) ) {
				$order->update_meta_data( '_ltist_second_payment', $payment );
				$order->save();
				/* translators: %s: payment number. */
				$order->add_order_note( sprintf( __( 'This order was paid twice. Refund payment %s in the iyzico panel.', 'localtour' ), $payment ) );
			}
			return true;
		}
		if ( 'success' !== $answer['status'] || 'SUCCESS' !== ( $answer['paymentStatus'] ?? '' ) ) {
			return false;
		}
		$fraud = (int) ( $answer['fraudStatus'] ?? 0 );
		$valid = self::signed( $answer, array( 'paymentStatus', 'paymentId', 'currency', 'basketId', 'conversationId', 'paidPrice', 'price', 'token' ) )
			&& (string) $order->get_id() === (string) ( $answer['basketId'] ?? '' )
			&& hash_equals( $token, (string) ( $answer['token'] ?? '' ) )
			&& $order->get_currency() === (string) ( $answer['currency'] ?? '' )
			&& abs( (float) ( $answer['paidPrice'] ?? 0 ) - (float) $order->get_total() ) < 0.01;

		if ( -1 === $fraud ) {
			return false;
		}
		if ( ! $valid || 1 !== $fraud ) {
			$order->set_transaction_id( $payment );
			$order->update_status( 'on-hold', __( 'Check this payment in the iyzico panel before confirming the tour.', 'localtour' ) );
			return true;
		}
		$order->payment_complete( $payment );
		return true;
	}

	/** Tell the guest why they are back on the payment page. */
	public static function message(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only shows a message.
		if ( isset( $_GET['ltist_payment'] ) && is_checkout_pay_page() ) {
			wc_add_notice( __( 'The payment did not go through and nothing was booked. You can try again.', 'localtour' ), 'error' );
		}
	}

	/** Refund all or part of a payment. */
	public static function refund( WC_Order $order, float $amount ): bool {
		$answer = self::request(
			'/v2/payment/refund',
			array(
				'locale'         => 'en',
				'conversationId' => (string) $order->get_id(),
				'paymentId'      => $order->get_transaction_id(),
				'price'          => self::amount( $amount ),
				'currency'       => $order->get_currency(),
				'ip'             => WC_Geolocation::get_ip_address(),
			)
		);
		return 'success' === $answer['status'];
	}
}
