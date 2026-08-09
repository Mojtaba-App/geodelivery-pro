<?php
/**
 * Admin order location panel.
 *
 * @package GeoDelivery_Pro
 * @var WC_Order $order
 * @var array{lat:float|null,lng:float|null,address:string,confirmed:bool} $loc
 */

defined( 'ABSPATH' ) || exit;

$has = null !== $loc['lat'] && null !== $loc['lng'];
$osm = $has
	? sprintf( 'https://www.openstreetmap.org/?mlat=%1$s&mlon=%2$s#map=16/%1$s/%2$s', rawurlencode( (string) $loc['lat'] ), rawurlencode( (string) $loc['lng'] ) )
	: '';
$gmaps = $has
	? sprintf( 'https://www.google.com/maps/search/?api=1&query=%1$s,%2$s', rawurlencode( (string) $loc['lat'] ), rawurlencode( (string) $loc['lng'] ) )
	: '';
$waze = $has
	? sprintf( 'https://waze.com/ul?ll=%1$s,%2$s&navigate=yes', rawurlencode( (string) $loc['lat'] ), rawurlencode( (string) $loc['lng'] ) )
	: '';
?>
<div class="gdp-admin-order-location">
	<h3><?php echo esc_html__( 'Delivery location (GeoDelivery Pro)', 'geodelivery-pro' ); ?></h3>

	<?php if ( ! $has ) : ?>
		<p><em><?php echo esc_html__( 'No map location was saved for this order.', 'geodelivery-pro' ); ?></em></p>
	<?php else : ?>
		<p>
			<strong><?php echo esc_html__( 'Coordinates:', 'geodelivery-pro' ); ?></strong>
			<code><?php echo esc_html( (string) $loc['lat'] . ', ' . (string) $loc['lng'] ); ?></code>
		</p>
		<?php if ( '' !== $loc['address'] ) : ?>
			<p>
				<strong><?php echo esc_html__( 'Address:', 'geodelivery-pro' ); ?></strong>
				<?php echo esc_html( $loc['address'] ); ?>
			</p>
		<?php endif; ?>
		<?php
		$wh_name = $order->get_meta( GeoDelivery_Pro_Frontend_Location::META_WH_NAME );
		if ( $wh_name ) :
			?>
			<p>
				<strong><?php echo esc_html__( 'Warehouse:', 'geodelivery-pro' ); ?></strong>
				<?php echo esc_html( (string) $wh_name ); ?>
			</p>
		<?php endif; ?>
		<p class="gdp-admin-order-location__links">
			<a class="button" href="<?php echo esc_url( $osm ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'OpenStreetMap', 'geodelivery-pro' ); ?></a>
			<a class="button" href="<?php echo esc_url( $gmaps ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Google Maps', 'geodelivery-pro' ); ?></a>
			<a class="button" href="<?php echo esc_url( $waze ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Waze', 'geodelivery-pro' ); ?></a>
		</p>
		<div id="gdp-admin-order-map" class="gdp-admin-order-location__map" style="height:260px;margin-top:10px;"></div>
	<?php endif; ?>
</div>
