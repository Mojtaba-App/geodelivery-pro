<?php
/**
 * Plugin settings (option storage + getters).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Settings
 */
class GeoDelivery_Pro_Settings {

	/**
	 * Option name in wp_options.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'geodelivery_pro_settings';

	/**
	 * Cached settings array.
	 *
	 * @var array<string, mixed>|null
	 */
	private $settings = null;

	/**
	 * Register Settings API hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		// Settings form posts to options.php; align cap with admin menu (shop managers).
		add_filter(
			'option_page_capability_geodelivery_pro_settings_group',
			static function () {
				return GeoDelivery_Pro_Security::CAP_MANAGE;
			}
		);
	}

	/**
	 * Default configuration (Milestone 1 + stubs for later milestones).
	 *
	 * @return array<string, mixed>
	 */
	public static function get_defaults() {
		return array(
			// General.
			'enabled'                 => 1,
			'debug_logging'           => 0,
			'measurement_unit'        => 'km',
			'rtl_mode'                => 'auto', // auto|force_rtl|force_ltr
			'ui_theme'                => 'modern', // light|dark|modern|minimal
			'delete_data_on_uninstall'=> 0,

			// Map.
			'map_default_lat'         => 35.6892, // Tehran
			'map_default_lng'         => 51.3890,
			'map_default_zoom'        => 12,
			'tile_provider'           => 'osm',
			'tile_url'                => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
			'tile_attribution'        => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
			'leaflet_cdn'             => 'local', // local|cdnjs|jsdelivr

			// Checkout (Milestone 2).
			'checkout_map_enabled'    => 1,
			'location_required'       => 1,
			'checkout_map_height'     => 320,

			// Geocoding (Milestone 1.5 / v1.5).
			'geocoder_provider'       => 'nominatim',
			'geocoder_endpoint'       => 'https://nominatim.openstreetmap.org',
			'geocoder_user_agent'     => 'GeoDeliveryPro/1.5 (WordPress; https://github.com/geodelivery-pro/geodelivery-pro)',
			'cache_ttl_geocode'       => 86400,

			// Routing (Milestone 4 / v1.5).
			'router_provider'         => 'osrm',
			'router_endpoint'         => 'https://router.project-osrm.org',
			'cache_ttl_routing'       => 3600,
			'fallback_fee'            => 0,

			// Shipping (Milestone 3).
			'shipping_mode'           => 'haversine', // fixed|haversine|osrm|zone|polygon|hybrid
			'base_fee'                => 0,
			'per_km_fee'              => 5000,
			'min_fee'                 => 0,
			'max_fee'                 => 0,
			'free_shipping_min_cart'  => 0,
			'service_radius_km'       => 15,
			'zones_enabled'           => 1,
			'zones_require_match'     => 0, // if 1 (zone/polygon mode): must be inside a zone

			// Warehouse defaults (single warehouse for MVP).
			'warehouse_name'          => '',
			'warehouse_lat'           => 35.6892,
			'warehouse_lng'           => 51.3890,
			'warehouse_address'       => '',

			// Courier (Milestone 7 / v2.0).
			'courier_token_ttl'       => 86400,
			'courier_mask_phone'      => 1,

			// Performance.
			'cache_enabled'           => 1,
		);
	}

