<?php
/**
 * Admin warehouses template.
 *
 * @package GeoDelivery_Pro
 * @var array $warehouses
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap gdp-admin gdp-warehouses" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-store" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'Warehouses', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Manage branches. Shipping uses the nearest warehouse that covers the customer.', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
		<span class="gdp-admin__badge"><?php echo esc_html( (string) count( $warehouses ) ); ?></span>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<div class="gdp-zones__layout">
		<aside class="gdp-card gdp-zones__sidebar">
			<div class="gdp-zones__toolbar">
				<label>
					<span><?php echo esc_html__( 'Name', 'geodelivery-pro' ); ?></span>
					<input type="text" id="gdp-wh-name" class="regular-text" />
				</label>
				<label>
					<span><?php echo esc_html__( 'Address', 'geodelivery-pro' ); ?></span>
					<textarea id="gdp-wh-address" class="large-text" rows="2"></textarea>
				</label>
				<label>
					<span><?php echo esc_html__( 'Latitude', 'geodelivery-pro' ); ?></span>
					<input type="number" step="any" id="gdp-wh-lat" class="regular-text" />
				</label>
				<label>
					<span><?php echo esc_html__( 'Longitude', 'geodelivery-pro' ); ?></span>
					<input type="number" step="any" id="gdp-wh-lng" class="regular-text" />
				</label>
				<label>
					<span><?php echo esc_html__( 'Service radius (km, 0 = use global)', 'geodelivery-pro' ); ?></span>
					<input type="number" step="any" min="0" id="gdp-wh-radius" class="regular-text" value="0" />
				</label>
				<label>
					<span><?php echo esc_html__( 'Priority (tie-break)', 'geodelivery-pro' ); ?></span>
					<input type="number" id="gdp-wh-priority" class="small-text" value="0" />
				</label>
				<label class="gdp-zones__check">
					<input type="checkbox" id="gdp-wh-enabled" checked />
					<?php echo esc_html__( 'Enabled', 'geodelivery-pro' ); ?>
				</label>
			</div>

			<div class="gdp-zones__actions">
				<button type="button" class="button" id="gdp-wh-new"><?php echo esc_html__( 'Add warehouse', 'geodelivery-pro' ); ?></button>
				<button type="button" class="button" id="gdp-wh-apply"><?php echo esc_html__( 'Update selected', 'geodelivery-pro' ); ?></button>
				<button type="button" class="button button-link-delete" id="gdp-wh-delete"><?php echo esc_html__( 'Delete', 'geodelivery-pro' ); ?></button>
				<button type="button" class="button button-primary" id="gdp-wh-save"><?php echo esc_html__( 'Save all', 'geodelivery-pro' ); ?></button>
			</div>

			<p class="description"><?php echo esc_html__( 'Click the map to set or move the selected warehouse marker.', 'geodelivery-pro' ); ?></p>
			<ul id="gdp-wh-list" class="gdp-zones__list"></ul>
			<p id="gdp-wh-status" class="gdp-zones__status" aria-live="polite"></p>
		</aside>

		<div class="gdp-card gdp-zones__map-wrap">
			<div id="gdp-warehouses-map" class="gdp-zones__map" role="application" aria-label="<?php echo esc_attr__( 'Warehouses map', 'geodelivery-pro' ); ?>"></div>
		</div>
	</div>
</div>
