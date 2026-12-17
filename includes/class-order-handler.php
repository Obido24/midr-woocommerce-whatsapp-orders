<?php
/**
 * WooCommerce order creation for WhatsApp orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Creates WooCommerce orders from the active cart.
 */
class MIDR_WWAO_Order_Handler {

	/**
	 * Plugin settings.
	 *
	 * @var MIDR_WWAO_Settings
	 */
	private $settings;

	/**
	 * Creates the order handler.
	 *
	 * @param MIDR_WWAO_Settings $settings Plugin settings.
	 */
	public function __construct( MIDR_WWAO_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Creates a WooCommerce order from the current cart.
	 *
	 * @return WC_Order|WP_Error Created order or error object.
	 */
	public function create_order_from_cart() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return new WP_Error(
				'midr_wwao_empty_cart',
				__( 'The cart is empty. Please add products before ordering via WhatsApp.', 'midr-woocommerce-whatsapp-orders' )
			);
		}

		try {
			$order = wc_create_order();

			if ( is_wp_error( $order ) ) {
				return $order;
			}

			$this->add_cart_items_to_order( $order );
			$this->add_customer_data_to_order( $order );
			$this->add_shipping_lines_to_order( $order );
			$this->add_coupon_lines_to_order( $order );

			$order->set_created_via( 'midr_wwao' );
			$order->update_meta_data( '_midr_wwao_created_via', 'whatsapp_order_button' );
			$order->update_meta_data( '_midr_wwao_order_source', 'whatsapp' );
			$order->update_meta_data( '_midr_wwao_plugin_version', MIDR_WWAO_VERSION );
			$order->set_status( $this->get_default_order_status() );
			$order->calculate_totals();
			$this->add_whatsapp_order_note( $order );
			$order->save();

			return $order;
		} catch ( Exception $exception ) {
			return new WP_Error(
				'midr_wwao_order_creation_failed',
				$exception->getMessage()
			);
		}
	}

	/**
	 * Adds cart line items to an order.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private function add_cart_items_to_order( WC_Order $order ) {
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			if ( empty( $cart_item['data'] ) || ! $cart_item['data'] instanceof WC_Product ) {
				continue;
			}

			$order->add_product(
				$cart_item['data'],
				isset( $cart_item['quantity'] ) ? absint( $cart_item['quantity'] ) : 1,
				array(
					'variation' => isset( $cart_item['variation'] ) && is_array( $cart_item['variation'] )
						? $cart_item['variation']
						: array(),
					'totals'    => array(
						'subtotal'     => isset( $cart_item['line_subtotal'] ) ? wc_format_decimal( $cart_item['line_subtotal'] ) : 0,
						'subtotal_tax' => isset( $cart_item['line_subtotal_tax'] ) ? wc_format_decimal( $cart_item['line_subtotal_tax'] ) : 0,
						'total'        => isset( $cart_item['line_total'] ) ? wc_format_decimal( $cart_item['line_total'] ) : 0,
						'tax'          => isset( $cart_item['line_tax'] ) ? wc_format_decimal( $cart_item['line_tax'] ) : 0,
						'tax_data'     => isset( $cart_item['line_tax_data'] ) && is_array( $cart_item['line_tax_data'] )
							? $cart_item['line_tax_data']
							: array(),
					),
				)
			);
			$items = $order->get_items( 'line_item' );
			$item  = end( $items );
			if ( $item instanceof WC_Order_Item_Product ) {
				foreach ( (array) apply_filters( 'woocommerce_get_item_data', array(), $cart_item ) as $datum ) {
					if ( ! is_array( $datum ) || empty( $datum['key'] ) ) {
						continue;
					}
					$key = sanitize_text_field( wp_strip_all_tags( (string) $datum['key'] ) );
					$value = sanitize_text_field( wp_strip_all_tags( (string) ( isset( $datum['value'] ) ? $datum['value'] : '' ) ) );
					if ( '' !== $key && '' !== $value && ! $item->meta_exists( $key ) ) {
						$item->add_meta_data( $key, $value, true );
					}
				}
			}
		}
	}

	/**
	 * Adds available customer billing and shipping data to an order.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private function add_customer_data_to_order( WC_Order $order ) {
		if ( ! WC()->customer ) {
			return;
		}

		$customer = WC()->customer;

		$order->set_customer_id( get_current_user_id() );

		$this->set_address_data(
			$order,
			'billing',
			array(
				'first_name' => $customer->get_billing_first_name(),
				'last_name'  => $customer->get_billing_last_name(),
				'company'    => $customer->get_billing_company(),
				'address_1'  => $customer->get_billing_address_1(),
				'address_2'  => $customer->get_billing_address_2(),
				'city'       => $customer->get_billing_city(),
				'state'      => $customer->get_billing_state(),
				'postcode'   => $customer->get_billing_postcode(),
				'country'    => $customer->get_billing_country(),
				'email'      => $customer->get_billing_email(),
				'phone'      => $customer->get_billing_phone(),
			)
		);

		$this->set_address_data(
			$order,
			'shipping',
			array(
				'first_name' => $customer->get_shipping_first_name(),
				'last_name'  => $customer->get_shipping_last_name(),
				'company'    => $customer->get_shipping_company(),
				'address_1'  => $customer->get_shipping_address_1(),
				'address_2'  => $customer->get_shipping_address_2(),
				'city'       => $customer->get_shipping_city(),
				'state'      => $customer->get_shipping_state(),
				'postcode'   => $customer->get_shipping_postcode(),
				'country'    => $customer->get_shipping_country(),
			)
		);
	}

	/**
	 * Adds selected shipping methods from the cart to an order.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private function add_shipping_lines_to_order( WC_Order $order ) {
		$shipping_packages = WC()->shipping() ? WC()->shipping()->get_packages() : array();

		foreach ( $shipping_packages as $package_key => $package ) {
			if ( empty( $package['rates'] ) || ! isset( WC()->session ) ) {
				continue;
			}

			$chosen_methods = WC()->session->get( 'chosen_shipping_methods', array() );
			$chosen_method  = isset( $chosen_methods[ $package_key ] ) ? $chosen_methods[ $package_key ] : '';

			if ( empty( $chosen_method ) || empty( $package['rates'][ $chosen_method ] ) ) {
				continue;
			}

			$rate = $package['rates'][ $chosen_method ];
			$item = new WC_Order_Item_Shipping();

			$item->set_method_title( $rate->get_label() );
			$item->set_method_id( $rate->get_method_id() );
			$item->set_instance_id( $rate->get_instance_id() );
			$item->set_total( wc_format_decimal( $rate->get_cost() ) );
			$item->set_taxes( $rate->get_taxes() );

			$order->add_item( $item );
		}
	}

	/**
	 * Adds applied coupon lines from the cart to an order.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private function add_coupon_lines_to_order( WC_Order $order ) {
		foreach ( WC()->cart->get_coupons() as $coupon_code => $coupon ) {
			$item = new WC_Order_Item_Coupon();

			$item->set_code( $coupon_code );
			$item->set_discount( WC()->cart->get_coupon_discount_amount( $coupon_code ) );
			$item->set_discount_tax( WC()->cart->get_coupon_discount_tax_amount( $coupon_code ) );

			if ( $coupon instanceof WC_Coupon ) {
				$item->add_meta_data( 'coupon_data', $coupon->get_data(), true );
			}

			$order->add_item( $item );
		}
	}

	/**
	 * Sets address data on an order after sanitizing scalar values.
	 *
	 * @param WC_Order              $order        WooCommerce order object.
	 * @param string                $address_type Address type. Accepts billing or shipping.
	 * @param array<string, string> $address      Address fields.
	 * @return void
	 */
	private function set_address_data( WC_Order $order, $address_type, $address ) {
		$sanitized_address = array();

		foreach ( $address as $field => $value ) {
			$sanitized_address[ $field ] = is_scalar( $value ) ? sanitize_text_field( (string) $value ) : '';
		}

		$order->set_address( $sanitized_address, $address_type );
	}

	/**
	 * Adds an internal note describing the WhatsApp handoff.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return void
	 */
	private function add_whatsapp_order_note( WC_Order $order ) {
		$now       = current_datetime();
		$date_time = $now->format(
			(string) get_option( 'date_format' ) . ' ' . (string) get_option( 'time_format' )
		);

		$order->add_order_note(
			sprintf(
				/* translators: %s: WordPress-local date and time. */
				__( 'Order created via MIDR WhatsApp Orders. Customer was redirected to WhatsApp on %s.', 'midr-woocommerce-whatsapp-orders' ),
				sanitize_text_field( $date_time )
			)
		);
	}

	/**
	 * Gets the configured default status for WhatsApp-created orders.
	 *
	 * @return string WooCommerce order status slug without the wc- prefix.
	 */
	private function get_default_order_status() {
		$settings         = $this->settings->get_settings();
		$allowed_statuses = array(
			'whatsapp-order',
			'on-hold',
			'pending',
		);
		$order_status     = isset( $settings['default_order_status'] ) && is_scalar( $settings['default_order_status'] )
			? sanitize_key( (string) $settings['default_order_status'] )
			: MIDR_WWAO_Order_Status::STATUS_SLUG;

		return in_array( $order_status, $allowed_statuses, true )
			? $order_status
			: MIDR_WWAO_Order_Status::STATUS_SLUG;
	}
}