	/**
	 * Register option with WordPress Settings API.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'geodelivery_pro_settings_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::get_defaults(),
				'show_in_rest'      => false,
				'capability'        => GeoDelivery_Pro_Security::CAP_MANAGE,
			)
		);
	}

	/**
	 * Sanitize full settings array on save.
	 *
	 * @param mixed $input Raw input.
	 * @return array<string, mixed>
	 */
	public function sanitize( $input ) {
		$defaults = self::get_defaults();
		$prev     = $this->all();
		$output   = $defaults;

		if ( ! is_array( $input ) ) {
			return $prev;
		}

		$output['enabled']                  = empty( $input['enabled'] ) ? 0 : 1;
		$output['debug_logging']            = empty( $input['debug_logging'] ) ? 0 : 1;
		$output['delete_data_on_uninstall'] = empty( $input['delete_data_on_uninstall'] ) ? 0 : 1;
		$output['checkout_map_enabled']     = empty( $input['checkout_map_enabled'] ) ? 0 : 1;
		$output['location_required']        = empty( $input['location_required'] ) ? 0 : 1;
		$output['cache_enabled']            = empty( $input['cache_enabled'] ) ? 0 : 1;

		$output['measurement_unit'] = in_array( $input['measurement_unit'] ?? '', array( 'km', 'mi' ), true )
			? $input['measurement_unit']
			: $defaults['measurement_unit'];

		$output['rtl_mode'] = in_array( $input['rtl_mode'] ?? '', array( 'auto', 'force_rtl', 'force_ltr' ), true )
			? $input['rtl_mode']
			: $defaults['rtl_mode'];

		$output['ui_theme'] = in_array( $input['ui_theme'] ?? '', array( 'light', 'dark', 'modern', 'minimal' ), true )
			? $input['ui_theme']
			: $defaults['ui_theme'];

		$output['map_default_lat'] = $this->sanitize_lat( $input['map_default_lat'] ?? $defaults['map_default_lat'] );
		$output['map_default_lng'] = $this->sanitize_lng( $input['map_default_lng'] ?? $defaults['map_default_lng'] );
		$output['map_default_zoom'] = max( 1, min( 20, absint( $input['map_default_zoom'] ?? $defaults['map_default_zoom'] ) ) );

		$output['tile_provider'] = sanitize_key( $input['tile_provider'] ?? $defaults['tile_provider'] );
		$output['tile_url']      = $this->sanitize_tile_url( $input['tile_url'] ?? $defaults['tile_url'], $defaults['tile_url'] );
		$output['tile_attribution'] = wp_kses_post( $input['tile_attribution'] ?? $defaults['tile_attribution'] );
		$output['leaflet_cdn']   = in_array( $input['leaflet_cdn'] ?? '', array( 'cdnjs', 'jsdelivr', 'local' ), true )
			? $input['leaflet_cdn']
			: $defaults['leaflet_cdn'];

		$output['checkout_map_height'] = max( 200, min( 800, absint( $input['checkout_map_height'] ?? $defaults['checkout_map_height'] ) ) );

		$output['geocoder_provider']  = sanitize_key( $input['geocoder_provider'] ?? $defaults['geocoder_provider'] );
		$security = new GeoDelivery_Pro_Security();
		$output['geocoder_endpoint']  = $security->sanitize_outbound_url(
			$input['geocoder_endpoint'] ?? $defaults['geocoder_endpoint'],
			$defaults['geocoder_endpoint']
		);
		$output['geocoder_user_agent']= sanitize_text_field( $input['geocoder_user_agent'] ?? $defaults['geocoder_user_agent'] );
		$output['cache_ttl_geocode']  = max( 60, absint( $input['cache_ttl_geocode'] ?? $defaults['cache_ttl_geocode'] ) );

		$output['router_provider']  = sanitize_key( $input['router_provider'] ?? $defaults['router_provider'] );
		$output['router_endpoint']  = $security->sanitize_outbound_url(
			$input['router_endpoint'] ?? $defaults['router_endpoint'],
			$defaults['router_endpoint']
		);
		$output['cache_ttl_routing']= max( 60, absint( $input['cache_ttl_routing'] ?? $defaults['cache_ttl_routing'] ) );
		$output['fallback_fee']     = $this->sanitize_money( $input['fallback_fee'] ?? $defaults['fallback_fee'] );

		$modes = array( 'fixed', 'haversine', 'osrm', 'zone', 'polygon', 'hybrid' );
		$output['shipping_mode'] = in_array( $input['shipping_mode'] ?? '', $modes, true )
			? $input['shipping_mode']
			: $defaults['shipping_mode'];

		$output['base_fee']               = $this->sanitize_money( $input['base_fee'] ?? $defaults['base_fee'] );
		$output['per_km_fee']             = $this->sanitize_money( $input['per_km_fee'] ?? $defaults['per_km_fee'] );
		$output['min_fee']                = $this->sanitize_money( $input['min_fee'] ?? $defaults['min_fee'] );
		$output['max_fee']                = $this->sanitize_money( $input['max_fee'] ?? $defaults['max_fee'] );
		$output['free_shipping_min_cart'] = $this->sanitize_money( $input['free_shipping_min_cart'] ?? $defaults['free_shipping_min_cart'] );
		$output['service_radius_km']      = max( 0, (float) ( $input['service_radius_km'] ?? $defaults['service_radius_km'] ) );
		$output['zones_enabled']          = empty( $input['zones_enabled'] ) ? 0 : 1;
		$output['zones_require_match']    = empty( $input['zones_require_match'] ) ? 0 : 1;

		$output['warehouse_name']    = sanitize_text_field( $input['warehouse_name'] ?? $defaults['warehouse_name'] );
		$output['warehouse_lat']     = $this->sanitize_lat( $input['warehouse_lat'] ?? $defaults['warehouse_lat'] );
		$output['warehouse_lng']     = $this->sanitize_lng( $input['warehouse_lng'] ?? $defaults['warehouse_lng'] );
		$output['warehouse_address'] = sanitize_textarea_field( $input['warehouse_address'] ?? $defaults['warehouse_address'] );

		$output['courier_token_ttl'] = max( 300, absint( $input['courier_token_ttl'] ?? $defaults['courier_token_ttl'] ) );
		$output['courier_mask_phone'] = empty( $input['courier_mask_phone'] ) ? 0 : 1;

		/**
		 * Filter sanitized settings before save.
		 *
		 * @param array<string, mixed> $output Sanitized settings.
		 * @param array<string, mixed> $input  Raw input.
		 */
		$output = apply_filters( 'geodelivery_pro_sanitize_settings', $output, $input );

		$this->settings = $output;
		return $output;
	}

