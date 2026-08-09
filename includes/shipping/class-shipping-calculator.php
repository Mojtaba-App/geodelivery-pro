<?php
/**
 * Shipping cost calculator (fixed / haversine / OSRM).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Shipping_Calculator
 */
class GeoDelivery_Pro_Shipping_Calculator {

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Cache.
	 *
	 * @var GeoDelivery_Pro_Cache|null
	 */
	private $cache;

	/**
	 * Warehouse manager.
	 *
	 * @var GeoDelivery_Pro_Gis_Warehouse_Manager|null
	 */
	private $warehouses;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings  $settings Settings.
	 * @param GeoDelivery_Pro_Logger    $logger   Logger.
	 * @param GeoDelivery_Pro_Cache|null $cache   Cache (required for OSRM).
	 */
	public function __construct( GeoDelivery_Pro_Settings $settings, GeoDelivery_Pro_Logger $logger, GeoDelivery_Pro_Cache $cache = null ) {
		$this->settings   = $settings;
		$this->logger     = $logger;
		$this->cache      = $cache;
		$this->warehouses = new GeoDelivery_Pro_Gis_Warehouse_Manager( $settings );
	}

	/**
	 * Warehouse origin point from settings (legacy single).
	 *
	 * @return array{lat:float,lng:float}|null
	 */
	public function get_warehouse_point() {
		return GeoDelivery_Pro_Gis_Coordinates::point(
			$this->settings->get( 'warehouse_lat' ),
			$this->settings->get( 'warehouse_lng' )
		);
	}

