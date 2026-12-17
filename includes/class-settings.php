<?php
/**
 * Admin settings for MIDR WooCommerce WhatsApp Orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers, sanitizes, and renders the plugin settings.
 */
class MIDR_WWAO_Settings {

	/**
	 * Settings option name.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'midr_wwao_settings';

	/**
	 * Settings group name.
	 *
	 * @var string
	 */
	const OPTION_GROUP = 'midr_wwao_settings_group';

	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	const PAGE_SLUG = 'midr-whatsapp-orders';

	/**
	 * Registers the settings page beneath the WooCommerce menu.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			esc_html__( 'MIDR WhatsApp Orders', 'midr-woocommerce-whatsapp-orders' ),
			esc_html__( 'MIDR WhatsApp Orders', 'midr-woocommerce-whatsapp-orders' ),
			'manage_woocommerce',
			self::PAGE_SLUG,
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registers the plugin option with the WordPress Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			self::OPTION_GROUP,
			self::OPTION_NAME,
			array(
				'type'              => 'array',
				'description'       => __( 'Settings for MIDR WooCommerce WhatsApp Orders.', 'midr-woocommerce-whatsapp-orders' ),
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => midr_wwao_get_default_settings(),
			)
		);
	}

	/**
	 * Registers the settings section and fields.
	 *
	 * @return void
	 */
	public function register_fields() {
		add_settings_section(
			'midr_wwao_general_section',
			esc_html__( 'WhatsApp Order Settings', 'midr-woocommerce-whatsapp-orders' ),
			array( $this, 'render_section_description' ),
			self::PAGE_SLUG
		);

		$this->add_text_field(
			'store_name',
			__( 'Store Name', 'midr-woocommerce-whatsapp-orders' ),
			__( 'The store name included in the WhatsApp message.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_text_field(
			'business_number',
			__( 'Business WhatsApp Number', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Enter the complete international number, including the country code, without a leading plus sign.', 'midr-woocommerce-whatsapp-orders' ),
			'tel'
		);

		$this->add_text_field(
			'button_text',
			__( 'Button Text', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Text displayed on the WhatsApp order button.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_color_field(
			'button_background_color',
			__( 'Button Background Colour', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_color_field(
			'button_text_color',
			__( 'Button Text Colour', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_checkbox_field(
			'enable_cart_button',
			__( 'Enable Cart Button', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Display the WhatsApp order button below the cart totals.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_checkbox_field(
			'enable_checkout_button',
			__( 'Enable Checkout Button', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Display the WhatsApp order button above the Place Order button.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_checkbox_field(
			'create_woocommerce_order',
			__( 'Create WooCommerce Order', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Create a WooCommerce order before redirecting the customer to WhatsApp.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_checkbox_field(
			'include_customer_information',
			__( 'Include Customer Information', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Include available customer details in the WhatsApp message.', 'midr-woocommerce-whatsapp-orders' )
		);
		$this->add_checkbox_field(
			'include_delivery_information',
			__( 'Include Delivery Information', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Include only a currently selected WooCommerce shipping method and fee.', 'midr-woocommerce-whatsapp-orders' )
		);

		add_settings_field(
			'default_order_status',
			esc_html__( 'Default WhatsApp Order Status', 'midr-woocommerce-whatsapp-orders' ),
			array( $this, 'render_default_order_status_field' ),
			self::PAGE_SLUG,
			'midr_wwao_general_section',
			array(
				'label_for' => 'midr_wwao_default_order_status',
			)
		);

		$this->add_textarea_field(
			'message_header',
			__( 'Message Header', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Text placed at the beginning of the WhatsApp message.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_textarea_field(
			'message_footer',
			__( 'Message Footer', 'midr-woocommerce-whatsapp-orders' ),
			__( 'Text placed at the end of the WhatsApp message.', 'midr-woocommerce-whatsapp-orders' )
		);

		$this->add_text_field(
			'currency_symbol',
			__( 'Currency Symbol', 'midr-woocommerce-whatsapp-orders' ),
			__( 'The currency symbol displayed beside monetary values in the WhatsApp message.', 'midr-woocommerce-whatsapp-orders' )
		);

		add_settings_field(
			'open_whatsapp',
			esc_html__( 'Open WhatsApp', 'midr-woocommerce-whatsapp-orders' ),
			array( $this, 'render_open_whatsapp_field' ),
			self::PAGE_SLUG,
			'midr_wwao_general_section',
			array(
				'label_for' => 'midr_wwao_open_whatsapp_same_tab',
			)
		);
	}

	/**
	 * Renders the settings page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You do not have permission to manage these settings.', 'midr-woocommerce-whatsapp-orders' ) );
		}
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'MIDR WhatsApp Orders', 'midr-woocommerce-whatsapp-orders' ); ?></h1>
			<form action="options.php" method="post">
				<?php
				settings_fields( self::OPTION_GROUP );
				do_settings_sections( self::PAGE_SLUG );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	/** Warn administrators when the action is enabled without a valid destination. */
	public function render_configuration_notice() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$settings = $this->get_settings();
		if ( empty( $settings['enable_cart_button'] ) && empty( $settings['enable_checkout_button'] ) ) {
			return;
		}
		if ( midr_wwao_normalize_whatsapp_number( $settings['business_number'] ) ) {
			return;
		}
		echo '<div class="notice notice-warning"><p>' . esc_html__( 'MIDR WhatsApp Orders is enabled without a valid international WhatsApp number. The frontend action is unavailable until one is saved.', 'midr-woocommerce-whatsapp-orders' ) . '</p></div>';
	}

	/**
	 * Sanitizes all submitted settings.
	 *
	 * @param mixed $input Submitted settings.
	 * @return array<string, mixed> Sanitized settings.
	 */
	public function sanitize_settings( $input ) {
		$defaults  = midr_wwao_get_default_settings();
		$input     = is_array( $input ) ? $input : array();
		$sanitized = $defaults;

		$sanitized['store_name']     = isset( $input['store_name'] ) ? sanitize_text_field( $input['store_name'] ) : '';
		$sanitized['business_number'] = isset( $input['business_number'] )
			? midr_wwao_normalize_whatsapp_number( $input['business_number'] )
			: '';
		if ( ! empty( $input['business_number'] ) && '' === $sanitized['business_number'] ) {
			add_settings_error( self::OPTION_NAME, 'invalid_number', __( 'Enter a valid international WhatsApp number (8 to 15 digits including country code).', 'midr-woocommerce-whatsapp-orders' ) );
		}
		$sanitized['button_text'] = isset( $input['button_text'] ) ? sanitize_text_field( $input['button_text'] ) : '';

		$sanitized['button_background_color'] = $this->sanitize_color(
			isset( $input['button_background_color'] ) ? $input['button_background_color'] : '',
			$defaults['button_background_color']
		);
		$sanitized['button_text_color']       = $this->sanitize_color(
			isset( $input['button_text_color'] ) ? $input['button_text_color'] : '',
			$defaults['button_text_color']
		);

		$sanitized['enable_cart_button']       = isset( $input['enable_cart_button'] ) ? 1 : 0;
		$sanitized['enable_checkout_button']   = isset( $input['enable_checkout_button'] ) ? 1 : 0;
		$sanitized['create_woocommerce_order'] = isset( $input['create_woocommerce_order'] ) ? 1 : 0;
		$sanitized['include_customer_information'] = isset( $input['include_customer_information'] ) ? 1 : 0;
		$sanitized['include_delivery_information'] = isset( $input['include_delivery_information'] ) ? 1 : 0;
		$sanitized['message_header']            = isset( $input['message_header'] ) ? sanitize_textarea_field( $input['message_header'] ) : '';
		$sanitized['message_footer']            = isset( $input['message_footer'] ) ? sanitize_textarea_field( $input['message_footer'] ) : '';
		$sanitized['currency_symbol']           = isset( $input['currency_symbol'] ) ? sanitize_text_field( $input['currency_symbol'] ) : '';

		$allowed_targets = array( 'same_tab', 'new_tab' );
		$target          = isset( $input['open_whatsapp'] ) && is_scalar( $input['open_whatsapp'] )
			? sanitize_key( (string) $input['open_whatsapp'] )
			: '';

		$sanitized['open_whatsapp'] = in_array( $target, $allowed_targets, true )
			? $target
			: $defaults['open_whatsapp'];

		$allowed_statuses = array_keys( $this->get_order_status_options() );
		$order_status     = isset( $input['default_order_status'] ) && is_scalar( $input['default_order_status'] )
			? sanitize_key( (string) $input['default_order_status'] )
			: '';

		$sanitized['default_order_status'] = in_array( $order_status, $allowed_statuses, true )
			? $order_status
			: $defaults['default_order_status'];

		return $sanitized;
	}

	/**
	 * Gets the saved settings merged with their defaults.
	 *
	 * @return array<string, mixed> Plugin settings.
	 */
	public function get_settings() {
		return midr_wwao_get_settings();
	}

	/**
	 * Gets the capability required to save the plugin settings.
	 *
	 * @param string $capability Default Settings API capability.
	 * @return string Required capability.
	 */
	public function get_required_capability( $capability ) {
		unset( $capability );

		return 'manage_woocommerce';
	}

	/**
	 * Renders the settings section description.
	 *
	 * @return void
	 */
	public function render_section_description() {
		echo '<p>';
		echo esc_html__( 'Configure how customers send their cart details to your business through WhatsApp.', 'midr-woocommerce-whatsapp-orders' );
		echo '</p>';
	}

	/**
	 * Renders a text input.
	 *
	 * @param array<string, string> $args Field arguments.
	 * @return void
	 */
	public function render_text_field( $args ) {
		$settings    = $this->get_settings();
		$field_id    = $args['field_id'];
		$field_type  = isset( $args['field_type'] ) ? $args['field_type'] : 'text';
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$value       = isset( $settings[ $field_id ] ) ? $settings[ $field_id ] : '';
		?>
		<input
			type="<?php echo esc_attr( $field_type ); ?>"
			id="<?php echo esc_attr( 'midr_wwao_' . $field_id ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field_id . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
			class="regular-text"
		/>
		<?php if ( '' !== $description ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders a color input.
	 *
	 * @param array<string, string> $args Field arguments.
	 * @return void
	 */
	public function render_color_field( $args ) {
		$settings = $this->get_settings();
		$field_id = $args['field_id'];
		$value    = isset( $settings[ $field_id ] ) ? $settings[ $field_id ] : '';
		?>
		<input
			type="color"
			id="<?php echo esc_attr( 'midr_wwao_' . $field_id ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field_id . ']' ); ?>"
			value="<?php echo esc_attr( $value ); ?>"
		/>
		<?php
	}

	/**
	 * Renders a checkbox input.
	 *
	 * @param array<string, string> $args Field arguments.
	 * @return void
	 */
	public function render_checkbox_field( $args ) {
		$settings    = $this->get_settings();
		$field_id    = $args['field_id'];
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$value       = isset( $settings[ $field_id ] ) ? (int) $settings[ $field_id ] : 0;
		?>
		<label for="<?php echo esc_attr( 'midr_wwao_' . $field_id ); ?>">
			<input
				type="checkbox"
				id="<?php echo esc_attr( 'midr_wwao_' . $field_id ); ?>"
				name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field_id . ']' ); ?>"
				value="1"
				<?php checked( 1, $value ); ?>
			/>
			<?php echo esc_html( $description ); ?>
		</label>
		<?php
	}

	/**
	 * Renders a textarea input.
	 *
	 * @param array<string, string> $args Field arguments.
	 * @return void
	 */
	public function render_textarea_field( $args ) {
		$settings    = $this->get_settings();
		$field_id    = $args['field_id'];
		$description = isset( $args['description'] ) ? $args['description'] : '';
		$value       = isset( $settings[ $field_id ] ) ? $settings[ $field_id ] : '';
		?>
		<textarea
			id="<?php echo esc_attr( 'midr_wwao_' . $field_id ); ?>"
			name="<?php echo esc_attr( self::OPTION_NAME . '[' . $field_id . ']' ); ?>"
			rows="4"
			class="large-text"
		><?php echo esc_textarea( $value ); ?></textarea>
		<?php if ( '' !== $description ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
		<?php
	}

	/**
	 * Renders the WhatsApp link target choices.
	 *
	 * @return void
	 */
	public function render_open_whatsapp_field() {
		$settings = $this->get_settings();
		$value    = $settings['open_whatsapp'];
		?>
		<fieldset>
			<label for="midr_wwao_open_whatsapp_same_tab">
				<input
					type="radio"
					id="midr_wwao_open_whatsapp_same_tab"
					name="<?php echo esc_attr( self::OPTION_NAME . '[open_whatsapp]' ); ?>"
					value="same_tab"
					<?php checked( 'same_tab', $value ); ?>
				/>
				<?php echo esc_html__( 'Same Tab', 'midr-woocommerce-whatsapp-orders' ); ?>
			</label>
			<br />
			<label for="midr_wwao_open_whatsapp_new_tab">
				<input
					type="radio"
					id="midr_wwao_open_whatsapp_new_tab"
					name="<?php echo esc_attr( self::OPTION_NAME . '[open_whatsapp]' ); ?>"
					value="new_tab"
					<?php checked( 'new_tab', $value ); ?>
				/>
				<?php echo esc_html__( 'New Tab', 'midr-woocommerce-whatsapp-orders' ); ?>
			</label>
		</fieldset>
		<?php
	}

	/**
	 * Renders the default order status dropdown.
	 *
	 * @return void
	 */
	public function render_default_order_status_field() {
		$settings = $this->get_settings();
		$value    = isset( $settings['default_order_status'] ) ? $settings['default_order_status'] : 'whatsapp-order';
		$options  = $this->get_order_status_options();
		?>
		<select
			id="midr_wwao_default_order_status"
			name="<?php echo esc_attr( self::OPTION_NAME . '[default_order_status]' ); ?>"
		>
			<?php foreach ( $options as $status_key => $status_label ) : ?>
				<option value="<?php echo esc_attr( $status_key ); ?>" <?php selected( $status_key, $value ); ?>>
					<?php echo esc_html( $status_label ); ?>
				</option>
			<?php endforeach; ?>
		</select>
		<p class="description">
			<?php echo esc_html__( 'Status assigned to WooCommerce orders created from the WhatsApp button.', 'midr-woocommerce-whatsapp-orders' ); ?>
		</p>
		<?php
	}

	/**
	 * Registers a text field.
	 *
	 * @param string $field_id   Field identifier.
	 * @param string $label      Field label.
	 * @param string $description Field description.
	 * @param string $field_type Input type.
	 * @return void
	 */
	private function add_text_field( $field_id, $label, $description = '', $field_type = 'text' ) {
		add_settings_field(
			$field_id,
			esc_html( $label ),
			array( $this, 'render_text_field' ),
			self::PAGE_SLUG,
			'midr_wwao_general_section',
			array(
				'field_id'    => $field_id,
				'field_type'  => $field_type,
				'description' => $description,
				'label_for'   => 'midr_wwao_' . $field_id,
			)
		);
	}

	/**
	 * Registers a color field.
	 *
	 * @param string $field_id Field identifier.
	 * @param string $label    Field label.
	 * @return void
	 */
	private function add_color_field( $field_id, $label ) {
		add_settings_field(
			$field_id,
			esc_html( $label ),
			array( $this, 'render_color_field' ),
			self::PAGE_SLUG,
			'midr_wwao_general_section',
			array(
				'field_id'  => $field_id,
				'label_for' => 'midr_wwao_' . $field_id,
			)
		);
	}

	/**
	 * Registers a checkbox field.
	 *
	 * @param string $field_id   Field identifier.
	 * @param string $label      Field label.
	 * @param string $description Field description.
	 * @return void
	 */
	private function add_checkbox_field( $field_id, $label, $description ) {
		add_settings_field(
			$field_id,
			esc_html( $label ),
			array( $this, 'render_checkbox_field' ),
			self::PAGE_SLUG,
			'midr_wwao_general_section',
			array(
				'field_id'    => $field_id,
				'description' => $description,
			)
		);
	}

	/**
	 * Registers a textarea field.
	 *
	 * @param string $field_id   Field identifier.
	 * @param string $label      Field label.
	 * @param string $description Field description.
	 * @return void
	 */
	private function add_textarea_field( $field_id, $label, $description ) {
		add_settings_field(
			$field_id,
			esc_html( $label ),
			array( $this, 'render_textarea_field' ),
			self::PAGE_SLUG,
			'midr_wwao_general_section',
			array(
				'field_id'    => $field_id,
				'description' => $description,
				'label_for'   => 'midr_wwao_' . $field_id,
			)
		);
	}

	/**
	 * Sanitizes a hexadecimal color and supplies a safe fallback.
	 *
	 * @param mixed  $color    Submitted color.
	 * @param string $fallback Default color.
	 * @return string Sanitized color.
	 */
	private function sanitize_color( $color, $fallback ) {
		if ( ! is_scalar( $color ) ) {
			return $fallback;
		}

		$sanitized_color = sanitize_hex_color( (string) $color );

		return $sanitized_color ? $sanitized_color : $fallback;
	}

	/**
	 * Gets supported order status options for WhatsApp-created orders.
	 *
	 * @return array<string, string> Order status options.
	 */
	private function get_order_status_options() {
		return array(
			'whatsapp-order' => __( 'WhatsApp Order', 'midr-woocommerce-whatsapp-orders' ),
			'on-hold'        => __( 'On hold', 'midr-woocommerce-whatsapp-orders' ),
			'pending'        => __( 'Pending payment', 'midr-woocommerce-whatsapp-orders' ),
		);
	}
}
