<?php
/**
 * Conditional asset registration and enqueue.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Assets
 */
class GeoDelivery_Pro_Assets {

	/**
	 * Leaflet version.
	 *
	 * @var string
	 */
	const LEAFLET_VERSION = '1.9.4';

	/**
	 * Dedicated script/style handle (avoids collisions with other plugins' `leaflet`).
	 *
	 * @var string
	 */
	const LEAFLET_HANDLE = 'geodelivery-pro-leaflet';

	/**
	 * Leaflet Draw handle.
	 *
	 * @var string
	 */
	const LEAFLET_DRAW_HANDLE = 'geodelivery-pro-leaflet-draw';

	/**
	 * Leaflet Draw version.
	 *
	 * @var string
	 */
	const LEAFLET_DRAW_VERSION = '1.0.4';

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
	 * Hook enqueue callbacks.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin' ) );
	}

	/**
	 * Public Leaflet handle for dependents.
	 *
	 * @return string
	 */
	public function leaflet_handle() {
		return self::LEAFLET_HANDLE;
	}

	/**
	 * Enqueue checkout map assets (called from Checkout_Map when on checkout).
	 *
	 * @param GeoDelivery_Pro_Frontend_Location $location Location store.
	 * @param GeoDelivery_Pro_Security          $security Security.
	 * @return void
	 */
	public function enqueue_checkout_map( GeoDelivery_Pro_Frontend_Location $location, GeoDelivery_Pro_Security $security ) {
		$this->register_leaflet();

		$leaflet = $this->leaflet_handle();

		wp_enqueue_style( $leaflet );
		wp_enqueue_style(
			'geodelivery-pro-checkout',
			GEODELIVERY_PRO_URL . 'assets/css/checkout.css',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION
		);

		wp_enqueue_script( $leaflet );
		wp_enqueue_script(
			'geodelivery-pro-checkout-map',
			GEODELIVERY_PRO_URL . 'assets/js/checkout-map.js',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		$loc = $location->get_session_location();

		wp_localize_script(
			'geodelivery-pro-checkout-map',
			'geoDeliveryProCheckout',
			array(
				'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
				'nonce'            => $security->create_checkout_nonce(),
				'map'              => $this->get_map_config(),
				'leafletImagePath' => $this->leaflet_image_path(),
				'required'         => (bool) $this->settings->get( 'location_required', 1 ),
				'warehouse'        => array(
					'lat'      => (float) $this->settings->get( 'warehouse_lat' ),
					'lng'      => (float) $this->settings->get( 'warehouse_lng' ),
					'radiusKm' => (float) $this->settings->get( 'service_radius_km', 15 ),
				),
				'warehouses'       => ( new GeoDelivery_Pro_Gis_Warehouse_Manager( $this->settings ) )->for_map( true ),
				'zones'            => ( new GeoDelivery_Pro_Gis_Zone_Manager() )->for_map( true ),
				'location'         => array(
					'lat'       => $loc['lat'],
					'lng'       => $loc['lng'],
					'address'   => $loc['address'],
					'confirmed' => $loc['confirmed'],
				),
				'i18n'             => array(
					'pickFirst'     => __( 'ابتدا روی نقشه یک نقطه انتخاب کنید.', 'geodelivery-pro' ),
					'pickConfirm'   => __( 'موقعیت انتخاب شد. تأیید کنید.', 'geodelivery-pro' ),
					'confirmed'     => __( 'ارسال به این موقعیت امکان‌پذیر است', 'geodelivery-pro' ),
					'outside'       => __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' ),
					'zoneFree'      => __( 'موقعیت شما شامل ارسال رایگان است', 'geodelivery-pro' ),
					'zoneForbidden' => __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' ),
					'zoneSurcharge' => __( 'این محدوده شامل هزینه ارسال اضافی است', 'geodelivery-pro' ),
					'saving'        => __( 'در حال ذخیره…', 'geodelivery-pro' ),
					'saved'         => __( 'موقعیت ذخیره شد.', 'geodelivery-pro' ),
					'error'         => __( 'خطایی رخ داد. لطفاً دوباره تلاش کنید.', 'geodelivery-pro' ),
					'moved'         => __( 'موقعیت جابه‌جا شد. لطفاً تأیید کنید.', 'geodelivery-pro' ),
					'editing'       => __( 'می‌توانید موقعیت را ویرایش کنید.', 'geodelivery-pro' ),
					'locating'      => __( 'در حال دریافت موقعیت…', 'geodelivery-pro' ),
					'noGeo'         => __( 'مرورگر از موقعیت‌یابی پشتیبانی نمی‌کند.', 'geodelivery-pro' ),
					'geoDenied'     => __( 'دسترسی به موقعیت رد شد یا ناموفق بود.', 'geodelivery-pro' ),
					'searching'     => __( 'در حال جستجو…', 'geodelivery-pro' ),
					'searchFail'    => __( 'جستجوی آدرس در دسترس نیست. روی نقشه کلیک کنید.', 'geodelivery-pro' ),
					'noResults'     => __( 'نتیجه‌ای یافت نشد.', 'geodelivery-pro' ),
					'mapFail'       => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید یا اتصال اینترنت را بررسی کنید.', 'geodelivery-pro' ),
				),
			)
		);
	}

	/**
	 * Enqueue admin assets only on plugin screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_admin( $hook ) {
		if ( ! $this->is_plugin_admin_screen( $hook ) ) {
			return;
		}

		wp_enqueue_style(
			'geodelivery-pro-admin',
			GEODELIVERY_PRO_URL . 'assets/css/admin.css',
			array(),
			GEODELIVERY_PRO_VERSION
		);

		wp_enqueue_script(
			'geodelivery-pro-admin',
			GEODELIVERY_PRO_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		wp_localize_script(
			'geodelivery-pro-admin',
			'geoDeliveryProAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( GeoDelivery_Pro_Security::NONCE_ADMIN ),
				'i18n'    => array(
					'saved'   => __( 'Settings saved.', 'geodelivery-pro' ),
					'error'   => __( 'Something went wrong. Please try again.', 'geodelivery-pro' ),
					'confirm' => __( 'Are you sure?', 'geodelivery-pro' ),
					'mapFail' => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید.', 'geodelivery-pro' ),
				),
				'rtl'     => ( 'rtl' === $this->settings->get_ui_dir() ),
				'dir'     => $this->settings->get_ui_dir(),
				'version' => GEODELIVERY_PRO_VERSION,
			)
		);

		$this->maybe_enqueue_onboarding_map();
	}

	/**
	 * Leaflet map on Setup Wizard step 1.
	 *
	 * @return void
	 */
	public function maybe_enqueue_onboarding_map() {
		if ( empty( $_GET['page'] ) || 'geodelivery-pro-onboarding' !== sanitize_key( wp_unslash( $_GET['page'] ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( $step > 1 ) {
			return;
		}

		$this->register_leaflet();
		$leaflet = $this->leaflet_handle();
		wp_enqueue_style( $leaflet );
		wp_enqueue_script( $leaflet );
		wp_enqueue_script(
			'geodelivery-pro-onboarding-map',
			GEODELIVERY_PRO_URL . 'assets/js/onboarding-map.js',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION,
			true
		);

		$map = $this->get_map_config();
		wp_localize_script(
			'geodelivery-pro-onboarding-map',
			'geoDeliveryProOnboarding',
			array(
				'defaultLat'       => (float) $this->settings->get( 'warehouse_lat', $map['defaultLat'] ),
				'defaultLng'       => (float) $this->settings->get( 'warehouse_lng', $map['defaultLng'] ),
				'defaultZoom'      => (int) $map['defaultZoom'],
				'tileUrl'          => $map['tileUrl'],
				'attribution'      => $map['attribution'],
				'leafletImagePath' => $this->leaflet_image_path(),
				'i18n'             => array(
					'click'   => __( 'روی نقشه کلیک کنید یا نشانگر را بکشید تا انبار مشخص شود.', 'geodelivery-pro' ),
					'pinned'  => __( 'موقعیت انبار به‌روز شد.', 'geodelivery-pro' ),
					'moved'   => __( 'نشانگر جابه‌جا شد — مختصات به‌روز شد.', 'geodelivery-pro' ),
					'mapFail' => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید.', 'geodelivery-pro' ),
				),
			)
		);
	}

	/**
	 * Register + enqueue Leaflet CSS/JS.
	 *
	 * @return void
	 */
	public function enqueue_leaflet() {
		$this->register_leaflet();
		$handle = $this->leaflet_handle();
		wp_enqueue_style( $handle );
		wp_enqueue_script( $handle );
	}

	/**
	 * Register + enqueue Leaflet.Draw.
	 *
	 * @return void
	 */
	public function enqueue_leaflet_draw() {
		$this->register_leaflet_draw();
		wp_enqueue_style( self::LEAFLET_DRAW_HANDLE );
		wp_enqueue_script( self::LEAFLET_DRAW_HANDLE );
	}

	/**
	 * Register Leaflet (CSS/JS) without enqueue — callers enqueue when needed.
	 *
	 * Uses a dedicated handle so another plugin registering bare `leaflet` cannot break us.
	 *
	 * @return void
	 */
	public function register_leaflet() {
		$handle = $this->leaflet_handle();
		if ( wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		$cdn = $this->get_leaflet_urls();

		wp_register_style(
			$handle,
			$cdn['css'],
			array(),
			self::LEAFLET_VERSION
		);

		wp_register_script(
			$handle,
			$cdn['js'],
			array(),
			self::LEAFLET_VERSION,
			true
		);

		// Backward-compatible alias if nothing else claimed `leaflet`.
		if ( ! wp_script_is( 'leaflet', 'registered' ) ) {
			wp_register_style( 'leaflet', false, array( $handle ), self::LEAFLET_VERSION );
			wp_register_script( 'leaflet', false, array( $handle ), self::LEAFLET_VERSION, true );
		}
	}

	/**
	 * Register Leaflet.Draw (admin zones editor).
	 *
	 * @return void
	 */
	public function register_leaflet_draw() {
		$handle = self::LEAFLET_DRAW_HANDLE;
		if ( wp_script_is( $handle, 'registered' ) ) {
			return;
		}

		$this->register_leaflet();
		$urls = $this->get_leaflet_draw_urls();

		wp_register_style(
			$handle,
			$urls['css'],
			array( $this->leaflet_handle() ),
			self::LEAFLET_DRAW_VERSION
		);

		wp_register_script(
			$handle,
			$urls['js'],
			array( $this->leaflet_handle() ),
			self::LEAFLET_DRAW_VERSION,
			true
		);

		if ( ! wp_script_is( 'leaflet-draw', 'registered' ) ) {
			wp_register_style( 'leaflet-draw', false, array( $handle ), self::LEAFLET_DRAW_VERSION );
			wp_register_script( 'leaflet-draw', false, array( $handle ), self::LEAFLET_DRAW_VERSION, true );
		}
	}

	/**
	 * Resolve Leaflet URLs (bundled local by default).
	 *
	 * @return array{css:string,js:string}
	 */
	public function get_leaflet_urls() {
		$provider = $this->settings->get( 'leaflet_cdn', 'local' );
		$base_url = GEODELIVERY_PRO_URL . 'assets/vendor/leaflet/';

		if ( 'jsdelivr' === $provider ) {
			$base = 'https://cdn.jsdelivr.net/npm/leaflet@' . self::LEAFLET_VERSION . '/dist/';
			return array(
				'css' => $base . 'leaflet.css',
				'js'  => $base . 'leaflet.js',
			);
		}

		if ( 'cdnjs' === $provider ) {
			$base = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/' . self::LEAFLET_VERSION . '/';
			return array(
				'css' => $base . 'leaflet.min.css',
				'js'  => $base . 'leaflet.min.js',
			);
		}

		// Default / local: shipped with the plugin (works offline / behind CDN blocks).
		return array(
			'css' => $base_url . 'leaflet.css',
			'js'  => $base_url . 'leaflet.js',
		);
	}

	/**
	 * Leaflet.Draw URLs (local first).
	 *
	 * @return array{css:string,js:string}
	 */
	public function get_leaflet_draw_urls() {
		$provider = $this->settings->get( 'leaflet_cdn', 'local' );
		$base_url = GEODELIVERY_PRO_URL . 'assets/vendor/leaflet-draw/';

		if ( in_array( $provider, array( 'cdnjs', 'jsdelivr' ), true ) ) {
			$base = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/' . self::LEAFLET_DRAW_VERSION . '/';
			return array(
				'css' => $base . 'leaflet.draw.css',
				'js'  => $base . 'leaflet.draw.js',
			);
		}

		return array(
			'css' => $base_url . 'leaflet.draw.css',
			'js'  => $base_url . 'leaflet.draw.js',
		);
	}

	/**
	 * Absolute URL to Leaflet marker images folder (trailing slash).
	 *
	 * @return string
	 */
	public function leaflet_image_path() {
		$provider = $this->settings->get( 'leaflet_cdn', 'local' );
		if ( 'jsdelivr' === $provider ) {
			return 'https://cdn.jsdelivr.net/npm/leaflet@' . self::LEAFLET_VERSION . '/dist/images/';
		}
		if ( 'cdnjs' === $provider ) {
			return 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/' . self::LEAFLET_VERSION . '/images/';
		}
		return GEODELIVERY_PRO_URL . 'assets/vendor/leaflet/images/';
	}

	/**
	 * Shared map config for frontend/admin map scripts.
	 *
	 * @return array<string, mixed>
	 */
	public function get_map_config() {
		return array(
			'defaultLat'       => (float) $this->settings->get( 'map_default_lat' ),
			'defaultLng'       => (float) $this->settings->get( 'map_default_lng' ),
			'defaultZoom'      => (int) $this->settings->get( 'map_default_zoom' ),
			'tileUrl'          => (string) $this->settings->get( 'tile_url' ),
			'attribution'      => (string) $this->settings->get( 'tile_attribution' ),
			'mapHeight'        => (int) $this->settings->get( 'checkout_map_height', 320 ),
			'unit'             => (string) $this->settings->get( 'measurement_unit', 'km' ),
			'theme'            => (string) $this->settings->get( 'ui_theme', 'modern' ),
			'leafletImagePath' => $this->leaflet_image_path(),
		);
	}

	/**
	 * Detect plugin admin pages.
	 *
	 * @param string $hook Admin hook suffix.
	 * @return bool
	 */
	private function is_plugin_admin_screen( $hook ) {
		if ( empty( $_GET['page'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return false;
		}
		$page = sanitize_key( wp_unslash( $_GET['page'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return ( 0 === strpos( $page, 'geodelivery-pro' ) );
	}
}