	/**
	 * Calculate shipping for a customer location.
	 *
	 * @param array{lat:float,lng:float} $destination Customer point.
	 * @param float                      $cart_subtotal Cart subtotal (for free shipping threshold).
	 * @return array{
	 *   available:bool,
	 *   cost:float,
	 *   distance_km:float,
	 *   distance_display:float,
	 *   duration_s:float,
	 *   unit:string,
	 *   mode:string,
	 *   reason:string,
	 *   label_suffix:string,
	 *   used_fallback:bool,
	 *   warehouse_id:string,
	 *   warehouse_name:string
	 * }
	 */
	public function calculate( array $destination, $cart_subtotal = 0.0 ) {
		$mode   = (string) $this->settings->get( 'shipping_mode', 'haversine' );
		$unit   = (string) $this->settings->get( 'measurement_unit', 'km' );
		$result = array(
			'available'        => false,
			'cost'             => 0.0,
			'distance_km'      => 0.0,
			'distance_display' => 0.0,
			'duration_s'       => 0.0,
			'unit'             => $unit,
			'mode'             => $mode,
			'reason'           => '',
			'label_suffix'     => '',
			'used_fallback'    => false,
			'warehouse_id'     => '',
			'warehouse_name'   => '',
		);

		if ( ! isset( $destination['lat'], $destination['lng'] ) ) {
			$result['reason'] = 'missing_destination';
			return $result;
		}

		$dest = GeoDelivery_Pro_Gis_Coordinates::point( $destination['lat'], $destination['lng'] );
		if ( ! $dest ) {
			$result['reason'] = 'invalid_destination';
			return $result;
		}

		$global_radius = (float) $this->settings->get( 'service_radius_km', 15 );
		$nearest       = $this->warehouses->find_nearest( $dest['lat'], $dest['lng'], $global_radius );

		if ( ! $nearest ) {
			// Distinguish empty catalog vs out of all radii.
			if ( empty( $this->warehouses->all( true ) ) ) {
				$legacy = $this->get_warehouse_point();
				if ( ! $legacy ) {
					$result['reason'] = 'invalid_warehouse';
					$this->logger->warning( 'Shipping blocked: no warehouses configured.' );
					return $result;
				}
				$straight = GeoDelivery_Pro_Gis_Haversine::between( $legacy, $dest );
				if ( $global_radius > 0 && $straight > $global_radius ) {
					$result['distance_km']      = $straight;
					$result['distance_display'] = $this->to_display_unit( $straight, $unit );
					$result['reason']           = 'outside_radius';
					return $result;
				}
				$origin = $legacy;
				$result['warehouse_name'] = (string) $this->settings->get( 'warehouse_name', '' );
			} else {
				$result['reason'] = 'outside_radius';
				$result['zone_message'] = __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' );
				return $result;
			}
		} else {
			$origin = GeoDelivery_Pro_Gis_Coordinates::point(
				$nearest['warehouse']['lat'],
				$nearest['warehouse']['lng']
			);
			if ( ! $origin ) {
				$result['reason'] = 'invalid_warehouse';
				return $result;
			}
			$result['warehouse_id']   = $nearest['warehouse']['id'];
			$result['warehouse_name'] = $nearest['warehouse']['name'];
		}

		$result['zone_id']      = '';
		$result['zone_type']    = '';
		$result['zone_message'] = '';

		$zone_mgr     = new GeoDelivery_Pro_Gis_Zone_Manager();
		$zones_on     = (bool) $this->settings->get( 'zones_enabled', 1 );
		$zone_match   = null;
		$require_zone = (bool) $this->settings->get( 'zones_require_match', 0 )
			|| in_array( $mode, array( 'zone', 'polygon' ), true );

		if ( $zones_on ) {
			$zone_match = $zone_mgr->find_match( $dest['lat'], $dest['lng'] );
			if ( $zone_match ) {
				$result['zone_id']      = $zone_match['id'];
				$result['zone_type']    = $zone_match['type'];
				$result['zone_message'] = ! empty( $zone_match['message'] ) ? $zone_match['message'] : '';

				if ( 'forbidden' === $zone_match['type'] ) {
					$result['reason'] = 'zone_forbidden';
					if ( '' === $result['zone_message'] ) {
						$result['zone_message'] = __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' );
					}
					return $result;
				}
			} elseif ( $require_zone ) {
				$result['reason']       = 'zone_required';
				$result['zone_message'] = __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' );
				return $result;
			}
		}

		$straight_km = GeoDelivery_Pro_Gis_Haversine::between( $origin, $dest );

		// Free zone short-circuit (before distance billing).
		if ( $zone_match && 'free' === $zone_match['type'] ) {
			$result['available']        = true;
			$result['cost']             = 0.0;
			$result['distance_km']      = $straight_km;
			$result['distance_display'] = $this->to_display_unit( $straight_km, $unit );
			$result['reason']           = 'zone_free';
			$result['label_suffix']     = $this->format_distance_suffix( $result['distance_display'], $unit );
			if ( '' === $result['zone_message'] ) {
				$result['zone_message'] = __( 'موقعیت شما شامل ارسال رایگان است', 'geodelivery-pro' );
			}
			return apply_filters( 'geodelivery_pro_shipping_calculate', $result, $destination, $cart_subtotal );
		}

		$distance_mode = $mode;
		if ( in_array( $mode, array( 'zone', 'polygon', 'hybrid' ), true ) ) {
			$distance_mode = 'haversine';
		}

		$distance_meta = $this->resolve_billable_distance( $distance_mode, $origin, $dest, $straight_km );
		$distance_km   = $distance_meta['distance_km'];
		$duration_s    = $distance_meta['duration_s'];
		$used_fallback = $distance_meta['used_fallback'];
		$bill_mode     = $distance_meta['bill_mode'];

		$result['distance_km']      = $distance_km;
		$result['duration_s']       = $duration_s;
		$result['distance_display'] = $this->to_display_unit( $distance_km, $unit );
		$result['used_fallback']    = $used_fallback;
		$result['mode']             = $bill_mode;

		$free_min = (float) $this->settings->get( 'free_shipping_min_cart', 0 );
		if ( $free_min > 0 && (float) $cart_subtotal >= $free_min ) {
			$result['available']    = true;
			$result['cost']         = 0.0;
			$result['reason']       = 'free_cart';
			$result['label_suffix'] = $this->format_distance_suffix( $result['distance_display'], $unit );
			return $result;
		}

		if ( ! empty( $distance_meta['use_flat_fallback'] ) ) {
			$cost = (float) $this->settings->get( 'fallback_fee', 0 );
			$cost = $this->apply_bounds( max( 0, $cost ) );

			$result['available']    = true;
			$result['cost']         = $cost;
			$result['reason']       = 'fallback_fee';
			$result['label_suffix'] = $this->format_distance_suffix( $result['distance_display'], $unit );
			return apply_filters( 'geodelivery_pro_shipping_calculate', $result, $destination, $cart_subtotal );
		}

		$cost = $this->compute_cost( $bill_mode, $distance_km );

		if ( $zone_match && 'surcharge' === $zone_match['type'] ) {
			$cost += (float) $zone_match['surcharge'];
			$result['reason'] = 'zone_surcharge';
			if ( '' === $result['zone_message'] ) {
				$result['zone_message'] = __( 'این محدوده شامل هزینه ارسال اضافی است', 'geodelivery-pro' );
			}
		}

		$cost = $this->apply_bounds( $cost );

		$result['available'] = true;
		$result['cost']      = $cost;
		if ( empty( $result['reason'] ) ) {
			$result['reason'] = $used_fallback ? 'haversine_fallback' : 'ok';
		}
		$result['label_suffix'] = $this->format_distance_suffix( $result['distance_display'], $unit );

		/**
		 * Filter calculated shipping result.
		 *
		 * @param array                      $result        Result.
		 * @param array{lat:float,lng:float} $destination   Destination.
		 * @param float                      $cart_subtotal Cart subtotal.
		 */
		return apply_filters( 'geodelivery_pro_shipping_calculate', $result, $destination, $cart_subtotal );
	}

