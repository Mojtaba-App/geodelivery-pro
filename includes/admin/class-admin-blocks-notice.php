<?php
/**
 * Informational notice when Blocks checkout is active (map is supported from v1.5).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Blocks_Notice
 */
class GeoDelivery_Pro_Admin_Blocks_Notice {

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
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 * @param GeoDelivery_Pro_Security $security Security.
	 */
	public function __construct( GeoDelivery_Pro_Settings $settings, GeoDelivery_Pro_Security $security ) {
		$this->settings = $settings;
		$this->security = $security;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_notices', array( $this, 'maybe_notice' ) );
	}

	/**
	 * Soft info on GeoDelivery screens when Blocks checkout is default.
	 *
	 * @return void
	 */
	public function maybe_notice() {
		if ( ! $this->security->current_user_can_manage( false ) ) {
			return;
		}
		if ( ! $this->settings->is_enabled() || ! $this->settings->get( 'checkout_map_enabled', 1 ) ) {
			return;
		}
		if ( ! $this->is_block_checkout_default() ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( '' === $page || 0 !== strpos( $page, 'geodelivery-pro' ) ) {
			return;
		}

		// One-time dismissible tip (session-less: only on Help/Status/Settings first views is fine as info).
		printf(
			'<div class="notice notice-info is-dismissible"><p><strong>%1$s</strong> %2$s</p></div>',
			esc_html__( 'GeoDelivery Pro:', 'geodelivery-pro' ),
			esc_html__( 'Blocks Checkout detected — the delivery map loads on the Checkout block. Confirm a pin before placing the order so shipping rates can refresh.', 'geodelivery-pro' )
		);
	}

	/**
	 * Detect Blocks checkout as store default.
	 *
	 * @return bool
	 */
	public function is_block_checkout_default() {
		return GeoDelivery_Pro_Admin_Setup_Status::is_block_checkout_default();
	}
}
