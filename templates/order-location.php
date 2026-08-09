<?php
/**
 * Customer order location summary.
 *
 * @package GeoDelivery_Pro
 * @var array{lat:float|null,lng:float|null,address:string,confirmed:bool} $loc
 */

defined( 'ABSPATH' ) || exit;
?>
<section class="woocommerce-columns woocommerce-columns--2 woocommerce-columns--addresses col2-set gdp-order-location addresses">
	<div class="woocommerce-column woocommerce-column--1">
		<h2 class="woocommerce-column__title"><?php echo esc_html__( 'موقعیت تحویل', 'geodelivery-pro' ); ?></h2>
		<address>
			<?php if ( '' !== $loc['address'] ) : ?>
				<?php echo esc_html( $loc['address'] ); ?><br />
			<?php endif; ?>
			<span class="gdp-order-location__coords">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: latitude, 2: longitude */
						__( 'مختصات: %1$s، %2$s', 'geodelivery-pro' ),
						(string) $loc['lat'],
						(string) $loc['lng']
					)
				);
				?>
			</span>
		</address>
	</div>
</section>
