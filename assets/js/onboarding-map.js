/**
 * Setup Wizard warehouse map pin (click / drag).
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProOnboarding;

	function showFail(el, msg) {
		if (!el) {
			return;
		}
		el.innerHTML = '<div class="gdp-map-fail">' + (msg || 'Map failed to load.') + '</div>';
	}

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

	var el = {
		map: document.getElementById('gdp-onboarding-map'),
		lat: document.querySelector('input[name="warehouse_lat"]'),
		lng: document.querySelector('input[name="warehouse_lng"]'),
		radius: document.querySelector('input[name="service_radius_km"]'),
		hint: document.getElementById('gdp-onboarding-map-hint')
	};

	if (!cfg) {
		return;
	}

	if (typeof L === 'undefined') {
		showFail(el.map, (cfg.i18n && cfg.i18n.mapFail) || '');
		return;
	}

	if (!el.map || !el.lat || !el.lng) {
		return;
	}

	ensureIcons();

	var map;
	var marker;
	var circle;

	function readPoint() {
		var lat = parseFloat(el.lat.value);
		var lng = parseFloat(el.lng.value);
		if (!isFinite(lat) || !isFinite(lng)) {
			return {
				lat: cfg.defaultLat,
				lng: cfg.defaultLng
			};
		}
		return { lat: lat, lng: lng };
	}

	function readRadiusKm() {
		var r = parseFloat(el.radius && el.radius.value);
		return isFinite(r) && r > 0 ? r : 0;
	}

	function setHint(msg) {
		if (el.hint) {
			el.hint.textContent = msg || '';
		}
	}

	function syncCircle(lat, lng) {
		var rKm = readRadiusKm();
		if (circle) {
			map.removeLayer(circle);
			circle = null;
		}
		if (rKm > 0) {
			circle = L.circle([lat, lng], {
				radius: rKm * 1000,
				color: '#0d7a6f',
				weight: 2,
				fillColor: '#0d7a6f',
				fillOpacity: 0.12
			}).addTo(map);
		}
	}

	function placeMarker(lat, lng, pan) {
		el.lat.value = Number(lat).toFixed(7);
		el.lng.value = Number(lng).toFixed(7);
		if (marker) {
			marker.setLatLng([lat, lng]);
		} else {
			marker = L.marker([lat, lng], { draggable: true }).addTo(map);
			marker.on('dragend', function () {
				var p = marker.getLatLng();
				placeMarker(p.lat, p.lng, false);
				setHint(cfg.i18n.moved || '');
			});
		}
		syncCircle(lat, lng);
		if (pan) {
			map.setView([lat, lng], Math.max(map.getZoom(), cfg.defaultZoom || 12));
		}
	}

	function init() {
		var p = readPoint();
		map = L.map(el.map, { scrollWheelZoom: false }).setView([p.lat, p.lng], cfg.defaultZoom || 12);
		L.tileLayer(cfg.tileUrl, {
			attribution: cfg.attribution || '',
			maxZoom: 19
		}).addTo(map);

		placeMarker(p.lat, p.lng, false);
		setHint(cfg.i18n.click || '');

		map.on('click', function (e) {
			placeMarker(e.latlng.lat, e.latlng.lng, false);
			setHint(cfg.i18n.pinned || '');
		});

		['change', 'input'].forEach(function (evt) {
			el.lat.addEventListener(evt, function () {
				var pt = readPoint();
				placeMarker(pt.lat, pt.lng, true);
			});
			el.lng.addEventListener(evt, function () {
				var pt = readPoint();
				placeMarker(pt.lat, pt.lng, true);
			});
			if (el.radius) {
				el.radius.addEventListener(evt, function () {
					var pt = readPoint();
					syncCircle(pt.lat, pt.lng);
				});
			}
		});

		setTimeout(function () {
			map.invalidateSize(true);
		}, 120);
		setTimeout(function () {
			map.invalidateSize(true);
		}, 400);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
