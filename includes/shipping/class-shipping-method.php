<?php
/**
 * WooCommerce shipping method: GeoDelivery Pro.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Shipping_Method
 */
class GeoDelivery_Pro_Shipping_Method extends WC_Shipping_Method {

	/**
	 * Constructor.
	 *
	 * @param int $instance_id Instance ID.
	 */
	public function __construct( $instance_id = 0 ) {
		$this->id                 = 'geodelivery_pro';
		$this->instance_id        = absint( $instance_id );
		$this->method_title       = __( 'GeoDelivery Pro', 'geodelivery-pro' );
		$this->method_description = __( 'Map-based delivery rates using warehouse distance (Haversine / fixed). Configure fees under GeoDelivery → Settings.', 'geodelivery-pro' );
		$this->supports           = array(
			'shipping-zones',
			'instance-settings',
			'instance-settings-modal',
		);

		$this->init();

		$this->enabled = $this->get_option( 'enabled', 'yes' );
		$this->title   = $this->get_option( 'title', __( 'ارسال هوشمند', 'geodelivery-pro' ) );
	}

	/**
	 * Init form fields and settings.
	 *
	 * @return void
	 */
	public function init() {
		$this->init_form_fields();
		$this->init_settings();

		add_action(
			'woocommerce_update_options_shipping_' . $this->id,
			array( $this, 'process_admin_options' )
		);
	}

	/**
	 * Instance settings fields.
	 *
	 * @return void
	 */
	public function init_form_fields() {
		$this->instance_form_fields = array(
			'title'      => array(
				'title'       => __( 'Title', 'geodelivery-pro' ),
				'type'        => 'text',
				'description' => __( 'Label shown to customers at checkout.', 'geodelivery-pro' ),
				'default'     => __( 'ارسال هوشمند', 'geodelivery-pro' ),
				'desc_tip'    => true,
			),
			'tax_status' => array(
				'title'   => __( 'Tax status', 'geodelivery-pro' ),
				'type'    => 'select',
				'default' => 'taxable',
				'options' => array(
					'taxable' => __( 'Taxable', 'geodelivery-pro' ),
					'none'    => _x( 'None', 'Tax status', 'geodelivery-pro' ),
				),
			),
		);
	}

	/**
	 * Calculate shipping rates for a package.
	 *
	 * @param array $package Package.
	 * @return void
	 */
	public function calculate_shipping( $package = array() ) {
		if ( ! $this->is_plugin_ready() ) {
			return;
		}

		$plugin = GeoDelivery_Pro_Plugin::instance();
		$loc    = $this->resolve_destination_location();

		if ( null === $loc ) {
			return;
		}

		$cart_subtotal = 0.0;
		if ( isset( $package['cart_subtotal'] ) ) {
			$cart_subtotal = (float) $package['cart_subtotal'];
		} elseif ( WC()->cart ) {
			$cart_subtotal = (float) WC()->cart->get_displayed_subtotal();
		}

		$calculator = new GeoDelivery_Pro_Shipping_Calculator( $plugin->settings(), $plugin->logger(), $plugin->cache() );
		$result     = $calculator->calculate(
			array(
				'lat' => $loc['lat'],
				'lng' => $loc['lng'],
			),
			$cart_subtotal
		);

		if ( empty( $result['available'] ) ) {
			$this->maybe_notice_unavailable( $result );
			return;
		}

		$label = $this->title;
		if ( ! empty( $result['warehouse_name'] ) ) {
			$label .= ' — ' . $result['warehouse_name'];
		}
		if ( ! empty( $result['label_suffix'] ) ) {
			$label .= ' ' . $result['label_suffix'];
		}
		if ( 'free_cart' === $result['reason'] || 'zone_free' === $result['reason'] || 0.0 === (float) $result['cost'] ) {
			$label = sprintf(
				/* translators: %s: method title */
				__( '%s — رایگان', 'geodelivery-pro' ),
				$this->title
			);
			if ( ! empty( $result['warehouse_name'] ) ) {
				$label .= ' — ' . $result['warehouse_name'];
			}
			if ( ! empty( $result['label_suffix'] ) ) {
				$label .= ' ' . $result['label_suffix'];
			}
		}

		$rate = array(
			'id'        => $this->get_rate_id(),
			'label'     => $label,
			'cost'      => $result['cost'],
			'package'   => $package,
			'meta_data' => array(
				'distance_km'    => isset( $result['distance_km'] ) ? $result['distance_km'] : 0,
				'duration_s'     => isset( $result['duration_s'] ) ? $result['duration_s'] : 0,
				'mode'           => isset( $result['mode'] ) ? $result['mode'] : '',
				'reason'         => isset( $result['reason'] ) ? $result['reason'] : '',
				'used_fallback'  => ! empty( $result['used_fallback'] ) ? 'yes' : 'no',
				'warehouse_id'   => isset( $result['warehouse_id'] ) ? $result['warehouse_id'] : '',
				'warehouse_name' => isset( $result['warehouse_name'] ) ? $result['warehouse_name'] : '',
			),
		);

		$this->add_rate( $rate );

		$store = new GeoDelivery_Pro_Frontend_Location( $plugin->security() );
		$store->set_session_warehouse(
			array(
				'id'   => isset( $result['warehouse_id'] ) ? $result['warehouse_id'] : '',
				'name' => isset( $result['warehouse_name'] ) ? $result['warehouse_name'] : '',
			)
		);

		$plugin->logger()->debug(
			'Shipping rate added.',
			array(
				'cost'        => $result['cost'],
				'distance_km' => round( (float) $result['distance_km'], 3 ),
				'mode'        => $result['mode'],
				'warehouse'   => isset( $result['warehouse_id'] ) ? $result['warehouse_id'] : '',
			)
		);
	}

	/**
	 * Plugin enabled?
	 *
	 * @return bool
	 */
	private function is_plugin_ready() {
		if ( ! class_exists( 'GeoDelivery_Pro_Plugin' ) ) {
			return false;
		}
		$settings = GeoDelivery_Pro_Plugin::instance()->settings();
		return $settings->is_enabled();
	}

	/**
	 * Customer destination from session (preferred) or package coords if present.
	 *
	 * @return array{lat:float,lng:float}|null
	 */
	private function resolve_destination_location() {
		$security = GeoDelivery_Pro_Plugin::instance()->security();
		$store    = new GeoDelivery_Pro_Frontend_Location( $security );
		$session  = $store->get_session_location();

		if ( null !== $session['lat'] && null !== $session['lng'] ) {
			// Allow calculation even before confirm so customer sees live rates while adjusting pin.
			return array(
				'lat' => (float) $session['lat'],
				'lng' => (float) $session['lng'],
			);
		}

		return null;
	}

	/**
	 * Notice when outside radius / unavailable.
	 *
	 * @param array<string, mixed> $result Calculator result.
	 * @return void
	 */
	private function maybe_notice_unavailable( $result ) {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		$reason = isset( $result['reason'] ) ? $result['reason'] : '';
		if ( in_array( $reason, array( 'outside_radius', 'zone_forbidden', 'zone_required' ), true ) ) {
			$msg = ! empty( $result['zone_message'] )
				? $result['zone_message']
				: __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' );
			wc_add_notice( $msg, 'error' );
			return;
		}

		if ( in_array( $reason, array( 'invalid_warehouse', 'invalid_destination', 'missing_destination' ), true ) ) {
			wc_add_notice(
				__( 'در حال حاضر امکان محاسبه ارسال برای این موقعیت وجود ندارد.', 'geodelivery-pro' ),
				'notice'
			);
		}
	}
}
