<?php
/**
 * GeoJSON validation before persistence.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Gis_Geojson_Validator
 */
class GeoDelivery_Pro_Gis_Geojson_Validator {

	/**
	 * Validate and sanitize a Polygon GeoJSON geometry or Feature.
	 *
	 * @param mixed $input Raw JSON-decoded structure.
	 * @return array|WP_Error Sanitized geometry (type Polygon) or error.
	 */
	public static function validate_polygon( $input ) {
		if ( is_string( $input ) ) {
			$decoded = json_decode( $input, true );
			if ( JSON_ERROR_NONE !== json_last_error() ) {
				return new WP_Error( 'geojson_json', 'Invalid JSON' );
			}
			$input = $decoded;
		}

		if ( ! is_array( $input ) ) {
			return new WP_Error( 'geojson_type', 'Expected array' );
		}

		// Feature → geometry.
		if ( isset( $input['type'] ) && 'Feature' === $input['type'] && isset( $input['geometry'] ) ) {
			$input = $input['geometry'];
		}

		if ( empty( $input['type'] ) || 'Polygon' !== $input['type'] ) {
			return new WP_Error( 'geojson_geom', 'Only Polygon geometry is supported' );
		}

		if ( empty( $input['coordinates'] ) || ! is_array( $input['coordinates'] ) ) {
			return new WP_Error( 'geojson_coords', 'Missing coordinates' );
		}

		$rings = array();
		foreach ( $input['coordinates'] as $ring ) {
			if ( ! is_array( $ring ) || count( $ring ) < 4 ) {
				return new WP_Error( 'geojson_ring', 'Each ring needs at least 4 positions' );
			}
			$clean = array();
			foreach ( $ring as $pos ) {
				if ( ! is_array( $pos ) || ! isset( $pos[0], $pos[1] ) ) {
					return new WP_Error( 'geojson_pos', 'Invalid position' );
				}
				$lng = (float) $pos[0];
				$lat = (float) $pos[1];
				if ( $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
					return new WP_Error( 'geojson_bounds', 'Coordinate out of bounds' );
				}
				$clean[] = array( round( $lng, 7 ), round( $lat, 7 ) );
			}
			// Close ring if needed.
			$first = $clean[0];
			$last  = $clean[ count( $clean ) - 1 ];
			if ( $first[0] !== $last[0] || $first[1] !== $last[1] ) {
				$clean[] = $first;
			}
			if ( count( $clean ) < 4 ) {
				return new WP_Error( 'geojson_ring', 'Ring too short after sanitize' );
			}
			$rings[] = $clean;
		}

		return array(
			'type'        => 'Polygon',
			'coordinates' => $rings,
		);
	}
}
