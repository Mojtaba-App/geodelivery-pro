<?php
/**
 * Public courier route page (token-protected).
 *
 * @package GeoDelivery_Pro
 * @var array $route
 * @var int   $expires
 * @var bool  $rtl
 * @var array $map
 * @var array $cdn
 */

defined( 'ABSPATH' ) || exit;

$warehouse = isset( $route['warehouse'] ) ? $route['warehouse'] : array();
$stops     = isset( $route['stops'] ) && is_array( $route['stops'] ) ? $route['stops'] : array();
$geometry  = isset( $route['geometry'] ) ? $route['geometry'] : null;
$dist_km   = isset( $route['distance_m'] ) ? round( ( (float) $route['distance_m'] ) / 1000, 1 ) : 0;
$dur_min   = ! empty( $route['duration_s'] ) ? (int) round( ( (float) $route['duration_s'] ) / 60 ) : 0;

$map_payload = array(
	'tileUrl'     => isset( $map['tileUrl'] ) ? $map['tileUrl'] : 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
	'attribution' => isset( $map['attribution'] ) ? $map['attribution'] : '',
	'warehouse'   => array(
		'lat'  => isset( $warehouse['lat'] ) ? (float) $warehouse['lat'] : null,
		'lng'  => isset( $warehouse['lng'] ) ? (float) $warehouse['lng'] : null,
		'name' => isset( $warehouse['name'] ) ? (string) $warehouse['name'] : '',
	),
	'stops'       => array_map(
		static function ( $s ) {
			return array(
				'sequence'     => isset( $s['sequence'] ) ? (int) $s['sequence'] : 0,
				'order_number' => isset( $s['order_number'] ) ? (string) $s['order_number'] : '',
				'lat'          => isset( $s['lat'] ) ? (float) $s['lat'] : 0,
				'lng'          => isset( $s['lng'] ) ? (float) $s['lng'] : 0,
			);
		},
		$stops
	),
	'geometry'    => $geometry,
);
?><!DOCTYPE html>
<html <?php language_attributes(); ?> dir="<?php echo $rtl ? 'rtl' : 'ltr'; ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />
	<meta name="robots" content="noindex, nofollow" />
	<title><?php echo esc_html__( 'مسیر پیک', 'geodelivery-pro' ); ?></title>
	<link rel="stylesheet" href="<?php echo esc_url( isset( $cdn['css'] ) ? $cdn['css'] : '' ); ?>" />
	<style>
		:root { --ink:#0f2a24; --muted:#5a6f69; --accent:#0d7a6f; --bg:#f0f4f3; --card:#fff; --border:#d5e2de; }
		* { box-sizing: border-box; }
		body { margin:0; font-family: Tahoma, "Segoe UI", sans-serif; background:#e8f3f0; color:var(--ink); }
		.wrap { max-width:720px; margin:0 auto; padding:1rem 1rem 2.5rem; }
		header { background:#0a3d38; color:#fff; border-radius:12px; padding:1.1rem 1.25rem; margin-bottom:1rem; }
		header h1 { margin:0; font-size:1.25rem; }
		header p { margin:0.35rem 0 0; opacity:0.9; font-size:0.9rem; }
		.meta { display:flex; flex-wrap:wrap; gap:0.5rem; margin:0.85rem 0 1rem; }
		.badge { background:#fff; border:1px solid var(--border); border-radius:999px; padding:0.3rem 0.7rem; font-size:0.8rem; }
		#gdp-courier-map { height:280px; border-radius:12px; border:1px solid var(--border); margin-bottom:1rem; overflow:hidden; background:#dfecea; }
		.stop { background:var(--card); border:1px solid var(--border); border-radius:12px; padding:1rem; margin-bottom:0.75rem; }
		.stop__seq { display:inline-flex; width:28px; height:28px; align-items:center; justify-content:center; border-radius:50%; background:var(--accent); color:#fff; font-weight:700; font-size:0.85rem; margin-inline-end:0.5rem; }
		.stop h2 { margin:0 0 0.5rem; font-size:1.05rem; display:flex; align-items:center; }
		.stop p { margin:0.25rem 0; font-size:0.92rem; color:var(--muted); }
		.stop strong { color:var(--ink); }
		.links { display:flex; flex-wrap:wrap; gap:0.4rem; margin-top:0.75rem; }
		.links a { text-decoration:none; background:var(--accent); color:#fff; padding:0.45rem 0.75rem; border-radius:8px; font-size:0.8rem; font-weight:600; }
		.links a.ghost { background:transparent; color:var(--accent); border:1px solid var(--accent); }
		.foot { margin-top:1.25rem; font-size:0.8rem; color:var(--muted); text-align:center; }
		.leaflet-container { font: inherit; }
	</style>
</head>
<body>
	<div class="wrap">
		<header>
			<h1><?php echo esc_html__( 'مسیر پیک — GeoDelivery Pro', 'geodelivery-pro' ); ?></h1>
			<p>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: warehouse name */
						__( 'مبدأ: %s', 'geodelivery-pro' ),
						isset( $warehouse['name'] ) ? $warehouse['name'] : '—'
					)
				);
				?>
			</p>
		</header>

		<div class="meta">
			<span class="badge"><?php echo esc_html( sprintf( /* translators: %d: stops */ _n( '%d توقف', '%d توقف', count( $stops ), 'geodelivery-pro' ), count( $stops ) ) ); ?></span>
			<span class="badge"><?php echo esc_html( sprintf( /* translators: %s: km */ __( '≈ %s کیلومتر', 'geodelivery-pro' ), (string) $dist_km ) ); ?></span>
			<?php if ( $dur_min > 0 ) : ?>
				<span class="badge"><?php echo esc_html( sprintf( /* translators: %d: minutes */ __( '≈ %d دقیقه', 'geodelivery-pro' ), $dur_min ) ); ?></span>
			<?php endif; ?>
			<span class="badge"><?php echo esc_html( sprintf( /* translators: %s: datetime */ __( 'انقضا: %s', 'geodelivery-pro' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $expires ) ) ); ?></span>
		</div>

		<?php if ( ! empty( $stops ) ) : ?>
			<div id="gdp-courier-map" role="img" aria-label="<?php echo esc_attr__( 'نقشه مسیر', 'geodelivery-pro' ); ?>"></div>
		<?php endif; ?>

		<?php foreach ( $stops as $stop ) : ?>
			<article class="stop" id="stop-<?php echo esc_attr( (string) (int) $stop['sequence'] ); ?>">
				<h2>
					<span class="stop__seq"><?php echo esc_html( (string) (int) $stop['sequence'] ); ?></span>
					<?php echo esc_html( '#' . $stop['order_number'] ); ?>
				</h2>
				<p><strong><?php echo esc_html__( 'مشتری:', 'geodelivery-pro' ); ?></strong> <?php echo esc_html( $stop['customer'] ); ?></p>
				<?php if ( ! empty( $stop['phone'] ) ) : ?>
					<p><strong><?php echo esc_html__( 'تلفن:', 'geodelivery-pro' ); ?></strong>
						<?php
						$tel = ! empty( $stop['phone_tel'] ) ? $stop['phone_tel'] : preg_replace( '/\s+/', '', $stop['phone'] );
						?>
						<a href="<?php echo esc_url( 'tel:' . $tel ); ?>"><?php echo esc_html( $stop['phone'] ); ?></a>
					</p>
				<?php endif; ?>
				<?php if ( ! empty( $stop['address'] ) ) : ?>
					<p><strong><?php echo esc_html__( 'آدرس:', 'geodelivery-pro' ); ?></strong> <?php echo esc_html( $stop['address'] ); ?></p>
				<?php endif; ?>
				<p><strong><?php echo esc_html__( 'مختصات:', 'geodelivery-pro' ); ?></strong>
					<code><?php echo esc_html( (string) $stop['lat'] . ', ' . (string) $stop['lng'] ); ?></code>
				</p>
				<?php if ( ! empty( $stop['note'] ) ) : ?>
					<p><strong><?php echo esc_html__( 'یادداشت:', 'geodelivery-pro' ); ?></strong> <?php echo esc_html( $stop['note'] ); ?></p>
				<?php endif; ?>
				<div class="links">
					<a href="<?php echo esc_url( $stop['maps']['osm'] ); ?>" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>
					<a class="ghost" href="<?php echo esc_url( $stop['maps']['google'] ); ?>" target="_blank" rel="noopener noreferrer">Google Maps</a>
					<a class="ghost" href="<?php echo esc_url( $stop['maps']['waze'] ); ?>" target="_blank" rel="noopener noreferrer">Waze</a>
				</div>
			</article>
		<?php endforeach; ?>

		<p class="foot"><?php echo esc_html__( 'این لینک محرمانه است و پس از انقضا غیرفعال می‌شود. اطلاعات را با افراد غیرمجاز به اشتراک نگذارید.', 'geodelivery-pro' ); ?></p>
	</div>

	<?php if ( ! empty( $stops ) && ! empty( $cdn['js'] ) ) : ?>
		<script src="<?php echo esc_url( $cdn['js'] ); ?>"></script>
		<script>
		(function () {
			var cfg = <?php echo wp_json_encode( $map_payload ); ?>;
			if (!cfg || typeof L === 'undefined') { return; }
			var el = document.getElementById('gdp-courier-map');
			if (!el) { return; }

			var map = L.map(el, { scrollWheelZoom: false });
			L.tileLayer(cfg.tileUrl, { attribution: cfg.attribution || '', maxZoom: 19 }).addTo(map);

			var bounds = [];
			if (cfg.warehouse && cfg.warehouse.lat != null && cfg.warehouse.lng != null) {
				var wh = L.circleMarker([cfg.warehouse.lat, cfg.warehouse.lng], {
					radius: 8, color: '#0a3d38', fillColor: '#0d7a6f', fillOpacity: 1, weight: 2
				}).addTo(map);
				wh.bindPopup(cfg.warehouse.name || 'Warehouse');
				bounds.push([cfg.warehouse.lat, cfg.warehouse.lng]);
			}

			(cfg.stops || []).forEach(function (s) {
				if (s.lat == null || s.lng == null) { return; }
				var m = L.marker([s.lat, s.lng]).addTo(map);
				m.bindPopup('#' + (s.order_number || s.sequence));
				m.on('click', function () {
					var target = document.getElementById('stop-' + s.sequence);
					if (target) { target.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
				});
				bounds.push([s.lat, s.lng]);
			});

			if (cfg.geometry && cfg.geometry.type === 'LineString' && Array.isArray(cfg.geometry.coordinates)) {
				var latlngs = cfg.geometry.coordinates.map(function (c) { return [c[1], c[0]]; });
				L.polyline(latlngs, { color: '#0d7a6f', weight: 4, opacity: 0.85 }).addTo(map);
			} else if (bounds.length > 1) {
				var line = bounds.slice();
				L.polyline(line, { color: '#0d7a6f', weight: 3, opacity: 0.55, dashArray: '6 8' }).addTo(map);
			}

			if (bounds.length) {
				map.fitBounds(bounds, { padding: [28, 28], maxZoom: 15 });
			} else {
				map.setView([35.6892, 51.389], 11);
			}
		})();
		</script>
	<?php endif; ?>
</body>
</html>
