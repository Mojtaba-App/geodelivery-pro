<?php
/**
 * Fired during plugin deactivation.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Deactivator
 */
class GeoDelivery_Pro_Deactivator {

	/**
	 * Deactivate: clear scheduled events and flush rewrite rules.
	 * Does not delete settings (handled by uninstall.php when configured).
	 *
	 * @return void
	 */
	public static function deactivate() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$timestamp = wp_next_scheduled( 'geodelivery_pro_daily_cleanup' );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, 'geodelivery_pro_daily_cleanup' );
		}

		flush_rewrite_rules();
	}
}
