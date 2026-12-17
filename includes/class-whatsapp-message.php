<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WhatsApp message generation for MIDR WooCommerce WhatsApp Orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

/**
 * Reads the WooCommerce cart and creates a WhatsApp order-request URL.
 */
class MIDR_WWAO_WhatsApp_Message {

	/**
	 * Plugin settings.
	 *
	 * @var MIDR_WWAO_Settings
	 */
	private $settings;

	/**
	 * Creates the WhatsApp message service.
	 *
	 * @param MIDR_WWAO_Settings $settings Plugin settings.
	 */
	public function __construct( MIDR_WWAO_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Gets the current WooCommerce cart items.
	 *
	 * @return array<int, array<string, array<int, string>|int|string>> Cart item details.
	 */
	public function get_cart_items() {
		$cart = $this->get_cart();

		if ( ! $cart || $cart->is_empty() ) {
			return array();
		}

		$items = array();

		foreach ( $cart->get_cart() as $cart_item ) {
			$product = isset( $cart_item['data'] ) ? $cart_item['data'] : false;

			if ( ! $product instanceof WC_Product || ! $product->exists() ) {
				continue;
			}

			$quantity   = isset( $cart_item['quantity'] ) ? absint( $cart_item['quantity'] ) : 0;
			$line_total = isset( $cart_item['line_total'] ) ? (float) $cart_item['line_total'] : 0.0;

			if ( $cart->display_prices_including_tax() && isset( $cart_item['line_tax'] ) ) {
				$line_total += (float) $cart_item['line_tax'];
			}

			$unit_price = wc_get_price_to_display(
				$product,
				array(
					'qty' => 1,
				)
			);

			$items[] = array(
				'name'       => sanitize_text_field( $product->get_name() ),
				'details'    => $this->get_cart_item_detail_lines( $cart_item, $product ),
				'quantity'   => $quantity,
				'unit_price' => $this->format_price( $unit_price ),
				'line_total' => $this->format_price( $line_total ),
			);
		}

		return $items;
	}

	/**
	 * Gets customer details available in the WooCommerce session.
	 *
	 * @return array<string, string> Customer details.
	 */
	public function get_customer_data() {
		$data = array(
			'name'             => '',
			'phone'            => '',
			'email'            => '',
			'billing_address'  => '',
			'shipping_address' => '',
		);

		if ( ! function_exists( 'WC' ) || ! WC()->customer ) {
			return $data;
		}

		$customer = WC()->customer;
		$full_name = trim(
			sanitize_text_field( $customer->get_billing_first_name() ) . ' ' .
			sanitize_text_field( $customer->get_billing_last_name() )
		);

		$data['name']             = $full_name;
		$data['phone']            = sanitize_text_field( $customer->get_billing_phone() );
		$data['email']            = sanitize_email( $customer->get_billing_email() );
		$data['billing_address']  = $this->get_formatted_customer_address( $customer, 'billing' );
		$data['shipping_address'] = $this->get_formatted_customer_address( $customer, 'shipping' );

		return $data;
	}

	/**
	 * Builds the WhatsApp order-request message.
	 *
	 * @param WC_Order|null $order WooCommerce order created for this WhatsApp request.
	 * @return string Plain-text message, or an empty string when the cart is empty.
	 */
	public function build_message( $order = null ) {
		if ( $order instanceof WC_Order ) {
			return $this->build_order_message( $order );
		}

		$cart       = $this->get_cart();
		$cart_items = $this->get_cart_items();

		if ( ! $cart || empty( $cart_items ) ) {
			return '';
		}

		$settings = $this->settings->get_settings();
		$customer = ! empty( $settings['include_customer_information'] ) ? $this->get_customer_data() : array();
		$lines    = array();
		$header   = sanitize_textarea_field( $settings['message_header'] );
		$footer   = sanitize_textarea_field( $settings['message_footer'] );
		$now      = current_datetime();
		$date     = sanitize_text_field( $now->format( (string) get_option( 'date_format' ) ) );
		$time     = sanitize_text_field( $now->format( (string) get_option( 'time_format' ) ) );
		$website  = esc_url_raw( home_url( '/' ) );

		if ( '' !== $header ) {
			$lines[] = $header;
		}

		$lines[] = '====================================';
		$lines[] = $this->format_labelled_value( __( 'Store', 'midr-woocommerce-whatsapp-orders' ), sanitize_text_field( $settings['store_name'] ) );
		$lines[] = $this->format_labelled_value( __( 'Order Date', 'midr-woocommerce-whatsapp-orders' ), $date );
		$lines[] = $this->format_labelled_value( __( 'Order Time', 'midr-woocommerce-whatsapp-orders' ), $time );
		$lines[] = $this->format_labelled_value( __( 'Website', 'midr-woocommerce-whatsapp-orders' ), $website );
		$lines[] = '';
		if ( $customer ) {
			foreach ( array( 'name' => 'Name', 'phone' => 'Phone', 'email' => 'Email', 'shipping_address' => 'Shipping Address' ) as $key => $label ) {
				if ( ! empty( $customer[ $key ] ) ) {
					$lines[] = $this->format_labelled_value( __( $label, 'midr-woocommerce-whatsapp-orders' ), $customer[ $key ] );
				}
			}
			$lines[] = '';
		}
		$lines[] = __( 'PRODUCTS', 'midr-woocommerce-whatsapp-orders' );
		$lines[] = '------------------------------------';

		foreach ( $cart_items as $index => $item ) {
			/* translators: 1: Product position, 2: Product name. */
			$lines[] = sprintf( __( '%1$d. %2$s', 'midr-woocommerce-whatsapp-orders' ), $index + 1, $item['name'] );
			if ( ! empty( $item['details'] ) && is_array( $item['details'] ) ) {
				foreach ( $item['details'] as $detail ) {
					$lines[] = $detail;
				}
			}
			$lines[] = $this->format_labelled_value( __( 'Qty', 'midr-woocommerce-whatsapp-orders' ), (string) $item['quantity'] );
			$lines[] = $this->format_labelled_value( __( 'Unit Price', 'midr-woocommerce-whatsapp-orders' ), $item['unit_price'] );
			$lines[] = $this->format_labelled_value( __( 'Line Total', 'midr-woocommerce-whatsapp-orders' ), $item['line_total'] );
			$lines[] = '';
		}

		$subtotal = (float) $cart->get_subtotal();
		$shipping = (float) $cart->get_shipping_total();

		if ( $cart->display_prices_including_tax() ) {
			$subtotal += (float) $cart->get_subtotal_tax();
			$shipping += (float) $cart->get_shipping_tax();
		}

		$lines[] = '------------------------------------';
		$lines[] = $this->format_labelled_value( __( 'Subtotal', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $subtotal ) );
		$chosen_rate = ! empty( $settings['include_delivery_information'] ) ? $this->get_chosen_shipping_rate() : null;
		if ( $chosen_rate ) {
			$lines[] = $this->format_labelled_value( __( 'Fulfilment', 'midr-woocommerce-whatsapp-orders' ), $chosen_rate->get_label() );
			if ( 'local_pickup' !== $chosen_rate->get_method_id() ) {
				$lines[] = $this->format_labelled_value( __( 'Fulfilment Fee', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $shipping ) );
			}
		}
		if ( (float) $cart->get_discount_total() > 0 ) {
			$lines[] = $this->format_labelled_value( __( 'Discount', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $cart->get_discount_total() ) );
		}
		if ( (float) $cart->get_total_tax() > 0 ) {
			$lines[] = $this->format_labelled_value( __( 'Tax', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $cart->get_total_tax() ) );
		}
		$lines[] = $this->format_labelled_value(
			$chosen_rate ? __( 'Cart Total', 'midr-woocommerce-whatsapp-orders' ) : __( 'Cart Total Before Delivery', 'midr-woocommerce-whatsapp-orders' ),
			$this->format_price( (float) $cart->get_total( 'edit' ) )
		);
		$lines[] = '====================================';

		if ( '' !== $footer ) {
			$lines[] = $footer;
		}

		return implode( "\n", $lines );
	}

	/** Read only the currently selected native WooCommerce shipping rate. */
	private function get_chosen_shipping_rate() {
		if ( ! function_exists( 'WC' ) || ! WC()->session || ! WC()->shipping() ) {
			return null;
		}
		$chosen   = (array) WC()->session->get( 'chosen_shipping_methods', array() );
		$packages = WC()->shipping()->get_packages();
		foreach ( $packages as $index => $package ) {
			$id = isset( $chosen[ $index ] ) ? $chosen[ $index ] : '';
			if ( $id && isset( $package['rates'][ $id ] ) && $package['rates'][ $id ] instanceof WC_Shipping_Rate ) {
				return $package['rates'][ $id ];
			}
		}
		return null;
	}

	/**
	 * Builds the WhatsApp order-request message from a WooCommerce order.
	 *
	 * @param WC_Order $order WooCommerce order.
	 * @return string Plain-text WhatsApp message.
	 */
	private function build_order_message( WC_Order $order ) {
		$settings = $this->settings->get_settings();
		$lines    = array();
		$header   = sanitize_textarea_field( $settings['message_header'] );
		$footer   = sanitize_textarea_field( $settings['message_footer'] );
		$date     = $order->get_date_created()
			? sanitize_text_field( $order->get_date_created()->date_i18n( (string) get_option( 'date_format' ) ) )
			: '';
		$time     = $order->get_date_created()
			? sanitize_text_field( $order->get_date_created()->date_i18n( (string) get_option( 'time_format' ) ) )
			: '';
		$website  = esc_url_raw( home_url( '/' ) );

		if ( '' !== $header ) {
			$lines[] = $header;
		}

		$lines[] = '====================================';
		$lines[] = $this->format_labelled_value( __( 'Order Number', 'midr-woocommerce-whatsapp-orders' ), '#' . $order->get_order_number() );
		$lines[] = $this->format_labelled_value( __( 'Store', 'midr-woocommerce-whatsapp-orders' ), sanitize_text_field( $settings['store_name'] ) );
		$lines[] = $this->format_labelled_value( __( 'Order Date', 'midr-woocommerce-whatsapp-orders' ), $date );
		$lines[] = $this->format_labelled_value( __( 'Order Time', 'midr-woocommerce-whatsapp-orders' ), $time );
		$lines[] = $this->format_labelled_value( __( 'Website', 'midr-woocommerce-whatsapp-orders' ), $website );
		$lines[] = '';
		if ( ! empty( $settings['include_customer_information'] ) ) {
			$lines[] = __( 'CUSTOMER DETAILS', 'midr-woocommerce-whatsapp-orders' );
			$lines[] = '------------------------------------';
			foreach ( array( 'Name' => $this->get_order_customer_name( $order ), 'Phone' => $order->get_billing_phone(), 'Email' => $order->get_billing_email(), 'Shipping Address' => $this->get_formatted_order_address( $order, 'shipping' ) ) as $label => $value ) {
				if ( $value ) {
					$lines[] = $this->format_labelled_value( $label, $value );
				}
			}
			$lines[] = '';
		}
		$lines[] = __( 'PRODUCTS', 'midr-woocommerce-whatsapp-orders' );
		$lines[] = '------------------------------------';

		$item_index = 1;

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}

			$product_name = $item->get_name();
			$quantity     = $item->get_quantity();
			$line_total   = (float) $item->get_total();
			$unit_price   = $quantity > 0 ? $line_total / $quantity : $line_total;

			/* translators: 1: Product position, 2: Product name. */
			$lines[] = sprintf( __( '%1$d. %2$s', 'midr-woocommerce-whatsapp-orders' ), $item_index, sanitize_text_field( $product_name ) );
			foreach ( $this->get_order_item_detail_lines( $item ) as $detail ) {
				$lines[] = $detail;
			}
			$lines[] = $this->format_labelled_value( __( 'Qty', 'midr-woocommerce-whatsapp-orders' ), (string) $quantity );
			$lines[] = $this->format_labelled_value( __( 'Unit Price', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $unit_price ) );
			$lines[] = $this->format_labelled_value( __( 'Line Total', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $line_total ) );
			$lines[] = '';

			$item_index++;
		}

