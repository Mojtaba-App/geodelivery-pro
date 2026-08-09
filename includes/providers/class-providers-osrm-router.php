<?php
/**
 * OSRM routing provider (open-source road distance).
 *
 * Uses Leaflet-style lat,lng internally; converts to lng,lat for OSRM.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Providers_Osrm_Router
 */
class GeoDelivery_Pro_Providers_Osrm_Router implements GeoDelivery_Pro_Providers_Router {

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
	 * {@inheritdoc}
	 */
	public function get_id() {
		return 'osrm';
	}

	/**
	 * {@inheritdoc}
	 */
	public function route( array $origin, array $destination ) {
		$from = GeoDelivery_Pro_Gis_Coordinates::point( $origin['lat'], $origin['lng'] );
		$to   = GeoDelivery_Pro_Gis_Coordinates::point( $destination['lat'], $destination['lng'] );

		if ( ! $from || ! $to ) {
			return new WP_Error( 'osrm_coords', 'Invalid coordinates' );
		}

		$payload = array(
			round( $from['lat'], 5 ),
			round( $from['lng'], 5 ),
			round( $to['lat'], 5 ),
			round( $to['lng'], 5 ),
		);

		$cache_key = $this->cache->key( 'osrm_route', $payload );
		$cached    = $this->cache->get( $cache_key );
		if ( is_array( $cached ) && isset( $cached['distance_m'] ) ) {
			$this->logger->debug( 'OSRM cache hit.' );
			return $cached;
		}

		$endpoint = untrailingslashit( (string) $this->settings->get( 'router_endpoint', 'https://router.project-osrm.org' ) );
		$security = new GeoDelivery_Pro_Security();
		if ( ! $security->is_safe_outbound_url( $endpoint ) ) {
			return new WP_Error( 'osrm_unsafe_url', 'Unsafe router endpoint' );
		}
		// OSRM path uses lng,lat pairs separated by semicolon — do not urlencode commas.
		$coords = GeoDelivery_Pro_Gis_Coordinates::to_osrm( $from ) . ';' . GeoDelivery_Pro_Gis_Coordinates::to_osrm( $to );
		$url    = add_query_arg(
			array(
				'overview'     => 'false',
				'alternatives' => 'false',
				'steps'        => 'false',
			),
			$endpoint . '/route/v1/driving/' . $coords
		);

		$this->logger->debug(
			'OSRM request.',
			array( 'host' => wp_parse_url( $endpoint, PHP_URL_HOST ) )
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			$this->logger->warning( 'OSRM HTTP error.', array( 'code' => $response->get_error_code() ) );
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			$this->logger->warning( 'OSRM bad status.', array( 'status' => $code ) );
			return new WP_Error( 'osrm_http', 'Unexpected status ' . $code );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['routes'][0] ) ) {
			$code_osrm = isset( $body['code'] ) ? (string) $body['code'] : 'unknown';
			$this->logger->warning( 'OSRM empty routes.', array( 'osrm_code' => $code_osrm ) );
			return new WP_Error( 'osrm_empty', 'No route returned' );
		}

		if ( isset( $body['code'] ) && 'Ok' !== $body['code'] ) {
			return new WP_Error( 'osrm_code', (string) $body['code'] );
		}

		$route  = $body['routes'][0];
		$result = array(
			'distance_m' => isset( $route['distance'] ) ? (float) $route['distance'] : 0.0,
			'duration_s' => isset( $route['duration'] ) ? (float) $route['duration'] : 0.0,
			'provider'   => $this->get_id(),
		);

		if ( $result['distance_m'] <= 0 ) {
			return new WP_Error( 'osrm_zero', 'Zero distance' );
		}

		$ttl = (int) $this->settings->get( 'cache_ttl_routing', HOUR_IN_SECONDS );
		$this->cache->set( $cache_key, $result, $ttl );

