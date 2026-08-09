<?php
/**
 * Coordinate helpers and order conversion (Leaflet lat,lng vs OSRM lng,lat).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Gis_Coordinates
 */
class GeoDelivery_Pro_Gis_Coordinates {

	/**
	 * Build an internal point (always lat, lng).
	 *
	 * @param float $lat Latitude.
	 * @param float $lng Longitude.
	 * @return array{lat:float,lng:float}|null
	 */
	public static function point( $lat, $lng ) {
		$lat = (float) $lat;
		$lng = (float) $lng;
		if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			return null;
		}
		return array(
			'lat' => round( $lat, 7 ),
			'lng' => round( $lng, 7 ),
		);
	}

	/**
	 * Convert internal point to OSRM "lng,lat" string.
	 *
	 * @param array{lat:float,lng:float} $point Point.
	 * @return string
	 */
	public static function to_osrm( array $point ) {
		return (string) $point['lng'] . ',' . (string) $point['lat'];
	}

	/**
	 * Parse OSRM coordinate pair into internal point.
	 *
	 * @param string $pair "lng,lat".
	 * @return array{lat:float,lng:float}|null
	 */
	public static function from_osrm( $pair ) {
		$parts = array_map( 'trim', explode( ',', (string) $pair ) );
		if ( count( $parts ) < 2 ) {
			return null;
		}
		return self::point( $parts[1], $parts[0] );
	}

	/**
	 * Convert kilometers to miles.
	 *
	 * @param float $km Kilometers.
	 * @return float
	 */
	public static function km_to_miles( $km ) {
		return (float) $km * 0.621371;
	}

	/**
	 * Convert miles to kilometers.
	 *
	 * @param float $mi Miles.
	 * @return float
	 */
	public static function miles_to_km( $mi ) {
		return (float) $mi / 0.621371;
	}
}
