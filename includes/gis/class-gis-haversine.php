<?php
/**
 * Haversine great-circle distance.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Gis_Haversine
 */
class GeoDelivery_Pro_Gis_Haversine {

	/**
	 * Earth mean radius in kilometers.
	 *
	 * @var float
	 */
	const EARTH_RADIUS_KM = 6371.0;

	/**
	 * Distance between two points in kilometers.
	 *
	 * @param float $lat1 Origin latitude.
	 * @param float $lng1 Origin longitude.
	 * @param float $lat2 Destination latitude.
	 * @param float $lng2 Destination longitude.
	 * @return float Distance in km (>= 0).
	 */
	public static function distance_km( $lat1, $lng1, $lat2, $lng2 ) {
		$lat1 = deg2rad( (float) $lat1 );
		$lng1 = deg2rad( (float) $lng1 );
		$lat2 = deg2rad( (float) $lat2 );
		$lng2 = deg2rad( (float) $lng2 );

		$dlat = $lat2 - $lat1;
		$dlng = $lng2 - $lng1;

		$a = sin( $dlat / 2 ) * sin( $dlat / 2 )
			+ cos( $lat1 ) * cos( $lat2 ) * sin( $dlng / 2 ) * sin( $dlng / 2 );

		$c = 2 * atan2( sqrt( $a ), sqrt( 1 - $a ) );

		return self::EARTH_RADIUS_KM * $c;
	}

	/**
	 * Distance using point arrays.
	 *
	 * @param array{lat:float,lng:float} $from Origin.
	 * @param array{lat:float,lng:float} $to   Destination.
	 * @return float
	 */
	public static function between( array $from, array $to ) {
		return self::distance_km( $from['lat'], $from['lng'], $to['lat'], $to['lng'] );
	}

	/**
	 * Whether destination is within radius (km) of origin.
	 *
	 * @param array{lat:float,lng:float} $from      Origin.
	 * @param array{lat:float,lng:float} $to        Destination.
	 * @param float                      $radius_km Radius in km (0 = unlimited).
	 * @return bool
	 */
	public static function within_radius( array $from, array $to, $radius_km ) {
		$radius_km = (float) $radius_km;
		if ( $radius_km <= 0 ) {
			return true;
		}
		return self::between( $from, $to ) <= $radius_km;
	}
}
