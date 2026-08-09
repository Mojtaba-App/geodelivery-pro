<?php
/**
 * Factory for geocoder / router providers.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Providers_Factory
 */
class GeoDelivery_Pro_Providers_Factory {

	/**
	 * Resolve the active router implementation.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 * @param GeoDelivery_Pro_Cache    $cache    Cache.
	 * @param GeoDelivery_Pro_Logger   $logger   Logger.
	 * @return GeoDelivery_Pro_Providers_Router
	 */
	public static function router(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Cache $cache,
		GeoDelivery_Pro_Logger $logger
	) {
		$provider = (string) $settings->get( 'router_provider', 'osrm' );

		/**
		 * Filter which router instance is used.
		 *
		 * @param GeoDelivery_Pro_Providers_Router|null $router   Pre-built router or null.
		 * @param string                                $provider Provider slug.
		 */
		$custom = apply_filters( 'geodelivery_pro_router_instance', null, $provider );
		if ( $custom instanceof GeoDelivery_Pro_Providers_Router ) {
			return $custom;
		}

		// Default / osrm / custom endpoint still uses OSRM-compatible API.
		return new GeoDelivery_Pro_Providers_Osrm_Router( $settings, $cache, $logger );
	}
}
