<?php
/**
 * Routing provider contract.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Interface GeoDelivery_Pro_Providers_Router
 */
interface GeoDelivery_Pro_Providers_Router {

	/**
	 * Provider slug.
	 *
	 * @return string
	 */
	public function get_id();

	/**
	 * Road distance and duration between two points.
	 *
	 * @param array{lat:float,lng:float} $origin      Origin (lat,lng).
	 * @param array{lat:float,lng:float} $destination Destination (lat,lng).
	 * @return array{distance_m:float,duration_s:float,provider:string}|\WP_Error
	 */
	public function route( array $origin, array $destination );
}
