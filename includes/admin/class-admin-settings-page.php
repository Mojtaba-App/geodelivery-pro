<?php
/**
 * Admin settings page (tabbed UI — Milestone 1 tabs).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Settings_Page
 */
class GeoDelivery_Pro_Admin_Settings_Page {

	/**
	 * Settings service.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Security service.
	 *
	 * @var GeoDelivery_Pro_Security
	 */
	private $security;

	/**
	 * Allowed tabs in Milestone 1 (others appear disabled / coming soon).
	 *
	 * @var array<string, string>
	 */
	private $tabs = array();

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 * @param GeoDelivery_Pro_Security $security Security.
	 */
	public function __construct( GeoDelivery_Pro_Settings $settings, GeoDelivery_Pro_Security $security ) {
		$this->settings = $settings;
		$this->security = $security;
		$this->tabs     = array(
			'general'     => __( 'General', 'geodelivery-pro' ),
			'map'         => __( 'Map', 'geodelivery-pro' ),
			'checkout'    => __( 'Checkout', 'geodelivery-pro' ),
			'shipping'    => __( 'Shipping Rules', 'geodelivery-pro' ),
			'routing'     => __( 'Routing', 'geodelivery-pro' ),
			'warehouse'   => __( 'Warehouse', 'geodelivery-pro' ),
			'performance' => __( 'Performance', 'geodelivery-pro' ),
			'security'    => __( 'Security', 'geodelivery-pro' ),
		);
	}

	/**
	 * Hook render action.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'geodelivery_pro_render_settings_page', array( $this, 'render' ) );
	}

	/**
	 * Render settings page.
	 *
	 * @return void
	 */
	public function render() {
		$this->security->current_user_can_manage( true );

		$current_tab = isset( $_GET['tab'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			? sanitize_key( wp_unslash( $_GET['tab'] ) )
			: 'general';

		if ( ! isset( $this->tabs[ $current_tab ] ) ) {
			$current_tab = 'general';
		}

		$options = $this->settings->all();
		$tabs    = $this->tabs;

		include GEODELIVERY_PRO_PATH . 'templates/admin-settings.php';
	}

	/**
	 * @return array<string, string>
	 */
	public function get_tabs() {
		return $this->tabs;
	}
}
