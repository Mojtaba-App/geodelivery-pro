<?php
/**
 * Delivery zones / geofences storage and matching.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Gis_Zone_Manager
 */
class GeoDelivery_Pro_Gis_Zone_Manager {

	/**
	 * Option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'geodelivery_pro_zones';

	/**
	 * Zone types → UI color.
	 *
	 * @var array<string, string>
	 */
	const TYPE_COLORS = array(
		'free'      => '#1b7f4a', // green
		'surcharge' => '#ca8a04', // yellow/amber
		'forbidden' => '#b42318', // red
		'normal'    => '#2563eb', // blue
	);

	/**
	 * Allowed types.
	 *
	 * @var string[]
	 */
	const TYPES = array( 'free', 'surcharge', 'forbidden', 'normal' );

	/**
	 * Get all zones.
	 *
	 * @param bool $enabled_only Only enabled.
	 * @return array<int, array<string, mixed>>
	 */
	public function all( $enabled_only = false ) {
		$zones = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $zones ) ) {
			$zones = array();
		}

		$out = array();
		foreach ( $zones as $zone ) {
			if ( ! is_array( $zone ) || empty( $zone['id'] ) ) {
				continue;
			}
			if ( $enabled_only && empty( $zone['enabled'] ) ) {
				continue;
			}
			$out[] = $zone;
		}

		return $out;
	}

	/**
	 * Replace all zones (validated).
	 *
	 * @param array $zones Zones list.
	 * @return true|WP_Error
	 */
	public function save_all( array $zones ) {
		$clean = array();
		foreach ( $zones as $zone ) {
			$item = $this->sanitize_zone( $zone );
			if ( is_wp_error( $item ) ) {
				return $item;
			}
			$clean[] = $item;
		}

		// Sort by priority desc for consistent storage.
		usort(
			$clean,
			static function ( $a, $b ) {
				return (int) $b['priority'] <=> (int) $a['priority'];
			}
		);

		update_option( self::OPTION_KEY, $clean, false );
		return true;
	}

	/**
	 * Sanitize one zone.
	 *
	 * @param mixed $zone Raw zone.
	 * @return array|WP_Error
	 */
	public function sanitize_zone( $zone ) {
		if ( ! is_array( $zone ) ) {
			return new WP_Error( 'zone_invalid', 'Invalid zone' );
		}

		$id = isset( $zone['id'] ) ? sanitize_key( $zone['id'] ) : '';
		if ( '' === $id ) {
			$id = $this->generate_id();
		}

		$type = isset( $zone['type'] ) ? sanitize_key( $zone['type'] ) : 'normal';
		if ( ! in_array( $type, self::TYPES, true ) ) {
			$type = 'normal';
		}

		$shape = isset( $zone['shape'] ) ? sanitize_key( $zone['shape'] ) : 'polygon';
		if ( ! in_array( $shape, array( 'polygon', 'circle' ), true ) ) {
			$shape = 'polygon';
		}

		$item = array(
			'id'        => $id,
			'name'      => isset( $zone['name'] ) ? sanitize_text_field( $zone['name'] ) : __( 'Untitled zone', 'geodelivery-pro' ),
			'type'      => $type,
			'shape'     => $shape,
			'priority'  => isset( $zone['priority'] ) ? (int) $zone['priority'] : 10,
			'enabled'   => empty( $zone['enabled'] ) ? 0 : 1,
			'surcharge' => isset( $zone['surcharge'] ) ? max( 0, (float) $zone['surcharge'] ) : 0,
			'message'   => isset( $zone['message'] ) ? sanitize_text_field( $zone['message'] ) : '',
			'color'     => self::TYPE_COLORS[ $type ],
			'geojson'   => null,
			'center'    => null,
			'radius_m'  => 0,
		);

		if ( 'circle' === $shape ) {
			$lat = isset( $zone['center']['lat'] ) ? (float) $zone['center']['lat'] : ( isset( $zone['center_lat'] ) ? (float) $zone['center_lat'] : null );
			$lng = isset( $zone['center']['lng'] ) ? (float) $zone['center']['lng'] : ( isset( $zone['center_lng'] ) ? (float) $zone['center_lng'] : null );
			$r   = isset( $zone['radius_m'] ) ? (float) $zone['radius_m'] : 0;

			if ( null === $lat || null === $lng || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || $r <= 0 ) {
				return new WP_Error( 'zone_circle', 'Invalid circle zone' );
			}
			$item['center']   = array(
				'lat' => round( $lat, 7 ),
				'lng' => round( $lng, 7 ),
			);
			$item['radius_m'] = $r;
			return $item;
		}

		$geo = isset( $zone['geojson'] ) ? $zone['geojson'] : null;
		$validated = GeoDelivery_Pro_Gis_Geojson_Validator::validate_polygon( $geo );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}
		$item['geojson'] = $validated;
		return $item;
	}

	/**
	 * Find best matching enabled zone for a point (highest priority).
	 *
	 * @param float $lat Latitude.
	 * @param float $lng Longitude.
	 * @return array<string, mixed>|null
	 */
	public function find_match( $lat, $lng ) {
		$matches = $this->find_all_matches( $lat, $lng );
		if ( empty( $matches ) ) {
			return null;
		}
		return $matches[0];
	}

	/**
	 * All matching zones sorted by priority desc.
	 *
	 * @param float $lat Lat.
	 * @param float $lng Lng.
	 * @return array<int, array<string, mixed>>
	 */
	public function find_all_matches( $lat, $lng ) {
		$matches = array();
		foreach ( $this->all( true ) as $zone ) {
			if ( $this->point_in_zone( $lat, $lng, $zone ) ) {
				$matches[] = $zone;
			}
		}

		usort(
			$matches,
			static function ( $a, $b ) {
				return (int) $b['priority'] <=> (int) $a['priority'];
			}
		);

		return $matches;
	}

	/**
	 * Test point against one zone.
	 *
	 * @param float $lat  Lat.
	 * @param float $lng  Lng.
	 * @param array $zone Zone.
	 * @return bool
	 */
	public function point_in_zone( $lat, $lng, array $zone ) {
		if ( ! empty( $zone['shape'] ) && 'circle' === $zone['shape'] ) {
			if ( empty( $zone['center']['lat'] ) || empty( $zone['center']['lng'] ) ) {
				return false;
			}
			return GeoDelivery_Pro_Gis_Point_In_Polygon::contains_circle(
				$lat,
				$lng,
				(float) $zone['center']['lat'],
				(float) $zone['center']['lng'],
				(float) $zone['radius_m']
			);
		}

		if ( empty( $zone['geojson']['coordinates'] ) ) {
			return false;
		}

		return GeoDelivery_Pro_Gis_Point_In_Polygon::contains_geojson_polygon(
			$lat,
			$lng,
			$zone['geojson']['coordinates']
		);
	}

	/**
	 * Public payload for maps (admin/checkout).
	 *
	 * @param bool $enabled_only Enabled only.
	 * @return array<int, array<string, mixed>>
	 */
	public function for_map( $enabled_only = true ) {
		$out = array();
		foreach ( $this->all( $enabled_only ) as $z ) {
			$out[] = array(
				'id'        => $z['id'],
				'name'      => $z['name'],
				'type'      => $z['type'],
				'shape'     => $z['shape'],
				'priority'  => $z['priority'],
				'enabled'   => ! empty( $z['enabled'] ),
				'surcharge' => isset( $z['surcharge'] ) ? (float) $z['surcharge'] : 0,
				'message'   => isset( $z['message'] ) ? $z['message'] : '',
				'color'     => isset( $z['color'] ) ? $z['color'] : self::TYPE_COLORS[ $z['type'] ],
				'geojson'   => isset( $z['geojson'] ) ? $z['geojson'] : null,
				'center'    => isset( $z['center'] ) ? $z['center'] : null,
				'radius_m'  => isset( $z['radius_m'] ) ? (float) $z['radius_m'] : 0,
			);
		}
		return $out;
	}

	/**
	 * Generate zone id.
	 *
	 * @return string
	 */
	public function generate_id() {
		try {
			return 'z_' . bin2hex( random_bytes( 6 ) );
		} catch ( Exception $e ) {
			return 'z_' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 12 );
		}
	}

	/**
	 * Default empty zone template.
	 *
	 * @return array<string, mixed>
	 */
	public static function empty_zone() {
		return array(
			'id'        => '',
			'name'      => '',
			'type'      => 'normal',
			'shape'     => 'polygon',
			'priority'  => 10,
			'enabled'   => 1,
			'surcharge' => 0,
			'message'   => '',
			'color'     => self::TYPE_COLORS['normal'],
			'geojson'   => null,
			'center'    => null,
			'radius_m'  => 0,
		);
	}
}
