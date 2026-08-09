<?php
/**
 * Uninstall cleanup for GeoDelivery Pro.
 *
 * @package GeoDelivery_Pro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'geodelivery_pro_settings', array() );
$delete   = is_array( $settings ) && ! empty( $settings['delete_data_on_uninstall'] );

if ( ! $delete ) {
	return;
}

delete_option( 'geodelivery_pro_settings' );
delete_option( 'geodelivery_pro_zones' );
delete_option( 'geodelivery_pro_warehouses' );
delete_option( 'geodelivery_pro_courier_routes' );
delete_option( 'geodelivery_pro_version' );
delete_option( 'geodelivery_pro_activated_at' );
delete_option( 'geodelivery_pro_onboarding_done' );

// Clear scheduled hook.
$timestamp = wp_next_scheduled( 'geodelivery_pro_daily_cleanup' );
if ( $timestamp ) {
	wp_unschedule_event( $timestamp, 'geodelivery_pro_daily_cleanup' );
}

global $wpdb;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_gdp_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_gdp_' ) . '%'
	)
);

// Order meta cleanup is optional and expensive; reserved for a dedicated migration tool.
