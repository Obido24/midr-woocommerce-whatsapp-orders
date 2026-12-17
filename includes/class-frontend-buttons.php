<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend button handling for MIDR WooCommerce WhatsApp Orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

/**
 * Registers and renders the WhatsApp order buttons.
 */
class MIDR_WWAO_Frontend_Buttons {

	/**
	 * Plugin settings.
	 *
	 * @var MIDR_WWAO_Settings
	 */
	private $settings;

	/**
	 * WhatsApp message service.
	 *
	 * @var MIDR_WWAO_WhatsApp_Message
	 */
	private $message;

	/**
	 * WooCommerce order handler.
	 *
	 * @var MIDR_WWAO_Order_Handler
	 */
	private $order_handler;

	/**
	 * Whether the empty-cart notice has been displayed during this request.
	 *
	 * @var bool
	 */
	private $empty_cart_notice_rendered = false;

	/**
	 * Whether a WhatsApp order button has already been rendered this request.
	 *
	 * @var bool
	 */
	private $button_rendered = false;

	/**
	 * Creates the frontend button controller.
	 *
	 * @param MIDR_WWAO_Settings         $settings Plugin settings.
	 * @param MIDR_WWAO_WhatsApp_Message $message  WhatsApp message service.
	 * @param MIDR_WWAO_Order_Handler    $order_handler WooCommerce order handler.
	 */
	public function __construct( MIDR_WWAO_Settings $settings, MIDR_WWAO_WhatsApp_Message $message, MIDR_WWAO_Order_Handler $order_handler ) {
		$this->settings      = $settings;
		$this->message       = $message;
		$this->order_handler = $order_handler;
	}

