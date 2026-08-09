<?php
/**
 * System status template.
 *
 * @package GeoDelivery_Pro
 * @var array<string,bool> $checks
 * @var string             $router_endpoint
 * @var string             $shipping_mode
 * @var int                $warehouse_count
 * @var int                $zone_count
 * @var bool               $onboarding_done
 * @var array<string,bool> $setup
 */

defined( 'ABSPATH' ) || exit;

$labels = array(
	'php'     => __( 'PHP version', 'geodelivery-pro' ),
	'wp'      => __( 'WordPress version', 'geodelivery-pro' ),
	'wc'      => __( 'WooCommerce active', 'geodelivery-pro' ),
	'enabled' => __( 'Plugin enabled', 'geodelivery-pro' ),
	'ssl'     => __( 'HTTPS / SSL', 'geodelivery-pro' ),
	'curl'    => __( 'cURL available', 'geodelivery-pro' ),
	'json'    => __( 'JSON support', 'geodelivery-pro' ),
	'cache'   => __( 'Response cache enabled', 'geodelivery-pro' ),
);

$setup_labels = array(
	'plugin_enabled'    => __( 'Plugin enabled', 'geodelivery-pro' ),
	'map_enabled'       => __( 'Checkout map enabled', 'geodelivery-pro' ),
	'location_required' => __( 'Location required at checkout', 'geodelivery-pro' ),
	'has_warehouse'     => __( 'Warehouse coordinates set', 'geodelivery-pro' ),
	'shipping_method'   => __( 'GeoDelivery method in a WC shipping zone', 'geodelivery-pro' ),
	'onboarding_done'   => __( 'Setup wizard completed', 'geodelivery-pro' ),
);
?>
<div class="wrap gdp-admin" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-yes-alt" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'System Status', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Environment checks for GeoDelivery Pro', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<?php if ( ! empty( $setup ) && is_array( $setup ) ) : ?>
		<div class="gdp-card" style="margin-bottom:16px;">
			<h2><?php echo esc_html__( 'Setup checklist', 'geodelivery-pro' ); ?></h2>
			<table class="widefat striped gdp-status-table">
				<tbody>
					<?php foreach ( $setup_labels as $key => $label ) : ?>
						<tr>
							<td><?php echo esc_html( $label ); ?></td>
							<td>
								<?php if ( ! empty( $setup[ $key ] ) ) : ?>
									<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'OK', 'geodelivery-pro' ); ?></span>
								<?php else : ?>
									<span class="gdp-badge gdp-badge--fail"><?php echo esc_html__( 'Needs attention', 'geodelivery-pro' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
					<tr>
						<td><?php echo esc_html__( 'Checkout type', 'geodelivery-pro' ); ?></td>
						<td>
							<?php if ( empty( $setup['blocks_checkout'] ) ) : ?>
								<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'Classic (supported)', 'geodelivery-pro' ); ?></span>
							<?php else : ?>
								<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'Blocks (supported)', 'geodelivery-pro' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				</tbody>
			</table>
			<?php if ( empty( $setup['shipping_method'] ) ) : ?>
				<p>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=wc-settings&tab=shipping' ) ); ?>">
						<?php echo esc_html__( 'Open WooCommerce shipping zones', 'geodelivery-pro' ); ?>
					</a>
				</p>
			<?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="gdp-card">
		<table class="widefat striped gdp-status-table">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'Check', 'geodelivery-pro' ); ?></th>
					<th><?php echo esc_html__( 'Status', 'geodelivery-pro' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $checks as $key => $ok ) : ?>
					<tr>
						<td><?php echo esc_html( isset( $labels[ $key ] ) ? $labels[ $key ] : $key ); ?></td>
						<td>
							<?php if ( $ok ) : ?>
								<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'OK', 'geodelivery-pro' ); ?></span>
							<?php else : ?>
								<span class="gdp-badge gdp-badge--fail"><?php echo esc_html__( 'Attention', 'geodelivery-pro' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				<tr>
					<td><?php echo esc_html__( 'Plugin version', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( GEODELIVERY_PRO_VERSION ); ?></code></td>
				</tr>
				<tr>
					<td><?php echo esc_html__( 'PHP', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( PHP_VERSION ); ?></code></td>
				</tr>
				<tr>
					<td><?php echo esc_html__( 'WordPress', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( get_bloginfo( 'version' ) ); ?></code></td>
				</tr>
				<?php if ( defined( 'WC_VERSION' ) ) : ?>
					<tr>
						<td><?php echo esc_html__( 'WooCommerce', 'geodelivery-pro' ); ?></td>
						<td><code><?php echo esc_html( WC_VERSION ); ?></code></td>
					</tr>
				<?php endif; ?>
				<tr>
					<td><?php echo esc_html__( 'Shipping mode', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( isset( $shipping_mode ) ? $shipping_mode : '' ); ?></code></td>
				</tr>
				<tr>
					<td><?php echo esc_html__( 'OSRM endpoint', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( isset( $router_endpoint ) ? $router_endpoint : '' ); ?></code></td>
				</tr>
				<tr>
					<td><?php echo esc_html__( 'Warehouses', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( (string) ( isset( $warehouse_count ) ? $warehouse_count : 0 ) ); ?></code></td>
				</tr>
				<tr>
					<td><?php echo esc_html__( 'Delivery zones', 'geodelivery-pro' ); ?></td>
					<td><code><?php echo esc_html( (string) ( isset( $zone_count ) ? $zone_count : 0 ) ); ?></code></td>
				</tr>
				<tr>
					<td><?php echo esc_html__( 'Setup wizard', 'geodelivery-pro' ); ?></td>
					<td>
						<?php if ( ! empty( $onboarding_done ) ) : ?>
							<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'Completed', 'geodelivery-pro' ); ?></span>
						<?php else : ?>
							<span class="gdp-badge gdp-badge--fail"><?php echo esc_html__( 'Pending', 'geodelivery-pro' ); ?></span>
						<?php endif; ?>
					</td>
				</tr>
			</tbody>
		</table>
	</div>
</div>
