<?php
/**
 * Admin multi-warehouse manager.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Warehouses_Page
 */
class GeoDelivery_Pro_Admin_Warehouses_Page {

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
	 * Assets.
	 *
	 * @var GeoDelivery_Pro_Assets
	 */
	private $assets;

	/**
	 * Warehouses.
	 *
	 * @var GeoDelivery_Pro_Gis_Warehouse_Manager
	 */
	private $warehouses;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings              $settings    Settings.
	 * @param GeoDelivery_Pro_Security              $security    Security.
	 * @param GeoDelivery_Pro_Assets                $assets      Assets.
	 * @param GeoDelivery_Pro_Gis_Warehouse_Manager $warehouses  Manager.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Gis_Warehouse_Manager $warehouses
	) {
		$this->settings   = $settings;
		$this->security   = $security;
		$this->assets     = $assets;
		$this->warehouses = $warehouses;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ), 25 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_geodelivery_pro_save_warehouses', array( $this, 'ajax_save' ) );
	}

	/**
	 * Submenu.
	 *
	 * @return void
	 */
	public function register_submenu() {
		add_submenu_page(
			'geodelivery-pro',
			__( 'Warehouses', 'geodelivery-pro' ),
			__( 'Warehouses', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-warehouses',
			array( $this, 'render' )
		);
	}

	/**
	 * Assets on warehouses screen.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( empty( $_GET['page'] ) || 'geodelivery-pro-warehouses' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$this->assets->enqueue_leaflet();
		$leaflet = $this->assets->leaflet_handle();
		wp_enqueue_style(
			'geodelivery-pro-admin',
			GEODELIVERY_PRO_URL . 'assets/css/admin.css',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION
		);
		wp_enqueue_script(
			'geodelivery-pro-warehouses',
			GEODELIVERY_PRO_URL . 'assets/js/warehouses-admin.js',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		wp_localize_script(
			'geodelivery-pro-warehouses',
			'geoDeliveryProWarehouses',
			array(
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( GeoDelivery_Pro_Security::NONCE_ADMIN ),
				'map'          => $this->assets->get_map_config(),
				'warehouses'   => $this->warehouses->for_map( false ),
				'globalRadius' => (float) $this->settings->get( 'service_radius_km', 15 ),
				'i18n'         => array(
					'saved'      => __( 'Warehouses saved.', 'geodelivery-pro' ),
					'error'      => __( 'Could not save warehouses.', 'geodelivery-pro' ),
					'confirmDel' => __( 'Delete this warehouse?', 'geodelivery-pro' ),
					'needCoords' => __( 'Click the map to set warehouse coordinates.', 'geodelivery-pro' ),
					'newName'    => __( 'New warehouse', 'geodelivery-pro' ),
					'mapFail'    => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید.', 'geodelivery-pro' ),
				),
			)
		);
	}

	/**
	 * Render page.
	 *
	 * @return void
	 */
	public function render() {
		$this->security->current_user_can_manage( true );
		$warehouses = $this->warehouses->all( false );
		include GEODELIVERY_PRO_PATH . 'templates/admin-warehouses.php';
	}

	/**
	 * AJAX save.
	 *
	 * @return void
	 */
	public function ajax_save() {
		if ( ! $this->security->current_user_can_manage( false ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'geodelivery-pro' ) ), 403 );
		}
		if ( ! $this->security->verify_admin_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'Invalid nonce', 'geodelivery-pro' ) ), 403 );
		}

		$raw = isset( $_POST['warehouses'] ) ? wp_unslash( $_POST['warehouses'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$decoded = is_string( $raw ) ? json_decode( $raw, true ) : $raw;
		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid payload', 'geodelivery-pro' ) ), 400 );
		}

		$result = $this->warehouses->save_all( $decoded );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'message'    => __( 'Warehouses saved.', 'geodelivery-pro' ),
				'warehouses' => $this->warehouses->for_map( false ),
			)
		);
	}
}
