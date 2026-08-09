<?php
/**
 * Security helpers: nonces, capabilities, coordinate validation, rate limiting.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Security
 */
class GeoDelivery_Pro_Security {

	/**
	 * Nonce action for admin settings forms.
	 *
	 * @var string
	 */
	const NONCE_ADMIN = 'geodelivery_pro_admin';

	/**
	 * Nonce action for checkout / public AJAX (Milestone 2+).
	 *
	 * @var string
	 */
	const NONCE_CHECKOUT = 'geodelivery_pro_checkout';

	/**
	 * Capability required to manage plugin settings.
	 *
	 * @var string
	 */
	const CAP_MANAGE = 'manage_woocommerce';

	/**
	 * Init security-related filters/hooks.
	 *
	 * @return void
	 */
	public function init() {
		// Reserved for REST rate-limit middleware in later milestones.
	}

	/**
	 * Verify admin capability.
	 *
	 * @param bool $die Whether to wp_die on failure.
	 * @return bool
	 */
	public function current_user_can_manage( $die = false ) {
		$allowed = current_user_can( self::CAP_MANAGE );
		if ( ! $allowed && $die ) {
			wp_die(
				esc_html__( 'You do not have permission to manage GeoDelivery Pro.', 'geodelivery-pro' ),
				esc_html__( 'Forbidden', 'geodelivery-pro' ),
				array( 'response' => 403 )
			);
		}
		return $allowed;
	}

	/**
	 * Create an admin nonce field HTML.
	 *
	 * @return void
	 */
	public function nonce_field_admin() {
		wp_nonce_field( self::NONCE_ADMIN, 'geodelivery_pro_nonce' );
	}

	/**
	 * Verify admin nonce from POST/REQUEST.
	 *
	 * @param string|null $nonce Nonce value; defaults to request.
	 * @return bool
	 */
	public function verify_admin_nonce( $nonce = null ) {
		if ( null === $nonce ) {
			$nonce = isset( $_REQUEST['geodelivery_pro_nonce'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				? sanitize_text_field( wp_unslash( $_REQUEST['geodelivery_pro_nonce'] ) )
				: '';
		}
		return (bool) wp_verify_nonce( $nonce, self::NONCE_ADMIN );
	}

	/**
	 * Create checkout nonce for JS localization.
	 *
	 * @return string
	 */
	public function create_checkout_nonce() {
		return wp_create_nonce( self::NONCE_CHECKOUT );
	}

	/**
	 * Verify checkout AJAX nonce.
	 *
	 * @param string|null $nonce Nonce.
	 * @return bool
	 */
	public function verify_checkout_nonce( $nonce = null ) {
		if ( null === $nonce ) {
			$nonce = isset( $_REQUEST['nonce'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				? sanitize_text_field( wp_unslash( $_REQUEST['nonce'] ) )
				: '';
		}
		return (bool) wp_verify_nonce( $nonce, self::NONCE_CHECKOUT );
	}

	/**
	 * Validate geographic coordinates.
	 *
	 * @param mixed $lat Latitude.
	 * @param mixed $lng Longitude.
	 * @return bool
	 */
	public function validate_coordinates( $lat, $lng ) {
		if ( ! is_numeric( $lat ) || ! is_numeric( $lng ) ) {
			return false;
		}
		$lat = (float) $lat;
		$lng = (float) $lng;
		return ( $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180 );
	}

	/**
	 * Simple transient-based rate limit.
	 *
	 * @param string $bucket Unique bucket key (e.g. IP + action).
	 * @param int    $max    Max hits.
	 * @param int    $window Window in seconds.
	 * @return bool True if allowed, false if rate-limited.
	 */
	public function rate_limit( $bucket, $max = 30, $window = 60 ) {
		$key   = 'gdp_rl_' . md5( $bucket );
		$count = (int) get_transient( $key );

		if ( $count >= $max ) {
			return false;
		}

		set_transient( $key, $count + 1, $window );
		return true;
	}

	/**
	 * Client IP for rate limiting (best-effort, not for auth).
	 *
	 * @return string
	 */
	public function get_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
		return $ip;
	}

	/**
	 * Generate a cryptographically strong token (courier links later).
	 *
	 * @param int $bytes Entropy bytes.
	 * @return string Hex token.
	 */
	public function generate_token( $bytes = 32 ) {
		try {
			return bin2hex( random_bytes( $bytes ) );
		} catch ( Exception $e ) {
			return hash( 'sha256', wp_generate_password( 64, true, true ) . microtime( true ) );
		}
	}

	/**
	 * Whether a URL is safe for server-side outbound HTTP (SSRF hardening).
	 *
	 * Requires http(s), public host, and rejects loopback / private / link-local IPs.
	 *
	 * @param string $url URL.
	 * @return bool
	 */
	public function is_safe_outbound_url( $url ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return false;
		}

		$parts = wp_parse_url( $url );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return false;
		}

		$scheme = strtolower( (string) $parts['scheme'] );
		if ( ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
			return false;
		}

		$host = strtolower( (string) $parts['host'] );
		if ( in_array( $host, array( 'localhost', 'localhost.localdomain', '0.0.0.0' ), true ) ) {
			return false;
		}

		// Block obvious internal hostnames.
		if ( preg_match( '/\.(local|internal|lan|localhost)$/', $host ) ) {
			return false;
		}

		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			return $this->is_public_ip( $host );
		}

		// Resolve hostname when possible; fail closed if it resolves only to private IPs.
		if ( function_exists( 'gethostbynamel' ) ) {
			$ips = @gethostbynamel( $host ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			if ( is_array( $ips ) && ! empty( $ips ) ) {
				foreach ( $ips as $ip ) {
					if ( ! $this->is_public_ip( $ip ) ) {
						return false;
					}
				}
			}
		}

		return true;
	}

	/**
	 * Sanitize outbound service URL; fall back when unsafe.
	 *
	 * @param string $url      Candidate URL.
	 * @param string $fallback Safe default.
	 * @return string
	 */
	public function sanitize_outbound_url( $url, $fallback ) {
		$clean = esc_url_raw( (string) $url );
		if ( $clean && $this->is_safe_outbound_url( $clean ) ) {
			return untrailingslashit( $clean );
		}
		$fallback = esc_url_raw( (string) $fallback );
		return $fallback ? untrailingslashit( $fallback ) : '';
	}

	/**
	 * Public routable IP (IPv4/IPv6) — not private/reserved.
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	private function is_public_ip( $ip ) {
		return (bool) filter_var(
			$ip,
			FILTER_VALIDATE_IP,
			FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
		);
	}
}
