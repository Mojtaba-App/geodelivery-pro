<?php
/**
 * Secure courier route links (token + TTL).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Routing_Courier_Route
 */
class GeoDelivery_Pro_Routing_Courier_Route {

	/**
	 * Option storing token hashes → route payloads.
	 *
	 * @var string
	 */
	const OPTION_KEY = 'geodelivery_pro_courier_routes';

	/**
	 * Query var / rewrite slug.
	 *
	 * @var string
	 */
	const QUERY_VAR = 'geodelivery_courier_token';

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
	 * Logger.
	 *
	 * @var GeoDelivery_Pro_Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings.
	 * @param GeoDelivery_Pro_Security $security Security.
	 * @param GeoDelivery_Pro_Logger   $logger   Logger.
	 */
	public function __construct(
		GeoDelivery_Pro_Settings $settings,
		GeoDelivery_Pro_Security $security,
		GeoDelivery_Pro_Logger $logger
	) {
		$this->settings = $settings;
		$this->security = $security;
		$this->logger   = $logger;
	}

	/**
	 * Hooks for rewrite + public render.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_rewrite' ) );
		add_filter( 'query_vars', array( $this, 'query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render' ) );
		add_action( 'geodelivery_pro_daily_cleanup', array( $this, 'cleanup_expired' ) );
	}

	/**
	 * Register rewrite rule. Call before flush_rewrite_rules on activate.
	 *
	 * @return void
	 */
	public function register_rewrite() {
		add_rewrite_rule(
			'^geodelivery-courier/([a-f0-9]{32,64})/?$',
			'index.php?' . self::QUERY_VAR . '=$matches[1]',
			'top'
		);
	}

	/**
	 * @param array $vars Vars.
	 * @return array
	 */
	public function query_vars( $vars ) {
		$vars[] = self::QUERY_VAR;
		return $vars;
	}

	/**
	 * Create a courier link for an optimized route.
	 *
	 * @param array $route_payload Public-safe route data.
	 * @return array{token:string,url:string,expires:int}|\WP_Error
	 */
	public function create( array $route_payload ) {
		$token   = $this->security->generate_token( 24 );
		$hash    = $this->hash_token( $token );
		$ttl     = (int) $this->settings->get( 'courier_token_ttl', DAY_IN_SECONDS );
		$expires = time() + max( 300, $ttl );

		$store = $this->all();
		$store[ $hash ] = array(
			'created'  => time(),
			'expires'  => $expires,
			'route'    => $route_payload,
		);
		update_option( self::OPTION_KEY, $store, false );

		$url = home_url( user_trailingslashit( 'geodelivery-courier/' . $token ) );

		return array(
			'token'   => $token,
			'url'     => $url,
			'expires' => $expires,
		);
	}

	/**
	 * Lookup by raw token.
	 *
	 * @param string $token Token.
	 * @return array|null
	 */
	public function get_by_token( $token ) {
		$token = preg_replace( '/[^a-f0-9]/i', '', (string) $token );
		if ( strlen( $token ) < 32 ) {
			return null;
		}
		$hash  = $this->hash_token( $token );
		$store = $this->all();
		if ( empty( $store[ $hash ] ) || ! is_array( $store[ $hash ] ) ) {
			return null;
		}
		$row = $store[ $hash ];
		if ( empty( $row['expires'] ) || (int) $row['expires'] < time() ) {
			return null;
		}
		return $row;
	}

	/**
	 * Render public courier page when query var present.
	 *
	 * @return void
	 */
	public function maybe_render() {
		$token = get_query_var( self::QUERY_VAR );
		if ( ! $token ) {
			return;
		}

		$bucket = $this->security->get_client_ip() . '|courier';
		if ( ! $this->security->rate_limit( $bucket, 60, 60 ) ) {
			status_header( 429 );
			wp_die( esc_html__( 'Too many requests. Please try again later.', 'geodelivery-pro' ), 429 );
		}

		$row = $this->get_by_token( $token );
		if ( ! $row ) {
			status_header( 404 );
			nocache_headers();
			wp_die( esc_html__( 'This courier link is invalid or has expired.', 'geodelivery-pro' ), 404 );
		}

		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		header( 'Referrer-Policy: no-referrer', true );
		header( 'X-Content-Type-Options: nosniff', true );
		status_header( 200 );

		$route   = isset( $row['route'] ) && is_array( $row['route'] ) ? $row['route'] : array();
		$expires = (int) $row['expires'];
		$rtl     = is_rtl();

		$assets = new GeoDelivery_Pro_Assets( $this->settings );
		$map    = $assets->get_map_config();
		$cdn    = $assets->get_leaflet_urls();

		// Standalone minimal template (no theme chrome with widgets).
		include GEODELIVERY_PRO_PATH . 'templates/courier-route.php';
		exit;
	}

