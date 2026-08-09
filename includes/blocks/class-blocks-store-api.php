<?php
/**
 * Store API extensions + Blocks checkout validation / persistence.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Blocks_Store_Api
 */
class GeoDelivery_Pro_Blocks_Store_Api {

	const NAMESPACE = 'geodelivery-pro';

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
	 * Location.
	 *
	 * @var GeoDelivery_Pro_Frontend_Location
	 */
	private $location;

	/**
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Cache.
	 *
	 * @var GeoDelivery_Pro_Cache
	 */
	private $cache;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings          $settings Settings.
	 * @param GeoDelivery_Pro_Security          $security Security.
	 * @param GeoDelivery_Pro_Frontend_Location $location Location.
	 * @param GeoDelivery_Pro_Logger            $logger   Logger.
	 * @param GeoDelivery_Pro_Cache             $cache    Cache.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Frontend_Location $location,
		GeoDelivery_Pro_Logger $logger,
		GeoDelivery_Pro_Cache $cache
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->location = $location;
		$this->logger   = $logger;
		$this->cache    = $cache;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		$this->register_endpoint_data();

		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'update_order_from_request' ), 10, 2 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'persist_after_checkout' ), 20, 1 );

		// Also keep session in sync when extension data arrives via cart update extensions (optional).
		add_filter( 'rest_pre_dispatch', array( $this, 'maybe_sync_from_store_request' ), 10, 3 );
	}

	/**
	 * Extend cart + checkout Store API schemas.
	 *
	 * @return void
	 */
	private function register_endpoint_data() {
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'cart',
				'namespace'       => self::NAMESPACE,
				'data_callback'   => array( $this, 'cart_data' ),
				'schema_callback' => array( $this, 'cart_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);

		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => 'checkout',
				'namespace'       => self::NAMESPACE,
				'schema_callback' => array( $this, 'checkout_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Cart extension payload (read-only for UI).
	 *
	 * @return array<string, mixed>
	 */
	public function cart_data() {
		$loc = $this->location->get_session_location();
		return array(
			'location'  => array(
				'lat'       => $loc['lat'],
				'lng'       => $loc['lng'],
				'address'   => $loc['address'],
				'confirmed' => (bool) $loc['confirmed'],
			),
			'required'  => (bool) $this->settings->get( 'location_required', 1 ),
			'supported' => true,
		);
	}

	/**
	 * Cart schema.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function cart_schema() {
		return array(
			'location'  => array(
				'description' => __( 'Saved delivery map location', 'geodelivery-pro' ),
				'type'        => 'object',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'required'  => array(
				'description' => __( 'Whether map confirmation is required', 'geodelivery-pro' ),
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
			'supported' => array(
				'description' => __( 'Blocks checkout map supported', 'geodelivery-pro' ),
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'readonly'    => true,
			),
		);
	}

	/**
	 * Checkout writable extension schema (setExtensionData).
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function checkout_schema() {
		return array(
			'lat'       => array(
				'description' => 'Delivery latitude',
				'type'        => array( 'number', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'optional'    => true,
			),
			'lng'       => array(
				'description' => 'Delivery longitude',
				'type'        => array( 'number', 'null' ),
				'context'     => array( 'view', 'edit' ),
				'optional'    => true,
			),
			'address'   => array(
				'description' => 'Formatted address',
				'type'        => 'string',
				'context'     => array( 'view', 'edit' ),
				'optional'    => true,
			),
			'confirmed' => array(
				'description' => 'Customer confirmed pin',
				'type'        => 'boolean',
				'context'     => array( 'view', 'edit' ),
				'optional'    => true,
			),
		);
	}

	/**
	 * Sync session when Store API checkout request includes our extension data.
	 *
	 * @param mixed            $result  Result.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed
	 */
	public function maybe_sync_from_store_request( $result, $server, $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( ! $request instanceof WP_REST_Request ) {
			return $result;
		}
		$route = $request->get_route();
		if ( false === strpos( (string) $route, '/wc/store' ) ) {
			return $result;
		}

		$ext = $request->get_param( 'extensions' );
		if ( ! is_array( $ext ) || empty( $ext[ self::NAMESPACE ] ) || ! is_array( $ext[ self::NAMESPACE ] ) ) {
			return $result;
		}

		$this->apply_extension_location( $ext[ self::NAMESPACE ], false );
		return $result;
	}

	/**
	 * Validate + persist when checkout Store API builds the order.
	 *
	 * @param \WC_Order        $order   Order.
	 * @param \WP_REST_Request $request Request.
	 * @return void
	 */
	public function update_order_from_request( $order, $request ) {
		$ext = array();
		if ( $request instanceof WP_REST_Request ) {
			$all = $request->get_param( 'extensions' );
			if ( is_array( $all ) && isset( $all[ self::NAMESPACE ] ) && is_array( $all[ self::NAMESPACE ] ) ) {
				$ext = $all[ self::NAMESPACE ];
			}
		}

		if ( ! empty( $ext ) ) {
			$this->apply_extension_location( $ext, true );
		}

		$loc = $this->location->get_session_location();
		$this->assert_checkout_allowed( $loc );

		if ( null !== $loc['lat'] && null !== $loc['lng'] ) {
			$this->location->save_to_order( $order, $loc );
			$wh = $this->location->get_session_warehouse();
			if ( ! empty( $wh['id'] ) || ! empty( $wh['name'] ) ) {
				$order->update_meta_data( GeoDelivery_Pro_Frontend_Location::META_WH_ID, sanitize_key( $wh['id'] ) );
				$order->update_meta_data( GeoDelivery_Pro_Frontend_Location::META_WH_NAME, sanitize_text_field( $wh['name'] ) );
			}
		}
	}

	/**
	 * Final persist after Blocks checkout order is processed.
	 *
	 * @param \WC_Order $order Order.
	 * @return void
	 */
	public function persist_after_checkout( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$loc = $this->location->get_session_location();
		if ( null === $loc['lat'] || null === $loc['lng'] ) {
			return;
		}
		if ( ! $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_LAT ) ) {
			$this->location->save_to_order( $order, $loc );
		}
	}

	/**
	 * Apply extension payload to WC session (with optional confirm enforcement).
	 *
	 * @param array $ext            Extension data.
	 * @param bool  $enforce_confirm When confirming, run serviceability.
	 * @return void
	 */
	private function apply_extension_location( array $ext, $enforce_confirm ) {
		$want_confirmed = ! empty( $ext['confirmed'] );
		$loc            = $this->location->sanitize_location(
			array(
				'lat'       => isset( $ext['lat'] ) ? $ext['lat'] : null,
				'lng'       => isset( $ext['lng'] ) ? $ext['lng'] : null,
				'address'   => isset( $ext['address'] ) ? $ext['address'] : '',
				'confirmed' => false,
			)
		);

		if ( ! $loc || null === $loc['lat'] ) {
			return;
		}

		if ( $want_confirmed || $enforce_confirm ) {
			$calc  = new GeoDelivery_Pro_Shipping_Calculator( $this->settings, $this->logger, $this->cache );
			$check = $calc->evaluate_serviceability( (float) $loc['lat'], (float) $loc['lng'] );
			if ( empty( $check['ok'] ) ) {
				$loc['confirmed'] = false;
				$this->location->set_session_location( $loc );
				if ( $enforce_confirm ) {
					$this->throw_route_exception( 'geodelivery_not_serviceable', $check['message'] ? $check['message'] : __( 'ارسال به این موقعیت امکان‌پذیر نیست.', 'geodelivery-pro' ) );
				}
				return;
			}
			$loc['confirmed'] = true;
			if ( ! empty( $check['result']['warehouse_id'] ) ) {
				$this->location->set_session_warehouse(
					array(
						'id'   => $check['result']['warehouse_id'],
						'name' => isset( $check['result']['warehouse_name'] ) ? $check['result']['warehouse_name'] : '',
					)
				);
			}
		}

		$this->location->set_session_location( $loc );

		if ( function_exists( 'WC' ) && WC()->session ) {
			WC()->session->set( 'shipping_for_package_0', false );
		}
	}

	/**
	 * Enforce required + serviceable location for Blocks checkout.
	 *
	 * @param array $loc Location.
	 * @return void
	 */
	private function assert_checkout_allowed( array $loc ) {
		$required = (bool) $this->settings->get( 'location_required', 1 );

		if ( $required && ( null === $loc['lat'] || empty( $loc['confirmed'] ) ) ) {
			$this->throw_route_exception(
				'geodelivery_location_required',
				__( 'لطفاً موقعیت دقیق تحویل را روی نقشه انتخاب و تأیید کنید.', 'geodelivery-pro' )
			);
		}

		if ( null === $loc['lat'] || null === $loc['lng'] ) {
			return;
		}

		$calc  = new GeoDelivery_Pro_Shipping_Calculator( $this->settings, $this->logger, $this->cache );
		$check = $calc->evaluate_serviceability( (float) $loc['lat'], (float) $loc['lng'] );
		if ( empty( $check['ok'] ) ) {
			$this->throw_route_exception(
				'geodelivery_not_serviceable',
				$check['message'] ? $check['message'] : __( 'ارسال به این موقعیت امکان‌پذیر نیست.', 'geodelivery-pro' )
			);
		}
	}

	/**
	 * Throw Store API route exception when available.
	 *
	 * @param string $code    Code.
	 * @param string $message Message.
	 * @return void
	 */
	private function throw_route_exception( $code, $message ) {
		if ( class_exists( '\Automattic\WooCommerce\StoreApi\Exceptions\RouteException' ) ) {
			throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( $code, $message, 400 );
		}
		throw new Exception( $message );
	}
}
