/**
 * Admin courier route map + optimize AJAX.
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProCourier;

	function showFail(el, msg) {
		if (!el) return;
		el.innerHTML = '<div class="gdp-map-fail">' + (msg || 'Map failed') + '</div>';
	}

	function ensureIcons() {
		var path = (cfg && cfg.map && cfg.map.leafletImagePath) || '';
		if (!path || typeof L === 'undefined' || !L.Icon || !L.Icon.Default) return;
		L.Icon.Default.mergeOptions({
			iconUrl: path + 'marker-icon.png',
			iconRetinaUrl: path + 'marker-icon-2x.png',
			shadowUrl: path + 'marker-shadow.png'
		});
	}

	var mapElEarly = document.getElementById('gdp-courier-map');
	if (!cfg || typeof L === 'undefined') {
		showFail(mapElEarly, (cfg && cfg.i18n && cfg.i18n.mapFail) || '');
		return;
	}
	ensureIcons();

	var state = {
		map: null,
		layer: null,
		lastRoute: null
	};

	var el = {
		map: document.getElementById('gdp-courier-map'),
		btn: document.getElementById('gdp-courier-optimize'),
		wh: document.getElementById('gdp-courier-warehouse'),
		status: document.getElementById('gdp-courier-status'),
		result: document.getElementById('gdp-courier-result'),
		url: document.getElementById('gdp-courier-url'),
		meta: document.getElementById('gdp-courier-meta'),
		seq: document.getElementById('gdp-courier-sequence'),
		copy: document.getElementById('gdp-courier-copy')
	};

	function setStatus(msg, isError) {
		if (!el.status) {
			return;
		}
		el.status.textContent = msg || '';
		el.status.className = 'gdp-zones__status' + (isError ? ' is-error' : '');
	}

	function selectedOrders() {
		var boxes = document.querySelectorAll('.gdp-courier-order:checked');
		var ids = [];
		boxes.forEach(function (b) {
			ids.push(b.value);
		});
		return ids;
	}

	function clearMapLayer() {
		if (state.layer) {
			state.map.removeLayer(state.layer);
			state.layer = null;
		}
	}

	function drawRoute(route) {
		clearMapLayer();
		state.layer = L.featureGroup().addTo(state.map);

		if (route.warehouse) {
			L.circleMarker([route.warehouse.lat, route.warehouse.lng], {
				radius: 8,
				color: '#0a3d38',
				fillColor: '#0d7a6f',
				fillOpacity: 1
			})
				.bindTooltip(route.warehouse.name || 'Warehouse')
				.addTo(state.layer);
		}

		(route.stops || []).forEach(function (s) {
			L.marker([s.lat, s.lng])
				.bindTooltip('#' + s.order_number + ' (' + s.sequence + ')')
				.addTo(state.layer);
		});

		if (route.geometry && route.geometry.coordinates) {
			var latlngs = route.geometry.coordinates.map(function (c) {
				return [c[1], c[0]];
			});
			L.polyline(latlngs, { color: '#0d7a6f', weight: 4, opacity: 0.85 }).addTo(state.layer);
		} else if (route.warehouse && route.stops && route.stops.length) {
			var line = [[route.warehouse.lat, route.warehouse.lng]];
			route.stops.forEach(function (s) {
				line.push([s.lat, s.lng]);
			});
			L.polyline(line, { color: '#0d7a6f', weight: 3, dashArray: '6 8' }).addTo(state.layer);
		}

		try {
			state.map.fitBounds(state.layer.getBounds(), { padding: [30, 30] });
		} catch (e) {
			/* empty */
		}
	}

	function showResult(data) {
		state.lastRoute = data.route;
		el.result.hidden = false;
		el.url.value = data.courierUrl || '';
		var bits = [];
		bits.push('optimizer: ' + (data.optimizer || ''));
		if (data.distanceKm != null) {
			bits.push(data.distanceKm + ' km');
		}
		if (data.durationMin != null) {
			bits.push('~' + data.durationMin + ' min');
		}
		if (data.expires) {
			bits.push('expires ' + new Date(data.expires * 1000).toLocaleString());
		}
		el.meta.textContent = bits.join(' · ');

		el.seq.innerHTML = '';
		(data.route.stops || []).forEach(function (s) {
			var li = document.createElement('li');
			li.textContent = s.sequence + '. #' + s.order_number + ' — ' + (s.customer || '');
			el.seq.appendChild(li);
		});

		drawRoute(data.route);
	}

	function initMap() {
		if (!el.map) {
			return;
		}
		state.map = L.map(el.map).setView(
			[Number(cfg.map.defaultLat) || 35.69, Number(cfg.map.defaultLng) || 51.39],
			Number(cfg.map.defaultZoom) || 12
		);
		L.tileLayer(cfg.map.tileUrl, {
			attribution: cfg.map.attribution || '',
			maxZoom: 19
		}).addTo(state.map);
		setTimeout(function () {
			state.map.invalidateSize();
		}, 200);
	}

	function optimize() {
		var ids = selectedOrders();
		if (!ids.length) {
			setStatus(cfg.i18n.needOrders, true);
			return;
		}
		setStatus('Optimizing…');
		var body = new URLSearchParams();
		body.set('action', 'geodelivery_pro_optimize_route');
		body.set('geodelivery_pro_nonce', cfg.nonce || '');
		body.set('order_ids', JSON.stringify(ids));
		body.set('warehouse_id', el.wh ? el.wh.value : '');

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		})
			.then(function (r) {
				return r.json();
			})
			.then(function (json) {
				if (!json || !json.success) {
					setStatus((json && json.data && json.data.message) || cfg.i18n.error, true);
					return;
				}
				setStatus(json.data.message || cfg.i18n.ok);
				showResult(json.data);
			})
			.catch(function () {
				setStatus(cfg.i18n.error, true);
			});
	}

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	ready(function () {
		initMap();
		if (el.btn) {
			el.btn.addEventListener('click', optimize);
		}
		if (el.copy) {
			el.copy.addEventListener('click', function () {
				if (!el.url.value) {
					return;
				}
				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(el.url.value).then(function () {
						setStatus(cfg.i18n.copied);
					});
				} else {
					el.url.select();
					document.execCommand('copy');
					setStatus(cfg.i18n.copied);
				}
			});
		}
	});
})();
