<?php
/**
 * Admin zones editor template.
 *
 * @package GeoDelivery_Pro
 * @var array $zones
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap gdp-admin gdp-zones" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-location" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'Delivery Zones', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Draw polygons or circles. Green = free, yellow = surcharge, red = forbidden, blue = normal.', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
		<span class="gdp-admin__badge"><?php echo esc_html( sprintf( /* translators: %d: zone count */ _n( '%d zone', '%d zones', count( $zones ), 'geodelivery-pro' ), count( $zones ) ) ); ?></span>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<div class="gdp-zones__layout">
		<aside class="gdp-card gdp-zones__sidebar">
			<div class="gdp-zones__toolbar">
				<label>
					<span><?php echo esc_html__( 'Name', 'geodelivery-pro' ); ?></span>
					<input type="text" id="gdp-zone-name" class="regular-text" />
				</label>
				<label>
					<span><?php echo esc_html__( 'Type', 'geodelivery-pro' ); ?></span>
					<select id="gdp-zone-type">
						<option value="normal"><?php echo esc_html__( 'Normal / allowed', 'geodelivery-pro' ); ?></option>
						<option value="free"><?php echo esc_html__( 'Free shipping', 'geodelivery-pro' ); ?></option>
						<option value="surcharge"><?php echo esc_html__( 'Surcharge', 'geodelivery-pro' ); ?></option>
						<option value="forbidden"><?php echo esc_html__( 'Forbidden', 'geodelivery-pro' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php echo esc_html__( 'Priority', 'geodelivery-pro' ); ?></span>
					<input type="number" id="gdp-zone-priority" value="10" min="0" max="1000" class="small-text" />
				</label>
				<label id="gdp-zone-surcharge-wrap">
					<span><?php echo esc_html__( 'Surcharge amount', 'geodelivery-pro' ); ?></span>
					<input type="number" id="gdp-zone-surcharge" value="0" min="0" step="any" class="regular-text" />
				</label>
				<label>
					<span><?php echo esc_html__( 'Checkout message', 'geodelivery-pro' ); ?></span>
					<input type="text" id="gdp-zone-message" class="regular-text" placeholder="<?php echo esc_attr__( 'Optional custom message', 'geodelivery-pro' ); ?>" />
				</label>
				<label class="gdp-zones__check">
					<input type="checkbox" id="gdp-zone-enabled" checked />
					<?php echo esc_html__( 'Enabled', 'geodelivery-pro' ); ?>
				</label>
			</div>

			<div class="gdp-zones__actions">
				<button type="button" class="button" id="gdp-zone-apply"><?php echo esc_html__( 'Apply to selected shape', 'geodelivery-pro' ); ?></button>
				<button type="button" class="button button-link-delete" id="gdp-zone-delete"><?php echo esc_html__( 'Delete selected', 'geodelivery-pro' ); ?></button>
				<button type="button" class="button button-primary" id="gdp-zone-save"><?php echo esc_html__( 'Save all zones', 'geodelivery-pro' ); ?></button>
			</div>

			<p class="description"><?php echo esc_html__( 'Use the map toolbar to draw a polygon or circle, then set properties and Save.', 'geodelivery-pro' ); ?></p>

			<ul id="gdp-zone-list" class="gdp-zones__list"></ul>
			<p id="gdp-zone-status" class="gdp-zones__status" aria-live="polite"></p>
		</aside>

		<div class="gdp-card gdp-zones__map-wrap">
			<div id="gdp-zones-map" class="gdp-zones__map" role="application" aria-label="<?php echo esc_attr__( 'Zones map', 'geodelivery-pro' ); ?>"></div>
			<div class="gdp-zones__legend">
				<span><i style="background:#1b7f4a"></i> <?php echo esc_html__( 'Free', 'geodelivery-pro' ); ?></span>
				<span><i style="background:#ca8a04"></i> <?php echo esc_html__( 'Surcharge', 'geodelivery-pro' ); ?></span>
				<span><i style="background:#b42318"></i> <?php echo esc_html__( 'Forbidden', 'geodelivery-pro' ); ?></span>
				<span><i style="background:#2563eb"></i> <?php echo esc_html__( 'Normal', 'geodelivery-pro' ); ?></span>
			</div>
		</div>
	</div>
</div>
