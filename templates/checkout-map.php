<?php
/**
 * Checkout delivery map template.
 *
 * @package GeoDelivery_Pro
 * @var array{lat:float|null,lng:float|null,address:string,confirmed:bool} $location
 * @var bool  $required
 * @var int   $height
 * @var bool  $rtl
 */

defined( 'ABSPATH' ) || exit;

$lat       = null !== $location['lat'] ? (string) $location['lat'] : '';
$lng       = null !== $location['lng'] ? (string) $location['lng'] : '';
$address   = $location['address'];
$confirmed = ! empty( $location['confirmed'] ) ? '1' : '';
?>
<div
	id="geodelivery-pro-checkout-map"
	class="gdp-checkout-map"
	dir="<?php echo $rtl ? 'rtl' : 'ltr'; ?>"
	data-required="<?php echo $required ? '1' : '0'; ?>"
>
	<h3 class="gdp-checkout-map__title">
		<?php echo esc_html__( 'موقعیت تحویل', 'geodelivery-pro' ); ?>
		<?php if ( $required ) : ?>
			<abbr class="required" title="<?php echo esc_attr__( 'الزامی', 'geodelivery-pro' ); ?>">*</abbr>
		<?php endif; ?>
	</h3>
	<p class="gdp-checkout-map__hint">
		<?php echo esc_html__( 'لطفاً موقعیت دقیق تحویل را روی نقشه انتخاب کنید', 'geodelivery-pro' ); ?>
	</p>

	<div class="gdp-checkout-map__search">
		<label class="screen-reader-text" for="gdp-address-search">
			<?php echo esc_html__( 'جستجوی آدرس', 'geodelivery-pro' ); ?>
		</label>
		<input
			type="search"
			id="gdp-address-search"
			class="gdp-checkout-map__search-input input-text"
			placeholder="<?php echo esc_attr__( 'جستجوی آدرس…', 'geodelivery-pro' ); ?>"
			autocomplete="off"
		/>
		<ul id="gdp-address-results" class="gdp-checkout-map__results" hidden></ul>
	</div>

	<div
		id="gdp-map-canvas"
		class="gdp-checkout-map__canvas"
		style="--gdp-map-height: <?php echo esc_attr( (string) max( 200, $height ) ); ?>px; height: <?php echo esc_attr( (string) max( 200, $height ) ); ?>px;"
		role="application"
		aria-label="<?php echo esc_attr__( 'نقشه انتخاب موقعیت تحویل', 'geodelivery-pro' ); ?>"
	></div>

	<div class="gdp-checkout-map__actions">
		<button type="button" class="gdp-checkout-map__btn gdp-checkout-map__btn--ghost" id="gdp-btn-locate">
			<?php echo esc_html__( 'تشخیص موقعیت من', 'geodelivery-pro' ); ?>
		</button>
		<button type="button" class="gdp-checkout-map__btn" id="gdp-btn-confirm">
			<?php echo esc_html__( 'تأیید موقعیت', 'geodelivery-pro' ); ?>
		</button>
		<button type="button" class="gdp-checkout-map__btn gdp-checkout-map__btn--ghost" id="gdp-btn-edit" hidden>
			<?php echo esc_html__( 'ویرایش موقعیت', 'geodelivery-pro' ); ?>
		</button>
	</div>

	<p id="gdp-map-status" class="gdp-checkout-map__status" aria-live="polite"></p>

	<input type="hidden" name="geodelivery_lat" id="geodelivery_lat" value="<?php echo esc_attr( $lat ); ?>" />
	<input type="hidden" name="geodelivery_lng" id="geodelivery_lng" value="<?php echo esc_attr( $lng ); ?>" />
	<input type="hidden" name="geodelivery_address" id="geodelivery_address" value="<?php echo esc_attr( $address ); ?>" />
	<input type="hidden" name="geodelivery_confirmed" id="geodelivery_confirmed" value="<?php echo esc_attr( $confirmed ); ?>" />
</div>