	/**
	 * Registers frontend hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'woocommerce_after_cart_totals', array( $this, 'render_cart_button' ) );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'render_cart_block_button' ), 10, 2 );
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'render_checkout_button' ) );
		add_action( 'woocommerce_cart_is_empty', array( $this, 'render_empty_cart_notice' ) );
		add_shortcode( 'midr_wwao_cart_button', array( $this, 'render_cart_button_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'template_redirect', array( $this, 'handle_order_request' ) );
	}

	/**
	 * Creates a WooCommerce order and redirects the customer to WhatsApp.
	 *
	 * @return void
	 */
	public function handle_order_request() {
		if ( ! isset( $_GET['midr_wwao_action'] ) || 'create_order' !== sanitize_key( wp_unslash( $_GET['midr_wwao_action'] ) ) ) {
			return;
		}
		if ( ! $this->is_button_enabled( 'cart' ) && ! $this->is_button_enabled( 'checkout' ) ) {
			$this->redirect_to_cart();
		}

		$nonce = isset( $_GET['midr_wwao_nonce'] ) ? sanitize_text_field( wp_unslash( $_GET['midr_wwao_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'midr_wwao_create_order' ) ) {
			wc_add_notice(
				esc_html__( 'Your WhatsApp order link has expired. Please try again.', 'midr-woocommerce-whatsapp-orders' ),
				'error'
			);
			$this->redirect_to_cart();
		}

		if ( $this->is_cart_empty() ) {
			wc_add_notice(
				esc_html__( 'Please add products to your cart before ordering via WhatsApp.', 'midr-woocommerce-whatsapp-orders' ),
				'notice'
			);
			$this->redirect_to_cart();
		}

		if ( ! $this->has_business_whatsapp_number() ) {
			wc_add_notice(
				esc_html__( 'Unable to generate the WhatsApp order message. Please check the plugin settings.', 'midr-woocommerce-whatsapp-orders' ),
				'error'
			);
			$this->redirect_to_cart();
		}
		// Rebuild the message from the persisted WooCommerce cart at click time.
		WC()->cart->calculate_totals();

		if ( ! $this->should_create_woocommerce_order() ) {
			$whatsapp_url = $this->message->generate_whatsapp_url();

			if ( '' === $whatsapp_url ) {
				wc_add_notice(
					esc_html__( 'Unable to generate the WhatsApp order message. Please check the plugin settings.', 'midr-woocommerce-whatsapp-orders' ),
					'error'
				);
				$this->redirect_to_cart();
			}

			$this->redirect_to_whatsapp( $whatsapp_url );
		}

		$order = $this->order_handler->create_order_from_cart();

		if ( is_wp_error( $order ) ) {
			wc_add_notice(
				esc_html( $order->get_error_message() ),
				'error'
			);
			$this->redirect_to_cart();
		}

		$whatsapp_url = $this->message->generate_whatsapp_url( $order );

		if ( '' === $whatsapp_url ) {
			wc_add_notice(
				esc_html__( 'Unable to generate the WhatsApp order message. Please check the plugin settings.', 'midr-woocommerce-whatsapp-orders' ),
				'error'
			);
			$this->redirect_to_cart();
		}

		WC()->cart->empty_cart();

		$this->redirect_to_whatsapp( $whatsapp_url );
	}

	/**
	 * Opens the generated WhatsApp URL without an HTTP Location header.
	 *
	 * WordPress deliberately strips encoded line breaks from redirect headers.
	 * A minimal same-origin handoff page preserves the message formatting and
	 * includes an accessible fallback link when scripts are unavailable.
	 *
	 * @param string $whatsapp_url Generated wa.me URL.
	 * @return void
	 */
	private function redirect_to_whatsapp( $whatsapp_url ) {
		$whatsapp_url = is_scalar( $whatsapp_url ) ? trim( (string) $whatsapp_url ) : '';
		$scheme       = wp_parse_url( $whatsapp_url, PHP_URL_SCHEME );
		$host         = wp_parse_url( $whatsapp_url, PHP_URL_HOST );
		$path         = wp_parse_url( $whatsapp_url, PHP_URL_PATH );
		$query        = wp_parse_url( $whatsapp_url, PHP_URL_QUERY );

		if (
			'https' !== $scheme ||
			'wa.me' !== $host ||
			! is_string( $path ) ||
			1 !== preg_match( '#^/[0-9]+$#', $path ) ||
			! is_string( $query ) ||
			0 !== strpos( $query, 'text=' )
		) {
			wc_add_notice(
				esc_html__( 'Unable to open WhatsApp. Please check the plugin settings.', 'midr-woocommerce-whatsapp-orders' ),
				'error'
			);
			$this->redirect_to_cart();
		}

		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );

		$title = esc_html__( 'Opening WhatsApp…', 'midr-woocommerce-whatsapp-orders' );
		$link  = esc_html__( 'Continue to WhatsApp', 'midr-woocommerce-whatsapp-orders' );

		echo '<!doctype html><html><head><meta charset="' . esc_attr( get_bloginfo( 'charset' ) ) . '">';
		echo '<meta name="robots" content="noindex,nofollow"><title>' . esc_html( $title ) . '</title></head><body>';
		echo '<p><a href="' . esc_attr( $whatsapp_url ) . '">' . esc_html( $link ) . '</a></p>';
		echo '<script>window.location.replace(' . wp_json_encode( $whatsapp_url ) . ');</script>';
		echo '</body></html>';
		exit;
	}

	/**
	 * Loads frontend assets only where an enabled button can be displayed.
	 *
	 * @return void
	 */
	public function enqueue_assets() {
		if ( ! $this->should_load_assets() ) {
			return;
		}

		wp_enqueue_style(
			'midr-wwao-frontend',
			MIDR_WWAO_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			MIDR_WWAO_VERSION
		);

		if ( $this->is_cart_empty() ) {
			return;
		}

		wp_enqueue_script(
			'midr-wwao-frontend',
			MIDR_WWAO_PLUGIN_URL . 'assets/js/frontend.js',
			array( 'jquery' ),
			MIDR_WWAO_VERSION,
			true
		);
	}

	/**
	 * Renders the WhatsApp button beneath the cart totals when enabled.
	 *
	 * @return void
	 */
	public function render_cart_button() {
		if ( ! $this->is_button_enabled( 'cart' ) ) {
			return;
		}

		$this->render_button();
	}

	/** Append the secondary action after the real Cart Block without changing it. */
	public function render_cart_block_button( $block_content, $block ) {
		unset( $block );
		if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! $this->is_button_enabled( 'cart' ) || $this->is_cart_empty() ) {
			return $block_content;
		}
		ob_start();
		$this->render_button();
		$button = ob_get_clean();
		return $button ? $block_content . '<div class="midr-wwao-cart-block-action"><span>or</span>' . $button . '</div>' : $block_content;
	}

	/**
	 * Renders the cart button through a shortcode for Cart Block pages.
	 *
	 * The shortcode reuses the same nonce, message, order, and empty-cart logic
	 * as the classic cart hook. A per-request guard prevents duplicate output if
	 * a page happens to execute both integration paths.
	 *
	 * @return string Rendered button or notice markup.
	 */
	public function render_cart_button_shortcode() {
		if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! $this->is_button_enabled( 'cart' ) || $this->is_cart_empty() ) {
			return '';
		}

