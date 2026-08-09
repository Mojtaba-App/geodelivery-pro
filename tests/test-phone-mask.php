<?php
/**
 * Phone mask smoke tests.
 *
 * @package GeoDelivery_Pro
 */

define( 'ABSPATH', __DIR__ . '/' );

if ( ! function_exists( 'absint' ) ) {
	/**
	 * @param mixed $n Number.
	 * @return int
	 */
	function absint( $n ) {
		return abs( (int) $n );
	}
}

require_once dirname( __DIR__ ) . '/includes/routing/class-routing-courier-route.php';

$masked = GeoDelivery_Pro_Routing_Courier_Route::mask_phone( '09121234567' );
$ok1    = ( 0 === strpos( $masked, '091' ) ) && ( substr( $masked, -3 ) === '567' ) && ( false !== strpos( $masked, '*' ) );
$tel    = GeoDelivery_Pro_Routing_Courier_Route::phone_tel( '0912 123 4567' );
$ok2    = '09121234567' === $tel;
$ok3    = '12' === GeoDelivery_Pro_Routing_Courier_Route::mask_phone( '12' ); // too short — unchanged

echo 'masked=' . $masked . ' tel=' . $tel . PHP_EOL;
$ok = $ok1 && $ok2 && $ok3;
echo $ok ? "PASS\n" : "FAIL\n";
exit( $ok ? 0 : 1 );
