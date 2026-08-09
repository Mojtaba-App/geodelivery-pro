<?php
/**
 * Admin menu registration.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Menu
 */
class GeoDelivery_Pro_Admin_Menu {

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 */
	public function __construct( GeoDelivery_Pro_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Hook menu.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
	}

	/**
	 * Register top-level admin menu and subpages.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_menu_page(
			__( 'GeoDelivery Pro', 'geodelivery-pro' ),
			__( 'GeoDelivery', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro',
			array( $this, 'render_settings' ),
			'dashicons-location-alt',
			56
		);

		add_submenu_page(
			'geodelivery-pro',
			__( 'Settings', 'geodelivery-pro' ),
			__( 'Settings', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro',
			array( $this, 'render_settings' )
		);

		add_submenu_page(
			'geodelivery-pro',
			__( 'System Status', 'geodelivery-pro' ),
			__( 'System Status', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-status',
			array( $this, 'render_status_page' )
		);
	}

	/**
	 * Render settings via action (Settings_Page listens).
	 *
	 * @return void
	 */
	public function render_settings() {
		do_action( 'geodelivery_pro_render_settings_page' );
	}

	/**
	 * System status page.
	 *
	 * @return void
	 */
	public function render_status_page() {
		if ( ! current_user_can( GeoDelivery_Pro_Security::CAP_MANAGE ) ) {
			return;
		}

		$checks = array(
			'php'     => version_compare( PHP_VERSION, GEODELIVERY_PRO_MIN_PHP, '>=' ),
			'wp'      => version_compare( get_bloginfo( 'version' ), GEODELIVERY_PRO_MIN_WP, '>=' ),
			'wc'      => class_exists( 'WooCommerce' ),
			'enabled' => $this->settings->is_enabled(),
			'ssl'     => is_ssl(),
			'curl'    => function_exists( 'curl_version' ),
			'json'    => function_exists( 'wp_json_encode' ),
			'cache'   => (bool) $this->settings->get( 'cache_enabled', 1 ),
		);

		$router_endpoint = (string) $this->settings->get( 'router_endpoint', '' );
		$shipping_mode   = (string) $this->settings->get( 'shipping_mode', 'haversine' );

		$warehouses = get_option( GeoDelivery_Pro_Gis_Warehouse_Manager::OPTION_KEY, array() );
		$zones      = get_option( GeoDelivery_Pro_Gis_Zone_Manager::OPTION_KEY, array() );
		$warehouse_count = is_array( $warehouses ) ? count( $warehouses ) : 0;
		$zone_count      = is_array( $zones ) ? count( $zones ) : 0;
		$onboarding_done = (bool) get_option( 'geodelivery_pro_onboarding_done', 0 );

		$setup = array(
			'plugin_enabled'   => (bool) $this->settings->is_enabled(),
			'map_enabled'      => (bool) $this->settings->get( 'checkout_map_enabled', 1 ),
			'location_required'=> (bool) $this->settings->get( 'location_required', 1 ),
			'has_warehouse'    => $warehouse_count > 0 || (
				is_numeric( $this->settings->get( 'warehouse_lat' ) )
				&& is_numeric( $this->settings->get( 'warehouse_lng' ) )
			),
			'shipping_method'  => GeoDelivery_Pro_Admin_Setup_Status::has_shipping_method(),
			'blocks_checkout'  => GeoDelivery_Pro_Admin_Setup_Status::is_block_checkout_default(),
			'onboarding_done'  => $onboarding_done,
		);

		include GEODELIVERY_PRO_PATH . 'templates/admin-status.php';
	}
}
