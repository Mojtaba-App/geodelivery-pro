<?php
/**
 * Settings sanitize outbound URL + mask flag smoke test.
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
if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * @param string $url URL.
	 * @return string
	 */
	function esc_url_raw( $url ) {
		$url = trim( (string) $url );
		// Mimic WP stripping of braces so tile template tests exercise sanitize_tile_url().
		$url = str_replace( array( '{', '}' ), '', $url );
		return preg_match( '#^https?://#i', $url ) ? $url : '';
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * @param string $url URL.
	 * @param int    $component Component.
	 * @return mixed
	 */
	function wp_parse_url( $url, $component = -1 ) {
		return -1 === $component ? parse_url( $url ) : parse_url( $url, $component );
	}
}
if ( ! function_exists( 'untrailingslashit' ) ) {
	/**
	 * @param string $s String.
	 * @return string
	 */
	function untrailingslashit( $s ) {
		return rtrim( (string) $s, '/\\' );
	}
}
if ( ! function_exists( 'absint' ) ) {
	/**
	 * @param mixed $n Number.
	 * @return int
	 */
	function absint( $n ) {
		return abs( (int) $n );
	}
}
if ( ! function_exists( 'wp_kses_post' ) ) {
	/**
	 * @param string $s String.
	 * @return string
	 */
	function wp_kses_post( $s ) {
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

require_once dirname( __DIR__ ) . '/includes/class-security.php';
require_once dirname( __DIR__ ) . '/includes/class-settings.php';

$settings = new GeoDelivery_Pro_Settings();
$input    = GeoDelivery_Pro_Settings::get_defaults();
$input['router_endpoint']   = 'http://127.0.0.1/osrm';
$input['geocoder_endpoint'] = 'https://nominatim.openstreetmap.org';
$input['courier_mask_phone'] = 1;
$input['enabled'] = 1;
$input['tile_url'] = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';

$out = $settings->sanitize( $input );

$ok_router = ( 'https://router.project-osrm.org' === $out['router_endpoint'] );
$ok_geo    = ( false !== strpos( $out['geocoder_endpoint'], 'nominatim.openstreetmap.org' ) );
$ok_mask   = ! empty( $out['courier_mask_phone'] );
$ok_tile   = ( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png' === $out['tile_url'] );

echo 'router=' . $out['router_endpoint'] . ' mask=' . (int) $out['courier_mask_phone'] . ' tile_ok=' . (int) $ok_tile . PHP_EOL;
$ok = $ok_router && $ok_geo && $ok_mask && $ok_tile;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
