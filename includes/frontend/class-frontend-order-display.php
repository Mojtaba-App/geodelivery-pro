<?php
/**
 * Display delivery location on orders (customer + admin).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Frontend_Order_Display
 */
class GeoDelivery_Pro_Frontend_Order_Display {

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Assets.
	 *
	 * @var GeoDelivery_Pro_Assets
	 */
	private $assets;

	/**
	 * Location helper.
	 *
	 * @var GeoDelivery_Pro_Frontend_Location
	 */
	private $location;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings          $settings Settings.
	 * @param GeoDelivery_Pro_Assets            $assets   Assets.
	 * @param GeoDelivery_Pro_Frontend_Location $location Location.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Frontend_Location $location
	) {
		$this->settings = $settings;
		$this->assets   = $assets;
		$this->location = $location;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		if ( ! $this->settings->is_enabled() ) {
			return;
		}

		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( $this, 'render_admin_order_box' ), 20 );
		add_action( 'woocommerce_order_details_after_customer_details', array( $this, 'render_customer_order_box' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_order_map' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_orders_list_styles' ) );

		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_orders_column' ), 20 );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_orders_column' ), 20, 2 );

		// HPOS orders list.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_orders_column' ), 20 );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_orders_column_hpos' ), 20, 2 );
	}

	/**
	 * Lightweight styles for Map column on orders list.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue_orders_list_styles( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}
		if ( ! in_array( $screen->id, array( 'edit-shop_order', 'woocommerce_page_wc-orders' ), true ) ) {
			return;
		}
		wp_enqueue_style(
			'geodelivery-pro-admin',
			GEODELIVERY_PRO_URL . 'assets/css/admin.css',
			array(),
			GEODELIVERY_PRO_VERSION
		);
	}

	/**
	 * Enqueue Leaflet on single order admin screen when location exists.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue_admin_order_map( $hook ) {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		$is_order = in_array( $screen->id, array( 'shop_order', 'woocommerce_page_wc-orders' ), true );
		if ( ! $is_order ) {
			return;
		}

		$order_id = 0;
		if ( isset( $_GET['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id = absint( $_GET['id'] );
		} elseif ( isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_id = absint( $_GET['post'] );
		}

		if ( ! $order_id || ! $this->location->order_has_location( $order_id ) ) {
			return;
		}

		$this->assets->enqueue_leaflet();
		$leaflet = $this->assets->leaflet_handle();
		wp_enqueue_style(
			'geodelivery-pro-admin',
			GEODELIVERY_PRO_URL . 'assets/css/admin.css',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION
		);
		wp_enqueue_script(
			'geodelivery-pro-order-map',
			GEODELIVERY_PRO_URL . 'assets/js/order-map.js',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		$loc = $this->location->get_from_order( $order_id );
		wp_localize_script(
			'geodelivery-pro-order-map',
			'geoDeliveryProOrderMap',
			array(
				'lat'              => $loc['lat'],
				'lng'              => $loc['lng'],
				'tileUrl'          => (string) $this->settings->get( 'tile_url' ),
				'attribution'      => (string) $this->settings->get( 'tile_attribution' ),
				'zoom'             => 15,
				'leafletImagePath' => $this->assets->leaflet_image_path(),
			)
		);
	}

	/**
	 * Admin order metabox-style panel.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function render_admin_order_box( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}

		$loc = $this->location->get_from_order( $order );
		include GEODELIVERY_PRO_PATH . 'templates/admin-order-location.php';
	}

	/**
	 * Customer-facing order details.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function render_customer_order_box( $order ) {
		if ( ! $order instanceof WC_Order || ! $this->location->order_has_location( $order ) ) {
			return;
		}
		$loc = $this->location->get_from_order( $order );
		include GEODELIVERY_PRO_PATH . 'templates/order-location.php';
	}

	/**
	 * Add location column.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public function add_orders_column( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$new['geodelivery_location'] = __( 'Map', 'geodelivery-pro' );
			}
		}
		if ( ! isset( $new['geodelivery_location'] ) ) {
			$new['geodelivery_location'] = __( 'Map', 'geodelivery-pro' );
		}
		return $new;
	}

	/**
	 * CPT orders column.
	 *
	 * @param string $column Column.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function render_orders_column( $column, $post_id ) {
		if ( 'geodelivery_location' !== $column ) {
			return;
		}
		$this->echo_location_badge( $post_id );
	}

	/**
	 * HPOS column.
	 *
	 * @param string   $column Column.
	 * @param WC_Order $order  Order.
	 * @return void
	 */
	public function render_orders_column_hpos( $column, $order ) {
		if ( 'geodelivery_location' !== $column ) {
			return;
		}
		$id = $order instanceof WC_Order ? $order->get_id() : 0;
		$this->echo_location_badge( $id );
	}

	/**
	 * Print yes/no badge.
	 *
	 * @param int $order_id Order ID.
	 * @return void
	 */
	private function echo_location_badge( $order_id ) {
		if ( $this->location->order_has_location( $order_id ) ) {
			echo '<span class="gdp-badge gdp-badge--ok">' . esc_html__( 'Yes', 'geodelivery-pro' ) . '</span>';
			return;
		}
		echo '<span class="gdp-badge gdp-badge--fail">' . esc_html__( 'No', 'geodelivery-pro' ) . '</span>';
	}
}
