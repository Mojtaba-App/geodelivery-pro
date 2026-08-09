<?php
/**
 * Blocks checkout IntegrationInterface — enqueue map assets.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Blocks_Integration
 */
class GeoDelivery_Pro_Blocks_Integration implements \Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface {

	const SCRIPT_HANDLE = 'geodelivery-pro-blocks-checkout';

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
	 * Location.
	 *
	 * @var GeoDelivery_Pro_Frontend_Location
	 */
	private $location;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings          $settings Settings.
	 * @param GeoDelivery_Pro_Security          $security Security.
	 * @param GeoDelivery_Pro_Assets            $assets   Assets.
	 * @param GeoDelivery_Pro_Frontend_Location $location Location.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Frontend_Location $location
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->assets   = $assets;
		$this->location = $location;
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_name() {
		return 'geodelivery-pro';
	}

	/**
	 * {@inheritdoc}
	 */
	public function initialize() {
		$this->assets->register_leaflet();
		$leaflet = $this->assets->leaflet_handle();

		wp_register_style(
			'geodelivery-pro-checkout',
			GEODELIVERY_PRO_URL . 'assets/css/checkout.css',
			array( $leaflet ),
			GEODELIVERY_PRO_VERSION
		);

		wp_register_style(
			'geodelivery-pro-blocks-checkout',
			GEODELIVERY_PRO_URL . 'assets/css/blocks-checkout.css',
			array( $leaflet, 'geodelivery-pro-checkout' ),
			GEODELIVERY_PRO_VERSION
		);

		$deps = array( $leaflet, 'wp-data', 'wp-element' );
		// Optional Blocks package handles when present.
		if ( wp_script_is( 'wc-blocks-checkout', 'registered' ) ) {
			$deps[] = 'wc-blocks-checkout';
		}

		wp_register_script(
			self::SCRIPT_HANDLE,
			GEODELIVERY_PRO_URL . 'assets/js/blocks-checkout-map.js',
			$deps,
			GEODELIVERY_PRO_VERSION,
			true
		);

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'geoDeliveryProBlocks',
			$this->get_script_data()
		);

		wp_enqueue_style( $leaflet );
		wp_enqueue_style( 'geodelivery-pro-checkout' );
		wp_enqueue_style( 'geodelivery-pro-blocks-checkout' );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_script_handles() {
		return array( self::SCRIPT_HANDLE );
	}

	/**
	 * {@inheritdoc}
	 */
	public function get_editor_script_handles() {
		return array();
	}

	/**
	 * {@inheritdoc}
	 *
	 * @return array<string, mixed>
	 */
	public function get_script_data() {
		$loc = $this->location->get_session_location();

		return array(
			'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
			'nonce'            => $this->security->create_checkout_nonce(),
			'namespace'        => 'geodelivery-pro',
			'required'         => (bool) $this->settings->get( 'location_required', 1 ),
			'map'              => $this->assets->get_map_config(),
			'leafletImagePath' => $this->assets->leaflet_image_path(),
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
				'title'       => __( 'موقعیت تحویل روی نقشه', 'geodelivery-pro' ),
				'pickFirst'   => __( 'ابتدا روی نقشه یک نقطه انتخاب کنید.', 'geodelivery-pro' ),
				'pickConfirm' => __( 'موقعیت انتخاب شد. تأیید کنید.', 'geodelivery-pro' ),
				'confirmed'   => __( 'ارسال به این موقعیت امکان‌پذیر است', 'geodelivery-pro' ),
				'outside'     => __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' ),
				'saving'      => __( 'در حال ذخیره…', 'geodelivery-pro' ),
				'confirmBtn'  => __( 'تأیید موقعیت', 'geodelivery-pro' ),
				'editBtn'     => __( 'ویرایش', 'geodelivery-pro' ),
				'locateBtn'   => __( 'موقعیت من', 'geodelivery-pro' ),
				'required'    => __( 'لطفاً موقعیت دقیق تحویل را روی نقشه انتخاب و تأیید کنید.', 'geodelivery-pro' ),
				'error'       => __( 'خطایی رخ داد.', 'geodelivery-pro' ),
				'mapFail'     => __( 'نقشه بارگذاری نشد. صفحه را تازه کنید.', 'geodelivery-pro' ),
			),
		);
	}
}
