<?php
/**
 * Admin settings page template.
 *
 * Variables expected: $current_tab, $tabs, $options, $this (settings page instance available via include scope — use locals).
 *
 * @package GeoDelivery_Pro
 * @var string               $current_tab
 * @var array<string,string> $tabs
 * @var array<string,mixed>  $options
 */

defined( 'ABSPATH' ) || exit;

$option_key = GeoDelivery_Pro_Settings::OPTION_KEY;
?>
<div class="wrap gdp-admin" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-location-alt" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'GeoDelivery Pro', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Map-based delivery for WooCommerce', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
		<span class="gdp-admin__badge"><?php echo esc_html( 'v' . GEODELIVERY_PRO_VERSION ); ?></span>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<p class="gdp-admin__quick-links">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-help' ) ); ?>"><?php echo esc_html__( 'Help & Docs', 'geodelivery-pro' ); ?></a>
		·
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-onboarding' ) ); ?>"><?php echo esc_html__( 'Setup Wizard', 'geodelivery-pro' ); ?></a>
		·
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-status' ) ); ?>"><?php echo esc_html__( 'System Status', 'geodelivery-pro' ); ?></a>
	</p>

	<nav class="gdp-admin__tabs" aria-label="<?php echo esc_attr__( 'Settings tabs', 'geodelivery-pro' ); ?>">
		<?php foreach ( $tabs as $slug => $label ) : ?>
			<?php
			$url   = add_query_arg(
				array(
					'page' => 'geodelivery-pro',
					'tab'  => $slug,
				),
				admin_url( 'admin.php' )
			);
			$class = ( $slug === $current_tab ) ? 'gdp-admin__tab is-active' : 'gdp-admin__tab';
			?>
			<a class="<?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( $url ); ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</nav>

	<?php settings_errors( 'geodelivery_pro_settings_group' ); ?>

	<form method="post" action="options.php" class="gdp-admin__form">
		<?php
		settings_fields( 'geodelivery_pro_settings_group' );
		?>

		<div class="gdp-admin__panel">
			<?php if ( 'general' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'General', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc"><?php echo esc_html__( 'Enable the plugin and choose global behaviour.', 'geodelivery-pro' ); ?></p>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Enable plugin', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[enabled]" value="1" <?php checked( ! empty( $options['enabled'] ) ); ?> />
									<?php echo esc_html__( 'Activate GeoDelivery Pro features', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Measurement unit', 'geodelivery-pro' ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $option_key ); ?>[measurement_unit]">
									<option value="km" <?php selected( $options['measurement_unit'], 'km' ); ?>><?php echo esc_html__( 'Kilometers', 'geodelivery-pro' ); ?></option>
									<option value="mi" <?php selected( $options['measurement_unit'], 'mi' ); ?>><?php echo esc_html__( 'Miles', 'geodelivery-pro' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'RTL mode', 'geodelivery-pro' ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $option_key ); ?>[rtl_mode]">
									<option value="auto" <?php selected( $options['rtl_mode'], 'auto' ); ?>><?php echo esc_html__( 'Auto (follow locale)', 'geodelivery-pro' ); ?></option>
									<option value="force_rtl" <?php selected( $options['rtl_mode'], 'force_rtl' ); ?>><?php echo esc_html__( 'Force RTL', 'geodelivery-pro' ); ?></option>
									<option value="force_ltr" <?php selected( $options['rtl_mode'], 'force_ltr' ); ?>><?php echo esc_html__( 'Force LTR', 'geodelivery-pro' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Debug logging', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[debug_logging]" value="1" <?php checked( ! empty( $options['debug_logging'] ) ); ?> />
									<?php echo esc_html__( 'Write debug logs (no sensitive data)', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Uninstall cleanup', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[delete_data_on_uninstall]" value="1" <?php checked( ! empty( $options['delete_data_on_uninstall'] ) ); ?> />
									<?php echo esc_html__( 'Delete all plugin data when uninstalling', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

			<?php elseif ( 'map' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Map', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc"><?php echo esc_html__( 'Default map center, zoom and tile layer.', 'geodelivery-pro' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Default latitude', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="-90" max="90" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[map_default_lat]" value="<?php echo esc_attr( (string) $options['map_default_lat'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Default longitude', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="-180" max="180" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[map_default_lng]" value="<?php echo esc_attr( (string) $options['map_default_lng'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Default zoom', 'geodelivery-pro' ); ?></th>
							<td><input type="number" min="1" max="20" class="small-text" name="<?php echo esc_attr( $option_key ); ?>[map_default_zoom]" value="<?php echo esc_attr( (string) $options['map_default_zoom'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Tile URL', 'geodelivery-pro' ); ?></th>
							<td>
								<input type="text" class="large-text" name="<?php echo esc_attr( $option_key ); ?>[tile_url]" value="<?php echo esc_attr( $options['tile_url'] ); ?>" spellcheck="false" autocomplete="off" />
								<p class="description"><?php echo esc_html__( 'Use {s}, {z}, {x}, {y} placeholders. Respect tile provider usage policies.', 'geodelivery-pro' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Attribution', 'geodelivery-pro' ); ?></th>
							<td><textarea class="large-text" rows="2" name="<?php echo esc_attr( $option_key ); ?>[tile_attribution]"><?php echo esc_textarea( $options['tile_attribution'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Leaflet CDN', 'geodelivery-pro' ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $option_key ); ?>[leaflet_cdn]">
									<option value="local" <?php selected( $options['leaflet_cdn'], 'local' ); ?>><?php echo esc_html__( 'Local (bundled — recommended)', 'geodelivery-pro' ); ?></option>
									<option value="cdnjs" <?php selected( $options['leaflet_cdn'], 'cdnjs' ); ?>>cdnjs</option>
									<option value="jsdelivr" <?php selected( $options['leaflet_cdn'], 'jsdelivr' ); ?>>jsDelivr</option>
								</select>
								<p class="description"><?php echo esc_html__( 'Use Local if the map does not load (CDN blocked).', 'geodelivery-pro' ); ?></p>
							</td>
						</tr>
					</table>
				</div>

			<?php elseif ( 'checkout' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Checkout', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc"><?php echo esc_html__( 'Show the delivery map on Classic and Blocks checkout, and require a confirmed pin before ordering.', 'geodelivery-pro' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Show map on checkout', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[checkout_map_enabled]" value="1" <?php checked( ! empty( $options['checkout_map_enabled'] ) ); ?> />
									<?php echo esc_html__( 'Enable checkout location map', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Require location', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[location_required]" value="1" <?php checked( ! empty( $options['location_required'] ) ); ?> />
									<?php echo esc_html__( 'Customer must confirm a map location before placing order', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Map height (px)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" min="200" max="800" class="small-text" name="<?php echo esc_attr( $option_key ); ?>[checkout_map_height]" value="<?php echo esc_attr( (string) $options['checkout_map_height'] ); ?>" /></td>
						</tr>
					</table>
				</div>

			<?php elseif ( 'shipping' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Shipping rules', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc"><?php echo esc_html__( 'Fees used by the GeoDelivery Pro WooCommerce shipping method (add it under WooCommerce → Settings → Shipping → Shipping zones).', 'geodelivery-pro' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Calculation mode', 'geodelivery-pro' ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $option_key ); ?>[shipping_mode]">
									<option value="fixed" <?php selected( $options['shipping_mode'], 'fixed' ); ?>><?php echo esc_html__( 'Fixed fee', 'geodelivery-pro' ); ?></option>
									<option value="haversine" <?php selected( $options['shipping_mode'], 'haversine' ); ?>><?php echo esc_html__( 'Haversine (straight-line)', 'geodelivery-pro' ); ?></option>
									<option value="osrm" <?php selected( $options['shipping_mode'], 'osrm' ); ?>><?php echo esc_html__( 'OSRM road distance', 'geodelivery-pro' ); ?></option>
									<option value="hybrid" <?php selected( $options['shipping_mode'], 'hybrid' ); ?>><?php echo esc_html__( 'Hybrid (distance + zones)', 'geodelivery-pro' ); ?></option>
									<option value="zone" <?php selected( $options['shipping_mode'], 'zone' ); ?>><?php echo esc_html__( 'Zones only (must match a zone)', 'geodelivery-pro' ); ?></option>
									<option value="polygon" <?php selected( $options['shipping_mode'], 'polygon' ); ?>><?php echo esc_html__( 'Polygon / geofence (alias of zones only)', 'geodelivery-pro' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Base fee', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[base_fee]" value="<?php echo esc_attr( (string) $options['base_fee'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Fee per km', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[per_km_fee]" value="<?php echo esc_attr( (string) $options['per_km_fee'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Minimum fee', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[min_fee]" value="<?php echo esc_attr( (string) $options['min_fee'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Maximum fee (0 = none)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[max_fee]" value="<?php echo esc_attr( (string) $options['max_fee'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Free shipping cart minimum (0 = off)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[free_shipping_min_cart]" value="<?php echo esc_attr( (string) $options['free_shipping_min_cart'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Service radius (km)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[service_radius_km]" value="<?php echo esc_attr( (string) $options['service_radius_km'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Fallback fee', 'geodelivery-pro' ); ?></th>
							<td>
								<input type="number" step="any" min="0" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[fallback_fee]" value="<?php echo esc_attr( (string) $options['fallback_fee'] ); ?>" />
								<p class="description"><?php echo esc_html__( 'Used when OSRM is unavailable. If 0, Haversine distance is used for pricing instead.', 'geodelivery-pro' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Enable geofence zones', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[zones_enabled]" value="1" <?php checked( ! empty( $options['zones_enabled'] ) ); ?> />
									<?php echo esc_html__( 'Apply zone rules (manage under GeoDelivery → Zones)', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Require zone match', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[zones_require_match]" value="1" <?php checked( ! empty( $options['zones_require_match'] ) ); ?> />
									<?php echo esc_html__( 'Customer must be inside an allowed zone (also implied by Zones-only mode)', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
					</table>
				</div>

			<?php elseif ( 'routing' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Routing (OSRM)', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc"><?php echo esc_html__( 'Road distance via OSRM-compatible API. Prefer a self-hosted instance for production; the public demo server is rate-limited.', 'geodelivery-pro' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Router provider', 'geodelivery-pro' ); ?></th>
							<td>
								<select name="<?php echo esc_attr( $option_key ); ?>[router_provider]">
									<option value="osrm" <?php selected( $options['router_provider'], 'osrm' ); ?>>OSRM</option>
									<option value="custom" <?php selected( $options['router_provider'], 'custom' ); ?>><?php echo esc_html__( 'Custom OSRM-compatible endpoint', 'geodelivery-pro' ); ?></option>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Router endpoint', 'geodelivery-pro' ); ?></th>
							<td>
								<input type="url" class="large-text" name="<?php echo esc_attr( $option_key ); ?>[router_endpoint]" value="<?php echo esc_attr( $options['router_endpoint'] ); ?>" placeholder="https://router.project-osrm.org" />
								<p class="description"><?php echo esc_html__( 'Base URL without trailing path. Example: https://router.project-osrm.org', 'geodelivery-pro' ); ?></p>
							</td>
						</tr>
					</table>
					<div class="gdp-notice gdp-notice--info">
						<p><?php echo esc_html__( 'Coordinates are converted automatically: plugin uses lat,lng; OSRM requests use lng,lat.', 'geodelivery-pro' ); ?></p>
					</div>
				</div>

			<?php elseif ( 'warehouse' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Primary warehouse (legacy)', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc">
						<?php
						echo esc_html__( 'Prefer GeoDelivery → Warehouses for multi-branch setup. Values here stay in sync with the first enabled warehouse.', 'geodelivery-pro' );
						?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-warehouses' ) ); ?>"><?php echo esc_html__( 'Open Warehouses', 'geodelivery-pro' ); ?></a>
					</p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Name', 'geodelivery-pro' ); ?></th>
							<td><input type="text" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[warehouse_name]" value="<?php echo esc_attr( $options['warehouse_name'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Address', 'geodelivery-pro' ); ?></th>
							<td><textarea class="large-text" rows="2" name="<?php echo esc_attr( $option_key ); ?>[warehouse_address]"><?php echo esc_textarea( $options['warehouse_address'] ); ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Latitude', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="-90" max="90" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[warehouse_lat]" value="<?php echo esc_attr( (string) $options['warehouse_lat'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Longitude', 'geodelivery-pro' ); ?></th>
							<td><input type="number" step="any" min="-180" max="180" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[warehouse_lng]" value="<?php echo esc_attr( (string) $options['warehouse_lng'] ); ?>" /></td>
						</tr>
					</table>
				</div>

			<?php elseif ( 'performance' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Performance', 'geodelivery-pro' ); ?></h2>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Enable cache', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[cache_enabled]" value="1" <?php checked( ! empty( $options['cache_enabled'] ) ); ?> />
									<?php echo esc_html__( 'Cache geocoding and routing responses', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Geocode cache TTL (seconds)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" min="60" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[cache_ttl_geocode]" value="<?php echo esc_attr( (string) $options['cache_ttl_geocode'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Routing cache TTL (seconds)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" min="60" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[cache_ttl_routing]" value="<?php echo esc_attr( (string) $options['cache_ttl_routing'] ); ?>" /></td>
						</tr>
					</table>
				</div>

			<?php elseif ( 'security' === $current_tab ) : ?>
				<div class="gdp-card">
					<h2><?php echo esc_html__( 'Security', 'geodelivery-pro' ); ?></h2>
					<p class="gdp-card__desc"><?php echo esc_html__( 'Courier link lifetime for shared delivery routes (GeoDelivery → Courier).', 'geodelivery-pro' ); ?></p>
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Courier link TTL (seconds)', 'geodelivery-pro' ); ?></th>
							<td><input type="number" min="300" class="regular-text" name="<?php echo esc_attr( $option_key ); ?>[courier_token_ttl]" value="<?php echo esc_attr( (string) $options['courier_token_ttl'] ); ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Mask phone on courier page', 'geodelivery-pro' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="<?php echo esc_attr( $option_key ); ?>[courier_mask_phone]" value="1" <?php checked( ! empty( $options['courier_mask_phone'] ) ); ?> />
									<?php echo esc_html__( 'Show partially hidden phone numbers on the public courier link (tap-to-call still works).', 'geodelivery-pro' ); ?>
								</label>
							</td>
						</tr>
					</table>
					<div class="gdp-notice gdp-notice--info">
						<p><?php echo esc_html__( 'All AJAX/REST endpoints use nonces and capability checks. API keys are never exposed to the storefront.', 'geodelivery-pro' ); ?></p>
					</div>
				</div>
			<?php endif; ?>

			<?php
			// Preserve values from other tabs when saving one tab.
			$preserve = array(
				'enabled', 'debug_logging', 'measurement_unit', 'rtl_mode', 'ui_theme', 'delete_data_on_uninstall',
				'map_default_lat', 'map_default_lng', 'map_default_zoom', 'tile_provider', 'tile_url', 'tile_attribution', 'leaflet_cdn',
				'checkout_map_enabled', 'location_required', 'checkout_map_height',
				'geocoder_provider', 'geocoder_endpoint', 'geocoder_user_agent', 'cache_ttl_geocode',
				'router_provider', 'router_endpoint', 'cache_ttl_routing', 'fallback_fee',
				'shipping_mode', 'base_fee', 'per_km_fee', 'min_fee', 'max_fee', 'free_shipping_min_cart', 'service_radius_km',
				'zones_enabled', 'zones_require_match',
				'warehouse_name', 'warehouse_lat', 'warehouse_lng', 'warehouse_address',
				'courier_token_ttl', 'courier_mask_phone', 'cache_enabled',
			);

			$visible_by_tab = array(
				'general'     => array( 'enabled', 'debug_logging', 'measurement_unit', 'rtl_mode', 'delete_data_on_uninstall' ),
				'map'         => array( 'map_default_lat', 'map_default_lng', 'map_default_zoom', 'tile_url', 'tile_attribution', 'leaflet_cdn' ),
				'checkout'    => array( 'checkout_map_enabled', 'location_required', 'checkout_map_height' ),
				'shipping'    => array( 'shipping_mode', 'base_fee', 'per_km_fee', 'min_fee', 'max_fee', 'free_shipping_min_cart', 'service_radius_km', 'fallback_fee', 'zones_enabled', 'zones_require_match' ),
				'routing'     => array( 'router_provider', 'router_endpoint' ),
				'warehouse'   => array( 'warehouse_name', 'warehouse_address', 'warehouse_lat', 'warehouse_lng' ),
				'performance' => array( 'cache_enabled', 'cache_ttl_geocode', 'cache_ttl_routing' ),
				'security'    => array( 'courier_token_ttl', 'courier_mask_phone' ),
			);

			$visible = isset( $visible_by_tab[ $current_tab ] ) ? $visible_by_tab[ $current_tab ] : array();

			foreach ( $preserve as $key ) {
				if ( in_array( $key, $visible, true ) ) {
					continue;
				}
				$val = isset( $options[ $key ] ) ? $options[ $key ] : '';
				if ( is_array( $val ) ) {
					continue;
				}
				printf(
					'<input type="hidden" name="%1$s[%2$s]" value="%3$s" />' . "\n",
					esc_attr( $option_key ),
					esc_attr( $key ),
					esc_attr( (string) $val )
				);
			}
			?>
		</div>

		<?php submit_button( __( 'Save settings', 'geodelivery-pro' ) ); ?>
	</form>
</div>
