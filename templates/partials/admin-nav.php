<?php
/**
 * Shared top navigation for GeoDelivery admin screens.
 *
 * @package GeoDelivery_Pro
 * @var string $current Optional current page slug override.
 */

defined( 'ABSPATH' ) || exit;

$current = isset( $current ) ? $current : ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'geodelivery-pro' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended

$items = array(
	array(
		'page'  => 'geodelivery-pro',
		'label' => __( 'Settings', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-warehouses',
		'label' => __( 'Warehouses', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-zones',
		'label' => __( 'Zones', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-courier',
		'label' => __( 'Courier', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-tools',
		'label' => __( 'Tools', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-status',
		'label' => __( 'System Status', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-onboarding',
		'label' => __( 'Setup Wizard', 'geodelivery-pro' ),
	),
	array(
		'page'  => 'geodelivery-pro-help',
		'label' => __( 'Help & Docs', 'geodelivery-pro' ),
	),
);
?>
<nav class="gdp-admin__subnav" aria-label="<?php echo esc_attr__( 'GeoDelivery sections', 'geodelivery-pro' ); ?>">
	<?php foreach ( $items as $item ) : ?>
		<?php
		$url   = admin_url( 'admin.php?page=' . $item['page'] );
		$class = ( $current === $item['page'] ) ? 'gdp-admin__subnav-link is-active' : 'gdp-admin__subnav-link';
		?>
		<a class="<?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( $url ); ?>">
			<?php echo esc_html( $item['label'] ); ?>
		</a>
	<?php endforeach; ?>
</nav>
