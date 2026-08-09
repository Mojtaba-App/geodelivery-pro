<?php
/**
 * Point-in-polygon smoke test.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

require_once dirname( __DIR__ ) . '/includes/gis/class-gis-haversine.php';
require_once dirname( __DIR__ ) . '/includes/gis/class-gis-point-in-polygon.php';

// Square around Tehran center roughly.
$ring = array(
	array( 51.30, 35.65 ),
	array( 51.45, 35.65 ),
	array( 51.45, 35.75 ),
	array( 51.30, 35.75 ),
	array( 51.30, 35.65 ),
);

$inside  = GeoDelivery_Pro_Gis_Point_In_Polygon::contains( 35.6892, 51.3890, $ring );
$outside = GeoDelivery_Pro_Gis_Point_In_Polygon::contains( 35.80, 51.50, $ring );
$circle  = GeoDelivery_Pro_Gis_Point_In_Polygon::contains_circle( 35.6892, 51.3890, 35.6892, 51.3890, 500 );

$ok = $inside && ! $outside && $circle;
echo 'inside=' . ( $inside ? '1' : '0' ) . ' outside=' . ( $outside ? '1' : '0' ) . ' circle=' . ( $circle ? '1' : '0' ) . PHP_EOL;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
