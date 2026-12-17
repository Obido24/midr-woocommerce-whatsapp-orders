<?php
/**
 * Admin order list enhancements for WhatsApp orders.
 *
 * @package MIDR_WooCommerce_WhatsApp_Orders
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds lightweight admin visibility for WhatsApp-created orders.
 */
class MIDR_WWAO_Order_Admin {

	/**
	 * Column key used on WooCommerce order list tables.
	 *
	 * @var string
	 */
	const COLUMN_KEY = 'midr_wwao_source';

	/**
	 * Registers admin order list hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_order_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_legacy_order_column' ), 20, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'render_legacy_order_filter' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_legacy_orders_query' ) );

		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_order_column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_hpos_order_column' ), 20, 2 );
		add_action( 'woocommerce_order_list_table_restrict_manage_orders', array( $this, 'render_hpos_order_filter' ) );
		add_filter( 'woocommerce_shop_order_list_table_prepare_items_query_args', array( $this, 'filter_hpos_orders_query_args' ) );
	}

	/**
	 * Adds the WhatsApp source column to the WooCommerce orders table.
	 *
	 * @param array<string, string> $columns Existing order table columns.
	 * @return array<string, string> Updated order table columns.
	 */
	public function add_order_column( $columns ) {
		$updated_columns = array();

		foreach ( $columns as $column_key => $column_label ) {
			$updated_columns[ $column_key ] = $column_label;

			if ( 'order_status' === $column_key ) {
				$updated_columns[ self::COLUMN_KEY ] = esc_html__( 'WhatsApp', 'midr-woocommerce-whatsapp-orders' );
			}
		}

		if ( ! isset( $updated_columns[ self::COLUMN_KEY ] ) ) {
			$updated_columns[ self::COLUMN_KEY ] = esc_html__( 'WhatsApp', 'midr-woocommerce-whatsapp-orders' );
		}

		return $updated_columns;
	}

	/**
	 * Renders the WhatsApp source column on the legacy shop_order posts table.
	 *
	 * @param string $column  Current column key.
	 * @param int    $post_id Order post ID.
	 * @return void
	 */
	public function render_legacy_order_column( $column, $post_id ) {
		if ( self::COLUMN_KEY !== $column ) {
			return;
		}

		$order = wc_get_order( $post_id );

		$this->render_order_source_badge( $order );
	}

	/**
	 * Renders the WhatsApp source column on the HPOS orders table.
	 *
	 * @param string   $column Current column key.
	 * @param WC_Order $order  WooCommerce order object.
	 * @return void
	 */
	public function render_hpos_order_column( $column, $order ) {
		if ( self::COLUMN_KEY !== $column ) {
			return;
		}

		$this->render_order_source_badge( $order );
	}

	/**
	 * Renders the WhatsApp source filter on the legacy orders table.
	 *
	 * @return void
	 */
	public function render_legacy_order_filter() {
		global $typenow;

		if ( 'shop_order' !== $typenow ) {
			return;
		}

		$this->render_order_filter_select();
	}

	/**
	 * Renders the WhatsApp source filter on the HPOS orders table.
	 *
	 * @return void
	 */
	public function render_hpos_order_filter() {
		$this->render_order_filter_select();
	}

	/**
	 * Filters the legacy shop_order query when the WhatsApp source filter is selected.
	 *
	 * @param WP_Query $query WordPress query object.
	 * @return void
	 */
	public function filter_legacy_orders_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() ) {
			return;
		}

		$post_type = $query->get( 'post_type' );

		if ( 'shop_order' !== $post_type ) {
			return;
		}

		if ( ! $this->is_whatsapp_filter_selected() ) {
			return;
		}

		$meta_query   = $query->get( 'meta_query' );
		$meta_query   = is_array( $meta_query ) ? $meta_query : array();
		$meta_query[] = $this->get_whatsapp_order_meta_query();

		$query->set( 'meta_query', $meta_query );
	}

	/**
	 * Filters HPOS order query args when the WhatsApp source filter is selected.
	 *
	 * @param array<string, mixed> $query_args WooCommerce order query args.
	 * @return array<string, mixed> Updated query args.
	 */
	public function filter_hpos_orders_query_args( $query_args ) {
		if ( ! $this->is_whatsapp_filter_selected() ) {
			return $query_args;
		}

		$meta_query   = isset( $query_args['meta_query'] ) && is_array( $query_args['meta_query'] )
			? $query_args['meta_query']
			: array();
		$meta_query[] = $this->get_whatsapp_order_meta_query();

		$query_args['meta_query'] = $meta_query;

		return $query_args;
	}

	/**
	 * Renders a WhatsApp badge when an order was created by this plugin.
	 *
	 * @param WC_Order|false $order WooCommerce order object.
	 * @return void
	 */
	private function render_order_source_badge( $order ) {
		if ( ! $order instanceof WC_Order || ! $this->is_whatsapp_order( $order ) ) {
			echo '&mdash;'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		echo '<mark class="order-status status-whatsapp-order">';
		echo '<span>' . esc_html__( 'WhatsApp', 'midr-woocommerce-whatsapp-orders' ) . '</span>';
		echo '</mark>';
	}

	/**
	 * Determines whether an order was created through the WhatsApp order button.
	 *
	 * @param WC_Order $order WooCommerce order object.
	 * @return bool True when the order was created by this plugin.
	 */
	private function is_whatsapp_order( WC_Order $order ) {
		return 'whatsapp' === $order->get_meta( '_midr_wwao_order_source', true );
	}

	/**
	 * Renders the WhatsApp source filter dropdown.
	 *
	 * @return void
	 */
	private function render_order_filter_select() {
		$value = isset( $_GET['midr_wwao_order_source'] ) ? sanitize_key( wp_unslash( $_GET['midr_wwao_order_source'] ) ) : '';
		?>
		<select name="midr_wwao_order_source" id="midr_wwao_order_source">
			<option value=""><?php echo esc_html__( 'All order sources', 'midr-woocommerce-whatsapp-orders' ); ?></option>
			<option value="whatsapp" <?php selected( 'whatsapp', $value ); ?>>
				<?php echo esc_html__( 'WhatsApp Orders', 'midr-woocommerce-whatsapp-orders' ); ?>
			</option>
		</select>
		<?php
	}

	/**
	 * Determines whether the WhatsApp order source filter is selected.
	 *
	 * @return bool True when filtering by WhatsApp orders.
	 */
	private function is_whatsapp_filter_selected() {
		$value = isset( $_GET['midr_wwao_order_source'] ) ? sanitize_key( wp_unslash( $_GET['midr_wwao_order_source'] ) ) : '';

		return 'whatsapp' === $value;
	}

	/**
	 * Gets the meta query used to find plugin-created WhatsApp orders.
	 *
	 * @return array<string, string> Meta query clause.
	 */
	private function get_whatsapp_order_meta_query() {
		return array(
			'key'   => '_midr_wwao_order_source',
			'value' => 'whatsapp',
		);
	}
}
