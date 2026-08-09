<?php
/**
 * Point-in-polygon (ray casting) and circle containment.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Gis_Point_In_Polygon
 */
class GeoDelivery_Pro_Gis_Point_In_Polygon {

	/**
	 * Whether point is inside a polygon ring.
	 *
	 * Ring is list of [lng, lat] (GeoJSON order) or ['lng'=>,'lat'=>].
	 *
	 * @param float                $lat  Point latitude.
	 * @param float                $lng  Point longitude.
	 * @param array<int, mixed>    $ring Closed or open ring.
	 * @return bool
	 */
	public static function contains( $lat, $lng, array $ring ) {
		$vertices = self::normalize_ring( $ring );
		$n        = count( $vertices );
		if ( $n < 3 ) {
			return false;
		}

		// Ensure closed for algorithm (not strictly required for ray casting).
		$inside = false;
		$j      = $n - 1;

		for ( $i = 0; $i < $n; $i++ ) {
			$xi = $vertices[ $i ][0];
			$yi = $vertices[ $i ][1];
			$xj = $vertices[ $j ][0];
			$yj = $vertices[ $j ][1];

			$intersect = ( ( $yi > $lat ) !== ( $yj > $lat ) )
				&& ( $lng < ( $xj - $xi ) * ( $lat - $yi ) / ( ( $yj - $yi ) ?: 1e-12 ) + $xi );

			if ( $intersect ) {
				$inside = ! $inside;
			}
			$j = $i;
		}

		return $inside;
	}

	/**
	 * Point inside GeoJSON Polygon coordinates (outer ring only; holes subtracted).
	 *
	 * @param float             $lat         Latitude.
	 * @param float             $lng         Longitude.
	 * @param array             $coordinates GeoJSON Polygon coordinates.
	 * @return bool
	 */
	public static function contains_geojson_polygon( $lat, $lng, array $coordinates ) {
		if ( empty( $coordinates[0] ) || ! is_array( $coordinates[0] ) ) {
			return false;
		}

		if ( ! self::contains( $lat, $lng, $coordinates[0] ) ) {
			return false;
		}

		// Holes: if inside any hole, not contained.
		$count = count( $coordinates );
		for ( $h = 1; $h < $count; $h++ ) {
			if ( is_array( $coordinates[ $h ] ) && self::contains( $lat, $lng, $coordinates[ $h ] ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Point inside circle (Haversine).
	 *
	 * @param float $lat       Point lat.
	 * @param float $lng       Point lng.
	 * @param float $center_lat Center lat.
	 * @param float $center_lng Center lng.
	 * @param float $radius_m  Radius meters.
	 * @return bool
	 */
	public static function contains_circle( $lat, $lng, $center_lat, $center_lng, $radius_m ) {
		$radius_m = (float) $radius_m;
		if ( $radius_m <= 0 ) {
			return false;
		}
		$km = GeoDelivery_Pro_Gis_Haversine::distance_km( $center_lat, $center_lng, $lat, $lng );
		return ( $km * 1000.0 ) <= $radius_m;
	}

	/**
	 * Normalize ring to list of [lng, lat].
	 *
	 * @param array $ring Ring.
	 * @return array<int, array{0:float,1:float}>
	 */
	private static function normalize_ring( array $ring ) {
		$out = array();
		foreach ( $ring as $pt ) {
			if ( ! is_array( $pt ) ) {
				continue;
			}
			if ( isset( $pt['lng'], $pt['lat'] ) ) {
				$out[] = array( (float) $pt['lng'], (float) $pt['lat'] );
			} elseif ( isset( $pt[0], $pt[1] ) ) {
				$out[] = array( (float) $pt[0], (float) $pt[1] );
			}
		}
		return $out;
	}
}
