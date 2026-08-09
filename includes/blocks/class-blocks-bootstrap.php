<?php
/**
 * WooCommerce Blocks / Store API bootstrap.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Blocks_Bootstrap
 */
class GeoDelivery_Pro_Blocks_Bootstrap {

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
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Cache.
	 *
	 * @var GeoDelivery_Pro_Cache
	 */
	private $cache;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings          $settings Settings.
	 * @param GeoDelivery_Pro_Security          $security Security.
	 * @param GeoDelivery_Pro_Assets            $assets   Assets.
	 * @param GeoDelivery_Pro_Frontend_Location $location Location.
	 * @param GeoDelivery_Pro_Logger            $logger   Logger.
	 * @param GeoDelivery_Pro_Cache             $cache    Cache.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Assets $assets,
		GeoDelivery_Pro_Frontend_Location $location,
		GeoDelivery_Pro_Logger $logger,
		GeoDelivery_Pro_Cache $cache
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->assets   = $assets;
		$this->location = $location;
		$this->logger   = $logger;
		$this->cache    = $cache;
	}

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public function init() {
		if ( ! $this->settings->is_enabled() || ! $this->settings->get( 'checkout_map_enabled', 1 ) ) {
			return;
		}

		add_action( 'woocommerce_blocks_loaded', array( $this, 'on_blocks_loaded' ) );

		// Fallback registration if blocks already loaded.
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->on_blocks_loaded();
		}
	}

	/**
	 * Register Store API + checkout integration when Blocks package is ready.
	 *
	 * @return void
	 */
	public function on_blocks_loaded() {
		$store = new GeoDelivery_Pro_Blocks_Store_Api(
			$this->settings,
			$this->security,
			$this->location,
			$this->logger,
			$this->cache
		);
		$store->init();

		if ( class_exists( '\Automattic\WooCommerce\Blocks\Integrations\IntegrationRegistry' )
			|| function_exists( 'woocommerce_store_api_register_endpoint_data' )
		) {
			add_action(
				'woocommerce_blocks_checkout_block_registration',
				array( $this, 'register_checkout_integration' )
			);
		}
	}

	/**
	 * Register checkout IntegrationInterface implementation.
	 *
	 * @param object $registry Integration registry.
	 * @return void
	 */
	public function register_checkout_integration( $registry ) {
		if ( ! is_object( $registry ) || ! method_exists( $registry, 'register' ) ) {
			return;
		}

		$integration = new GeoDelivery_Pro_Blocks_Integration(
			$this->settings,
			$this->security,
			$this->assets,
			$this->location
		);
		$registry->register( $integration );
	}
}
