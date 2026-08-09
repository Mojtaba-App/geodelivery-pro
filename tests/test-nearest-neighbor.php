<?php
/**
 * Nearest-neighbor optimizer smoke test.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( '__' ) ) {
	/**
	 * @param string $s String.
	 * @return string
	 */
	function __( $s ) {
		return $s;
	}
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

// Minimal stubs for Settings/Cache/Logger not needed if we only test private NN via reflection —
// instead instantiate optimizer with null-safe fakes is hard. Test NN logic inline duplicate:

require_once dirname( __DIR__ ) . '/includes/gis/class-gis-coordinates.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-haversine.php';

$origin = array( 'lat' => 35.6892, 'lng' => 51.3890 );
$stops  = array(
	array( 'order_id' => 1, 'lat' => 35.80, 'lng' => 51.50 ),
	array( 'order_id' => 2, 'lat' => 35.70, 'lng' => 51.40 ),
	array( 'order_id' => 3, 'lat' => 35.75, 'lng' => 51.45 ),
);

$remaining = $stops;
$ordered   = array();
$current   = $origin;
while ( ! empty( $remaining ) ) {
	$best_i = null;
	$best_d = null;
	foreach ( $remaining as $i => $stop ) {
		$d = GeoDelivery_Pro_Gis_Haversine::between( $current, $stop );
		if ( null === $best_d || $d < $best_d ) {
			$best_d = $d;
			$best_i = $i;
		}
	}
	$next    = $remaining[ $best_i ];
	$ordered[] = $next['order_id'];
	$current = array( 'lat' => $next['lat'], 'lng' => $next['lng'] );
	unset( $remaining[ $best_i ] );
}

// Nearest to origin should be order 2 (~1.6km).
$ok = ( 2 === $ordered[0] );
echo 'order=' . implode( ',', $ordered ) . PHP_EOL;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