	/**
	 * Remove expired tokens.
	 *
	 * @return void
	 */
	public function cleanup_expired() {
		$store = $this->all();
		$now   = time();
		$changed = false;
		foreach ( $store as $hash => $row ) {
			if ( empty( $row['expires'] ) || (int) $row['expires'] < $now ) {
				unset( $store[ $hash ] );
				$changed = true;
			}
		}
		if ( $changed ) {
			update_option( self::OPTION_KEY, $store, false );
		}
	}

	/**
	 * @return array<string, array>
	 */
	private function all() {
		$data = get_option( self::OPTION_KEY, array() );
		return is_array( $data ) ? $data : array();
	}

	/**
	 * Hash token with site salt (never store raw tokens).
	 *
	 * @param string $token Token.
	 * @return string
	 */
	public function hash_token( $token ) {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Mask a phone number for display (keep first 3 + last 3 digits).
	 *
	 * @param string $phone Raw phone.
	 * @return string
	 */
	public static function mask_phone( $phone ) {
		$raw = trim( (string) $phone );
		if ( '' === $raw ) {
			return '';
		}
		$digits = preg_replace( '/\D+/', '', $raw );
		$len    = strlen( $digits );
		if ( $len < 7 ) {
			return $raw;
		}
		$prefix = substr( $digits, 0, 3 );
		$suffix = substr( $digits, -3 );
		$stars  = str_repeat( '*', max( 2, $len - 6 ) );
		return $prefix . $stars . $suffix;
	}

	/**
	 * Digits-only tel: target.
	 *
	 * @param string $phone Phone.
	 * @return string
	 */
	public static function phone_tel( $phone ) {
		return preg_replace( '/\s+/', '', (string) $phone );
	}

	/**
	 * Build public-safe stop payload from WC orders.
	 *
	 * @param array $ordered_stops Optimizer stops with order_id.
	 * @param bool  $mask_phone    Whether to mask displayed phone.
	 * @return array<int, array<string, mixed>>
	 */
	public static function build_public_stops( array $ordered_stops, $mask_phone = true ) {
		$out = array();
		foreach ( $ordered_stops as $stop ) {
			$order_id = isset( $stop['order_id'] ) ? absint( $stop['order_id'] ) : 0;
			$order    = $order_id ? wc_get_order( $order_id ) : false;
			if ( ! $order ) {
				continue;
			}

			$phone_raw = (string) $order->get_billing_phone();
			$phone_show = $mask_phone ? self::mask_phone( $phone_raw ) : $phone_raw;

			$out[] = array(
				'sequence'     => isset( $stop['sequence'] ) ? (int) $stop['sequence'] : 0,
				'order_id'     => $order_id,
				'order_number' => $order->get_order_number(),
				'customer'     => $order->get_formatted_billing_full_name(),
				'phone'        => $phone_show,
				'phone_tel'    => self::phone_tel( $phone_raw ),
				'address'      => (string) $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_ADDRESS ),
				'lat'          => (float) $stop['lat'],
				'lng'          => (float) $stop['lng'],
				'note'         => $order->get_customer_note(),
				'maps'         => array(
					'osm'    => sprintf( 'https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=16/%1$s/%2$s', rawurlencode( (string) $stop['lat'] ), rawurlencode( (string) $stop['lng'] ) ),
					'google' => sprintf( 'https://www.google.com/maps/search/?api=1&query=%1$s,%2$s', rawurlencode( (string) $stop['lat'] ), rawurlencode( (string) $stop['lng'] ) ),
					'waze'   => sprintf( 'https://waze.com/ul?ll=%1$s,%2$s&navigate=yes', rawurlencode( (string) $stop['lat'] ), rawurlencode( (string) $stop['lng'] ) ),
				),
			);
		}
		return $out;
	}
}
