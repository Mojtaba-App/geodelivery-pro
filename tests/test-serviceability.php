<?php
/**
 * Shipping calculator + serviceability smoke tests.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['gdp_test_options'] = array();

if ( ! function_exists( 'get_option' ) ) {
	/**
	 * @param string $key Key.
	 * @param mixed  $default Default.
	 * @return mixed
	 */
	function get_option( $key, $default = false ) {
		return array_key_exists( $key, $GLOBALS['gdp_test_options'] ) ? $GLOBALS['gdp_test_options'][ $key ] : $default;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	/**
	 * @param string $key Key.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	function update_option( $key, $value ) {
		$GLOBALS['gdp_test_options'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'add_option' ) ) {
	/**
	 * @param string $key Key.
	 * @param mixed  $value Value.
	 * @return bool
	 */
	function add_option( $key, $value ) {
		if ( array_key_exists( $key, $GLOBALS['gdp_test_options'] ) ) {
			return false;
		}
		$GLOBALS['gdp_test_options'][ $key ] = $value;
		return true;
	}
}
if ( ! function_exists( 'sanitize_key' ) ) {
	/**
	 * @param string $key Key.
	 * @return string
	 */
	function sanitize_key( $key ) {
		return strtolower( preg_replace( '/[^a-z0-9_\-]/i', '', $key ) );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	/**
	 * @param string $str String.
	 * @return string
	 */
	function sanitize_text_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/**
	 * @param string $str String.
	 * @return string
	 */
	function sanitize_textarea_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}
if ( ! function_exists( '__' ) ) {
	/**
	 * @param string $s String.
	 * @return string
	 */
	function __( $s ) {
		return $s;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	/**
	 * @param string $tag Tag.
	 * @param mixed  $value Value.
	 * @return mixed
	 */
	function apply_filters( $tag, $value ) {
		return $value;
	}
}
if ( ! function_exists( 'wc_get_price_decimals' ) ) {
	/**
	 * @return int
	 */
	function wc_get_price_decimals() {
		return 0;
	}
}
if ( ! function_exists( 'wp_parse_args' ) ) {
	/**
	 * @param array $args Args.
	 * @param array $defaults Defaults.
	 * @return array
	 */
	function wp_parse_args( $args, $defaults = array() ) {
		return array_merge( $defaults, is_array( $args ) ? $args : array() );
	}
}

require_once dirname( __DIR__ ) . '/includes/gis/class-gis-coordinates.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-haversine.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-point-in-polygon.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-geojson-validator.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-warehouse-manager.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-zone-manager.php';
require_once dirname( __DIR__ ) . '/includes/class-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-logger.php';
require_once dirname( __DIR__ ) . '/includes/shipping/class-shipping-calculator.php';

$defaults = GeoDelivery_Pro_Settings::get_defaults();
$defaults['shipping_mode']      = 'haversine';
$defaults['service_radius_km']  = 10;
$defaults['base_fee']           = 10000;
$defaults['per_km_fee']         = 1000;
$defaults['zones_enabled']      = 1;
$defaults['zones_require_match'] = 0;
$defaults['warehouse_lat']      = 35.6892;
$defaults['warehouse_lng']      = 51.3890;
$defaults['debug_logging']      = 0;

$GLOBALS['gdp_test_options'][ GeoDelivery_Pro_Settings::OPTION_KEY ] = $defaults;
$GLOBALS['gdp_test_options'][ GeoDelivery_Pro_Gis_Warehouse_Manager::OPTION_KEY ] = array(
	array(
		'id'        => 'wh1',
		'name'      => 'Main',
		'address'   => '',
		'lat'       => 35.6892,
		'lng'       => 51.3890,
		'enabled'   => 1,
		'radius_km' => 10,
		'priority'  => 1,
	),
);
$GLOBALS['gdp_test_options'][ GeoDelivery_Pro_Gis_Zone_Manager::OPTION_KEY ] = array();

$settings = new GeoDelivery_Pro_Settings();
$logger   = new GeoDelivery_Pro_Logger( $settings );
$calc     = new GeoDelivery_Pro_Shipping_Calculator( $settings, $logger, null );

$near = $calc->evaluate_serviceability( 35.70, 51.40 );
$far  = $calc->evaluate_serviceability( 36.50, 52.50 );

$ok_near = ! empty( $near['ok'] );
$ok_far  = empty( $far['ok'] ) && 'outside_radius' === $far['reason'];

// Forbidden circle covering a point near the warehouse.
$GLOBALS['gdp_test_options'][ GeoDelivery_Pro_Gis_Zone_Manager::OPTION_KEY ] = array(
	array(
		'id'        => 'z_forbid',
		'name'      => 'Forbidden',
		'type'      => 'forbidden',
		'enabled'   => 1,
		'priority'  => 10,
		'message'   => 'blocked-zone',
		'surcharge' => 0,
		'shape'     => 'circle',
		'center'    => array(
			'lat' => 35.69,
			'lng' => 51.39,
		),
		'radius_m'  => 3000,
		'geojson'   => null,
	),
);

$calc2   = new GeoDelivery_Pro_Shipping_Calculator( $settings, $logger, null );
$forbid  = $calc2->evaluate_serviceability( 35.69, 51.39 );
$ok_zone = empty( $forbid['ok'] ) && 'zone_forbidden' === $forbid['reason'];

echo 'near=' . ( $ok_near ? 'ok' : 'fail' )
	. ' far=' . ( $ok_far ? 'ok' : 'fail' )
	. ' forbid=' . ( $ok_zone ? 'ok' : 'fail' )
	. ' reason_far=' . $far['reason']
	. ' reason_forbid=' . $forbid['reason']
	. PHP_EOL;

$ok = $ok_near && $ok_far && $ok_zone;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
