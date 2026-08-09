<?php
/**
 * Admin courier planner template.
 *
 * @package GeoDelivery_Pro
 * @var array $orders
 * @var array $warehouses
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap gdp-admin gdp-courier" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-car" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'Courier Routes', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Select orders with map pins, optimize stop order, share a secure courier link.', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<div class="gdp-zones__layout">
		<aside class="gdp-card gdp-zones__sidebar">
			<label>
				<span><?php echo esc_html__( 'Start warehouse', 'geodelivery-pro' ); ?></span>
				<select id="gdp-courier-warehouse" class="regular-text">
					<?php foreach ( $warehouses as $w ) : ?>
						<option value="<?php echo esc_attr( $w['id'] ); ?>">
							<?php echo esc_html( $w['name'] ); ?>
						</option>
					<?php endforeach; ?>
					<?php if ( empty( $warehouses ) ) : ?>
						<option value=""><?php echo esc_html__( 'Default warehouse', 'geodelivery-pro' ); ?></option>
					<?php endif; ?>
				</select>
			</label>

			<p class="description" style="margin-top:0.75rem;"><?php echo esc_html__( 'Orders with saved delivery coordinates:', 'geodelivery-pro' ); ?></p>
			<ul id="gdp-courier-orders" class="gdp-zones__list">
				<?php if ( empty( $orders ) ) : ?>
					<li class="gdp-zones__item"><?php echo esc_html__( 'No eligible orders found.', 'geodelivery-pro' ); ?></li>
				<?php else : ?>
					<?php foreach ( $orders as $o ) : ?>
						<li class="gdp-zones__item">
							<label class="gdp-zones__check" style="width:100%;">
								<input type="checkbox" class="gdp-courier-order" value="<?php echo esc_attr( (string) $o['id'] ); ?>"
									data-lat="<?php echo esc_attr( (string) $o['lat'] ); ?>"
									data-lng="<?php echo esc_attr( (string) $o['lng'] ); ?>"
									data-label="<?php echo esc_attr( '#' . $o['number'] ); ?>" />
								<span>
									#<?php echo esc_html( (string) $o['number'] ); ?> — <?php echo esc_html( $o['name'] ); ?>
									<small>(<?php echo esc_html( $o['status'] ); ?>)</small>
								</span>
							</label>
						</li>
					<?php endforeach; ?>
				<?php endif; ?>
			</ul>

			<div class="gdp-zones__actions" style="margin-top:0.75rem;">
				<button type="button" class="button button-primary" id="gdp-courier-optimize"><?php echo esc_html__( 'Optimize & create link', 'geodelivery-pro' ); ?></button>
			</div>

			<div id="gdp-courier-result" class="gdp-courier__result" hidden>
				<p><strong><?php echo esc_html__( 'Courier link', 'geodelivery-pro' ); ?></strong></p>
				<input type="text" class="large-text" id="gdp-courier-url" readonly />
				<p class="description" id="gdp-courier-meta"></p>
				<button type="button" class="button" id="gdp-courier-copy"><?php echo esc_html__( 'Copy link', 'geodelivery-pro' ); ?></button>
				<ol id="gdp-courier-sequence" class="gdp-courier__sequence"></ol>
			</div>
			<p id="gdp-courier-status" class="gdp-zones__status" aria-live="polite"></p>
		</aside>

		<div class="gdp-card gdp-zones__map-wrap">
			<div id="gdp-courier-map" class="gdp-zones__map" role="application" aria-label="<?php echo esc_attr__( 'Courier map', 'geodelivery-pro' ); ?>"></div>
		</div>
	</div>
</div>
