<?php
/**
 * Onboarding wizard template — 3 minimal steps.
 *
 * @package GeoDelivery_Pro
 * @var int   $step
 * @var array $opts
 * @var bool  $has_shipping_method
 * @var bool  $is_blocks_checkout
 */

defined( 'ABSPATH' ) || exit;

$steps = array(
	1 => __( 'انبار', 'geodelivery-pro' ),
	2 => __( 'هزینه ارسال', 'geodelivery-pro' ),
	3 => __( 'آماده شدن', 'geodelivery-pro' ),
);

$has_shipping_method = ! empty( $has_shipping_method );
$is_blocks_checkout  = ! empty( $is_blocks_checkout );
$zones_url           = GeoDelivery_Pro_Admin_Setup_Status::shipping_zones_url();
$ui_dir              = geodelivery_pro_ui_dir();
?>
<div class="wrap gdp-admin gdp-onboarding" dir="<?php echo esc_attr( $ui_dir ); ?>">
	<header class="gdp-admin__header">
		<div class="gdp-admin__brand">
			<span class="gdp-admin__logo dashicons dashicons-location-alt" aria-hidden="true"></span>
			<div>
				<h1 class="gdp-admin__title"><?php echo esc_html__( 'راه‌اندازی سریع', 'geodelivery-pro' ); ?></h1>
				<p class="gdp-admin__subtitle"><?php echo esc_html( sprintf( /* translators: 1: step, 2: total, 3: label */ __( 'گام %1$d از %2$d — %3$s', 'geodelivery-pro' ), $step, 3, $steps[ $step ] ) ); ?></p>
			</div>
		</div>
		<span class="gdp-admin__badge"><?php echo esc_html__( '۳ دقیقه', 'geodelivery-pro' ); ?></span>
	</header>

	<?php include GEODELIVERY_PRO_PATH . 'templates/partials/admin-nav.php'; ?>

	<nav class="gdp-onboarding__steps" aria-label="<?php echo esc_attr__( 'مراحل راه‌اندازی', 'geodelivery-pro' ); ?>">
		<?php foreach ( $steps as $n => $label ) : ?>
			<span class="gdp-onboarding__step <?php echo $n === $step ? 'is-active' : ( $n < $step ? 'is-done' : '' ); ?>">
				<?php echo esc_html( (string) $n . '. ' . $label ); ?>
			</span>
		<?php endforeach; ?>
	</nav>

	<div class="gdp-card gdp-onboarding__card">
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="geodelivery_pro_onboarding_save" />
			<input type="hidden" name="step" value="<?php echo esc_attr( (string) $step ); ?>" />
			<?php wp_nonce_field( 'geodelivery_pro_onboarding' ); ?>

			<?php if ( 1 === $step ) : ?>
				<h2><?php echo esc_html__( 'انبار اصلی را روی نقشه مشخص کنید', 'geodelivery-pro' ); ?></h2>
				<p class="gdp-card__desc"><?php echo esc_html__( 'یک کلیک روی نقشه کافی است. شعاع سرویس محدوده تحویل را مشخص می‌کند.', 'geodelivery-pro' ); ?></p>

				<div class="gdp-onboarding__layout">
					<div class="gdp-onboarding__map-panel">
						<div id="gdp-onboarding-map" class="gdp-onboarding__map" role="application" aria-label="<?php echo esc_attr__( 'نقشه انبار', 'geodelivery-pro' ); ?>"></div>
						<p id="gdp-onboarding-map-hint" class="gdp-onboarding__map-hint"></p>
					</div>
					<div class="gdp-onboarding__fields">
						<label class="gdp-field">
							<span><?php echo esc_html__( 'نام انبار', 'geodelivery-pro' ); ?></span>
							<input type="text" class="regular-text" name="warehouse_name" value="<?php echo esc_attr( $opts['warehouse_name'] ); ?>" placeholder="<?php echo esc_attr__( 'مثلاً انبار مرکزی', 'geodelivery-pro' ); ?>" />
						</label>
						<label class="gdp-field">
							<span><?php echo esc_html__( 'شعاع ارسال (کیلومتر)', 'geodelivery-pro' ); ?></span>
							<input type="number" step="any" min="0" name="service_radius_km" value="<?php echo esc_attr( (string) $opts['service_radius_km'] ); ?>" />
						</label>
						<label class="gdp-field">
							<span><?php echo esc_html__( 'آدرس (اختیاری)', 'geodelivery-pro' ); ?></span>
							<textarea class="large-text" rows="2" name="warehouse_address"><?php echo esc_textarea( $opts['warehouse_address'] ); ?></textarea>
						</label>
						<div class="gdp-field gdp-field--row">
							<label class="gdp-field">
								<span><?php echo esc_html__( 'عرض جغرافیایی', 'geodelivery-pro' ); ?></span>
								<input type="number" step="any" name="warehouse_lat" value="<?php echo esc_attr( (string) $opts['warehouse_lat'] ); ?>" />
							</label>
							<label class="gdp-field">
								<span><?php echo esc_html__( 'طول جغرافیایی', 'geodelivery-pro' ); ?></span>
								<input type="number" step="any" name="warehouse_lng" value="<?php echo esc_attr( (string) $opts['warehouse_lng'] ); ?>" />
							</label>
						</div>
					</div>
				</div>

			<?php elseif ( 2 === $step ) : ?>
				<h2><?php echo esc_html__( 'چطور هزینه ارسال حساب شود؟', 'geodelivery-pro' ); ?></h2>
				<p class="gdp-card__desc"><?php echo esc_html__( 'یک حالت را انتخاب کنید. بعداً از تنظیمات می‌توانید تغییر دهید.', 'geodelivery-pro' ); ?></p>

				<div class="gdp-choice-grid" role="radiogroup" aria-label="<?php echo esc_attr__( 'حالت محاسبه', 'geodelivery-pro' ); ?>">
					<label class="gdp-choice <?php echo 'haversine' === $opts['shipping_mode'] ? 'is-selected' : ''; ?>">
						<input type="radio" name="shipping_mode" value="haversine" <?php checked( $opts['shipping_mode'], 'haversine' ); ?> />
						<strong><?php echo esc_html__( 'بر اساس فاصله', 'geodelivery-pro' ); ?></strong>
						<span><?php echo esc_html__( 'پیشنهادی — ساده و سریع با فاصله هوایی', 'geodelivery-pro' ); ?></span>
					</label>
					<label class="gdp-choice <?php echo 'fixed' === $opts['shipping_mode'] ? 'is-selected' : ''; ?>">
						<input type="radio" name="shipping_mode" value="fixed" <?php checked( $opts['shipping_mode'], 'fixed' ); ?> />
						<strong><?php echo esc_html__( 'مبلغ ثابت', 'geodelivery-pro' ); ?></strong>
						<span><?php echo esc_html__( 'یک هزینه ثابت برای همه سفارش‌ها', 'geodelivery-pro' ); ?></span>
					</label>
					<label class="gdp-choice <?php echo 'osrm' === $opts['shipping_mode'] ? 'is-selected' : ''; ?>">
						<input type="radio" name="shipping_mode" value="osrm" <?php checked( $opts['shipping_mode'], 'osrm' ); ?> />
						<strong><?php echo esc_html__( 'مسیر جاده‌ای', 'geodelivery-pro' ); ?></strong>
						<span><?php echo esc_html__( 'فاصله واقعی مسیر (OSRM)', 'geodelivery-pro' ); ?></span>
					</label>
					<label class="gdp-choice <?php echo 'hybrid' === $opts['shipping_mode'] ? 'is-selected' : ''; ?>">
						<input type="radio" name="shipping_mode" value="hybrid" <?php checked( $opts['shipping_mode'], 'hybrid' ); ?> />
						<strong><?php echo esc_html__( 'فاصله + محدوده', 'geodelivery-pro' ); ?></strong>
						<span><?php echo esc_html__( 'ترکیب فاصله با مناطق رایگان/ممنوعه', 'geodelivery-pro' ); ?></span>
					</label>
				</div>

				<div class="gdp-field gdp-field--row gdp-onboarding__fees">
					<label class="gdp-field">
						<span><?php echo esc_html__( 'هزینه پایه', 'geodelivery-pro' ); ?></span>
						<input type="number" step="any" min="0" name="base_fee" value="<?php echo esc_attr( (string) $opts['base_fee'] ); ?>" />
					</label>
					<label class="gdp-field">
						<span><?php echo esc_html__( 'هزینه هر کیلومتر', 'geodelivery-pro' ); ?></span>
						<input type="number" step="any" min="0" name="per_km_fee" value="<?php echo esc_attr( (string) $opts['per_km_fee'] ); ?>" />
					</label>
				</div>

				<?php if ( $has_shipping_method ) : ?>
					<div class="gdp-callout gdp-callout--ok">
						<?php echo esc_html__( 'روش GeoDelivery Pro از قبل به یک منطقه ارسال ووکامرس اضافه شده است.', 'geodelivery-pro' ); ?>
					</div>
				<?php else : ?>
					<div class="gdp-callout gdp-callout--warn">
						<strong><?php echo esc_html__( 'یک کار مهم:', 'geodelivery-pro' ); ?></strong>
						<?php echo esc_html__( 'روش ارسال را به منطقه ووکامرس اضافه کنید.', 'geodelivery-pro' ); ?>
						<a class="button button-secondary" href="<?php echo esc_url( $zones_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'باز کردن مناطق ارسال', 'geodelivery-pro' ); ?></a>
					</div>
				<?php endif; ?>

			<?php else : ?>
				<h2><?php echo esc_html__( 'تقریباً آماده‌اید', 'geodelivery-pro' ); ?></h2>
				<p class="gdp-card__desc"><?php echo esc_html__( 'نقشه در تسویه‌حساب Classic و Blocks کار می‌کند. یک سفارش تست ثبت کنید.', 'geodelivery-pro' ); ?></p>

				<label class="gdp-choice gdp-choice--check is-selected">
					<input type="checkbox" name="location_required" value="1" <?php checked( ! empty( $opts['location_required'] ) ); ?> />
					<strong><?php echo esc_html__( 'تأیید موقعیت روی نقشه برای مشتری اجباری باشد', 'geodelivery-pro' ); ?></strong>
					<span><?php echo esc_html__( 'بدون پین تأییدشده، ثبت سفارش ممکن نیست.', 'geodelivery-pro' ); ?></span>
				</label>

				<ul class="gdp-onboarding__checklist">
					<li>
						<?php if ( $has_shipping_method ) : ?>
							<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'انجام شد', 'geodelivery-pro' ); ?></span>
						<?php else : ?>
							<span class="gdp-badge gdp-badge--fail"><?php echo esc_html__( 'باقی‌مانده', 'geodelivery-pro' ); ?></span>
						<?php endif; ?>
						<?php echo esc_html__( 'افزودن GeoDelivery Pro به منطقه ارسال ووکامرس', 'geodelivery-pro' ); ?>
						<?php if ( ! $has_shipping_method ) : ?>
							— <a href="<?php echo esc_url( $zones_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'الان اضافه کنید', 'geodelivery-pro' ); ?></a>
						<?php endif; ?>
					</li>
					<li>
						<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'آماده', 'geodelivery-pro' ); ?></span>
						<?php
						echo $is_blocks_checkout
							? esc_html__( 'Checkout بلوکی فعال است — نقشه روی بلوک لود می‌شود', 'geodelivery-pro' )
							: esc_html__( 'Checkout کلاسیک فعال است — نقشه پشتیبانی می‌شود', 'geodelivery-pro' );
						?>
					</li>
					<li>
						<span class="gdp-badge gdp-badge--ok"><?php echo esc_html__( 'بعداً', 'geodelivery-pro' ); ?></span>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=geodelivery-pro-zones' ) ); ?>"><?php echo esc_html__( 'رسم محدوده‌های رایگان یا ممنوعه', 'geodelivery-pro' ); ?></a>
					</li>
				</ul>
			<?php endif; ?>

			<p class="submit gdp-onboarding__actions">
				<?php
				submit_button(
					3 === $step ? __( 'پایان راه‌اندازی', 'geodelivery-pro' ) : __( 'ذخیره و ادامه', 'geodelivery-pro' ),
					'primary large',
					'submit',
					false
				);
				?>
			</p>
		</form>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="gdp-onboarding__skip">
			<input type="hidden" name="action" value="geodelivery_pro_onboarding_skip" />
			<?php wp_nonce_field( 'geodelivery_pro_onboarding_skip' ); ?>
			<button type="submit" class="button-link"><?php echo esc_html__( 'رد کردن ویزارد', 'geodelivery-pro' ); ?></button>
		</form>
	</div>
</div>
<script>
(function () {
	var grid = document.querySelector('.gdp-choice-grid');
	if (!grid) return;
	grid.addEventListener('change', function (e) {
		if (!e.target || e.target.name !== 'shipping_mode') return;
		grid.querySelectorAll('.gdp-choice').forEach(function (el) {
			el.classList.toggle('is-selected', el.contains(e.target) && e.target.checked);
		});
	});
})();
</script>
