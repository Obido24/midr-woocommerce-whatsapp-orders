<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reusable helpers for MIDR WooCommerce WhatsApp Orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

/**
 * Gets the default plugin settings.
 *
 * @return array<string, mixed> Default plugin settings.
 */
function midr_wwao_get_default_settings() {
	$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' )
		? get_woocommerce_currency_symbol()
		: '';

	return array(
		'store_name'              => get_bloginfo( 'name' ),
		'business_number'         => '',
		'button_text'             => __( 'Order via WhatsApp', 'midr-woocommerce-whatsapp-orders' ),
		'button_background_color' => '#25d366',
		'button_text_color'       => '#ffffff',
		'enable_cart_button'      => 0,
		'enable_checkout_button'  => 0,
		'message_header'          => __( 'NEW ORDER REQUEST', 'midr-woocommerce-whatsapp-orders' ),
		'message_footer'          => __( 'Thank you for shopping with us. Please confirm my order.', 'midr-woocommerce-whatsapp-orders' ),
		'currency_symbol'         => $currency_symbol,
		'open_whatsapp'           => 'new_tab',
		'create_woocommerce_order' => 0,
		'include_customer_information' => 0,
		'include_delivery_information' => 1,
		'default_order_status'    => 'whatsapp-order',
	);
}

/**
 * Normalizes a WhatsApp number to international digits only.
 *
 * @param mixed $number WhatsApp number to normalize.
 * @return string Normalized WhatsApp number.
 */
function midr_wwao_normalize_whatsapp_number( $number ) {
	if ( ! is_scalar( $number ) ) {
		return '';
	}

	$number = trim( (string) $number );
	if ( ! preg_match( '/^\\+?[0-9][0-9 ()-]*$/', $number ) ) {
		return '';
	}
	$normalized = preg_replace( '/[^0-9]/', '', $number );
	return is_string( $normalized ) && preg_match( '/^[1-9][0-9]{7,14}$/', $normalized ) ? $normalized : '';
}

/**
 * Determines whether WooCommerce is loaded and available.
 *
 * @return bool True when WooCommerce is available.
 */
function midr_wwao_is_woocommerce_active() {
	return class_exists( 'WooCommerce', false ) && defined( 'WC_VERSION' );
}

/**
 * Gets saved plugin settings merged with their defaults.
 *
 * @return array<string, mixed> Plugin settings.
 */
function midr_wwao_get_settings() {
	$settings = get_option( 'midr_wwao_settings', array() );
	$settings = is_array( $settings ) ? $settings : array();

	return wp_parse_args( $settings, midr_wwao_get_default_settings() );
}
