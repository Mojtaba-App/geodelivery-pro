<?php
/**
 * Registers the GeoDelivery Pro shipping method with WooCommerce.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Shipping_Bootstrap
 */
class GeoDelivery_Pro_Shipping_Bootstrap {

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
	 * Hook into WooCommerce shipping.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'woocommerce_shipping_init', array( $this, 'load_shipping_method' ) );
		add_filter( 'woocommerce_shipping_methods', array( $this, 'register_method' ) );

		// Recalculate when location AJAX updates session (update_checkout already runs from JS).
		add_action( 'woocommerce_checkout_update_order_review', array( $this, 'force_shipping_recalc' ), 5 );
	}

	/**
	 * Ensure shipping method class is loaded.
	 *
	 * @return void
	 */
	public function load_shipping_method() {
		// Autoloader loads GeoDelivery_Pro_Shipping_Method when referenced.
		if ( ! class_exists( 'GeoDelivery_Pro_Shipping_Method', false ) ) {
			// Trigger autoload.
			class_exists( 'GeoDelivery_Pro_Shipping_Method' );
		}
	}

	/**
	 * Add method to WC list.
	 *
	 * @param array<string, string> $methods Methods.
	 * @return array<string, string>
	 */
	public function register_method( $methods ) {
		if ( ! $this->settings->is_enabled() ) {
			return $methods;
		}
		$methods['geodelivery_pro'] = 'GeoDelivery_Pro_Shipping_Method';
		return $methods;
	}

	/**
	 * Clear shipping package cache so rates refresh after map pin changes.
	 *
	 * @param string $posted_data Posted data.
	 * @return void
	 */
	public function force_shipping_recalc( $posted_data ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter
		if ( WC()->session ) {
			WC()->session->set( 'shipping_for_package_0', false );
		}
		if ( WC()->cart ) {
			WC()->cart->calculate_shipping();
		}
	}
}
