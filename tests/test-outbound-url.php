<?php
/**
 * Outbound URL SSRF hardening smoke tests.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( 'esc_url_raw' ) ) {
	/**
	 * @param string $url URL.
	 * @return string
	 */
	function esc_url_raw( $url ) {
		$url = trim( (string) $url );
		if ( ! preg_match( '#^https?://#i', $url ) ) {
			return '';
		}
		return $url;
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

require_once dirname( __DIR__ ) . '/includes/class-security.php';

$sec = new GeoDelivery_Pro_Security();

$cases = array(
	array( 'https://nominatim.openstreetmap.org', true ),
	array( 'https://router.project-osrm.org', true ),
	array( 'http://127.0.0.1/osrm', false ),
	array( 'http://192.168.1.10/api', false ),
	array( 'http://localhost/x', false ),
	array( 'ftp://example.com/x', false ),
	array( 'not-a-url', false ),
);

$fail = 0;
foreach ( $cases as $case ) {
	list( $url, $expect ) = $case;
	$got = $sec->is_safe_outbound_url( $url );
	if ( $got !== $expect ) {
		echo "FAIL url={$url} expected=" . ( $expect ? '1' : '0' ) . ' got=' . ( $got ? '1' : '0' ) . PHP_EOL;
		$fail++;
	}
}

$san = $sec->sanitize_outbound_url( 'http://127.0.0.1/evil', 'https://router.project-osrm.org' );
if ( 'https://router.project-osrm.org' !== $san ) {
	echo "FAIL sanitize fallback got={$san}\n";
	$fail++;
}

echo $fail ? "FAIL count={$fail}\n" : "PASS\n";
exit( $fail ? 1 : 0 );
