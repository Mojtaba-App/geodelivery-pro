<?php
/**
 * Courier token create / lookup / expiry smoke tests.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );
define( 'DAY_IN_SECONDS', 86400 );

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
if ( ! function_exists( 'wp_salt' ) ) {
	/**
	 * @param string $scheme Scheme.
	 * @return string
	 */
	function wp_salt( $scheme = 'auth' ) {
		return 'test-salt-' . $scheme;
	}
}
if ( ! function_exists( 'home_url' ) ) {
	/**
	 * @param string $path Path.
	 * @return string
	 */
	function home_url( $path = '' ) {
		return 'https://example.test/' . ltrim( (string) $path, '/' );
	}
}
if ( ! function_exists( 'user_trailingslashit' ) ) {
	/**
	 * @param string $s String.
	 * @return string
	 */
	function user_trailingslashit( $s ) {
		return rtrim( (string) $s, '/' ) . '/';
	}
}
if ( ! function_exists( 'wp_generate_password' ) ) {
	/**
	 * @param int  $len Length.
	 * @param bool $special Special.
	 * @param bool $extra Extra.
	 * @return string
	 */
	function wp_generate_password( $len = 12, $special = true, $extra = false ) {
		return substr( bin2hex( random_bytes( max( 8, (int) $len ) ) ), 0, $len );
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

require_once dirname( __DIR__ ) . '/includes/class-settings.php';
require_once dirname( __DIR__ ) . '/includes/class-security.php';
require_once dirname( __DIR__ ) . '/includes/class-logger.php';
require_once dirname( __DIR__ ) . '/includes/routing/class-routing-courier-route.php';

$defaults = GeoDelivery_Pro_Settings::get_defaults();
$defaults['courier_token_ttl'] = 3600;
$defaults['debug_logging']     = 0;
$GLOBALS['gdp_test_options'][ GeoDelivery_Pro_Settings::OPTION_KEY ] = $defaults;

$settings = new GeoDelivery_Pro_Settings();
$security = new GeoDelivery_Pro_Security();
$logger   = new GeoDelivery_Pro_Logger( $settings );
$courier  = new GeoDelivery_Pro_Routing_Courier_Route( $settings, $security, $logger );

$created = $courier->create(
	array(
		'stops' => array(
			array(
				'lat' => 35.7,
				'lng' => 51.4,
			),
		),
	)
);

$ok_create = is_array( $created ) && ! empty( $created['token'] ) && ! empty( $created['url'] );
$row       = $ok_create ? $courier->get_by_token( $created['token'] ) : null;
$ok_lookup = is_array( $row );

// Raw token must not be stored; only HMAC hash keys.
$store     = get_option( GeoDelivery_Pro_Routing_Courier_Route::OPTION_KEY, array() );
$hash      = $courier->hash_token( $created['token'] );
$ok_hashed = isset( $store[ $hash ] ) && ! isset( $store[ $created['token'] ] );

// Expire manually.
$store[ $hash ]['expires'] = time() - 10;
update_option( GeoDelivery_Pro_Routing_Courier_Route::OPTION_KEY, $store );
$ok_expired = null === $courier->get_by_token( $created['token'] );

echo 'create=' . ( $ok_create ? 'ok' : 'fail' )
	. ' lookup=' . ( $ok_lookup ? 'ok' : 'fail' )
	. ' hashed=' . ( $ok_hashed ? 'ok' : 'fail' )
	. ' expired=' . ( $ok_expired ? 'ok' : 'fail' )
	. PHP_EOL;

$ok = $ok_create && $ok_lookup && $ok_hashed && $ok_expired;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
