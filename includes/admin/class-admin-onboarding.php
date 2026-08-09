<?php
/**
 * First-run onboarding wizard (3 minimal steps).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Onboarding
 */
class GeoDelivery_Pro_Admin_Onboarding {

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
		add_action( 'admin_notices', array( $this, 'maybe_done_notice' ) );
		add_action( 'admin_menu', array( $this, 'register_page' ), 40 );
		add_action( 'admin_post_geodelivery_pro_onboarding_save', array( $this, 'handle_save' ) );
		add_action( 'admin_post_geodelivery_pro_onboarding_skip', array( $this, 'handle_skip' ) );
	}

	/**
	 * Whether onboarding still needed.
	 *
	 * @return bool
	 */
	public function is_pending() {
		return ! (bool) get_option( 'geodelivery_pro_onboarding_done', 0 );
	}

	/**
	 * Setup notice on GeoDelivery screens.
	 *
	 * @return void
	 */
	public function maybe_notice() {
		if ( ! $this->security->current_user_can_manage( false ) || ! $this->is_pending() ) {
			return;
		}
		if ( empty( $_GET['page'] ) || 0 !== strpos( sanitize_key( wp_unslash( $_GET['page'] ) ), 'geodelivery-pro' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( ! empty( $_GET['page'] ) && 'geodelivery-pro-onboarding' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$url = admin_url( 'admin.php?page=geodelivery-pro-onboarding' );
		printf(
			'<div class="notice notice-info"><p>%1$s <a class="button button-primary" href="%2$s">%3$s</a></p></div>',
			esc_html__( 'GeoDelivery Pro تقریباً آماده است. با راه‌اندازی سریع، انبار و هزینه ارسال را تنظیم کنید.', 'geodelivery-pro' ),
			esc_url( $url ),
			esc_html__( 'شروع راه‌اندازی', 'geodelivery-pro' )
		);
	}

	/**
	 * Success notice after finishing the wizard.
	 *
	 * @return void
	 */
	public function maybe_done_notice() {
		if ( ! $this->security->current_user_can_manage( false ) ) {
			return;
		}
		if ( empty( $_GET['page'] ) || 'geodelivery-pro' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		if ( empty( $_GET['onboarding'] ) || 'done' !== sanitize_key( wp_unslash( $_GET['onboarding'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}

		$has_method = GeoDelivery_Pro_Admin_Setup_Status::has_shipping_method();
		if ( $has_method ) {
			printf(
				'<div class="notice notice-success is-dismissible"><p>%s</p></div>',
				esc_html__( 'راه‌اندازی کامل شد. یک سفارش آزمایشی ثبت کنید تا نقشه و نرخ ارسال را ببینید.', 'geodelivery-pro' )
			);
			return;
		}

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%1$s <a href="%2$s">%3$s</a></p></div>',
			esc_html__( 'تنظیمات ذخیره شد، اما هنوز روش ارسال به منطقه ووکامرس اضافه نشده است.', 'geodelivery-pro' ),
			esc_url( GeoDelivery_Pro_Admin_Setup_Status::shipping_zones_url() ),
			esc_html__( 'افزودن روش ارسال', 'geodelivery-pro' )
		);
	}

	/**
	 * Register wizard page.
	 *
	 * @return void
	 */
	public function register_page() {
		add_submenu_page(
			'geodelivery-pro',
			__( 'راه‌اندازی سریع', 'geodelivery-pro' ),
			__( 'راه‌اندازی سریع', 'geodelivery-pro' ),
			GeoDelivery_Pro_Security::CAP_MANAGE,
			'geodelivery-pro-onboarding',
			array( $this, 'render' )
		);
	}

	/**
	 * Render wizard.
	 *
	 * @return void
	 */
	public function render() {
		$this->security->current_user_can_manage( true );

		$step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$step = max( 1, min( 3, $step ) );
		$opts = $this->settings->all();

		$has_shipping_method = GeoDelivery_Pro_Admin_Setup_Status::has_shipping_method();
		$is_blocks_checkout  = GeoDelivery_Pro_Admin_Setup_Status::is_block_checkout_default();

		include GEODELIVERY_PRO_PATH . 'templates/admin-onboarding.php';
	}

	/**
	 * Persist step data.
	 *
	 * @return void
	 */
	public function handle_save() {
		$this->security->current_user_can_manage( true );
		check_admin_referer( 'geodelivery_pro_onboarding' );

		$step = isset( $_POST['step'] ) ? absint( $_POST['step'] ) : 1;
		$all  = $this->settings->all();

		if ( 1 === $step ) {
			$all['warehouse_name']    = isset( $_POST['warehouse_name'] ) ? sanitize_text_field( wp_unslash( $_POST['warehouse_name'] ) ) : $all['warehouse_name'];
			$all['warehouse_address'] = isset( $_POST['warehouse_address'] ) ? sanitize_textarea_field( wp_unslash( $_POST['warehouse_address'] ) ) : $all['warehouse_address'];
			$all['warehouse_lat']     = $this->settings->sanitize_lat( isset( $_POST['warehouse_lat'] ) ? wp_unslash( $_POST['warehouse_lat'] ) : $all['warehouse_lat'] );
			$all['warehouse_lng']     = $this->settings->sanitize_lng( isset( $_POST['warehouse_lng'] ) ? wp_unslash( $_POST['warehouse_lng'] ) : $all['warehouse_lng'] );
			$all['map_default_lat']   = $all['warehouse_lat'];
			$all['map_default_lng']   = $all['warehouse_lng'];
			$all['service_radius_km'] = isset( $_POST['service_radius_km'] ) ? max( 0, (float) wp_unslash( $_POST['service_radius_km'] ) ) : $all['service_radius_km'];
			$all['leaflet_cdn']       = 'local';

			$mgr = new GeoDelivery_Pro_Gis_Warehouse_Manager( $this->settings );
			$mgr->maybe_migrate_from_settings();
			$list = $mgr->all( false );
			if ( empty( $list ) ) {
				$list = array();
			}
			$primary = array(
				'id'        => ! empty( $list[0]['id'] ) ? $list[0]['id'] : 'w_main',
				'name'      => $all['warehouse_name'] ? $all['warehouse_name'] : __( 'انبار اصلی', 'geodelivery-pro' ),
				'address'   => $all['warehouse_address'],
				'lat'       => $all['warehouse_lat'],
				'lng'       => $all['warehouse_lng'],
				'enabled'   => 1,
				'radius_km' => $all['service_radius_km'],
				'priority'  => 10,
			);
			if ( ! empty( $list ) ) {
				$list[0] = array_merge( $list[0], $primary );
			} else {
				$list[] = $primary;
			}
			$mgr->save_all( $list );
		} elseif ( 2 === $step ) {
			$mode = isset( $_POST['shipping_mode'] ) ? sanitize_key( wp_unslash( $_POST['shipping_mode'] ) ) : 'haversine';
			if ( in_array( $mode, array( 'fixed', 'haversine', 'osrm', 'hybrid' ), true ) ) {
				$all['shipping_mode'] = $mode;
			}
			$all['base_fee']   = $this->settings->sanitize_money( isset( $_POST['base_fee'] ) ? wp_unslash( $_POST['base_fee'] ) : $all['base_fee'] );
			$all['per_km_fee'] = $this->settings->sanitize_money( isset( $_POST['per_km_fee'] ) ? wp_unslash( $_POST['per_km_fee'] ) : $all['per_km_fee'] );
		} elseif ( 3 === $step ) {
			$all['checkout_map_enabled'] = 1;
			$all['location_required']    = empty( $_POST['location_required'] ) ? 0 : 1;
			$all['zones_enabled']        = 1;
			update_option( 'geodelivery_pro_onboarding_done', 1, false );
			update_option( GeoDelivery_Pro_Settings::OPTION_KEY, $all, false );
			$this->settings->flush_memory();
			wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro&onboarding=done' ) );
			exit;
		}

		update_option( GeoDelivery_Pro_Settings::OPTION_KEY, $all, false );
		$this->settings->flush_memory();

		$next = min( 3, $step + 1 );
		wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro-onboarding&step=' . $next ) );
		exit;
	}

	/**
	 * Skip wizard.
	 *
	 * @return void
	 */
	public function handle_skip() {
		$this->security->current_user_can_manage( true );
		check_admin_referer( 'geodelivery_pro_onboarding_skip' );
		update_option( 'geodelivery_pro_onboarding_done', 1, false );
		wp_safe_redirect( admin_url( 'admin.php?page=geodelivery-pro' ) );
		exit;
	}
}
