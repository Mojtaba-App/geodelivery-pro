/**
 * Admin order map (read-only marker).
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProOrderMap;

	function ensureIcons() {
		if (!cfg || !cfg.leafletImagePath || typeof L === 'undefined' || !L.Icon || !L.Icon.Default) {
			return;
		}
		L.Icon.Default.mergeOptions({
			iconUrl: cfg.leafletImagePath + 'marker-icon.png',
			iconRetinaUrl: cfg.leafletImagePath + 'marker-icon-2x.png',
			shadowUrl: cfg.leafletImagePath + 'marker-shadow.png'
		});
	}

	function init() {
		var el = document.getElementById('gdp-admin-order-map');
		if (!el || !cfg || cfg.lat == null || cfg.lng == null) {
			return;
		}
		if (typeof L === 'undefined') {
			el.innerHTML = '<div class="gdp-map-fail">Map failed to load.</div>';
			return;
		}
		ensureIcons();

		var map = L.map(el, { scrollWheelZoom: false }).setView([cfg.lat, cfg.lng], cfg.zoom || 15);
		L.tileLayer(cfg.tileUrl, {
			attribution: cfg.attribution || '',
			maxZoom: 19
		}).addTo(map);
		L.marker([cfg.lat, cfg.lng]).addTo(map);

		setTimeout(function () {
			map.invalidateSize(true);
		}, 150);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