	/**
	 * Whether a destination is serviceable (radius / zones / warehouse).
	 *
	 * Radius and zone rules run before road routing, so this does not depend
	 * on OSRM availability for eligibility.
	 *
	 * @param float $lat Latitude.
	 * @param float $lng Longitude.
	 * @return array{ok:bool,reason:string,message:string,result:array}
	 */
	public function evaluate_serviceability( $lat, $lng ) {
		$result = $this->calculate(
			array(
				'lat' => (float) $lat,
				'lng' => (float) $lng,
			),
			0
		);

		$ok = ! empty( $result['available'] );
		return array(
			'ok'      => $ok,
			'reason'  => isset( $result['reason'] ) ? (string) $result['reason'] : '',
			'message' => $ok ? '' : $this->message_for_reason( $result ),
			'result'  => $result,
		);
	}

	/**
	 * Customer-facing message for an unavailable calculate() result.
	 *
	 * @param array $result Calculator result.
	 * @return string
	 */
	public function message_for_reason( array $result ) {
		if ( ! empty( $result['zone_message'] ) ) {
			return (string) $result['zone_message'];
		}

		$reason = isset( $result['reason'] ) ? (string) $result['reason'] : '';
		switch ( $reason ) {
			case 'zone_forbidden':
			case 'zone_required':
			case 'outside_radius':
				return __( 'موقعیت شما خارج از محدوده ارسال است', 'geodelivery-pro' );
			case 'invalid_warehouse':
				return __( 'پیکربندی انبار ناقص است. با فروشگاه تماس بگیرید.', 'geodelivery-pro' );
			default:
				return __( 'ارسال به این موقعیت امکان‌پذیر نیست.', 'geodelivery-pro' );
		}
	}

