<?php
/**
 * Shared setup / environment checks for admin UX.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Admin_Setup_Status
 */
class GeoDelivery_Pro_Admin_Setup_Status {

	/**
	 * Whether GeoDelivery Pro shipping method is attached to any WC zone.
	 *
	 * @return bool
	 */
	public static function has_shipping_method() {
		if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
			return false;
		}

		$zone_ids = array( 0 );
		$zones    = WC_Shipping_Zones::get_zones();
		if ( is_array( $zones ) ) {
			foreach ( $zones as $zone ) {
				if ( isset( $zone['id'] ) ) {
					$zone_ids[] = (int) $zone['id'];
				} elseif ( isset( $zone['zone_id'] ) ) {
					$zone_ids[] = (int) $zone['zone_id'];
				}
			}
		}
		$zone_ids = array_unique( $zone_ids );

		foreach ( $zone_ids as $zone_id ) {
			$zone = new WC_Shipping_Zone( $zone_id );
			foreach ( $zone->get_shipping_methods( true ) as $method ) {
				if ( isset( $method->id ) && 'geodelivery_pro' === $method->id ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Detect Blocks checkout as store default.
	 *
	 * @return bool
	 */
	public static function is_block_checkout_default() {
		if ( class_exists( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils' )
			&& is_callable( array( '\Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils', 'is_checkout_block_default' ) )
		) {
			return (bool) \Automattic\WooCommerce\Blocks\Utils\CartCheckoutUtils::is_checkout_block_default();
		}

		$page_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'checkout' ) : 0;
		if ( $page_id <= 0 ) {
			return false;
		}
		$post = get_post( $page_id );
		if ( ! $post || empty( $post->post_content ) ) {
			return false;
		}
		return false !== strpos( $post->post_content, 'woocommerce/checkout' );
	}

	/**
	 * Edit URL for the WooCommerce checkout page.
	 *
	 * @return string
	 */
	public static function checkout_edit_url() {
		$page_id = function_exists( 'wc_get_page_id' ) ? (int) wc_get_page_id( 'checkout' ) : 0;
		if ( $page_id <= 0 ) {
			return '';
		}
		$url = get_edit_post_link( $page_id, 'raw' );
		return $url ? (string) $url : '';
	}

	/**
	 * Shipping zones admin URL.
	 *
	 * @return string
	 */
	public static function shipping_zones_url() {
		return admin_url( 'admin.php?page=wc-settings&tab=shipping' );
	}
}
