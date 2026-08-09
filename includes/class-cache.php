<?php
/**
 * Transient-based cache for geocoding / routing results.
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Cache
 */
class GeoDelivery_Pro_Cache {

	/**
	 * Key prefix.
	 *
	 * @var string
	 */
	const PREFIX = 'gdp_c_';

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
	 * Whether caching is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return (bool) $this->settings->get( 'cache_enabled', 1 );
	}

	/**
	 * Build a short cache key from a namespace + payload.
	 *
	 * @param string $namespace Namespace (e.g. geocode, route).
	 * @param mixed  $payload   Serializable payload.
	 * @return string
	 */
	public function key( $namespace, $payload ) {
		$hash = md5( $namespace . '|' . wp_json_encode( $payload ) );
		return self::PREFIX . sanitize_key( $namespace ) . '_' . $hash;
	}

	/**
	 * Get cached value.
	 *
	 * @param string $key Cache key.
	 * @return mixed|null Null on miss.
	 */
	public function get( $key ) {
		if ( ! $this->is_enabled() ) {
			return null;
		}
		$value = get_transient( $key );
		return false === $value ? null : $value;
	}

	/**
	 * Store value.
	 *
	 * @param string $key Cache key.
	 * @param mixed  $value Value.
	 * @param int    $ttl TTL seconds.
	 * @return bool
	 */
	public function set( $key, $value, $ttl = HOUR_IN_SECONDS ) {
		if ( ! $this->is_enabled() ) {
			return false;
		}
		$ttl = max( 60, (int) $ttl );
		return set_transient( $key, $value, $ttl );
	}

	/**
	 * Delete a key.
	 *
	 * @param string $key Cache key.
	 * @return bool
	 */
	public function delete( $key ) {
		return delete_transient( $key );
	}

	/**
	 * Best-effort cleanup for expired transients (WP already expires on read).
	 * Reserved for custom cache tables in later versions.
	 *
	 * @return void
	 */
	public function cleanup_expired() {
		/**
		 * Fires on daily cleanup for GeoDelivery Pro cache.
		 *
		 * @param GeoDelivery_Pro_Cache $cache Cache instance.
		 */
		do_action( 'geodelivery_pro_cache_cleanup', $this );
	}

	/**
	 * Flush geocode/routing related transients by scanning options (admin tool).
	 * Use sparingly — scans option names with prefix.
	 *
	 * @return int Number of deleted keys (approx).
	 */
	public function flush_all() {
		global $wpdb;

		$like    = $wpdb->esc_like( '_transient_' . self::PREFIX ) . '%';
		$like_to = $wpdb->esc_like( '_transient_timeout_' . self::PREFIX ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
				$like,
				$like_to
			)
		);

		return (int) $deleted;
	}
}
