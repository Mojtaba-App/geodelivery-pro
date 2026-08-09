<?php
/**
 * Delivery location storage (WC session + order meta).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Frontend_Location
 */
class GeoDelivery_Pro_Frontend_Location {

	/**
	 * Order / session meta keys.
	 */
	const META_LAT       = '_geodelivery_lat';
	const META_LNG       = '_geodelivery_lng';
	const META_ADDRESS   = '_geodelivery_address';
	const META_CONFIRMED = '_geodelivery_confirmed';
	const META_WH_ID     = '_geodelivery_warehouse_id';
	const META_WH_NAME   = '_geodelivery_warehouse_name';

	/**
	 * WC session keys (without underscore prefix convention).
	 */
	const SESSION_KEY       = 'geodelivery_location';
	const SESSION_WAREHOUSE = 'geodelivery_warehouse';

	/**
	 * Security helper.
	 *
	 * @var GeoDelivery_Pro_Security
	 */
	private $security;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Security $security Security.
	 */
	public function __construct( GeoDelivery_Pro_Security $security ) {
		$this->security = $security;
	}

	/**
	 * Empty location structure.
	 *
	 * @return array{lat:float|null,lng:float|null,address:string,confirmed:bool}
	 */
	public function empty_location() {
		return array(
			'lat'       => null,
			'lng'       => null,
			'address'   => '',
			'confirmed' => false,
		);
	}

	/**
	 * Sanitize a location payload.
	 *
	 * @param array<string, mixed> $data Raw data.
	 * @return array{lat:float|null,lng:float|null,address:string,confirmed:bool}|null Null if invalid coords when present.
	 */
	public function sanitize_location( $data ) {
		if ( ! is_array( $data ) ) {
			return null;
		}

		$lat = isset( $data['lat'] ) ? $data['lat'] : null;
		$lng = isset( $data['lng'] ) ? $data['lng'] : null;

		if ( null === $lat || '' === $lat || null === $lng || '' === $lng ) {
			return $this->empty_location();
		}

		if ( ! $this->security->validate_coordinates( $lat, $lng ) ) {
			return null;
		}

		return array(
			'lat'       => round( (float) $lat, 7 ),
			'lng'       => round( (float) $lng, 7 ),
			'address'   => isset( $data['address'] ) ? sanitize_text_field( $data['address'] ) : '',
			'confirmed' => ! empty( $data['confirmed'] ),
		);
	}

