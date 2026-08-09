<?php
/**
 * Admin Help & Docs template.
 *
 * @package GeoDelivery_Pro
 * @var string               $section
 * @var array<string,string> $doc_files
 * @var string               $doc_slug
 * @var string               $doc_body
 * @var string               $doc_title
 */

defined( 'ABSPATH' ) || exit;

$nav = array(
	'start'     => __( 'Getting started', 'geodelivery-pro' ),
	'checkout'  => __( 'Checkout map', 'geodelivery-pro' ),
	'courier'   => __( 'Courier routes', 'geodelivery-pro' ),
	'tools'     => __( 'Tools & status', 'geodelivery-pro' ),
	'developer' => __( 'Developers', 'geodelivery-pro' ),
);

$base = admin_url( 'admin.php?page=geodelivery-pro-help' );
?>
<div class="wrap gdp-admin gdp-help" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-editor-help" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'Help & Docs', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Guides, troubleshooting, and packaged documentation', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
		<span class="gdp-admin__badge"><?php echo esc_html( 'v' . GEODELIVERY_PRO_VERSION ); ?></span>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<nav class="gdp-admin__tabs" aria-label="<?php echo esc_attr__( 'Help sections', 'geodelivery-pro' ); ?>">
		<?php foreach ( $nav as $slug => $label ) : ?>
			<?php
			$url   = add_query_arg( 'section', $slug, $base );
			$class = ( 'docs' !== $section && $slug === $section ) ? 'gdp-admin__tab is-active' : 'gdp-admin__tab';
			?>
			<a class="<?php echo esc_attr( $class ); ?>" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $label ); ?></a>
		<?php endforeach; ?>
	</nav>

	<?php if ( 'docs' === $section && $doc_body ) : ?>
		<div class="gdp-card gdp-help__doc">
			<p><a href="<?php echo esc_url( $base ); ?>">&larr; <?php echo esc_html__( 'Back to Help', 'geodelivery-pro' ); ?></a></p>
			<h2><?php echo esc_html( $doc_title ); ?></h2>
			<div class="gdp-help__markdown"><?php echo $doc_body; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built via esc_html helpers ?></div>
		</div>
	<?php elseif ( 'start' === $section ) : ?>
		<div class="gdp-card">
			<h2><?php echo esc_html__( 'Getting started', 'geodelivery-pro' ); ?></h2>
			<ol class="gdp-help__steps">
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-onboarding' ) ); ?>">
						<?php echo esc_html__( 'Run the Setup Wizard', 'geodelivery-pro' ); ?>
					</a>
					— <?php echo esc_html__( 'pin warehouse, fees, zones, checkout options.', 'geodelivery-pro' ); ?>
				</li>
				<li>
					<a href="<?php echo esc_url( GeoDelivery_Pro_Admin_Setup_Status::shipping_zones_url() ); ?>">
						<?php echo esc_html__( 'Add GeoDelivery Pro to a WooCommerce shipping zone', 'geodelivery-pro' ); ?>
					</a>
				</li>
				<li>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-status' ) ); ?>">
						<?php echo esc_html__( 'Check System Status setup checklist', 'geodelivery-pro' ); ?>
					</a>
				</li>
				<li><?php echo esc_html__( 'Place a test order on Classic or Blocks Checkout to confirm the map.', 'geodelivery-pro' ); ?></li>
				<li>
					<a href="<?php echo esc_url( add_query_arg( 'doc', 'TESTING.md', $base ) ); ?>">
						<?php echo esc_html__( 'Follow the live WordPress QA checklist', 'geodelivery-pro' ); ?>
					</a>
				</li>
			</ol>
		</div>
		<div class="gdp-card">
			<h2><?php echo esc_html__( 'Packaged documentation', 'geodelivery-pro' ); ?></h2>
			<ul class="gdp-help__doc-list">
				<?php foreach ( $doc_files as $file => $label ) : ?>
					<li>
						<a href="<?php echo esc_url( add_query_arg( 'doc', $file, $base ) ); ?>">
							<?php echo esc_html( $label ); ?>
						</a>
						<code><?php echo esc_html( 'docs/' . $file ); ?></code>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

	<?php elseif ( 'checkout' === $section ) : ?>
		<div class="gdp-card">
			<h2><?php echo esc_html__( 'Checkout map', 'geodelivery-pro' ); ?></h2>
			<ul>
				<li><?php echo esc_html__( 'Customers pick a pin, then Confirm. Server re-checks radius and forbidden zones.', 'geodelivery-pro' ); ?></li>
				<li><?php echo esc_html__( 'If location is required, place-order is blocked until confirmed.', 'geodelivery-pro' ); ?></li>
				<li><?php echo esc_html__( 'Works on Classic Checkout and the WooCommerce Checkout block (v1.5+).', 'geodelivery-pro' ); ?></li>
			</ul>
			<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro&tab=checkout' ) ); ?>">
					<?php echo esc_html__( 'Checkout settings', 'geodelivery-pro' ); ?>
				</a>
			</p>
		</div>

	<?php elseif ( 'courier' === $section ) : ?>
		<div class="gdp-card">
			<h2><?php echo esc_html__( 'Courier routes', 'geodelivery-pro' ); ?></h2>
			<ul>
				<li><?php echo esc_html__( 'Select orders with map locations → Optimize → copy the secure link.', 'geodelivery-pro' ); ?></li>
				<li><?php echo esc_html__( 'The public page shows a route map, stop list, and OSM/Google/Waze links.', 'geodelivery-pro' ); ?></li>
				<li><?php echo esc_html__( 'If the link 404s: Tools → Flush rewrite rules.', 'geodelivery-pro' ); ?></li>
			</ul>
			<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-courier' ) ); ?>">
					<?php echo esc_html__( 'Open Courier planner', 'geodelivery-pro' ); ?>
				</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-tools' ) ); ?>">
					<?php echo esc_html__( 'Open Tools', 'geodelivery-pro' ); ?>
				</a>
			</p>
		</div>

	<?php elseif ( 'tools' === $section ) : ?>
		<div class="gdp-card">
			<h2><?php echo esc_html__( 'Tools & status', 'geodelivery-pro' ); ?></h2>
			<ul>
				<li><?php echo esc_html__( 'Export/Import settings, zones, and warehouses (JSON).', 'geodelivery-pro' ); ?></li>
				<li><?php echo esc_html__( 'Flush geocode/routing cache after changing endpoints.', 'geodelivery-pro' ); ?></li>
				<li><?php echo esc_html__( 'System Status shows environment checks and the setup checklist.', 'geodelivery-pro' ); ?></li>
			</ul>
			<p>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-tools' ) ); ?>"><?php echo esc_html__( 'Tools', 'geodelivery-pro' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-status' ) ); ?>"><?php echo esc_html__( 'System Status', 'geodelivery-pro' ); ?></a>
			</p>
		</div>

	<?php else : ?>
		<div class="gdp-card">
			<h2><?php echo esc_html__( 'Developers', 'geodelivery-pro' ); ?></h2>
			<ul>
				<li><?php echo esc_html__( 'Text domain:', 'geodelivery-pro' ); ?> <code>geodelivery-pro</code></li>
				<li><?php echo esc_html__( 'Translations live in', 'geodelivery-pro' ); ?> <code>languages/</code></li>
				<li><code>bash tests/run-tests.sh</code></li>
				<li><?php echo esc_html__( 'Hooks: geodelivery_pro_init, geodelivery_pro_sanitize_settings, geodelivery_pro_shipping_calculate', 'geodelivery-pro' ); ?></li>
			</ul>
			<p>
				<a href="<?php echo esc_url( add_query_arg( 'doc', 'DEVELOPER.md', $base ) ); ?>">
					<?php echo esc_html__( 'Open Developer guide', 'geodelivery-pro' ); ?>
				</a>
			</p>
		</div>
	<?php endif; ?>
</div>
