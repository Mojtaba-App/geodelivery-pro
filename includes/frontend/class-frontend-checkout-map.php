<?php
/**
 * Checkout Leaflet map: render, AJAX, validation, order persistence.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Frontend_Checkout_Map
 */
class GeoDelivery_Pro_Frontend_Checkout_Map {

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
	 * Location store.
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
	 * @param GeoDelivery_Pro_Assets            $assets   Assets.
	 * @param GeoDelivery_Pro_Frontend_Location $location Location store.
	 * @param GeoDelivery_Pro_Logger            $logger   Logger.
	 * @param GeoDelivery_Pro_Cache             $cache    Cache.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Frontend_Location $location,
		GeoDelivery_Pro_Logger $logger,
		GeoDelivery_Pro_Cache $cache
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->assets   = $assets;
		$this->location = $location;
		$this->logger   = $logger;
		$this->cache    = $cache;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init() {
		if ( ! $this->settings->is_enabled() || ! $this->settings->get( 'checkout_map_enabled', 1 ) ) {
			return;
		}

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_checkout_assets' ) );
		add_action( 'woocommerce_before_order_review', array( $this, 'render_map' ), 5 );
		add_action( 'woocommerce_checkout_process', array( $this, 'validate_checkout' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'persist_to_order' ), 20, 2 );
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'maybe_sync_from_post' ) );

		add_action( 'wp_ajax_geodelivery_pro_save_location', array( $this, 'ajax_save_location' ) );
		add_action( 'wp_ajax_nopriv_geodelivery_pro_save_location', array( $this, 'ajax_save_location' ) );
		add_action( 'wp_ajax_geodelivery_pro_search_address', array( $this, 'ajax_search_address' ) );
		add_action( 'wp_ajax_nopriv_geodelivery_pro_search_address', array( $this, 'ajax_search_address' ) );
		add_action( 'wp_ajax_geodelivery_pro_reverse_geocode', array( $this, 'ajax_reverse_geocode' ) );
		add_action( 'wp_ajax_nopriv_geodelivery_pro_reverse_geocode', array( $this, 'ajax_reverse_geocode' ) );
	}

	/**
	 * Whether we are on classic checkout.
	 *
	 * @return bool
	 */
	private function is_checkout_context() {
		if ( is_admin() && ! wp_doing_ajax() ) {
			return false;
		}
		if ( $this->is_block_checkout_page() ) {
			return false;
		}
		return ( function_exists( 'is_checkout' ) && is_checkout() && ! is_wc_endpoint_url() )
			|| ( defined( 'WOOCOMMERCE_CHECKOUT' ) && WOOCOMMERCE_CHECKOUT );
	}

	/**
	 * Detect Checkout block page (avoid double map with Blocks integration).
	 *
	 * @return bool
	 */
	private function is_block_checkout_page() {
		if ( class_exists( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils' )
			&& is_callable( array( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils', 'is_checkout_block_default' ) )
			&& \Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_checkout_block_default()
		) {
			return true;
		}
		if ( ! function_exists( 'wc_get_page_id' ) || ! function_exists( 'has_block' ) ) {
			return false;
		}
		$page_id = (int) wc_get_page_id( 'checkout' );
		if ( $page_id <= 0 ) {
			return false;
		}
		return has_block( 'woocommerce/checkout', $page_id );
	}

	/**
	 * Enqueue Leaflet + checkout map only on checkout.
	 *
	 * @return void
	 */
	public function enqueue_checkout_assets() {
		if ( ! $this->is_checkout_context() ) {
			return;
		}

		$this->assets->register_leaflet();
		$this->assets->enqueue_checkout_map( $this->location, $this->security );
	}

	/**
	 * Render map block after order notes.
	 *
	 * @return void
	 */
	public function render_map() {
		if ( ! $this->is_checkout_context() && ! is_checkout() ) {
			return;
		}

		$location = $this->location->get_session_location();
		$required = (bool) $this->settings->get( 'location_required', 1 );
		$height   = (int) $this->settings->get( 'checkout_map_height', 320 );
		$rtl      = $this->is_rtl_ui();

		include GEODELIVERY_PRO_PATH . 'templates/checkout-map.php';
	}

	/**
	 * RTL for checkout map UI.
	 *
	 * @return bool
	 */
	private function is_rtl_ui() {
		return 'rtl' === $this->settings->get_ui_dir();
	}

	/**
	 * Validate required location on place order.
	 *
	 * @return void
	 */
	public function validate_checkout() {
		$from_post = $this->location_from_request();
		$loc       = null;

		if ( $from_post && null !== $from_post['lat'] ) {
			$loc = $from_post;
		} else {
			$loc = $this->location->get_session_location();
		}

		$required = (bool) $this->settings->get( 'location_required', 1 );

		if ( $required ) {
			if ( ! $loc || null === $loc['lat'] || empty( $loc['confirmed'] ) ) {
				wc_add_notice(
					__( 'لطفاً موقعیت دقیق تحویل را روی نقشه انتخاب و تأیید کنید.', 'geodelivery-pro' ),
					'error'
				);
				return;
			}
		} elseif ( ! $loc || null === $loc['lat'] ) {
			return;
		}

		// Always re-check serviceability server-side (radius / forbidden zones).
		$check = $this->evaluate_location( (float) $loc['lat'], (float) $loc['lng'] );
		if ( ! $check['ok'] ) {
			// Drop forged confirm flags from session.
			$loc['confirmed'] = false;
			$this->location->set_session_location( $loc );
			wc_add_notice( $check['message'], 'error' );
			return;
		}

		if ( ! empty( $loc['confirmed'] ) ) {
			$this->location->set_session_location( $loc );
			if ( ! empty( $check['result']['warehouse_id'] ) ) {
				$this->location->set_session_warehouse(
					array(
						'id'   => $check['result']['warehouse_id'],
						'name' => isset( $check['result']['warehouse_name'] ) ? $check['result']['warehouse_name'] : '',
					)
				);
			}
		}
	}

	/**
	 * Server-side radius / zone eligibility.
	 *
	 * @param float $lat Lat.
	 * @param float $lng Lng.
	 * @return array{ok:bool,reason:string,message:string,result:array}
	 */
	private function evaluate_location( $lat, $lng ) {
		$calc = new GeoDelivery_Pro_Shipping_Calculator( $this->settings, $this->logger, $this->cache );
		return $calc->evaluate_serviceability( $lat, $lng );
	}

	/**
	 * Persist coordinates when order is created.
	 *
	 * @param WC_Order $order Order.
	 * @param array    $data  Posted checkout data.
	 * @return void
	 */
	public function persist_to_order( $order, $data ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		$loc = $this->location_from_request();
		if ( ! $loc || null === $loc['lat'] ) {
			$loc = $this->location->get_session_location();
		}

		if ( null === $loc['lat'] || null === $loc['lng'] ) {
			$this->logger->debug( 'Order created without delivery coordinates.' );
			return;
		}

		$this->location->save_to_order( $order, $loc );

		$wh = $this->location->get_session_warehouse();
		if ( empty( $wh['id'] ) && null !== $loc['lat'] ) {
			$calc = new GeoDelivery_Pro_Shipping_Calculator( $this->settings, $this->logger, $this->cache );
			$res  = $calc->calculate(
				array(
					'lat' => $loc['lat'],
					'lng' => $loc['lng'],
				),
				0
			);
			if ( ! empty( $res['warehouse_id'] ) ) {
				$wh = array(
					'id'   => $res['warehouse_id'],
					'name' => isset( $res['warehouse_name'] ) ? $res['warehouse_name'] : '',
				);
			}
		}
		if ( ! empty( $wh['id'] ) || ! empty( $wh['name'] ) ) {
			$order->update_meta_data( GeoDelivery_Pro_Frontend_Location::META_WH_ID, sanitize_key( $wh['id'] ) );
			$order->update_meta_data( GeoDelivery_Pro_Frontend_Location::META_WH_NAME, sanitize_text_field( $wh['name'] ) );
			$order->save();
		}

		$this->logger->debug(
			'Saved delivery location to order.',
			array(
				'order_id'  => $order->get_id(),
				'has_addr'  => '' !== $loc['address'],
				'warehouse' => isset( $wh['id'] ) ? $wh['id'] : '',
			)
		);
	}

	/**
	 * Keep session in sync during update_order_review fragments.
	 *
	 * @param string $posted_data Serialized checkout fields.
	 * @return void
	 */
	public function maybe_sync_from_post( $posted_data ) {
		parse_str( $posted_data, $parsed );
		if ( empty( $parsed['geodelivery_lat'] ) || empty( $parsed['geodelivery_lng'] ) ) {
			return;
		}

		$want_confirmed = ! empty( $parsed['geodelivery_confirmed'] );
		$loc            = $this->location->sanitize_location(
			array(
				'lat'       => $parsed['geodelivery_lat'],
				'lng'       => $parsed['geodelivery_lng'],
				'address'   => isset( $parsed['geodelivery_address'] ) ? $parsed['geodelivery_address'] : '',
				'confirmed' => $want_confirmed,
			)
		);

		if ( ! $loc ) {
			return;
		}

		if ( $want_confirmed ) {
			$check = $this->evaluate_location( (float) $loc['lat'], (float) $loc['lng'] );
			if ( ! $check['ok'] ) {
				$loc['confirmed'] = false;
			} elseif ( ! empty( $check['result']['warehouse_id'] ) ) {
				$this->location->set_session_warehouse(
					array(
						'id'   => $check['result']['warehouse_id'],
						'name' => isset( $check['result']['warehouse_name'] ) ? $check['result']['warehouse_name'] : '',
					)
				);
			}
		}

		$this->location->set_session_location( $loc );
	}

	/**
	 * Read location from $_POST.
	 *
	 * @return array{lat:float|null,lng:float|null,address:string,confirmed:bool}|null
	 */
	private function location_from_request() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WC checkout verifies separately.
		if ( empty( $_POST['geodelivery_lat'] ) || empty( $_POST['geodelivery_lng'] ) ) {
			return null;
		}

		return $this->location->sanitize_location(
			array(
				'lat'       => wp_unslash( $_POST['geodelivery_lat'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'lng'       => wp_unslash( $_POST['geodelivery_lng'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'address'   => isset( $_POST['geodelivery_address'] ) ? wp_unslash( $_POST['geodelivery_address'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'confirmed' => ! empty( $_POST['geodelivery_confirmed'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing
			)
		);
	}

	/**
	 * AJAX: save location to session.
	 *
	 * @return void
	 */
	public function ajax_save_location() {
		if ( ! $this->security->verify_checkout_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'نشست امنیتی نامعتبر است. صفحه را رفرش کنید.', 'geodelivery-pro' ) ), 403 );
		}

		$bucket = $this->security->get_client_ip() . '|save_location';
		if ( ! $this->security->rate_limit( $bucket, 60, 60 ) ) {
			wp_send_json_error( array( 'message' => __( 'تعداد درخواست‌ها زیاد است. کمی صبر کنید.', 'geodelivery-pro' ) ), 429 );
		}

		$want_confirmed = ! empty( $_POST['confirmed'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing

		$loc = $this->location->sanitize_location(
			array(
				'lat'       => isset( $_POST['lat'] ) ? wp_unslash( $_POST['lat'] ) : null, // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'lng'       => isset( $_POST['lng'] ) ? wp_unslash( $_POST['lng'] ) : null, // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'address'   => isset( $_POST['address'] ) ? wp_unslash( $_POST['address'] ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				'confirmed' => false, // confirmed only after server-side serviceability check
			)
		);

		if ( null === $loc || null === $loc['lat'] ) {
			wp_send_json_error( array( 'message' => __( 'مختصات نامعتبر است.', 'geodelivery-pro' ) ), 400 );
		}

		$service = null;
		if ( $want_confirmed ) {
			$service = $this->evaluate_location( (float) $loc['lat'], (float) $loc['lng'] );
			if ( ! $service['ok'] ) {
				$loc['confirmed'] = false;
				$this->location->set_session_location( $loc );
				wp_send_json_error(
					array(
						'message'     => $service['message'],
						'reason'      => $service['reason'],
						'location'    => $loc,
						'serviceable' => false,
					),
					400
				);
			}
			$loc['confirmed'] = true;
			if ( ! empty( $service['result']['warehouse_id'] ) ) {
				$this->location->set_session_warehouse(
					array(
						'id'   => $service['result']['warehouse_id'],
						'name' => isset( $service['result']['warehouse_name'] ) ? $service['result']['warehouse_name'] : '',
					)
				);
			}
		}

		if ( ! $this->location->set_session_location( $loc ) ) {
			wp_send_json_error( array( 'message' => __( 'ذخیره موقعیت ممکن نشد.', 'geodelivery-pro' ) ), 500 );
		}

		wp_send_json_success(
			array(
				'location'    => $loc,
				'serviceable' => true,
				'message'     => $loc['confirmed']
					? __( 'موقعیت تأیید شد.', 'geodelivery-pro' )
					: __( 'موقعیت ذخیره شد.', 'geodelivery-pro' ),
			)
		);
	}

	/**
	 * AJAX: forward geocode / address search (Nominatim via server).
	 *
	 * @return void
	 */
	public function ajax_search_address() {
		if ( ! $this->security->verify_checkout_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'نشست امنیتی نامعتبر است.', 'geodelivery-pro' ) ), 403 );
		}

		$bucket = $this->security->get_client_ip() . '|search';
		if ( ! $this->security->rate_limit( $bucket, 20, 60 ) ) {
			wp_send_json_error( array( 'message' => __( 'تعداد جستجو زیاد است. کمی صبر کنید.', 'geodelivery-pro' ) ), 429 );
		}

		$query = isset( $_POST['query'] ) ? sanitize_text_field( wp_unslash( $_POST['query'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$query = trim( $query );

		if ( strlen( $query ) < 3 ) {
			wp_send_json_error( array( 'message' => __( 'حداقل ۳ کاراکتر وارد کنید.', 'geodelivery-pro' ) ), 400 );
		}

		$results = $this->nominatim_search( $query );
		if ( is_wp_error( $results ) ) {
			$this->logger->warning( 'Geocode search failed.', array( 'code' => $results->get_error_code() ) );
			wp_send_json_error( array( 'message' => __( 'جستجوی آدرس در دسترس نیست. روی نقشه کلیک کنید.', 'geodelivery-pro' ) ), 502 );
		}

		wp_send_json_success( array( 'results' => $results ) );
	}

	/**
	 * AJAX: reverse geocode.
	 *
	 * @return void
	 */
	public function ajax_reverse_geocode() {
		if ( ! $this->security->verify_checkout_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'نشست امنیتی نامعتبر است.', 'geodelivery-pro' ) ), 403 );
		}

		$bucket = $this->security->get_client_ip() . '|reverse';
		if ( ! $this->security->rate_limit( $bucket, 30, 60 ) ) {
			wp_send_json_error( array( 'message' => __( 'تعداد درخواست‌ها زیاد است.', 'geodelivery-pro' ) ), 429 );
		}

		$lat = isset( $_POST['lat'] ) ? wp_unslash( $_POST['lat'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$lng = isset( $_POST['lng'] ) ? wp_unslash( $_POST['lng'] ) : null; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

		if ( ! $this->security->validate_coordinates( $lat, $lng ) ) {
			wp_send_json_error( array( 'message' => __( 'مختصات نامعتبر است.', 'geodelivery-pro' ) ), 400 );
		}

		$address = $this->nominatim_reverse( (float) $lat, (float) $lng );
		if ( is_wp_error( $address ) ) {
			wp_send_json_success(
				array(
					'address' => '',
					'fallback'=> true,
					'message' => __( 'آدرس متنی یافت نشد؛ مختصات ذخیره می‌شود.', 'geodelivery-pro' ),
				)
			);
		}

		wp_send_json_success( array( 'address' => $address, 'fallback' => false ) );
	}

	/**
	 * Nominatim forward search.
	 *
	 * @param string $query Query.
	 * @return array<int, array{lat:float,lng:float,display_name:string}>|\WP_Error
	 */
	private function nominatim_search( $query ) {
		$cache_key = $this->cache->key( 'geocode_fwd', $query );
		$cached    = $this->cache->get( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$endpoint = untrailingslashit( (string) $this->settings->get( 'geocoder_endpoint', 'https://nominatim.openstreetmap.org' ) );
		if ( ! $this->security->is_safe_outbound_url( $endpoint ) ) {
			return new WP_Error( 'geocode_unsafe_url', 'Unsafe geocoder endpoint' );
		}
		$url      = add_query_arg(
			array(
				'q'              => $query,
				'format'         => 'json',
				'addressdetails' => 0,
				'limit'          => 5,
			),
			$endpoint . '/search'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 8,
				'headers' => array(
					'User-Agent' => (string) $this->settings->get( 'geocoder_user_agent' ),
					'Accept'     => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		if ( 200 !== (int) $code ) {
			return new WP_Error( 'geocode_http', 'Bad status' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'geocode_json', 'Invalid JSON' );
		}

		$out = array();
		foreach ( $body as $row ) {
			if ( empty( $row['lat'] ) || empty( $row['lon'] ) ) {
				continue;
			}
			if ( ! $this->security->validate_coordinates( $row['lat'], $row['lon'] ) ) {
				continue;
			}
			$out[] = array(
				'lat'          => round( (float) $row['lat'], 7 ),
				'lng'          => round( (float) $row['lon'], 7 ),
				'display_name' => isset( $row['display_name'] ) ? sanitize_text_field( $row['display_name'] ) : '',
			);
		}

		$ttl = (int) $this->settings->get( 'cache_ttl_geocode', DAY_IN_SECONDS );
		$this->cache->set( $cache_key, $out, $ttl );

		return $out;
	}

	/**
	 * Nominatim reverse.
	 *
	 * @param float $lat Lat.
	 * @param float $lng Lng.
	 * @return string|\WP_Error
	 */
	private function nominatim_reverse( $lat, $lng ) {
		$payload   = array( round( $lat, 5 ), round( $lng, 5 ) );
		$cache_key = $this->cache->key( 'geocode_rev', $payload );
		$cached    = $this->cache->get( $cache_key );
		if ( is_string( $cached ) ) {
			return $cached;
		}

		$endpoint = untrailingslashit( (string) $this->settings->get( 'geocoder_endpoint', 'https://nominatim.openstreetmap.org' ) );
		if ( ! $this->security->is_safe_outbound_url( $endpoint ) ) {
			return new WP_Error( 'geocode_unsafe_url', 'Unsafe geocoder endpoint' );
		}
		$url      = add_query_arg(
			array(
				'lat'            => $lat,
				'lon'            => $lng,
				'format'         => 'json',
				'addressdetails' => 0,
			),
			$endpoint . '/reverse'
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 8,
				'headers' => array(
					'User-Agent' => (string) $this->settings->get( 'geocoder_user_agent' ),
					'Accept'     => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'reverse_http', 'Bad status' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['display_name'] ) || ! is_string( $body['display_name'] ) ) {
			return new WP_Error( 'reverse_empty', 'No address' );
		}

		$address = sanitize_text_field( $body['display_name'] );
		$ttl     = (int) $this->settings->get( 'cache_ttl_geocode', DAY_IN_SECONDS );
		$this->cache->set( $cache_key, $address, $ttl );

		return $address;
	}
}
