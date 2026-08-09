<?php
/**
 * Debug logger (WooCommerce logger when available).
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Logger
 */
class GeoDelivery_Pro_Logger {

	/**
	 * Log source / channel.
	 *
	 * @var string
	 */
	const SOURCE = 'geodelivery-pro';

	/**
	 * Settings.
	 *
	 * @var GeoDelivery_Pro_Settings
	 */
	private $settings;

	/**
	 * Constructor.
	 *
	 * @param GeoDelivery_Pro_Settings $settings Settings service.
	 */
	public function __construct( GeoDelivery_Pro_Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Log a debug message (only when debug_logging is enabled).
	 *
	 * Never log PII, API keys, full addresses, or order payloads.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Safe context only.
	 * @return void
	 */
	public function debug( $message, $context = array() ) {
		if ( ! $this->settings->is_debug() ) {
			return;
		}
		$this->write( 'debug', $message, $context );
	}

	/**
	 * Log info.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Context.
	 * @return void
	 */
	public function info( $message, $context = array() ) {
		$this->write( 'info', $message, $context );
	}

	/**
	 * Log warning.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Context.
	 * @return void
	 */
	public function warning( $message, $context = array() ) {
		$this->write( 'warning', $message, $context );
	}

	/**
	 * Log error.
	 *
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Context.
	 * @return void
	 */
	public function error( $message, $context = array() ) {
		$this->write( 'error', $message, $context );
	}

	/**
	 * Write to WC logger or error_log fallback.
	 *
	 * @param string               $level   Level.
	 * @param string               $message Message.
	 * @param array<string, mixed> $context Context (scrubbed).
	 * @return void
	 */
	private function write( $level, $message, $context ) {
		$context = $this->scrub( $context );
		$line    = sprintf( '[%s] %s', strtoupper( $level ), $message );

		if ( ! empty( $context ) ) {
			$line .= ' ' . wp_json_encode( $context );
		}

		if ( function_exists( 'wc_get_logger' ) ) {
			$logger = wc_get_logger();
			$logger->log( $level, $line, array( 'source' => self::SOURCE ) );
			return;
		}

		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'GeoDelivery Pro ' . $line );
		}
	}

	/**
	 * Remove potentially sensitive keys from context.
	 *
	 * @param array<string, mixed> $context Context.
	 * @return array<string, mixed>
	 */
	private function scrub( $context ) {
		$blocked = array( 'api_key', 'token', 'password', 'authorization', 'phone', 'email', 'address', 'customer' );
		foreach ( $blocked as $key ) {
			unset( $context[ $key ] );
		}
		return $context;
	}
}
