<?php
/**
 * Fired during plugin activation.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Activator
 */
class GeoDelivery_Pro_Activator {

	/**
	 * Activate the plugin: defaults, capabilities, version flag.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		self::create_default_options();
		self::schedule_events();

		// Register courier rewrite before flush.
		add_rewrite_rule(
			'^geodelivery-courier/([a-f0-9]{32,64})/?$',
			'index.php?geodelivery_courier_token=$matches[1]',
			'top'
		);

		update_option( 'geodelivery_pro_version', GEODELIVERY_PRO_VERSION, false );
		update_option( 'geodelivery_pro_activated_at', time(), false );

		// Flag for onboarding wizard (Milestone 8 / polish).
		if ( false === get_option( 'geodelivery_pro_onboarding_done', false ) ) {
			update_option( 'geodelivery_pro_onboarding_done', 0, false );
		}

		flush_rewrite_rules();
	}

	/**
	 * Seed default settings if missing.
	 *
	 * @return void
	 */
	private static function create_default_options() {
		$defaults = GeoDelivery_Pro_Settings::get_defaults();
		$existing = get_option( GeoDelivery_Pro_Settings::OPTION_KEY, array() );

		if ( ! is_array( $existing ) || empty( $existing ) ) {
			add_option( GeoDelivery_Pro_Settings::OPTION_KEY, $defaults, '', false );
			return;
		}

		$merged = wp_parse_args( $existing, $defaults );
		update_option( GeoDelivery_Pro_Settings::OPTION_KEY, $merged, false );
	}

	/**
	 * Schedule recurring maintenance (cache cleanup hooks reserved for later).
	 *
	 * @return void
	 */
	private static function schedule_events() {
		if ( ! wp_next_scheduled( 'geodelivery_pro_daily_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'geodelivery_pro_daily_cleanup' );
		}
	}
}
