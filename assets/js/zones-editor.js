/**
 * Admin zones editor — Leaflet.Draw (Milestone 5).
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProZones;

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

	function escapeAttr(str) {
		return escapeHtml(str).replace(/`/g, '&#96;');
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

	var mapElEarly = document.getElementById('gdp-zones-map');
	if (!cfg || typeof L === 'undefined' || !L.Control || !L.Control.Draw) {
		showFail(mapElEarly, (cfg && cfg.i18n && cfg.i18n.mapFail) || '');
		return;
	}
	ensureIcons();

	var state = {
		map: null,
		drawn: null,
		selectedId: null,
		layersById: {},
		zones: Array.isArray(cfg.zones) ? cfg.zones.slice() : []
	};

	var el = {
		name: document.getElementById('gdp-zone-name'),
		type: document.getElementById('gdp-zone-type'),
		priority: document.getElementById('gdp-zone-priority'),
		surcharge: document.getElementById('gdp-zone-surcharge'),
		message: document.getElementById('gdp-zone-message'),
		enabled: document.getElementById('gdp-zone-enabled'),
		list: document.getElementById('gdp-zone-list'),
		status: document.getElementById('gdp-zone-status'),
		apply: document.getElementById('gdp-zone-apply'),
		del: document.getElementById('gdp-zone-delete'),
		save: document.getElementById('gdp-zone-save'),
		map: document.getElementById('gdp-zones-map')
	};

	function colorFor(type) {
		return (cfg.colors && cfg.colors[type]) || '#2563eb';
	}

	function setStatus(msg, isError) {
		if (!el.status) {
			return;
		}
		el.status.textContent = msg || '';
		el.status.className = 'gdp-zones__status' + (isError ? ' is-error' : '');
	}

	function styleFor(type) {
		var c = colorFor(type);
		return {
			color: c,
			weight: 2,
			fillColor: c,
			fillOpacity: 0.25
		};
	}

	function layerToZoneData(layer, meta) {
		meta = meta || {};
		var type = meta.type || 'normal';
		var base = {
			id: meta.id || '',
			name: meta.name || 'Zone',
			type: type,
			priority: meta.priority != null ? Number(meta.priority) : 10,
			enabled: meta.enabled !== false && meta.enabled !== 0,
			surcharge: meta.surcharge != null ? Number(meta.surcharge) : 0,
			message: meta.message || '',
			color: colorFor(type)
		};

		if (layer instanceof L.Circle) {
			var c = layer.getLatLng();
			base.shape = 'circle';
			base.center = { lat: c.lat, lng: c.lng };
			base.radius_m = layer.getRadius();
			base.geojson = null;
			return base;
		}

		var gj = layer.toGeoJSON();
		var geom = gj.geometry || gj;
		base.shape = 'polygon';
		base.geojson = geom;
		base.center = null;
		base.radius_m = 0;
		return base;
	}

	function syncFormFromZone(zone) {
		if (!zone) {
			return;
		}
		el.name.value = zone.name || '';
		el.type.value = zone.type || 'normal';
		el.priority.value = zone.priority != null ? zone.priority : 10;
		el.surcharge.value = zone.surcharge != null ? zone.surcharge : 0;
		el.message.value = zone.message || '';
		el.enabled.checked = !!zone.enabled;
	}

	function formMeta() {
		return {
			name: el.name.value.trim() || 'Zone',
			type: el.type.value || 'normal',
			priority: parseInt(el.priority.value, 10) || 10,
			surcharge: parseFloat(el.surcharge.value) || 0,
			message: el.message.value.trim(),
			enabled: !!(el.enabled && el.enabled.checked)
		};
	}

	function rebuildList() {
		if (!el.list) {
			return;
		}
		el.list.innerHTML = '';
		state.zones.forEach(function (z) {
			var li = document.createElement('li');
			li.className = 'gdp-zones__item' + (z.id === state.selectedId ? ' is-active' : '');
			li.dataset.id = z.id;
			li.innerHTML =
				'<span class="gdp-zones__swatch" style="background:' +
				escapeAttr(z.color || colorFor(z.type)) +
				'"></span>' +
				'<span class="gdp-zones__item-name">' +
				escapeHtml(z.name || z.id) +
				'</span>' +
				'<span class="gdp-zones__item-meta">' +
				escapeHtml(z.type || '') +
				' · p' +
				escapeHtml(z.priority || 0) +
				(z.enabled ? '' : ' · off') +
				'</span>';
			li.addEventListener('click', function () {
				selectZone(z.id);
			});
			el.list.appendChild(li);
		});
	}

	function selectZone(id) {
		state.selectedId = id;
		var zone = state.zones.find(function (z) {
			return z.id === id;
		});
		if (zone) {
			syncFormFromZone(zone);
		}
		rebuildList();
		var layer = state.layersById[id];
		if (layer && state.map) {
			if (layer.getBounds) {
				state.map.fitBounds(layer.getBounds(), { padding: [24, 24] });
			} else if (layer.getLatLng) {
				state.map.setView(layer.getLatLng(), Math.max(state.map.getZoom(), 14));
			}
		}
	}

	function upsertZoneFromLayer(layer, meta) {
		var data = layerToZoneData(layer, meta);
		if (!data.id) {
			data.id = 'z_' + Math.random().toString(16).slice(2, 10);
		}
		layer._gdpZoneId = data.id;
		layer.setStyle(styleFor(data.type));

		state.layersById[data.id] = layer;
		var idx = state.zones.findIndex(function (z) {
			return z.id === data.id;
		});
		if (idx >= 0) {
			state.zones[idx] = data;
		} else {
			state.zones.push(data);
		}
		state.selectedId = data.id;
		rebuildList();
		return data;
	}

	function loadExisting() {
		state.zones.forEach(function (z) {
			var layer = null;
			if (z.shape === 'circle' && z.center && z.radius_m) {
				layer = L.circle([z.center.lat, z.center.lng], Object.assign({ radius: z.radius_m }, styleFor(z.type)));
			} else if (z.geojson) {
				layer = L.geoJSON(
					{ type: 'Feature', geometry: z.geojson, properties: {} },
					{ style: styleFor(z.type) }
				);
				// Use first path for edit.
				var layers = layer.getLayers();
				if (layers.length) {
					layer = layers[0];
					layer.setStyle(styleFor(z.type));
				}
			}
			if (!layer) {
				return;
			}
			layer._gdpZoneId = z.id;
			layer.on('click', function () {
				selectZone(z.id);
			});
			state.drawn.addLayer(layer);
			state.layersById[z.id] = layer;
		});
		rebuildList();
	}

	function collectZones() {
		var out = [];
		state.drawn.eachLayer(function (layer) {
			var id = layer._gdpZoneId;
			var existing = state.zones.find(function (z) {
				return z.id === id;
			}) || {};
			var meta = Object.assign({}, existing, { id: id || existing.id });
			if (id === state.selectedId) {
				meta = Object.assign(meta, formMeta());
			}
			out.push(layerToZoneData(layer, meta));
		});
		return out;
	}

	function initMap() {
		if (!el.map) {
			return;
		}
		var lat = Number(cfg.map.defaultLat) || 35.6892;
		var lng = Number(cfg.map.defaultLng) || 51.389;
		var zoom = Number(cfg.map.defaultZoom) || 12;

		state.map = L.map(el.map).setView([lat, lng], zoom);
		L.tileLayer(cfg.map.tileUrl, {
			attribution: cfg.map.attribution || '',
			maxZoom: 19
		}).addTo(state.map);

		state.drawn = new L.FeatureGroup();
		state.map.addLayer(state.drawn);

		var drawControl = new L.Control.Draw({
			edit: { featureGroup: state.drawn, remove: true },
			draw: {
				polygon: { allowIntersection: false, showArea: true },
				circle: true,
				rectangle: false,
				polyline: false,
				marker: false,
				circlemarker: false
			}
		});
		state.map.addControl(drawControl);

		state.map.on(L.Draw.Event.CREATED, function (e) {
			var layer = e.layer;
			var meta = formMeta();
			state.drawn.addLayer(layer);
			var data = upsertZoneFromLayer(layer, meta);
			layer.on('click', function () {
				selectZone(data.id);
			});
			setStatus(cfg.i18n.selectZone || '');
		});

		state.map.on(L.Draw.Event.DELETED, function (e) {
			e.layers.eachLayer(function (layer) {
				var id = layer._gdpZoneId;
				if (!id) {
					return;
				}
				delete state.layersById[id];
				state.zones = state.zones.filter(function (z) {
					return z.id !== id;
				});
				if (state.selectedId === id) {
					state.selectedId = null;
				}
			});
			rebuildList();
		});

		state.map.on(L.Draw.Event.EDITED, function () {
			state.zones = collectZones();
			rebuildList();
		});

		loadExisting();
		setTimeout(function () {
			state.map.invalidateSize();
		}, 200);
	}

	function bindUi() {
		if (el.apply) {
			el.apply.addEventListener('click', function () {
				if (!state.selectedId || !state.layersById[state.selectedId]) {
					setStatus(cfg.i18n.selectZone, true);
					return;
				}
				var layer = state.layersById[state.selectedId];
				var meta = Object.assign({ id: state.selectedId }, formMeta());
				upsertZoneFromLayer(layer, meta);
				setStatus(cfg.i18n.saved ? 'Updated (remember to Save all).' : 'Updated');
			});
		}

		if (el.del) {
			el.del.addEventListener('click', function () {
				if (!state.selectedId || !state.layersById[state.selectedId]) {
					return;
				}
				if (!window.confirm(cfg.i18n.confirmDel || 'Delete?')) {
					return;
				}
				var layer = state.layersById[state.selectedId];
				state.drawn.removeLayer(layer);
				delete state.layersById[state.selectedId];
				state.zones = state.zones.filter(function (z) {
					return z.id !== state.selectedId;
				});
				state.selectedId = null;
				rebuildList();
			});
		}

		if (el.save) {
			el.save.addEventListener('click', function () {
				var zones = collectZones();
				setStatus('Saving…');
				var body = new URLSearchParams();
				body.set('action', 'geodelivery_pro_save_zones');
				body.set('geodelivery_pro_nonce', cfg.nonce || '');
				body.set('zones', JSON.stringify(zones));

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
							setStatus(
								(json && json.data && json.data.message) || cfg.i18n.error,
								true
							);
							return;
						}
						state.zones = (json.data && json.data.zones) || zones;
						rebuildList();
						setStatus((json.data && json.data.message) || cfg.i18n.saved);
					})
					.catch(function () {
						setStatus(cfg.i18n.error, true);
					});
			});
		}
	}

	function ready(fn) {
		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', fn);
		} else {
			fn();
		}
	}

	ready(function () {
		// Object spread may fail on very old browsers — avoid in styleFor usage above for circle.
		initMap();
		bindUi();
	});
})();