	/**
	 * Resolve distance used for billing.
	 *
	 * @param string                     $mode        Mode.
	 * @param array{lat:float,lng:float} $origin      Origin.
	 * @param array{lat:float,lng:float} $dest        Destination.
	 * @param float                      $straight_km Haversine km.
	 * @return array{distance_km:float,duration_s:float,used_fallback:bool,bill_mode:string,use_flat_fallback:bool}
	 */
	private function resolve_billable_distance( $mode, array $origin, array $dest, $straight_km ) {
		$out = array(
			'distance_km'       => $straight_km,
			'duration_s'        => 0.0,
			'used_fallback'     => false,
			'bill_mode'         => $mode,
			'use_flat_fallback' => false,
		);

		if ( 'fixed' === $mode ) {
			$out['bill_mode'] = 'fixed';
			return $out;
		}

		if ( 'osrm' !== $mode ) {
			$out['bill_mode'] = 'haversine';
			return $out;
		}

		if ( ! $this->cache ) {
			$this->logger->warning( 'OSRM mode without cache service; using Haversine.' );
			$out['used_fallback'] = true;
			$out['bill_mode']     = 'haversine';
			return $out;
		}

		$router = GeoDelivery_Pro_Providers_Factory::router( $this->settings, $this->cache, $this->logger );
		$route  = $router->route( $origin, $dest );

		if ( is_wp_error( $route ) ) {
			$this->logger->warning(
				'OSRM failed; applying fallback.',
				array( 'code' => $route->get_error_code() )
			);

			$fallback_fee = (float) $this->settings->get( 'fallback_fee', 0 );
			if ( $fallback_fee > 0 ) {
				$out['used_fallback']     = true;
				$out['use_flat_fallback'] = true;
				$out['bill_mode']         = 'fallback';
				// Keep straight-line for label context.
				return $out;
			}

			$out['used_fallback'] = true;
			$out['bill_mode']     = 'haversine';
			return $out;
		}

		$out['distance_km'] = ( (float) $route['distance_m'] ) / 1000.0;
		$out['duration_s']  = isset( $route['duration_s'] ) ? (float) $route['duration_s'] : 0.0;
		$out['bill_mode']   = 'osrm';
		return $out;
	}

	/**
	 * Raw cost before min/max clamp.
	 *
	 * @param string $mode        Shipping mode / bill mode.
	 * @param float  $distance_km Distance km.
	 * @return float
	 */
	private function compute_cost( $mode, $distance_km ) {
		$base   = (float) $this->settings->get( 'base_fee', 0 );
		$per_km = (float) $this->settings->get( 'per_km_fee', 0 );

		if ( 'fixed' === $mode ) {
			return max( 0, $base );
		}

		return max( 0, $base + ( $distance_km * $per_km ) );
	}

	/**
	 * Apply min/max fee bounds.
	 *
	 * @param float $cost Cost.
	 * @return float
	 */
	private function apply_bounds( $cost ) {
		$min = (float) $this->settings->get( 'min_fee', 0 );
		$max = (float) $this->settings->get( 'max_fee', 0 );

		if ( $min > 0 && $cost < $min ) {
			$cost = $min;
		}
		if ( $max > 0 && $cost > $max ) {
			$cost = $max;
		}

		$decimals = function_exists( 'wc_get_price_decimals' ) ? wc_get_price_decimals() : 2;
		return round( (float) $cost, $decimals );
	}

	/**
	 * Convert km to display unit.
	 *
	 * @param float  $km   Kilometers.
	 * @param string $unit km|mi.
	 * @return float
	 */
	private function to_display_unit( $km, $unit ) {
		return ( 'mi' === $unit )
			? GeoDelivery_Pro_Gis_Coordinates::km_to_miles( $km )
			: (float) $km;
	}

	/**
	 * Human-readable distance for rate label.
	 *
	 * @param float  $distance Distance in display unit.
	 * @param string $unit     km|mi.
	 * @return string
	 */
	private function format_distance_suffix( $distance, $unit ) {
		$rounded = round( (float) $distance, 1 );
		if ( 'mi' === $unit ) {
			return sprintf(
				/* translators: %s: distance in miles */
				__( '(%s mi)', 'geodelivery-pro' ),
				$rounded
			);
		}
		return sprintf(
			/* translators: %s: distance in kilometers */
			__( '(%s km)', 'geodelivery-pro' ),
			$rounded
		);
	}
}
