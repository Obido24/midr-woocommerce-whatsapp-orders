<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uninstall MIDR WooCommerce WhatsApp Orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'midr_wwao_settings' );