	/**
	 * Sanitize Leaflet tile URL template (preserve {s}/{z}/{x}/{y} placeholders).
	 *
	 * WordPress esc_url_raw strips braces, which breaks OSM/Leaflet templates.
	 *
	 * @param mixed  $url      Raw tile URL.
	 * @param string $fallback Fallback template.
	 * @return string
	 */
	public function sanitize_tile_url( $url, $fallback = '' ) {
		$url      = trim( (string) $url );
		$fallback = (string) $fallback;
		if ( '' === $url ) {
			return $fallback;
		}

		// Temporarily protect Leaflet placeholders from URL sanitizers.
		$tokens = array(
			'{s}' => '__GDP_TILE_S__',
			'{z}' => '__GDP_TILE_Z__',
			'{x}' => '__GDP_TILE_X__',
			'{y}' => '__GDP_TILE_Y__',
			'{r}' => '__GDP_TILE_R__',
		);
		$masked = str_replace( array_keys( $tokens ), array_values( $tokens ), $url );
		$clean  = esc_url_raw( $masked );
		if ( '' === $clean ) {
			return $fallback;
		}
		$restored = str_replace( array_values( $tokens ), array_keys( $tokens ), $clean );

		if ( ! preg_match( '#^https?://#i', $restored ) ) {
			return $fallback;
		}

		return $restored;
	}

	/**
	 * Sanitize latitude.
	 *
	 * @param mixed $lat Latitude.
	 * @return float
	 */
	public function sanitize_lat( $lat ) {
		$lat = (float) $lat;
		if ( $lat < -90 || $lat > 90 ) {
			return (float) self::get_defaults()['map_default_lat'];
		}
		return round( $lat, 7 );
	}

	/**
	 * Sanitize longitude.
	 *
	 * @param mixed $lng Longitude.
	 * @return float
	 */
	public function sanitize_lng( $lng ) {
		$lng = (float) $lng;
		if ( $lng < -180 || $lng > 180 ) {
			return (float) self::get_defaults()['map_default_lng'];
		}
		return round( $lng, 7 );
	}

	/**
	 * Sanitize monetary amount (store as float in store currency units).
	 *
	 * @param mixed $amount Amount.
	 * @return float
	 */
	public function sanitize_money( $amount ) {
		if ( function_exists( 'wc_format_decimal' ) ) {
			return (float) wc_format_decimal( $amount );
		}
		return max( 0, (float) $amount );
	}

	/**
	 * Get all settings merged with defaults.
	 *
	 * @return array<string, mixed>
	 */
	public function all() {
		if ( null !== $this->settings ) {
			return $this->settings;
		}

		$stored         = get_option( self::OPTION_KEY, array() );
		$stored         = is_array( $stored ) ? $stored : array();
		$this->settings = wp_parse_args( $stored, self::get_defaults() );
		return $this->settings;
	}

	/**
	 * Get a single setting.
	 *
	 * @param string $key     Setting key.
	 * @param mixed  $default Optional fallback if key missing after merge.
	 * @return mixed
	 */
	public function get( $key, $default = null ) {
		$all = $this->all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Whether the plugin is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return (bool) $this->get( 'enabled', 1 );
	}

	/**
	 * Whether debug logging is on.
	 *
	 * @return bool
	 */
	public function is_debug() {
		return (bool) $this->get( 'debug_logging', 0 );
	}

	/**
	 * UI text direction for plugin screens (respects rtl_mode setting).
	 *
	 * @return string rtl|ltr
	 */
	public function get_ui_dir() {
		$mode = (string) $this->get( 'rtl_mode', 'auto' );
		if ( 'force_rtl' === $mode ) {
			return 'rtl';
		}
		if ( 'force_ltr' === $mode ) {
			return 'ltr';
		}
		// auto: Persian / Arabic locales → RTL, otherwise LTR.
		if ( function_exists( 'is_rtl' ) && is_rtl() ) {
			return 'rtl';
		}
		$locale = function_exists( 'determine_locale' ) ? determine_locale() : get_locale();
		if ( preg_match( '/^(fa|ar|he|ur)/i', (string) $locale ) ) {
			return 'rtl';
		}
		return 'ltr';
	}

	/**
	 * Clear in-memory cache after external option updates.
	 *
	 * @return void
	 */
	public function flush_memory() {
		$this->settings = null;
	}
}
