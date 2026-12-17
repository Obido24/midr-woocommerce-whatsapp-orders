<?php
/**
 * Plugin Name:       MIDR WooCommerce WhatsApp Orders
 * Plugin URI:        https://midrtechnologies.com/
 * Description:       Allows WooCommerce customers to create WhatsApp orders and send order details to a store through WhatsApp.
 * Version:           2.0.0-beta.2
 * Requires at least: 6.5
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            MIDR Technologies Limited
 * Author URI:        https://midrtechnologies.com/
 * Text Domain:       midr-woocommerce-whatsapp-orders
 * Domain Path:       /languages
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MIDR_WWAO_VERSION', '2.0.0-beta.2' );
define( 'MIDR_WWAO_PLUGIN_FILE', __FILE__ );
define( 'MIDR_WWAO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MIDR_WWAO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'MIDR_WWAO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Displays an admin notice when WooCommerce is unavailable.
 *
 * @return void
 */
function midr_wwao_display_woocommerce_missing_notice() {
	?>
	<div class="notice notice-error">
		<p>
			<?php
			echo esc_html__(
				'MIDR WooCommerce WhatsApp Orders requires WooCommerce to be installed and active.',
				'midr-woocommerce-whatsapp-orders'
			);
			?>
		</p>
	</div>
	<?php
}

/**
 * Loads the plugin files and registers its components.
 *
 * @return void
 */
function midr_wwao_initialize_plugin() {
	load_plugin_textdomain(
		'midr-woocommerce-whatsapp-orders',
		false,
		dirname( MIDR_WWAO_PLUGIN_BASENAME ) . '/languages'
	);

	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/helpers.php';

	if ( ! midr_wwao_is_woocommerce_active() ) {
		add_action( 'admin_notices', 'midr_wwao_display_woocommerce_missing_notice' );
		return;
	}

	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/class-settings.php';
	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/class-order-status.php';
	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/class-order-handler.php';
	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/class-order-admin.php';
	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/class-whatsapp-message.php';
	require_once MIDR_WWAO_PLUGIN_DIR . 'includes/class-frontend-buttons.php';

	$settings = new MIDR_WWAO_Settings();
	$order_status = new MIDR_WWAO_Order_Status();
	$order_handler = new MIDR_WWAO_Order_Handler( $settings );
	$order_admin = new MIDR_WWAO_Order_Admin();

	add_action( 'admin_menu', array( $settings, 'register_menu' ) );
	add_action( 'admin_init', array( $settings, 'register_settings' ) );
	add_action( 'admin_init', array( $settings, 'register_fields' ), 20 );
	add_action( 'admin_notices', array( $settings, 'render_configuration_notice' ) );
	add_filter(
		'option_page_capability_' . MIDR_WWAO_Settings::OPTION_GROUP,
		array( $settings, 'get_required_capability' )
	);

	$order_status->register_hooks();
	$order_admin->register_hooks();

	$message = new MIDR_WWAO_WhatsApp_Message( $settings );
	$buttons = new MIDR_WWAO_Frontend_Buttons( $settings, $message, $order_handler );

	$buttons->register_hooks();
}
add_action( 'plugins_loaded', 'midr_wwao_initialize_plugin', 20 );

add_action( 'before_woocommerce_init', function () {
	if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
	}
} );
