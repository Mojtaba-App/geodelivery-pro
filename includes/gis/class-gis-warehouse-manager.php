<?php
/**
 * Multi-warehouse storage and nearest-warehouse selection.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Gis_Warehouse_Manager
 */
class GeoDelivery_Pro_Gis_Warehouse_Manager {

	/**
	 * Option key.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'geodelivery_pro_warehouses';

	/**
	 * Settings (for legacy single-warehouse fallback).
	 *
	 * @var GeoDelivery_Pro_Settings|null
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings|null $settings Settings.
	 */
	public function __construct( GeoDelivery_Pro_Settings $settings = null ) {
		$this->settings = $settings;
	}

	/**
	 * All warehouses.
	 *
	 * @param bool $enabled_only Only enabled.
	 * @return array<int, array<string, mixed>>
	 */
	public function all( $enabled_only = false ) {
		$this->maybe_migrate_from_settings();

		$items = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $items ) ) {
			$items = array();
		}

		$out = array();
		foreach ( $items as $row ) {
			if ( ! is_array( $row ) || empty( $row['id'] ) ) {
				continue;
			}
			if ( $enabled_only && empty( $row['enabled'] ) ) {
				continue;
			}
			$out[] = $row;
		}

		return $out;
	}

	/**
	 * Get one warehouse by id.
	 *
	 * @param string $id ID.
	 * @return array<string, mixed>|null
	 */
	public function get( $id ) {
		$id = sanitize_key( $id );
		foreach ( $this->all( false ) as $w ) {
			if ( $w['id'] === $id ) {
				return $w;
			}
		}
		return null;
	}

	/**
	 * Persist warehouses list.
	 *
	 * @param array $warehouses List.
	 * @return true|WP_Error
	 */
	public function save_all( array $warehouses ) {
		$clean = array();
		foreach ( $warehouses as $row ) {
			$item = $this->sanitize( $row );
			if ( is_wp_error( $item ) ) {
				return $item;
			}
			$clean[] = $item;
		}

		update_option( self::OPTION_KEY, $clean, false );

		// Keep legacy settings in sync with primary (first enabled) warehouse.
		if ( $this->settings && ! empty( $clean ) ) {
			$primary = null;
			foreach ( $clean as $w ) {
				if ( ! empty( $w['enabled'] ) ) {
					$primary = $w;
					break;
				}
			}
			if ( ! $primary ) {
				$primary = $clean[0];
			}
			$all = $this->settings->all();
			$all['warehouse_name']    = $primary['name'];
			$all['warehouse_address'] = $primary['address'];
			$all['warehouse_lat']     = $primary['lat'];
			$all['warehouse_lng']     = $primary['lng'];
			if ( $primary['radius_km'] > 0 ) {
				$all['service_radius_km'] = $primary['radius_km'];
			}
			update_option( GeoDelivery_Pro_Settings::OPTION_KEY, $all, false );
			$this->settings->flush_memory();
		}

		return true;
	}

	/**
	 * Sanitize one warehouse.
	 *
	 * @param mixed $row Raw.
	 * @return array|WP_Error
	 */
	public function sanitize( $row ) {
		if ( ! is_array( $row ) ) {
			return new WP_Error( 'warehouse_invalid', 'Invalid warehouse' );
		}

		$id = isset( $row['id'] ) ? sanitize_key( $row['id'] ) : '';
		if ( '' === $id ) {
			$id = $this->generate_id();
		}

		$lat = isset( $row['lat'] ) ? (float) $row['lat'] : null;
		$lng = isset( $row['lng'] ) ? (float) $row['lng'] : null;
		if ( null === $lat || null === $lng || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 ) {
			return new WP_Error( 'warehouse_coords', __( 'Invalid warehouse coordinates.', 'geodelivery-pro' ) );
		}

		return array(
			'id'       => $id,
			'name'     => isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : __( 'Warehouse', 'geodelivery-pro' ),
			'address'  => isset( $row['address'] ) ? sanitize_textarea_field( $row['address'] ) : '',
			'lat'      => round( $lat, 7 ),
			'lng'      => round( $lng, 7 ),
			'enabled'  => empty( $row['enabled'] ) ? 0 : 1,
			'radius_km'=> isset( $row['radius_km'] ) ? max( 0, (float) $row['radius_km'] ) : 0,
			'priority' => isset( $row['priority'] ) ? (int) $row['priority'] : 0,
		);
	}

	/**
	 * Find nearest enabled warehouse that can serve the destination.
	 *
	 * @param float $lat Customer lat.
	 * @param float $lng Customer lng.
	 * @param float $global_radius_km Global fallback radius (0 = unlimited).
	 * @return array{warehouse:array,distance_km:float}|null
	 */
	public function find_nearest( $lat, $lng, $global_radius_km = 0.0 ) {
		$candidates = array();

		foreach ( $this->all( true ) as $w ) {
			$point = GeoDelivery_Pro_Gis_Coordinates::point( $w['lat'], $w['lng'] );
			if ( ! $point ) {
				continue;
			}

			$distance = GeoDelivery_Pro_Gis_Haversine::distance_km( $point['lat'], $point['lng'], $lat, $lng );
			$radius   = (float) $w['radius_km'];
			if ( $radius <= 0 ) {
				$radius = (float) $global_radius_km;
			}

			if ( $radius > 0 && $distance > $radius ) {
				continue;
			}

			$candidates[] = array(
				'warehouse'   => $w,
				'distance_km' => $distance,
			);
		}

		if ( empty( $candidates ) ) {
			return null;
		}

		usort(
			$candidates,
			static function ( $a, $b ) {
				$cmp = $a['distance_km'] <=> $b['distance_km'];
				if ( 0 !== $cmp ) {
					return $cmp;
				}
				// Higher priority wins on tie.
				return (int) $b['warehouse']['priority'] <=> (int) $a['warehouse']['priority'];
			}
		);

		return $candidates[0];
	}

	/**
	 * Map payload for admin/checkout.
	 *
	 * @param bool $enabled_only Enabled only.
	 * @return array<int, array<string, mixed>>
	 */
	public function for_map( $enabled_only = true ) {
		$out = array();
		foreach ( $this->all( $enabled_only ) as $w ) {
			$out[] = array(
				'id'       => $w['id'],
				'name'     => $w['name'],
				'address'  => $w['address'],
				'lat'      => (float) $w['lat'],
				'lng'      => (float) $w['lng'],
				'enabled'  => ! empty( $w['enabled'] ),
				'radiusKm' => (float) $w['radius_km'],
				'priority' => (int) $w['priority'],
			);
		}
		return $out;
	}

	/**
	 * Seed warehouses from legacy settings if option empty.
	 *
	 * @return void
	 */
	public function maybe_migrate_from_settings() {
		$existing = get_option( self::OPTION_KEY, null );
		if ( is_array( $existing ) ) {
			return;
		}

		$lat = 35.6892;
		$lng = 51.3890;
		$name = __( 'Main warehouse', 'geodelivery-pro' );
		$address = '';
		$radius = 15;

		if ( $this->settings ) {
			$lat     = (float) $this->settings->get( 'warehouse_lat', $lat );
			$lng     = (float) $this->settings->get( 'warehouse_lng', $lng );
			$name    = (string) $this->settings->get( 'warehouse_name', $name );
			$address = (string) $this->settings->get( 'warehouse_address', '' );
			$radius  = (float) $this->settings->get( 'service_radius_km', 15 );
			if ( '' === trim( $name ) ) {
				$name = __( 'Main warehouse', 'geodelivery-pro' );
			}
		}

		$seed = array(
			array(
				'id'        => 'w_main',
				'name'      => $name,
				'address'   => $address,
				'lat'       => $lat,
				'lng'       => $lng,
				'enabled'   => 1,
				'radius_km' => $radius,
				'priority'  => 10,
			),
		);

		add_option( self::OPTION_KEY, $seed, '', false );
	}

	/**
	 * Generate id.
	 *
	 * @return string
	 */
	public function generate_id() {
		try {
			return 'w_' . bin2hex( random_bytes( 5 ) );
		} catch ( Exception $e ) {
			return 'w_' . substr( md5( uniqid( (string) wp_rand(), true ) ), 0, 10 );
		}
	}
}
