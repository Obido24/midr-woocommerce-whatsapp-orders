<?php
/**
 * Custom WooCommerce order status for WhatsApp orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the WhatsApp order status with WooCommerce.
 */
class MIDR_WWAO_Order_Status {

	/**
	 * WooCommerce order status key, including the required wc- prefix.
	 *
	 * @var string
	 */
	const STATUS_KEY = 'wc-whatsapp-order';

	/**
	 * WooCommerce order status slug, without the wc- prefix.
	 *
	 * @var string
	 */
	const STATUS_SLUG = 'whatsapp-order';

	/**
	 * Registers WordPress and WooCommerce hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'init', array( $this, 'register_order_status' ) );
		add_filter( 'wc_order_statuses', array( $this, 'add_order_status_to_list' ) );
	}

	/**
	 * Registers the custom WhatsApp order status.
	 *
	 * @return void
	 */
	public function register_order_status() {
		register_post_status(
			self::STATUS_KEY,
			array(
				'label'                     => _x( 'WhatsApp Order', 'Order status', 'midr-woocommerce-whatsapp-orders' ),
				'public'                    => false,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: Number of WhatsApp orders. */
				'label_count'               => _n_noop(
					'WhatsApp Order <span class="count">(%s)</span>',
					'WhatsApp Orders <span class="count">(%s)</span>',
					'midr-woocommerce-whatsapp-orders'
				),
			)
		);
	}

	/**
	 * Adds the custom status to WooCommerce order status dropdowns and filters.
	 *
	 * @param array<string, string> $order_statuses WooCommerce order statuses.
	 * @return array<string, string> Updated order statuses.
	 */
	public function add_order_status_to_list( $order_statuses ) {
		$updated_statuses = array();

		foreach ( $order_statuses as $status_key => $status_label ) {
			$updated_statuses[ $status_key ] = $status_label;

			if ( 'wc-on-hold' === $status_key ) {
				$updated_statuses[ self::STATUS_KEY ] = _x(
					'WhatsApp Order',
					'Order status',
					'midr-woocommerce-whatsapp-orders'
				);
			}
		}

		if ( ! isset( $updated_statuses[ self::STATUS_KEY ] ) ) {
			$updated_statuses[ self::STATUS_KEY ] = _x(
				'WhatsApp Order',
				'Order status',
				'midr-woocommerce-whatsapp-orders'
			);
		}

		return $updated_statuses;
	}
}
