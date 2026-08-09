<?php
/**
 * Plugin Name:       GeoDelivery Pro برای ووکامرس
 * Plugin URI:        https://github.com/geodelivery-pro/geodelivery-pro
 * Description:       ارسال هوشمند روی نقشه: مشتری موقعیت تحویل را روی OpenStreetMap انتخاب می‌کند، هزینه بر اساس فاصله یا محدوده محاسبه می‌شود، چند انبار و مسیر بهینه پیک پشتیبانی می‌شود.
 * Version:           1.5.2
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            GeoDelivery Pro
 * Author URI:        https://github.com/geodelivery-pro/geodelivery-pro
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       geodelivery-pro
 * Domain Path:       /languages
 * WC requires at least: 7.0
 * WC tested up to:   9.0
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

define( 'GEODELIVERY_PRO_VERSION', '1.5.2' );
define( 'GEODELIVERY_PRO_FILE', __FILE__ );
define( 'GEODELIVERY_PRO_PATH', plugin_dir_path( __FILE__ ) );
define( 'GEODELIVERY_PRO_URL', plugin_dir_url( __FILE__ ) );
define( 'GEODELIVERY_PRO_BASENAME', plugin_basename( __FILE__ ) );
define( 'GEODELIVERY_PRO_MIN_PHP', '7.4' );
define( 'GEODELIVERY_PRO_MIN_WP', '6.0' );
define( 'GEODELIVERY_PRO_MIN_WC', '7.0' );

/**
 * Plugin UI text direction (rtl|ltr) for admin/front templates.
 *
 * @return string
 */
function geodelivery_pro_ui_dir() {
	if ( class_exists( 'GeoDelivery_Pro_Settings' ) ) {
		$settings = new GeoDelivery_Pro_Settings();
		return $settings->get_ui_dir();
	}
	return ( function_exists( 'is_rtl' ) && is_rtl() ) ? 'rtl' : 'ltr';
}

/**
 * Display an admin notice when requirements are not met.
 *
 * @param string $message Human-readable message.
 * @return void
 */
function geodelivery_pro_admin_notice( $message ) {
	if ( ! is_admin() ) {
		return;
	}

	add_action(
		'admin_notices',
		static function () use ( $message ) {
			printf(
				'<div class="notice notice-error"><p><strong>%1$s</strong> %2$s</p></div>',
				esc_html__( 'GeoDelivery Pro:', 'geodelivery-pro' ),
				esc_html( $message )
			);
		}
	);
}

/**
 * Check runtime requirements before bootstrapping.
 *
 * @return bool
 */
function geodelivery_pro_requirements_met() {
	if ( version_compare( PHP_VERSION, GEODELIVERY_PRO_MIN_PHP, '<' ) ) {
		geodelivery_pro_admin_notice(
			sprintf(
				/* translators: 1: required PHP version, 2: current PHP version */
				__( 'Requires PHP %1$s or higher. You are running %2$s.', 'geodelivery-pro' ),
				GEODELIVERY_PRO_MIN_PHP,
				PHP_VERSION
			)
		);
		return false;
	}

	global $wp_version;
	if ( version_compare( $wp_version, GEODELIVERY_PRO_MIN_WP, '<' ) ) {
		geodelivery_pro_admin_notice(
			sprintf(
				/* translators: 1: required WP version, 2: current WP version */
				__( 'Requires WordPress %1$s or higher. You are running %2$s.', 'geodelivery-pro' ),
				GEODELIVERY_PRO_MIN_WP,
				$wp_version
			)
		);
		return false;
	}

	return true;
}

require_once GEODELIVERY_PRO_PATH . 'includes/class-autoloader.php';
GeoDelivery_Pro_Autoloader::register();

register_activation_hook( __FILE__, array( 'GeoDelivery_Pro_Activator', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'GeoDelivery_Pro_Deactivator', 'deactivate' ) );

/**
 * Bootstrap the plugin after plugins are loaded.
 *
 * @return void
 */
function geodelivery_pro_init() {
	if ( ! geodelivery_pro_requirements_met() ) {
		return;
	}

	if ( ! class_exists( 'WooCommerce' ) ) {
		geodelivery_pro_admin_notice(
			__( 'WooCommerce must be installed and active.', 'geodelivery-pro' )
		);
		return;
	}

	if ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, GEODELIVERY_PRO_MIN_WC, '<' ) ) {
		geodelivery_pro_admin_notice(
			sprintf(
				/* translators: 1: required WooCommerce version, 2: current version */
				__( 'Requires WooCommerce %1$s or higher. You are running %2$s.', 'geodelivery-pro' ),
				GEODELIVERY_PRO_MIN_WC,
				WC_VERSION
			)
		);
		return;
	}

	GeoDelivery_Pro_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'geodelivery_pro_init', 20 );

/**
 * Declare HPOS / Cart & Checkout Blocks compatibility when WooCommerce is available.
 *
 * @return void
 */
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'custom_order_tables',
				GEODELIVERY_PRO_FILE,
				true
			);
			// Classic + Blocks checkout map supported (v1.5+).
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
				'cart_checkout_blocks',
				GEODELIVERY_PRO_FILE,
				true
			);
		}
	}
);
