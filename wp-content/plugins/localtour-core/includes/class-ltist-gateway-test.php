<?php
/**
 * Test payment without money. LTIST_Booking adds it only on local and test sites without iyzico keys.
 *
 * @package LocalTourCore
 */

defined( 'ABSPATH' ) || exit;

final class LTIST_Gateway_Test extends WC_Payment_Gateway {

	public function __construct() {
		$this->id           = 'ltist_test';
		$this->method_title = __( 'Test payment', 'localtour' );
		$this->title        = __( 'Test payment', 'localtour' );
		$this->description  = __( 'Only on the test site: the order is marked as paid and no money is taken.', 'localtour' );
		$this->enabled      = 'yes';
	}

	/**
	 * Mark the order as paid.
	 *
	 * @param int $order_id Order ID.
	 */
	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		$order->payment_complete( 'test' );
		return array(
			'result'   => 'success',
			'redirect' => $this->get_return_url( $order ),
		);
	}
}
