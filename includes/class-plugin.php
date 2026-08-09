<?php
/**
 * Core plugin bootstrap (singleton).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Plugin
 */
class GeoDelivery_Pro_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var GeoDelivery_Pro_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Settings service.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Assets manager.
	 *
	 * @var GeoDelivery_Pro_Assets
	 */
	private $assets;

	/**
	 * Security helpers.
	 *
	 * @var GeoDelivery_Pro_Security
	 */
	private $security;

	/**
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Cache layer.
	 *
	 * @var GeoDelivery_Pro_Cache
	 */
	private $cache;

	/**
	 * Get singleton instance.
	 *
	 * @return GeoDelivery_Pro_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor.
	 */
	private function __construct() {}

	/**
	 * Prevent cloning.
	 *
	 * @return void
	 */
	private function __clone() {}

	/**
	 * Prevent unserialize.
	 *
	 * @return void
	 * @throws \Exception Always.
	 */
	public function __wakeup() {
		throw new \Exception( 'Cannot unserialize singleton.' );
	}

	/**
	 * Wire services and hooks.
	 *
	 * @return void
	 */
	public function init() {
		$this->load_textdomain();

		$this->settings = new GeoDelivery_Pro_Settings();
		$this->security = new GeoDelivery_Pro_Security();
		$this->logger   = new GeoDelivery_Pro_Logger( $this->settings );
		$this->cache    = new GeoDelivery_Pro_Cache( $this->settings );
		$this->assets   = new GeoDelivery_Pro_Assets( $this->settings );

		$this->settings->init();
		$this->security->init();
		$this->assets->init();
		$this->maybe_upgrade();

		$this->register_hooks();
		$this->init_frontend();
		$this->init_shipping();
		$this->init_courier();
		$this->init_blocks();

		if ( is_admin() ) {
			$admin_menu = new GeoDelivery_Pro_Admin_Menu( $this->settings );
			$admin_menu->init();

			$settings_page = new GeoDelivery_Pro_Admin_Settings_Page( $this->settings, $this->security );
			$settings_page->init();

			$zones_page = new GeoDelivery_Pro_Admin_Zones_Page(
				$this->settings,
				$this->security,
				$this->assets,
				new GeoDelivery_Pro_Gis_Zone_Manager()
			);
			$zones_page->init();

			$warehouses_page = new GeoDelivery_Pro_Admin_Warehouses_Page(
				$this->settings,
				$this->security,
				$this->assets,
				new GeoDelivery_Pro_Gis_Warehouse_Manager( $this->settings )
			);
			$warehouses_page->init();

			$courier = new GeoDelivery_Pro_Routing_Courier_Route( $this->settings, $this->security, $this->logger );
			$courier_page = new GeoDelivery_Pro_Admin_Courier_Page(
				$this->settings,
				$this->security,
				$this->assets,
				$this->cache,
				$this->logger,
				$courier
			);
			$courier_page->init();

			$onboarding = new GeoDelivery_Pro_Admin_Onboarding( $this->settings, $this->security );
			$onboarding->init();

			$tools = new GeoDelivery_Pro_Admin_Tools( $this->settings, $this->security, $this->cache );
			$tools->init();

			$blocks_notice = new GeoDelivery_Pro_Admin_Blocks_Notice( $this->settings, $this->security );
			$blocks_notice->init();

			$help = new GeoDelivery_Pro_Admin_Help_Page( $this->security );
			$help->init();
		}

		/**
		 * Fires after GeoDelivery Pro core has initialized.
		 *
		 * @param GeoDelivery_Pro_Plugin $plugin Plugin instance.
		 */
		do_action( 'geodelivery_pro_init', $this );
	}

	/**
	 * Bootstrap storefront / shared order UI (Milestone 2).
	 *
	 * @return void
	 */
	private function init_frontend() {
		$location = new GeoDelivery_Pro_Frontend_Location( $this->security );

		$checkout_map = new GeoDelivery_Pro_Frontend_Checkout_Map(
			$this->settings,
			$this->security,
			$this->assets,
			$location,
			$this->logger,
			$this->cache
		);
		$checkout_map->init();

		$order_display = new GeoDelivery_Pro_Frontend_Order_Display(
			$this->settings,
			$this->assets,
			$location
		);
		$order_display->init();
	}

	/**
	 * Register WooCommerce shipping method (Milestone 3).
	 *
	 * @return void
	 */
	private function init_shipping() {
		$shipping = new GeoDelivery_Pro_Shipping_Bootstrap( $this->settings );
		$shipping->init();
	}

	/**
	 * Public courier route endpoints (Milestone 7).
	 *
	 * @return void
	 */
	private function init_courier() {
		$courier = new GeoDelivery_Pro_Routing_Courier_Route( $this->settings, $this->security, $this->logger );
		$courier->init();
	}

	/**
	 * WooCommerce Blocks checkout map + Store API (v1.5).
	 *
	 * @return void
	 */
	private function init_blocks() {
		$location = new GeoDelivery_Pro_Frontend_Location( $this->security );
		$blocks   = new GeoDelivery_Pro_Blocks_Bootstrap(
			$this->settings,
			$this->security,
			$this->assets,
			$location,
			$this->logger,
			$this->cache
		);
		$blocks->init();
	}

	/**
	 * Register global hooks.
	 *
	 * @return void
	 */
	private function register_hooks() {
		add_action( 'geodelivery_pro_daily_cleanup', array( $this->cache, 'cleanup_expired' ) );

		add_filter(
			'plugin_action_links_' . GEODELIVERY_PRO_BASENAME,
			array( $this, 'plugin_action_links' )
		);
		add_filter(
			'plugin_row_meta',
			array( $this, 'plugin_row_meta' ),
			10,
			2
		);
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	private function load_textdomain() {
		load_plugin_textdomain(
			'geodelivery-pro',
			false,
			dirname( GEODELIVERY_PRO_BASENAME ) . '/languages'
		);
	}

	/**
	 * Settings → link on Plugins screen.
	 *
	 * @param array<string, string> $links Existing links.
	 * @return array<string, string>
	 */
	public function plugin_action_links( $links ) {
		$extra = array(
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=geodelivery-pro' ) ),
				esc_html__( 'Settings', 'geodelivery-pro' )
			),
			'setup'    => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=geodelivery-pro-onboarding' ) ),
				esc_html__( 'Setup', 'geodelivery-pro' )
			),
			'help'     => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=geodelivery-pro-help' ) ),
				esc_html__( 'Help', 'geodelivery-pro' )
			),
		);
		return array_merge( $extra, $links );
	}

	/**
	 * Docs / status meta under the plugin on Plugins screen.
	 *
	 * @param array<int, string> $links Links.
	 * @param string             $file  Plugin file.
	 * @return array<int, string>
	 */
	public function plugin_row_meta( $links, $file ) {
		if ( GEODELIVERY_PRO_BASENAME !== $file ) {
			return $links;
		}
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=geodelivery-pro-help' ) ),
			esc_html__( 'Documentation', 'geodelivery-pro' )
		);
		$links[] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=geodelivery-pro-status' ) ),
			esc_html__( 'System Status', 'geodelivery-pro' )
		);
		return $links;
	}

	/**
	 * One-time upgrades between versions (e.g. switch Leaflet to bundled assets).
	 *
	 * @return void
	 */
	private function maybe_upgrade() {
		$stored = (string) get_option( 'geodelivery_pro_version', '0' );
		if ( version_compare( $stored, GEODELIVERY_PRO_VERSION, 'ge' ) ) {
			return;
		}

		$all = $this->settings->all();
		// Prefer bundled Leaflet — CDN was a common cause of blank maps.
		if ( empty( $all['leaflet_cdn'] ) || 'cdnjs' === $all['leaflet_cdn'] ) {
			$all['leaflet_cdn'] = 'local';
			update_option( GeoDelivery_Pro_Settings::OPTION_KEY, $all, false );
			$this->settings->flush_memory();
		}

		update_option( 'geodelivery_pro_version', GEODELIVERY_PRO_VERSION, false );
	}

	/**
	 * @return GeoDelivery_Pro_Settings
	 */
	public function settings() {
		return $this->settings;
	}

	/**
	 * @return GeoDelivery_Pro_Security
	 */
	public function security() {
		return $this->security;
	}

	/**
	 * @return GeoDelivery_Pro_Logger
	 */
	public function logger() {
		return $this->logger;
	}

	/**
	 * @return GeoDelivery_Pro_Cache
	 */
	public function cache() {
		return $this->cache;
	}

	/**
	 * @return GeoDelivery_Pro_Assets
	 */
	public function assets() {
		return $this->assets;
	}
}
