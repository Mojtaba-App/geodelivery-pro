<?php
/**
 * Admin zones / geofence editor page.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Zones_Page
 */
class GeoDelivery_Pro_Admin_Zones_Page {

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
	 * Zone manager.
	 *
	 * @var GeoDelivery_Pro_Gis_Zone_Manager
	 */
	private $zones;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings         $settings Settings.
	 * @param GeoDelivery_Pro_Security         $security Security.
	 * @param GeoDelivery_Pro_Assets           $assets   Assets.
	 * @param GeoDelivery_Pro_Gis_Zone_Manager $zones    Zones.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Gis_Zone_Manager $zones
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->assets   = $assets;
		$this->zones    = $zones;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_menu', array( $this, 'register_submenu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'wp_ajax_geodelivery_pro_save_zones', array( $this, 'ajax_save_zones' ) );
	}

	/**
	 * Submenu under GeoDelivery.
	 *
	 * @return void
	 */
	public function register_submenu() {
		add_submenu_page(
			'geodelivery-pro',
			__( 'Delivery Zones', 'geodelivery-pro' ),
			__( 'Zones', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-zones',
			array( $this, 'render' )
		);
	}

	/**
	 * Enqueue Leaflet + Draw on zones screen.
	 *
	 * @param string $hook Hook.
	 * @return void
	 */
	public function enqueue( $hook ) {
		if ( empty( $_GET['page'] ) || 'geodelivery-pro-zones' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$this->assets->enqueue_leaflet();
		$this->assets->enqueue_leaflet_draw();
		$leaflet = $this->assets->leaflet_handle();
		$draw    = GeoDelivery_Pro_Assets::LEAFLET_DRAW_HANDLE;

		wp_enqueue_style(
			'geodelivery-pro-admin',
			GEODELIVERY_PRO_URL . 'assets/css/admin.css',
			array( $leaflet, $draw ),
			GEODELIVERY_PRO_VERSION
		);

		wp_enqueue_script(
			'geodelivery-pro-zones-editor',
			GEODELIVERY_PRO_URL . 'assets/js/zones-editor.js',
			array( $leaflet, $draw ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		wp_localize_script(
			'geodelivery-pro-zones-editor',
			'geoDeliveryProZones',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( GeoDelivery_Pro_Security::NONCE_ADMIN ),
				'map'     => $this->assets->get_map_config(),
				'zones'   => $this->zones->for_map( false ),
				'colors'  => GeoDelivery_Pro_Gis_Zone_Manager::TYPE_COLORS,
				'i18n'    => array(
					'saved'      => __( 'Zones saved.', 'geodelivery-pro' ),
					'error'      => __( 'Could not save zones.', 'geodelivery-pro' ),
					'confirmDel' => __( 'Delete this zone? This cannot be undone from the map until you save.', 'geodelivery-pro' ),
					'needShape'  => __( 'Draw a polygon or circle before adding the zone.', 'geodelivery-pro' ),
					'selectZone' => __( 'Select or draw a zone.', 'geodelivery-pro' ),
					'mapFail'    => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید.', 'geodelivery-pro' ),
				),
				'types'   => array(
					'free'      => __( 'Free shipping', 'geodelivery-pro' ),
					'surcharge' => __( 'Surcharge', 'geodelivery-pro' ),
					'forbidden' => __( 'Forbidden', 'geodelivery-pro' ),
					'normal'    => __( 'Normal / allowed', 'geodelivery-pro' ),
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
		$zones = $this->zones->all( false );
		include GEODELIVERY_PRO_PATH . 'templates/admin-zones.php';
	}

	/**
	 * AJAX save zones list.
	 *
	 * @return void
	 */
	public function ajax_save_zones() {
		if ( ! $this->security->current_user_can_manage( false ) ) {
			wp_send_json_error( array( 'message' => __( 'Forbidden', 'geodelivery-pro' ) ), 403 );
		}
		if ( ! $this->security->verify_admin_nonce() ) {
			wp_send_json_error( array( 'message' => __( 'Invalid nonce', 'geodelivery-pro' ) ), 403 );
		}

		$raw = isset( $_POST['zones'] ) ? wp_unslash( $_POST['zones'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_string( $raw ) ) {
			$decoded = json_decode( $raw, true );
		} else {
			$decoded = $raw;
		}

		if ( ! is_array( $decoded ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid payload', 'geodelivery-pro' ) ), 400 );
		}

		$result = $this->zones->save_all( $decoded );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		wp_send_json_success(
			array(
				'message' => __( 'Zones saved.', 'geodelivery-pro' ),
				'zones'   => $this->zones->for_map( false ),
			)
		);
	}
}
