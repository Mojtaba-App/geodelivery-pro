<?php
/**
 * Autoloader for GeoDelivery Pro classes.
 *
 * Naming: GeoDelivery_Pro_Admin_Menu → includes/admin/class-admin-menu.php
 *          GeoDelivery_Pro_Plugin     → includes/class-plugin.php
 *
 * @package GeoDelivery_Pro
 */

defined( 'ABSPATH' ) || exit;

/**
 * Class GeoDelivery_Pro_Autoloader
 */
class GeoDelivery_Pro_Autoloader {

	/**
	 * Class name prefix.
	 *
	 * @var string
	 */
	const PREFIX = 'GeoDelivery_Pro_';

	/**
	 * Sub-namespace prefix → directory under plugin root.
	 *
	 * @var array<string, string>
	 */
	private static $map = array(
		'Admin_'     => 'includes/admin/',
		'Frontend_'  => 'includes/frontend/',
		'Shipping_'  => 'includes/shipping/',
		'Gis_'       => 'includes/gis/',
		'Providers_' => 'includes/providers/',
		'Routing_'   => 'includes/routing/',
		'Blocks_'    => 'includes/blocks/',
	);

	/**
	 * Register the autoloader with SPL.
	 *
	 * @return void
	 */
	public static function register() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Load a class file when needed.
	 *
	 * @param string $class Class name.
	 * @return void
	 */
	public static function autoload( $class ) {
		if ( 0 !== strpos( $class, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$file     = 'class-' . str_replace( '_', '-', strtolower( $relative ) ) . '.php';
		$dir      = 'includes/';

		foreach ( self::$map as $prefix => $path ) {
			if ( 0 === strpos( $relative, $prefix ) ) {
				$dir = $path;
				break;
			}
		}

		$full_path = GEODELIVERY_PRO_PATH . $dir . $file;

		if ( is_readable( $full_path ) ) {
			require_once $full_path;
			return;
		}

		// Interfaces: GeoDelivery_Pro_Providers_Router → interface-router.php under providers/.
		$iface = 'interface-' . str_replace( '_', '-', strtolower( $relative ) ) . '.php';
		$iface_path = GEODELIVERY_PRO_PATH . $dir . $iface;
		if ( is_readable( $iface_path ) ) {
			require_once $iface_path;
			return;
		}

		// Short interface names: Providers_Router → interface-router.php
		if ( 0 === strpos( $relative, 'Providers_' ) ) {
			$short = substr( $relative, strlen( 'Providers_' ) );
			$short_file = 'interface-' . str_replace( '_', '-', strtolower( $short ) ) . '.php';
			$short_path = GEODELIVERY_PRO_PATH . 'includes/providers/' . $short_file;
			if ( is_readable( $short_path ) ) {
				require_once $short_path;
			}
		}
	}
}