		return $result;
	}

	/**
	 * OSRM Trip API — optimal order of stops (warehouse first).
	 *
	 * @param array{lat:float,lng:float}             $origin Origin (warehouse).
	 * @param array<int, array{lat:float,lng:float}> $stops  Delivery stops.
	 * @return array{
	 *   order:int[],
	 *   distance_m:float,
	 *   duration_s:float,
	 *   geometry:?array,
	 *   provider:string
	 * }|\WP_Error
	 */
	public function trip( array $origin, array $stops ) {
		$from = GeoDelivery_Pro_Gis_Coordinates::point( $origin['lat'], $origin['lng'] );
		if ( ! $from || empty( $stops ) ) {
			return new WP_Error( 'osrm_trip_input', 'Invalid trip input' );
		}

		$points   = array( $from );
		$payload  = array( round( $from['lat'], 5 ), round( $from['lng'], 5 ) );
		foreach ( $stops as $stop ) {
			$p = GeoDelivery_Pro_Gis_Coordinates::point( $stop['lat'], $stop['lng'] );
			if ( ! $p ) {
				return new WP_Error( 'osrm_trip_stop', 'Invalid stop' );
			}
			$points[]  = $p;
			$payload[] = round( $p['lat'], 5 );
			$payload[] = round( $p['lng'], 5 );
		}

		$cache_key = $this->cache->key( 'osrm_trip', $payload );
		$cached    = $this->cache->get( $cache_key );
		if ( is_array( $cached ) && isset( $cached['order'] ) ) {
			$this->logger->debug( 'OSRM trip cache hit.' );
			return $cached;
		}

		$coords_parts = array();
		foreach ( $points as $p ) {
			$coords_parts[] = GeoDelivery_Pro_Gis_Coordinates::to_osrm( $p );
		}
		$coords   = implode( ';', $coords_parts );
		$endpoint = untrailingslashit( (string) $this->settings->get( 'router_endpoint', 'https://router.project-osrm.org' ) );
		$security = new GeoDelivery_Pro_Security();
		if ( ! $security->is_safe_outbound_url( $endpoint ) ) {
			return new WP_Error( 'osrm_unsafe_url', 'Unsafe router endpoint' );
		}
		$url      = add_query_arg(
			array(
				'source'      => 'first',
				'destination' => 'any',
				'roundtrip'   => 'false',
				'overview'    => 'simplified',
				'geometries'  => 'geojson',
			),
			$endpoint . '/trip/v1/driving/' . $coords
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return new WP_Error( 'osrm_trip_http', 'Bad status' );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['trips'][0] ) || empty( $body['waypoints'] ) ) {
			return new WP_Error( 'osrm_trip_empty', 'No trip' );
		}
		if ( isset( $body['code'] ) && 'Ok' !== $body['code'] ) {
			return new WP_Error( 'osrm_trip_code', (string) $body['code'] );
		}

		// waypoints are in input order; waypoint_index = position in optimized trip.
		$by_trip_pos = array();
		foreach ( $body['waypoints'] as $input_idx => $wp ) {
			if ( ! isset( $wp['waypoint_index'] ) ) {
				continue;
			}
			$by_trip_pos[ (int) $wp['waypoint_index'] ] = (int) $input_idx;
		}
		ksort( $by_trip_pos );

		$visit_order = array();
		foreach ( $by_trip_pos as $input_idx ) {
			if ( 0 === $input_idx ) {
				continue; // origin
			}
			$visit_order[] = $input_idx - 1; // stops[] index
		}

		$trip = $body['trips'][0];
		$result = array(
			'order'      => $visit_order,
			'distance_m' => isset( $trip['distance'] ) ? (float) $trip['distance'] : 0.0,
			'duration_s' => isset( $trip['duration'] ) ? (float) $trip['duration'] : 0.0,
			'geometry'   => isset( $trip['geometry'] ) ? $trip['geometry'] : null,
			'provider'   => $this->get_id(),
		);

		$ttl = (int) $this->settings->get( 'cache_ttl_routing', HOUR_IN_SECONDS );
		$this->cache->set( $cache_key, $result, $ttl );

		return $result;
	}
}
