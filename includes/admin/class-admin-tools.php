<?php
/**
 * Import / export settings & cache tools.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Tools
 */
class GeoDelivery_Pro_Admin_Tools {

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Security.
	 *
	 * @var GeoDelivery_Pro_Security
	 */
	private $security;

	/**
	 * Cache.
	 *
	 * @var GeoDelivery_Pro_Cache
	 */
	private $cache;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 * @param GeoDelivery_Pro_Security $security Security.
	 * @param GeoDelivery_Pro_Cache    $cache    Cache.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Cache $cache
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->cache    = $cache;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 45 );
		add_action( 'admin_post_geodelivery_pro_export', array( $this, 'handle_export' ) );
		add_action( 'admin_post_geodelivery_pro_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_geodelivery_pro_flush_cache', array( $this, 'handle_flush_cache' ) );
		add_action( 'admin_post_geodelivery_pro_flush_rewrites', array( $this, 'handle_flush_rewrites' ) );
	}

	/**
	 * Tools submenu.
	 *
	 * @return void
	 */
	public function register_page() {
		add_submenu_page(
			'geodelivery-pro',
			__( 'Tools', 'geodelivery-pro' ),
			__( 'Tools', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-tools',
			array( $this, 'render' )
		);
	}

	/**
	 * Render tools UI.
	 *
	 * @return void
	 */
	public function render() {
		$this->security->current_user_can_manage( true );
		$notice = isset( $_GET['gdp_notice'] ) ? sanitize_key( wp_unslash( $_GET['gdp_notice'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		include GEODELIVERY_PRO_PATH . 'templates/admin-tools.php';
	}

	/**
	 * Export JSON download.
	 *
	 * @return void
	 */
	public function handle_export() {
		$this->security->current_user_can_manage( true );
		check_admin_referer( 'geodelivery_pro_export' );

		$payload = array(
			'plugin'      => 'geodelivery-pro',
			'version'     => GEODELIVERY_PRO_VERSION,
			'exported_at' => gmdate( 'c' ),
			'settings'    => $this->settings->all(),
			'zones'       => get_option( GeoDelivery_Pro_Gis_Zone_Manager::OPTION_KEY, array() ),
			'warehouses'  => get_option( GeoDelivery_Pro_Gis_Warehouse_Manager::OPTION_KEY, array() ),
		);

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=geodelivery-pro-export-' . gmdate( 'Ymd-His' ) . '.json' );
		echo wp_json_encode( $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	/**
	 * Import JSON upload.
	 *
	 * @return void
	 */
	public function handle_import() {
		$this->security->current_user_can_manage( true );
		check_admin_referer( 'geodelivery_pro_import' );

		if ( empty( $_FILES['gdp_import_file']['tmp_name'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro-tools&gdp_notice=import_missing' ) );
			exit;
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$raw  = file_get_contents( $_FILES['gdp_import_file']['tmp_name'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || empty( $data['settings'] ) || ! is_array( $data['settings'] ) ) {
			wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro-tools&gdp_notice=import_invalid' ) );
			exit;
		}

		$sanitized = $this->settings->sanitize( $data['settings'] );
		update_option( GeoDelivery_Pro_Settings::OPTION_KEY, $sanitized, false );
		$this->settings->flush_memory();

		if ( ! empty( $data['zones'] ) && is_array( $data['zones'] ) ) {
			$zones = new GeoDelivery_Pro_Gis_Zone_Manager();
			$zones->save_all( $data['zones'] );
		}
		if ( ! empty( $data['warehouses'] ) && is_array( $data['warehouses'] ) ) {
			$wh = new GeoDelivery_Pro_Gis_Warehouse_Manager( $this->settings );
			$wh->save_all( $data['warehouses'] );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro-tools&gdp_notice=import_ok' ) );
		exit;
	}

	/**
	 * Flush plugin transients.
	 *
	 * @return void
	 */
	public function handle_flush_cache() {
		$this->security->current_user_can_manage( true );
		check_admin_referer( 'geodelivery_pro_flush_cache' );
		$this->cache->flush_all();
		wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro-tools&gdp_notice=cache_flushed' ) );
		exit;
	}

	/**
	 * Flush rewrite rules (courier links).
	 *
	 * @return void
	 */
	public function handle_flush_rewrites() {
		$this->security->current_user_can_manage( true );
		check_admin_referer( 'geodelivery_pro_flush_rewrites' );

		$courier = new GeoDelivery_Pro_Routing_Courier_Route( $this->settings, $this->security, GeoDelivery_Pro_Plugin::instance()->logger() );
		$courier->register_rewrite();
		flush_rewrite_rules();

		wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro-tools&gdp_notice=rewrites_flushed' ) );
		exit;
	}
}
