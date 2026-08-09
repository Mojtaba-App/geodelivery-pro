<?php
/**
 * Multi-stop route optimization (OSRM Trip + nearest-neighbor fallback).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Routing_Route_Optimizer
 */
class GeoDelivery_Pro_Routing_Route_Optimizer {

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Cache.
	 *
	 * @var GeoDelivery_Pro_Cache
	 */
	private $cache;

	/**
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 * @param GeoDelivery_Pro_Cache    $cache    Cache.
	 * @param GeoDelivery_Pro_Logger   $logger   Logger.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Cache $cache,
		GeoDelivery_Pro_Logger $logger
	) {
		$this->settings = $settings;
		$this->cache    = $cache;
		$this->logger   = $logger;
	}

	/**
	 * Optimize stop order.
	 *
	 * @param array{lat:float,lng:float} $origin Warehouse / depot.
	 * @param array<int, array{
	 *   order_id:int,
	 *   lat:float,
	 *   lng:float,
	 *   label?:string
	 * }>                                $stops Stops with coords.
	 * @return array{
	 *   stops:array,
	 *   distance_m:float,
	 *   duration_s:float,
	 *   geometry:?array,
	 *   optimizer:string
	 * }|\WP_Error
	 */
	public function optimize( array $origin, array $stops ) {
		if ( empty( $stops ) ) {
			return new WP_Error( 'optimizer_empty', __( 'No stops to optimize.', 'geodelivery-pro' ) );
		}

		$origin_pt = GeoDelivery_Pro_Gis_Coordinates::point( $origin['lat'], $origin['lng'] );
		if ( ! $origin_pt ) {
			return new WP_Error( 'optimizer_origin', __( 'Invalid warehouse coordinates.', 'geodelivery-pro' ) );
		}

		$clean_stops = array();
		foreach ( $stops as $stop ) {
			$pt = GeoDelivery_Pro_Gis_Coordinates::point( $stop['lat'], $stop['lng'] );
			if ( ! $pt ) {
				continue;
			}
			$clean_stops[] = array_merge( $stop, $pt );
		}

		if ( empty( $clean_stops ) ) {
			return new WP_Error( 'optimizer_stops', __( 'No valid stop coordinates.', 'geodelivery-pro' ) );
		}

		if ( 1 === count( $clean_stops ) ) {
			$dist = GeoDelivery_Pro_Gis_Haversine::between( $origin_pt, $clean_stops[0] ) * 1000;
			$ordered = $clean_stops;
			$ordered[0]['sequence'] = 1;
			return array(
				'stops'      => $ordered,
				'distance_m' => $dist,
				'duration_s' => 0.0,
				'geometry'   => null,
				'optimizer'  => 'single',
			);
		}

		$router = GeoDelivery_Pro_Providers_Factory::router( $this->settings, $this->cache, $this->logger );
		if ( $router instanceof GeoDelivery_Pro_Providers_Osrm_Router ) {
			$trip = $router->trip( $origin_pt, $clean_stops );
			if ( ! is_wp_error( $trip ) && ! empty( $trip['order'] ) && count( $trip['order'] ) === count( $clean_stops ) ) {
				$ordered = array();
				$seq     = 1;
				foreach ( $trip['order'] as $idx ) {
					if ( ! isset( $clean_stops[ $idx ] ) ) {
						continue;
					}
					$row              = $clean_stops[ $idx ];
					$row['sequence']  = $seq++;
					$ordered[]        = $row;
				}
				if ( count( $ordered ) === count( $clean_stops ) ) {
					$this->logger->debug( 'Trip optimized via OSRM.' );
					return array(
						'stops'      => $ordered,
						'distance_m' => (float) $trip['distance_m'],
						'duration_s' => (float) $trip['duration_s'],
						'geometry'   => isset( $trip['geometry'] ) ? $trip['geometry'] : null,
						'optimizer'  => 'osrm_trip',
					);
				}
			} elseif ( is_wp_error( $trip ) ) {
				$this->logger->warning( 'OSRM trip failed; nearest neighbor fallback.', array( 'code' => $trip->get_error_code() ) );
			}
		}

		return $this->nearest_neighbor( $origin_pt, $clean_stops );
	}

	/**
	 * Nearest-neighbor fallback.
	 *
	 * @param array{lat:float,lng:float} $origin Origin.
	 * @param array                      $stops  Stops.
	 * @return array{stops:array,distance_m:float,duration_s:float,geometry:?array,optimizer:string}
	 */
	private function nearest_neighbor( array $origin, array $stops ) {
		$remaining = $stops;
		$ordered   = array();
		$current   = $origin;
		$total_km  = 0.0;
		$seq       = 1;

		while ( ! empty( $remaining ) ) {
			$best_i = null;
			$best_d = null;
			foreach ( $remaining as $i => $stop ) {
				$d = GeoDelivery_Pro_Gis_Haversine::between( $current, $stop );
				if ( null === $best_d || $d < $best_d ) {
					$best_d = $d;
					$best_i = $i;
				}
			}
			$next              = $remaining[ $best_i ];
			$next['sequence']  = $seq++;
			$total_km         += $best_d;
			$ordered[]         = $next;
			$current           = array(
				'lat' => $next['lat'],
				'lng' => $next['lng'],
			);
			unset( $remaining[ $best_i ] );
		}

		return array(
			'stops'      => array_values( $ordered ),
			'distance_m' => $total_km * 1000.0,
			'duration_s' => 0.0,
			'geometry'   => null,
			'optimizer'  => 'nearest_neighbor',
		);
	}
}
