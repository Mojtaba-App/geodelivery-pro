<?php
/**
 * Admin courier route planner.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Courier_Page
 */
class GeoDelivery_Pro_Admin_Courier_Page {

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Security.
	 *
	 * @var GeoDelivery_Pro_Security
	 */
	private $security;

	/**
	 * Assets.
	 *
	 * @var GeoDelivery_Pro_Assets
	 */
	private $assets;

	/**
	 * Cache.
	 *
	 * @var GeoDelivery_Pro_Cache
	 */
	private $cache;

	/**
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Courier service.
	 *
	 * @var GeoDelivery_Pro_Routing_Courier_Route
	 */
	private $courier;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings              $settings Settings.
	 * @param GeoDelivery_Pro_Security              $security Security.
	 * @param GeoDelivery_Pro_Assets                $assets   Assets.
	 * @param GeoDelivery_Pro_Cache                 $cache    Cache.
	 * @param GeoDelivery_Pro_Logger                $logger   Logger.
	 * @param GeoDelivery_Pro_Routing_Courier_Route $courier  Courier.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Cache $cache,
		GeoDelivery_Pro_Logger $logger,
		GeoDelivery_Pro_Routing_Courier_Route $courier
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->assets   = $assets;
		$this->cache    = $cache;
		$this->logger   = $logger;
		$this->courier  = $courier;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ), 30 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_geodelivery_pro_optimize_route', array( $this, 'ajax_optimize' ) );
	}

	/**
	 * Submenu.
	 *
	 * @return void
	 */
	public function register_submenu() {
		add_submenu_page(
			'geodelivery-pro',
			__( 'Courier Routes', 'geodelivery-pro' ),
			__( 'Courier', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-courier',
			array( $this, 'render' )
		);
	}

	/**
	 * Assets.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( empty( $_GET['page'] ) || 'geodelivery-pro-courier' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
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
			'geodelivery-pro-courier-route',
			GEODELIVERY_PRO_URL . 'assets/js/courier-route.js',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		wp_localize_script(
			'geodelivery-pro-courier-route',
			'geoDeliveryProCourier',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( GeoDelivery_Pro_Security::NONCE_ADMIN ),
				'map'     => $this->assets->get_map_config(),
				'i18n'    => array(
					'needOrders' => __( 'Select at least two orders with map locations.', 'geodelivery-pro' ),
					'error'      => __( 'Optimization failed.', 'geodelivery-pro' ),
					'ok'         => __( 'Route ready.', 'geodelivery-pro' ),
					'copied'     => __( 'Link copied.', 'geodelivery-pro' ),
					'mapFail'    => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید.', 'geodelivery-pro' ),
				),
			)
		);
	}

	/**
	 * Render planner.
	 *
	 * @return void
	 */
	public function render() {
		$this->security->current_user_can_manage( true );
		$orders     = $this->get_eligible_orders( 50 );
		$warehouses = ( new GeoDelivery_Pro_Gis_Warehouse_Manager( $this->settings ) )->all( true );
		include GEODELIVERY_PRO_PATH . 'templates/admin-courier.php';
	}

	/**
	 * Orders that have delivery coordinates.
	 *
	 * @param int $limit Limit.
	 * @return array<int, array<string, mixed>>
	 */
	private function get_eligible_orders( $limit = 50 ) {
		$q = wc_get_orders(
			array(
				'limit'      => $limit,
				'orderby'    => 'date',
				'order'      => 'DESC',
				'status'     => array( 'processing', 'on-hold', 'completed' ),
				'meta_key'   => GeoDelivery_Pro_Frontend_Location::META_LAT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_compare' => 'EXISTS',
			)
		);

		$out = array();
		foreach ( $q as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			$lat = $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_LAT );
			$lng = $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_LNG );
			if ( '' === $lat || '' === $lng ) {
				continue;
			}
			$out[] = array(
				'id'     => $order->get_id(),
				'number' => $order->get_order_number(),
				'name'   => $order->get_formatted_billing_full_name(),
				'lat'    => (float) $lat,
				'lng'    => (float) $lng,
				'status' => $order->get_status(),
			);
		}
		return $out;
	}

	/**
	 * AJAX optimize + create courier link.
	 *
	 * @return void
	 */
	public function ajax_optimize() {
		if ( ! $this->security->current_user_can_manage( false ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'geodelivery-pro' ) ), 403 );
		}
		if ( ! $this->security->verify_admin_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'Invalid nonce', 'geodelivery-pro' ) ), 403 );
		}

		$ids = isset( $_POST['order_ids'] ) ? wp_unslash( $_POST['order_ids'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_string( $ids ) ) {
			$decoded = json_decode( $ids, true );
			$ids     = is_array( $decoded ) ? $decoded : array_filter( array_map( 'absint', explode( ',', $ids ) ) );
		}
		if ( ! is_array( $ids ) ) {
			$ids = array();
		}
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );

		if ( count( $ids ) < 1 ) {
			wp_send_json_error( array( 'message' => __( 'Select at least one order.', 'geodelivery-pro' ) ), 400 );
		}

		$warehouse_id = isset( $_POST['warehouse_id'] ) ? sanitize_key( wp_unslash( $_POST['warehouse_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$wh_mgr       = new GeoDelivery_Pro_Gis_Warehouse_Manager( $this->settings );
		$warehouse    = $warehouse_id ? $wh_mgr->get( $warehouse_id ) : null;
		if ( ! $warehouse ) {
			$all = $wh_mgr->all( true );
			$warehouse = ! empty( $all[0] ) ? $all[0] : null;
		}
		if ( ! $warehouse ) {
			$warehouse = array(
				'id'   => 'legacy',
				'name' => (string) $this->settings->get( 'warehouse_name', 'Warehouse' ),
				'lat'  => (float) $this->settings->get( 'warehouse_lat' ),
				'lng'  => (float) $this->settings->get( 'warehouse_lng' ),
			);
		}

		$stops = array();
		foreach ( $ids as $oid ) {
			$order = wc_get_order( $oid );
			if ( ! $order ) {
				continue;
			}
			$lat = $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_LAT );
			$lng = $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_LNG );
			if ( '' === $lat || '' === $lng ) {
				continue;
			}
			$stops[] = array(
				'order_id' => $oid,
				'lat'      => (float) $lat,
				'lng'      => (float) $lng,
				'label'    => '#' . $order->get_order_number(),
			);
		}

		if ( empty( $stops ) ) {
			wp_send_json_error( array( 'message' => __( 'Selected orders have no map locations.', 'geodelivery-pro' ) ), 400 );
		}

		$optimizer = new GeoDelivery_Pro_Routing_Route_Optimizer( $this->settings, $this->cache, $this->logger );
		$result    = $optimizer->optimize(
			array(
				'lat' => (float) $warehouse['lat'],
				'lng' => (float) $warehouse['lng'],
			),
			$stops
		);

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$public_stops = GeoDelivery_Pro_Routing_Courier_Route::build_public_stops(
			$result['stops'],
			(bool) $this->settings->get( 'courier_mask_phone', 1 )
		);
		$payload      = array(
			'warehouse'  => array(
				'id'   => isset( $warehouse['id'] ) ? $warehouse['id'] : '',
				'name' => isset( $warehouse['name'] ) ? $warehouse['name'] : '',
				'lat'  => (float) $warehouse['lat'],
				'lng'  => (float) $warehouse['lng'],
			),
			'stops'      => $public_stops,
			'distance_m' => (float) $result['distance_m'],
			'duration_s' => (float) $result['duration_s'],
			'geometry'   => isset( $result['geometry'] ) ? $result['geometry'] : null,
			'optimizer'  => $result['optimizer'],
			'created_by' => get_current_user_id(),
		);

		$link = $this->courier->create( $payload );
		if ( is_wp_error( $link ) ) {
			wp_send_json_error( array( 'message' => $link->get_error_message() ), 500 );
		}

		wp_send_json_success(
			array(
				'message'    => __( 'Route ready.', 'geodelivery-pro' ),
				'route'      => $payload,
				'courierUrl' => $link['url'],
				'expires'    => $link['expires'],
				'distanceKm' => round( ( (float) $result['distance_m'] ) / 1000, 2 ),
				'durationMin'=> $result['duration_s'] > 0 ? round( ( (float) $result['duration_s'] ) / 60 ) : null,
				'optimizer'  => $result['optimizer'],
			)
		);
	}
}
