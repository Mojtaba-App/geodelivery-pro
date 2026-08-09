/**
 * Admin JS — Milestone 1 (tabs UX helpers).
 */
(function ($) {
	'use strict';

	function initConfirmUninstall() {
		var $cb = $('input[name="geodelivery_pro_settings[delete_data_on_uninstall]"]');
		if (!$cb.length) {
			return;
		}
		$cb.on('change', function () {
			if (this.checked && window.geoDeliveryProAdmin && window.geoDeliveryProAdmin.i18n) {
				var ok = window.confirm(
					window.geoDeliveryProAdmin.i18n.confirm +
						'\n' +
						'Delete all GeoDelivery Pro data on uninstall?'
				);
				if (!ok) {
					this.checked = false;
				}
			}
		});
	}

	$(function () {
		initConfirmUninstall();
	});
})(jQuery);
