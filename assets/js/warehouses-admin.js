/**
 * Admin warehouses map editor (Milestone 6).
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProWarehouses;

	function showFail(el, msg) {
		if (!el) return;
		el.innerHTML = '<div class="gdp-map-fail">' + (msg || 'Map failed') + '</div>';
	}

	function escapeHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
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

	var mapElEarly = document.getElementById('gdp-warehouses-map');
	if (!cfg || typeof L === 'undefined') {
		showFail(mapElEarly, (cfg && cfg.i18n && cfg.i18n.mapFail) || '');
		return;
	}
	ensureIcons();

	var state = {
		map: null,
		markers: {},
		circles: {},
		selectedId: null,
		warehouses: Array.isArray(cfg.warehouses) ? cfg.warehouses.slice() : []
	};

	var el = {
		name: document.getElementById('gdp-wh-name'),
		address: document.getElementById('gdp-wh-address'),
		lat: document.getElementById('gdp-wh-lat'),
		lng: document.getElementById('gdp-wh-lng'),
		radius: document.getElementById('gdp-wh-radius'),
		priority: document.getElementById('gdp-wh-priority'),
		enabled: document.getElementById('gdp-wh-enabled'),
		list: document.getElementById('gdp-wh-list'),
		status: document.getElementById('gdp-wh-status'),
		btnNew: document.getElementById('gdp-wh-new'),
		btnApply: document.getElementById('gdp-wh-apply'),
		btnDel: document.getElementById('gdp-wh-delete'),
		btnSave: document.getElementById('gdp-wh-save'),
		map: document.getElementById('gdp-warehouses-map')
	};

	function setStatus(msg, isError) {
		if (!el.status) {
			return;
		}
		el.status.textContent = msg || '';
		el.status.className = 'gdp-zones__status' + (isError ? ' is-error' : '');
	}

	function formData(id) {
		return {
			id: id || state.selectedId || '',
			name: (el.name.value || '').trim() || cfg.i18n.newName,
			address: (el.address.value || '').trim(),
			lat: parseFloat(el.lat.value),
			lng: parseFloat(el.lng.value),
			radiusKm: parseFloat(el.radius.value) || 0,
			priority: parseInt(el.priority.value, 10) || 0,
			enabled: !!(el.enabled && el.enabled.checked)
		};
	}

	function fillForm(w) {
		if (!w) {
			return;
		}
		el.name.value = w.name || '';
		el.address.value = w.address || '';
		el.lat.value = w.lat != null ? w.lat : '';
		el.lng.value = w.lng != null ? w.lng : '';
		el.radius.value = w.radiusKm != null ? w.radiusKm : 0;
		el.priority.value = w.priority != null ? w.priority : 0;
		el.enabled.checked = w.enabled !== false && w.enabled !== 0;
	}

	function rebuildList() {
		if (!el.list) {
			return;
		}
		el.list.innerHTML = '';
		state.warehouses.forEach(function (w) {
			var li = document.createElement('li');
			li.className = 'gdp-zones__item' + (w.id === state.selectedId ? ' is-active' : '');
			li.innerHTML =
				'<span class="gdp-zones__swatch" style="background:#0d7a6f"></span>' +
				'<span class="gdp-zones__item-name">' +
				escapeHtml(w.name || w.id) +
				'</span>' +
				'<span class="gdp-zones__item-meta">' +
				(w.enabled ? 'on' : 'off') +
				' · r' +
				escapeHtml(w.radiusKm || 0) +
				'km</span>';
			li.addEventListener('click', function () {
				selectWarehouse(w.id);
			});
			el.list.appendChild(li);
		});
	}

	function effectiveRadiusKm(w) {
		var r = Number(w.radiusKm);
		if (r > 0) {
			return r;
		}
		return Number(cfg.globalRadius) || 0;
	}

	function upsertMarker(w) {
		if (w.lat == null || w.lng == null || isNaN(w.lat) || isNaN(w.lng)) {
			return;
		}
		if (state.markers[w.id]) {
			state.markers[w.id].setLatLng([w.lat, w.lng]);
		} else {
			var marker = L.marker([w.lat, w.lng], { draggable: true, title: w.name || w.id });
			marker.on('click', function () {
				selectWarehouse(w.id);
			});
			marker.on('dragend', function () {
				var p = marker.getLatLng();
				var item = state.warehouses.find(function (x) {
					return x.id === w.id;
				});
				if (item) {
					item.lat = p.lat;
					item.lng = p.lng;
					if (state.selectedId === w.id) {
						el.lat.value = p.lat;
						el.lng.value = p.lng;
					}
					drawCircle(item);
				}
			});
			marker.addTo(state.map);
			state.markers[w.id] = marker;
		}
		drawCircle(w);
	}

	function drawCircle(w) {
		var r = effectiveRadiusKm(w);
		if (state.circles[w.id]) {
			state.map.removeLayer(state.circles[w.id]);
			delete state.circles[w.id];
		}
		if (r <= 0 || w.lat == null || w.lng == null) {
			return;
		}
		state.circles[w.id] = L.circle([w.lat, w.lng], {
			radius: r * 1000,
			color: '#0d7a6f',
			weight: 1,
			fillOpacity: 0.06
		}).addTo(state.map);
	}

	function removeWarehouse(id) {
		if (state.markers[id]) {
			state.map.removeLayer(state.markers[id]);
			delete state.markers[id];
		}
		if (state.circles[id]) {
			state.map.removeLayer(state.circles[id]);
			delete state.circles[id];
		}
		state.warehouses = state.warehouses.filter(function (w) {
			return w.id !== id;
		});
		if (state.selectedId === id) {
			state.selectedId = null;
		}
		rebuildList();
	}

	function selectWarehouse(id) {
		state.selectedId = id;
		var w = state.warehouses.find(function (x) {
			return x.id === id;
		});
		if (w) {
			fillForm(w);
			if (state.markers[id]) {
				state.map.setView(state.markers[id].getLatLng(), Math.max(state.map.getZoom(), 13));
			}
		}
		rebuildList();
	}

	function applyFormToSelected() {
		if (!state.selectedId) {
			setStatus(cfg.i18n.needCoords, true);
			return false;
		}
		var data = formData(state.selectedId);
		if (isNaN(data.lat) || isNaN(data.lng)) {
			setStatus(cfg.i18n.needCoords, true);
			return false;
		}
		var idx = state.warehouses.findIndex(function (w) {
			return w.id === state.selectedId;
		});
		var row = {
			id: data.id,
			name: data.name,
			address: data.address,
			lat: data.lat,
			lng: data.lng,
			radiusKm: data.radiusKm,
			priority: data.priority,
			enabled: data.enabled
		};
		if (idx >= 0) {
			state.warehouses[idx] = row;
		} else {
			state.warehouses.push(row);
		}
		upsertMarker(row);
		rebuildList();
		return true;
	}

	function initMap() {
		var lat = Number(cfg.map.defaultLat) || 35.6892;
		var lng = Number(cfg.map.defaultLng) || 51.389;
		var zoom = Number(cfg.map.defaultZoom) || 12;
		state.map = L.map(el.map).setView([lat, lng], zoom);
		L.tileLayer(cfg.map.tileUrl, {
			attribution: cfg.map.attribution || '',
			maxZoom: 19
		}).addTo(state.map);

		state.map.on('click', function (e) {
			if (!state.selectedId) {
				var id = 'w_' + Math.random().toString(16).slice(2, 10);
				state.selectedId = id;
				el.lat.value = e.latlng.lat;
				el.lng.value = e.latlng.lng;
				if (!el.name.value) {
					el.name.value = cfg.i18n.newName;
				}
				applyFormToSelected();
				return;
			}
			el.lat.value = e.latlng.lat;
			el.lng.value = e.latlng.lng;
			applyFormToSelected();
		});

		state.warehouses.forEach(function (w) {
			upsertMarker(w);
		});
		if (state.warehouses.length) {
			selectWarehouse(state.warehouses[0].id);
		}
		rebuildList();
		setTimeout(function () {
			state.map.invalidateSize();
		}, 200);
	}

	function bindUi() {
		el.btnNew.addEventListener('click', function () {
			var id = 'w_' + Math.random().toString(16).slice(2, 10);
			state.selectedId = id;
			el.name.value = cfg.i18n.newName;
			el.address.value = '';
			el.lat.value = cfg.map.defaultLat;
			el.lng.value = cfg.map.defaultLng;
			el.radius.value = cfg.globalRadius || 0;
			el.priority.value = 0;
			el.enabled.checked = true;
			applyFormToSelected();
			setStatus(cfg.i18n.needCoords);
		});

		el.btnApply.addEventListener('click', function () {
			if (applyFormToSelected()) {
				setStatus('Updated (remember Save all).');
			}
		});

		el.btnDel.addEventListener('click', function () {
			if (!state.selectedId) {
				return;
			}
			if (!window.confirm(cfg.i18n.confirmDel || 'Delete?')) {
				return;
			}
			removeWarehouse(state.selectedId);
		});

		el.btnSave.addEventListener('click', function () {
			applyFormToSelected();
			var payload = state.warehouses.map(function (w) {
				return {
					id: w.id,
					name: w.name,
					address: w.address || '',
					lat: w.lat,
					lng: w.lng,
					radius_km: w.radiusKm,
					priority: w.priority,
					enabled: w.enabled ? 1 : 0
				};
			});
			setStatus('Saving…');
			var body = new URLSearchParams();
			body.set('action', 'geodelivery_pro_save_warehouses');
			body.set('geodelivery_pro_nonce', cfg.nonce || '');
			body.set('warehouses', JSON.stringify(payload));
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
					state.warehouses = (json.data && json.data.warehouses) || state.warehouses;
					rebuildList();
					setStatus((json.data && json.data.message) || cfg.i18n.saved);
				})
				.catch(function () {
					setStatus(cfg.i18n.error, true);
				});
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
		if (!el.map) {
			return;
		}
		initMap();
		bindUi();
	});
})();
