<?php
/**
 * Nearest warehouse selection smoke test.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

// Minimal stubs for WP option APIs used by manager.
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
		return trim( strip_tags( $str ) );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	/**
	 * @param string $str String.
	 * @return string
	 */
	function sanitize_textarea_field( $str ) {
		return trim( strip_tags( $str ) );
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

require_once dirname( __DIR__ ) . '/includes/gis/class-gis-coordinates.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-haversine.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-warehouse-manager.php';

$mgr = new GeoDelivery_Pro_Gis_Warehouse_Manager( null );
$GLOBALS['gdp_test_options'][ GeoDelivery_Pro_Gis_Warehouse_Manager::OPTION_KEY ] = array(
	array(
		'id'        => 'w_far',
		'name'      => 'Far',
		'address'   => '',
		'lat'       => 35.80,
		'lng'       => 51.50,
		'enabled'   => 1,
		'radius_km' => 20,
		'priority'  => 1,
	),
	array(
		'id'        => 'w_near',
		'name'      => 'Near',
		'address'   => '',
		'lat'       => 35.6892,
		'lng'       => 51.3890,
		'enabled'   => 1,
		'radius_km' => 10,
		'priority'  => 1,
	),
);

$pick = $mgr->find_nearest( 35.70, 51.40, 15 );
$ok   = $pick && 'w_near' === $pick['warehouse']['id'];

echo 'picked=' . ( $pick ? $pick['warehouse']['id'] : 'none' ) . ' dist=' . ( $pick ? round( $pick['distance_km'], 3 ) : '-' ) . PHP_EOL;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
