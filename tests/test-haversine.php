<?php
/**
 * Lightweight Haversine sanity checks (run via `php tests/test-haversine.php`).
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/gis/class-gis-haversine.php';

$km = GeoDelivery_Pro_Gis_Haversine::distance_km( 35.6892, 51.3890, 35.7219, 51.3347 );
$ok  = ( $km > 5 && $km < 8 ); // ~6–7 km Tehran sample

echo 'Distance km: ' . round( $km, 3 ) . PHP_EOL;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
