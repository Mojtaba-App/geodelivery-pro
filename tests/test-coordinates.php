<?php
/**
 * Coordinate / OSRM conversion smoke test.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/gis/class-gis-coordinates.php';

$point = GeoDelivery_Pro_Gis_Coordinates::point( 35.6892, 51.3890 );
$pair  = GeoDelivery_Pro_Gis_Coordinates::to_osrm( $point );
$back  = GeoDelivery_Pro_Gis_Coordinates::from_osrm( $pair );

$ok = ( '51.389,35.6892' === $pair )
	&& $back
	&& abs( $back['lat'] - 35.6892 ) < 0.0001
	&& abs( $back['lng'] - 51.3890 ) < 0.0001;

echo 'OSRM pair: ' . $pair . PHP_EOL;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