		ob_start();
		$this->render_button();
		return (string) ob_get_clean();
	}

	/**
	 * Renders the WhatsApp button above the checkout submit button when enabled.
	 *
	 * @return void
	 */
	public function render_checkout_button() {
		if ( ! $this->is_button_enabled( 'checkout' ) ) {
			return;
		}

		$this->render_button();
	}

	/**
	 * Displays the empty-cart message instead of a WhatsApp button.
	 *
	 * @return void
	 */
	public function render_empty_cart_notice() {
		if (
			$this->empty_cart_notice_rendered ||
			! function_exists( 'is_cart' ) ||
			! is_cart() ||
			! $this->is_button_enabled( 'cart' )
		) {
			return;
		}

		$this->empty_cart_notice_rendered = true;

		wc_print_notice(
			esc_html__( 'Please add products to your cart before ordering via WhatsApp.', 'midr-woocommerce-whatsapp-orders' ),
			'notice'
		);
	}

	/**
	 * Renders the shared button template.
	 *
	 * @return void
	 */
	private function render_button() {
		if ( $this->button_rendered ) {
			return;
		}

		if ( $this->is_cart_empty() ) {
			$this->render_empty_cart_notice();
			return;
		}

		if ( ! $this->has_business_whatsapp_number() ) {
			return;
		}

		$whatsapp_url = $this->get_order_request_url();

		if ( '' === $whatsapp_url ) {
			return;
		}

		$this->button_rendered = true;

		$settings         = $this->settings->get_settings();
		$background_color = is_scalar( $settings['button_background_color'] )
			? sanitize_hex_color( (string) $settings['button_background_color'] )
			: false;
		$text_color       = is_scalar( $settings['button_text_color'] )
			? sanitize_hex_color( (string) $settings['button_text_color'] )
			: false;
		$target           = 'new_tab' === $settings['open_whatsapp'] ? '_blank' : '_self';

		wc_get_template(
			'button.php',
			array(
				'button_background_color' => $background_color ? $background_color : '#25d366',
				'button_text'             => sanitize_text_field( $settings['button_text'] ),
				'button_text_color'       => $text_color ? $text_color : '#ffffff',
				'confirmation_message'    => sanitize_text_field( __( 'Proceed to WhatsApp?', 'midr-woocommerce-whatsapp-orders' ) ),
				'link_target'             => $target,
				'whatsapp_url'            => $whatsapp_url,
			),
			'midr-woocommerce-whatsapp-orders/',
			MIDR_WWAO_PLUGIN_DIR . 'templates/'
		);
	}

	/**
	 * Determines whether frontend assets are needed on the current page.
	 *
	 * @return bool True when frontend assets should be loaded.
	 */
	private function should_load_assets() {
		if ( function_exists( 'is_cart' ) && is_cart() ) {
			return $this->is_button_enabled( 'cart' );
		}

		if (
			function_exists( 'is_checkout' ) &&
			is_checkout() &&
			( ! function_exists( 'is_wc_endpoint_url' ) || ! is_wc_endpoint_url() )
		) {
			return $this->is_button_enabled( 'checkout' );
		}

		return false;
	}

	/**
	 * Gets the secure frontend URL used to create the order before WhatsApp opens.
	 *
	 * @return string Order request URL.
	 */
	private function get_order_request_url() {
		return add_query_arg(
			array(
				'midr_wwao_action' => 'create_order',
				'midr_wwao_nonce'  => wp_create_nonce( 'midr_wwao_create_order' ),
			),
			wc_get_cart_url()
		);
	}

	/**
	 * Redirects the customer back to the cart and stops execution.
	 *
	 * @return void
	 */
	private function redirect_to_cart() {
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	/**
	 * Determines whether clicking the WhatsApp button should create a WooCommerce order.
	 *
	 * @return bool True when order creation is enabled.
	 */
	private function should_create_woocommerce_order() {
		$settings = $this->settings->get_settings();

		return ! empty( $settings['create_woocommerce_order'] );
	}

	/**
	 * Determines whether a business WhatsApp number has been configured.
	 *
	 * @return bool True when a usable WhatsApp number exists.
	 */
	private function has_business_whatsapp_number() {
		$settings = $this->settings->get_settings();
		$number   = isset( $settings['business_number'] )
			? midr_wwao_normalize_whatsapp_number( $settings['business_number'] )
			: '';

		return '' !== $number;
	}

	/**
	 * Determines whether a button location is enabled.
	 *
	 * @param string $location Button location: cart or checkout.
	 * @return bool True when the button is enabled.
	 */
	private function is_button_enabled( $location ) {
		$settings   = $this->settings->get_settings();
		$option_key = 'checkout' === $location ? 'enable_checkout_button' : 'enable_cart_button';

		return ! empty( $settings[ $option_key ] );
	}

	/**
	 * Determines whether the WooCommerce cart is empty or unavailable.
	 *
	 * @return bool True when the cart is empty or unavailable.
	 */
	private function is_cart_empty() {
		return ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty();
	}
}
