<?php
/**
 * Admin tools template.
 *
 * @package GeoDelivery_Pro
 * @var string $notice
 */

defined( 'ABSPATH' ) || exit;

$messages = array(
	'import_ok'         => __( 'Import completed.', 'geodelivery-pro' ),
	'import_missing'    => __( 'Please choose a JSON file.', 'geodelivery-pro' ),
	'import_invalid'    => __( 'Invalid import file.', 'geodelivery-pro' ),
	'cache_flushed'     => __( 'Plugin cache cleared.', 'geodelivery-pro' ),
	'rewrites_flushed'  => __( 'Rewrite rules flushed. Courier links should work now.', 'geodelivery-pro' ),
);
?>
<div class="wrap gdp-admin" dir="<?php echo esc_attr( geodelivery_pro_ui_dir() ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-admin-tools" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'Tools', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html__( 'Import / export, cache, and rewrite maintenance', 'geodelivery-pro' ); ?></p>
			</div>
		</div>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<?php if ( $notice && isset( $messages[ $notice ] ) ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo esc_html( $messages[ $notice ] ); ?></p></div>
	<?php endif; ?>

	<div class="gdp-card">
		<h2><?php echo esc_html__( 'Export', 'geodelivery-pro' ); ?></h2>
		<p class="gdp-card__desc"><?php echo esc_html__( 'Download settings, zones, and warehouses as JSON. Courier tokens are never exported.', 'geodelivery-pro' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="geodelivery_pro_export" />
			<?php wp_nonce_field( 'geodelivery_pro_export' ); ?>
			<?php submit_button( __( 'Download export', 'geodelivery-pro' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>

	<div class="gdp-card">
		<h2><?php echo esc_html__( 'Import', 'geodelivery-pro' ); ?></h2>
		<p class="gdp-card__desc"><?php echo esc_html__( 'Import a previously exported JSON file. Existing settings will be overwritten.', 'geodelivery-pro' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="geodelivery_pro_import" />
			<?php wp_nonce_field( 'geodelivery_pro_import' ); ?>
			<input type="file" name="gdp_import_file" accept="application/json,.json" required />
			<?php submit_button( __( 'Import JSON', 'geodelivery-pro' ), 'primary', 'submit', false ); ?>
		</form>
	</div>

	<div class="gdp-card">
		<h2><?php echo esc_html__( 'Performance', 'geodelivery-pro' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;margin-inline-end:0.5rem;">
			<input type="hidden" name="action" value="geodelivery_pro_flush_cache" />
			<?php wp_nonce_field( 'geodelivery_pro_flush_cache' ); ?>
			<?php submit_button( __( 'Flush geocode/routing cache', 'geodelivery-pro' ), 'secondary', 'submit', false ); ?>
		</form>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline-block;">
			<input type="hidden" name="action" value="geodelivery_pro_flush_rewrites" />
			<?php wp_nonce_field( 'geodelivery_pro_flush_rewrites' ); ?>
			<?php submit_button( __( 'Flush rewrite rules', 'geodelivery-pro' ), 'secondary', 'submit', false ); ?>
		</form>
	</div>
</div>
