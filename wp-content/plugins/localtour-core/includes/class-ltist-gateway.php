<?php
/**
 * iyzico as a WooCommerce payment method.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Gateway extends WC_Payment_Gateway {

	public function __construct() {
		$this->id                 = 'ltist_iyzico';
		$this->method_title       = 'iyzico';
		$this->method_description = LTIST_Iyzico::ready()
			? __( 'Connected. Guests pay on the iyzico page.', 'localtour' )
			: __( 'Not connected. The keys belong in wp-config.php, see the README.', 'localtour' );
		$this->title              = __( 'Credit or debit card', 'localtour' );
		$this->description        = __( 'You pay on the secure iyzico page and come back here.', 'localtour' );
		$this->enabled            = 'yes';
		$this->supports           = array( 'products', 'refunds' );
	}

	public function is_available() {
		return LTIST_Iyzico::ready() && parent::is_available();
	}

	/**
	 * Send the guest to iyzico.
	 *
	 * @param int $order_id Order ID.
	 */
	public function process_payment( $order_id ) {
		$url = LTIST_Iyzico::start( wc_get_order( $order_id ) );
		if ( ! $url ) {
			wc_add_notice( __( 'The payment page could not be opened. Please try again or message us on WhatsApp.', 'localtour' ), 'error' );
			return array( 'result' => 'failure' );
		}
		return array(
			'result'   => 'success',
			'redirect' => $url,
		);
	}

	/**
	 * Refund from the order screen.
	 *
	 * @param int        $order_id Order ID.
	 * @param float|null $amount   Amount.
	 * @param string     $reason   Reason.
	 */
	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		$order = wc_get_order( $order_id );
		if ( ! $order || ! $order->get_transaction_id() || (float) $amount <= 0 ) {
			return false;
		}
		return LTIST_Iyzico::refund( $order, (float) $amount )
			? true
			: new WP_Error( 'ltist_refund', __( 'iyzico did not accept the refund. Try it in the iyzico panel.', 'localtour' ) );
	}
}