	/**
	 * Ensure WooCommerce session is available.
	 *
	 * @return bool
	 */
	public function ensure_session() {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return false;
		}
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		return true;
	}

	/**
	 * Get location from WC session.
	 *
	 * @return array{lat:float|null,lng:float|null,address:string,confirmed:bool}
	 */
	public function get_session_location() {
		if ( ! $this->ensure_session() ) {
			return $this->empty_location();
		}

		$stored = WC()->session->get( self::SESSION_KEY );
		if ( ! is_array( $stored ) ) {
			return $this->empty_location();
		}

		$clean = $this->sanitize_location( $stored );
		return null === $clean ? $this->empty_location() : $clean;
	}

	/**
	 * Persist location to WC session.
	 *
	 * @param array<string, mixed> $data Location data.
	 * @return bool
	 */
	public function set_session_location( $data ) {
		if ( ! $this->ensure_session() ) {
			return false;
		}

		$clean = $this->sanitize_location( $data );
		if ( null === $clean ) {
			return false;
		}

		WC()->session->set( self::SESSION_KEY, $clean );
		return true;
	}

	/**
	 * Clear session location.
	 *
	 * @return void
	 */
	public function clear_session_location() {
		if ( $this->ensure_session() ) {
			WC()->session->set( self::SESSION_KEY, null );
		}
	}

	/**
	 * Whether session has a confirmed location with valid coords.
	 *
	 * @return bool
	 */
	public function has_confirmed_location() {
		$loc = $this->get_session_location();
		return ! empty( $loc['confirmed'] )
			&& null !== $loc['lat']
			&& null !== $loc['lng']
			&& $this->security->validate_coordinates( $loc['lat'], $loc['lng'] );
	}

	/**
	 * Save location onto a WC order.
	 *
	 * @param WC_Order             $order Order.
	 * @param array<string, mixed> $data  Location.
	 * @return bool
	 */
	public function save_to_order( $order, $data ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}

		$clean = $this->sanitize_location( $data );
		if ( null === $clean || null === $clean['lat'] || null === $clean['lng'] ) {
			return false;
		}

		$order->update_meta_data( self::META_LAT, $clean['lat'] );
		$order->update_meta_data( self::META_LNG, $clean['lng'] );
		$order->update_meta_data( self::META_ADDRESS, $clean['address'] );
		$order->update_meta_data( self::META_CONFIRMED, $clean['confirmed'] ? 'yes' : 'no' );

		if ( ! empty( $data['warehouse_id'] ) ) {
			$order->update_meta_data( self::META_WH_ID, sanitize_key( $data['warehouse_id'] ) );
		}
		if ( isset( $data['warehouse_name'] ) ) {
			$order->update_meta_data( self::META_WH_NAME, sanitize_text_field( $data['warehouse_name'] ) );
		}

		$order->save();

		return true;
	}

	/**
	 * Store selected warehouse in session.
	 *
	 * @param array{id?:string,name?:string}|null $warehouse Warehouse.
	 * @return void
	 */
	public function set_session_warehouse( $warehouse ) {
		if ( ! $this->ensure_session() ) {
			return;
		}
		if ( ! is_array( $warehouse ) ) {
			WC()->session->set( self::SESSION_WAREHOUSE, null );
			return;
		}
		WC()->session->set(
			self::SESSION_WAREHOUSE,
			array(
				'id'   => isset( $warehouse['id'] ) ? sanitize_key( $warehouse['id'] ) : '',
				'name' => isset( $warehouse['name'] ) ? sanitize_text_field( $warehouse['name'] ) : '',
			)
		);
	}

	/**
	 * Get selected warehouse from session.
	 *
	 * @return array{id:string,name:string}
	 */
	public function get_session_warehouse() {
		if ( ! $this->ensure_session() ) {
			return array( 'id' => '', 'name' => '' );
		}
		$w = WC()->session->get( self::SESSION_WAREHOUSE );
		if ( ! is_array( $w ) ) {
			return array( 'id' => '', 'name' => '' );
		}
		return array(
			'id'   => isset( $w['id'] ) ? (string) $w['id'] : '',
			'name' => isset( $w['name'] ) ? (string) $w['name'] : '',
		);
	}

	/**
	 * Read location from order.
	 *
	 * @param WC_Order|int $order Order object or ID.
	 * @return array{lat:float|null,lng:float|null,address:string,confirmed:bool}
	 */
	public function get_from_order( $order ) {
		if ( is_numeric( $order ) ) {
			$order = wc_get_order( absint( $order ) );
		}
		if ( ! $order instanceof WC_Order ) {
			return $this->empty_location();
		}

		$lat = $order->get_meta( self::META_LAT );
		$lng = $order->get_meta( self::META_LNG );

		if ( '' === $lat || '' === $lng ) {
			return $this->empty_location();
		}

		return array(
			'lat'       => (float) $lat,
			'lng'       => (float) $lng,
			'address'   => (string) $order->get_meta( self::META_ADDRESS ),
			'confirmed' => 'yes' === $order->get_meta( self::META_CONFIRMED ),
		);
	}

	/**
	 * Whether order has stored coordinates.
	 *
	 * @param WC_Order|int $order Order.
	 * @return bool
	 */
	public function order_has_location( $order ) {
		$loc = $this->get_from_order( $order );
		return null !== $loc['lat'] && null !== $loc['lng'];
	}
}