		$lines[] = '------------------------------------';
		$lines[] = $this->format_labelled_value( __( 'Subtotal', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $order->get_subtotal() ) );
		$this->add_order_coupon_lines( $lines, $order );
		if ( ! empty( $settings['include_delivery_information'] ) && $order->get_shipping_methods() ) {
			$this->add_order_shipping_method_lines( $lines, $order );
			$lines[] = $this->format_labelled_value( __( 'Shipping', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $order->get_shipping_total() ) );
		}
		$lines[] = $this->format_labelled_value( $order->get_shipping_methods() ? __( 'Order Total', 'midr-woocommerce-whatsapp-orders' ) : __( 'Order Total Before Delivery', 'midr-woocommerce-whatsapp-orders' ), $this->format_price( $order->get_total() ) );
		$lines[] = '====================================';

		if ( '' !== $footer ) {
			$lines[] = $footer;
		}

		return implode( "\n", $lines );
	}

	/**
	 * Adds coupon and discount details from an order to message lines.
	 *
	 * @param array<int, string> $lines Message lines.
	 * @param WC_Order           $order WooCommerce order.
	 * @return void
	 */
	private function add_order_coupon_lines( &$lines, WC_Order $order ) {
		$coupons = $order->get_coupon_codes();

		if ( empty( $coupons ) ) {
			return;
		}

		$lines[] = $this->format_labelled_value(
			__( 'Coupon', 'midr-woocommerce-whatsapp-orders' ),
			implode( ', ', array_map( 'sanitize_text_field', $coupons ) )
		);
		$lines[] = $this->format_labelled_value(
			__( 'Discount', 'midr-woocommerce-whatsapp-orders' ),
			$this->format_price( $order->get_discount_total() )
		);
	}

	/**
	 * Adds shipping method details from an order to message lines.
	 *
	 * @param array<int, string> $lines Message lines.
	 * @param WC_Order           $order WooCommerce order.
	 * @return void
	 */
	private function add_order_shipping_method_lines( &$lines, WC_Order $order ) {
		$shipping_methods = array();

		foreach ( $order->get_shipping_methods() as $shipping_item ) {
			if ( ! $shipping_item instanceof WC_Order_Item_Shipping ) {
				continue;
			}

			$shipping_methods[] = sanitize_text_field( $shipping_item->get_method_title() );
		}

		$shipping_methods = array_filter( $shipping_methods );

		if ( empty( $shipping_methods ) ) {
			return;
		}

		$lines[] = $this->format_labelled_value(
			__( 'Shipping Method', 'midr-woocommerce-whatsapp-orders' ),
			implode( ', ', $shipping_methods )
		);
	}

	/**
	 * Generates an encoded wa.me URL for the current cart.
	 *
	 * @param WC_Order|null $order WooCommerce order created for this WhatsApp request.
	 * @return string WhatsApp URL, or an empty string when it cannot be generated.
	 */
	public function generate_whatsapp_url( $order = null ) {
		$settings        = $this->settings->get_settings();
		$business_number = midr_wwao_normalize_whatsapp_number( $settings['business_number'] );
		$message         = $this->build_message( $order );

		if ( '' === $business_number || '' === $message ) {
			return '';
		}

		$url = 'https://wa.me/' . $business_number . '?text=' . rawurlencode( $message );

		return $url;
	}

	/**
	 * Gets the active WooCommerce cart.
	 *
	 * @return WC_Cart|null WooCommerce cart when available.
	 */
	private function get_cart() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof WC_Cart ) {
			return null;
		}

		return WC()->cart;
	}

	/**
	 * Gets and formats a customer billing or shipping address.
	 *
	 * @param WC_Customer $customer    WooCommerce customer.
	 * @param string      $address_type Address type: billing or shipping.
	 * @return string Formatted plain-text address.
	 */
	private function get_formatted_customer_address( WC_Customer $customer, $address_type ) {
		$address_type = 'shipping' === $address_type ? 'shipping' : 'billing';
		$address      = array(
			'first_name' => sanitize_text_field( $customer->{"get_{$address_type}_first_name"}() ),
			'last_name'  => sanitize_text_field( $customer->{"get_{$address_type}_last_name"}() ),
			'company'    => sanitize_text_field( $customer->{"get_{$address_type}_company"}() ),
			'address_1'  => sanitize_text_field( $customer->{"get_{$address_type}_address_1"}() ),
			'address_2'  => sanitize_text_field( $customer->{"get_{$address_type}_address_2"}() ),
			'city'       => sanitize_text_field( $customer->{"get_{$address_type}_city"}() ),
			'state'      => sanitize_text_field( $customer->{"get_{$address_type}_state"}() ),
			'postcode'   => sanitize_text_field( $customer->{"get_{$address_type}_postcode"}() ),
			'country'    => sanitize_text_field( $customer->{"get_{$address_type}_country"}() ),
		);

		if ( ! WC()->countries ) {
			return implode( ', ', array_filter( $address ) );
		}

		$formatted_address = WC()->countries->get_formatted_address( $address, ', ' );

		return $this->clean_plain_text( $formatted_address );
	}

	/**
	 * Gets variation detail lines from a cart item.
	 *
	 * @param array<string, mixed> $cart_item WooCommerce cart item.
	 * @param WC_Product          $product   WooCommerce product.
	 * @return array<int, string> Detail lines.
	 */
	private function get_cart_item_detail_lines( $cart_item, WC_Product $product ) {
		$details = array();
		$variation = ! empty( $cart_item['variation'] ) && is_array( $cart_item['variation'] ) ? $cart_item['variation'] : array();
		foreach ( $variation as $attribute_name => $attribute_value ) {
			if ( '' === $attribute_value || ! is_scalar( $attribute_value ) ) {
				continue;
			}

			$taxonomy = str_replace( 'attribute_', '', (string) $attribute_name );
			$label    = wc_attribute_label( $taxonomy, $product );
			$value    = (string) $attribute_value;

			if ( taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $value, $taxonomy );

				if ( $term && ! is_wp_error( $term ) ) {
					$value = $term->name;
				}
			}

			$details[] = $this->format_labelled_value( $label, $value );
		}
		// The store supplies public cart item data (for example Colour) through WooCommerce.
		foreach ( (array) apply_filters( 'woocommerce_get_item_data', array(), $cart_item ) as $meta ) {
			if ( ! is_array( $meta ) || empty( $meta['key'] ) ) {
				continue;
			}
			$key   = $this->clean_plain_text( $meta['key'] );
			$value = $this->clean_plain_text( isset( $meta['display'] ) ? $meta['display'] : ( isset( $meta['value'] ) ? $meta['value'] : '' ) );
			if ( '' !== $key && '' !== $value ) {
				$line = $this->format_labelled_value( $key, $value );
				if ( ! in_array( $line, $details, true ) ) {
					$details[] = $line;
				}
			}
		}

		return $details;
	}

	/**
	 * Gets product option and variation detail lines from an order item.
	 *
	 * @param WC_Order_Item_Product $item WooCommerce order item.
	 * @return array<int, string> Detail lines.
	 */
	private function get_order_item_detail_lines( WC_Order_Item_Product $item ) {
		$details = array();

		foreach ( $item->get_formatted_meta_data( '' ) as $meta ) {
			if ( empty( $meta->display_key ) || '' === $meta->display_value ) {
				continue;
			}

			$details[] = $this->format_labelled_value(
				$this->clean_plain_text( $meta->display_key ),
				$this->clean_plain_text( $meta->display_value )
			);
		}

		return $details;
	}

	/**
	 * Gets the customer name from an order.
	 *
	 * @param WC_Order $order WooCommerce order.
	 * @return string Customer name.
	 */
	private function get_order_customer_name( WC_Order $order ) {
		$name = trim(
			sanitize_text_field( $order->get_billing_first_name() ) . ' ' .
			sanitize_text_field( $order->get_billing_last_name() )
		);

		return $name;
	}

	/**
	 * Gets and formats a billing or shipping address from an order.
	 *
	 * @param WC_Order $order        WooCommerce order.
	 * @param string   $address_type Address type: billing or shipping.
	 * @return string Formatted plain-text address.
	 */
	private function get_formatted_order_address( WC_Order $order, $address_type ) {
		$address_type = 'shipping' === $address_type ? 'shipping' : 'billing';
		$address      = 'shipping' === $address_type ? $order->get_address( 'shipping' ) : $order->get_address( 'billing' );
		$address      = is_array( $address ) ? $address : array();

		if ( empty( array_filter( $address ) ) && 'shipping' === $address_type ) {
			$address = $order->get_address( 'billing' );
			$address = is_array( $address ) ? $address : array();
		}

		if ( ! WC()->countries ) {
			return implode( ', ', array_filter( array_map( 'sanitize_text_field', $address ) ) );
		}

		$formatted_address = WC()->countries->get_formatted_address( $address, ', ' );

		return $this->clean_plain_text( $formatted_address );
	}

	/**
	 * Formats a monetary amount using WooCommerce formatting and the configured symbol.
	 *
	 * @param float|int|string $amount Monetary amount.
	 * @return string Formatted monetary amount.
	 */
	private function format_price( $amount ) {
		$settings           = $this->settings->get_settings();
		$configured_symbol  = html_entity_decode( sanitize_text_field( $settings['currency_symbol'] ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		$woocommerce_symbol = html_entity_decode(
			get_woocommerce_currency_symbol(),
			ENT_QUOTES,
			get_bloginfo( 'charset' )
		);
		$formatted_price    = $this->clean_plain_text( wc_price( (float) $amount ) );

		if ( $woocommerce_symbol !== $configured_symbol ) {
			$formatted_price = str_replace( $woocommerce_symbol, $configured_symbol, $formatted_price );
		}

		return trim( $formatted_price );
	}

	/**
	 * Formats a label and value for a plain-text message.
	 *
	 * @param string $label Field label.
	 * @param string $value Field value.
	 * @return string Labelled value.
	 */
	private function format_labelled_value( $label, $value ) {
		return sanitize_text_field( $label ) . ': ' . sanitize_text_field( $value );
	}

	/**
	 * Converts WooCommerce-formatted content to safe plain text.
	 *
	 * @param string $value Formatted content.
	 * @return string Clean plain text.
	 */
	private function clean_plain_text( $value ) {
		$value = html_entity_decode(
			wp_strip_all_tags( (string) $value ),
			ENT_QUOTES,
			get_bloginfo( 'charset' )
		);
		$value = str_replace( "\xc2\xa0", ' ', $value );

		return sanitize_text_field( $value );
	}
}
