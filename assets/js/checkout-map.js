/**
 * Checkout Leaflet map — GeoDelivery Pro (Milestone 2).
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProCheckout || null;
	var canvasEarly = document.getElementById('gdp-map-canvas');

	function showMapFail(el, msg) {
		if (!el) return;
		el.innerHTML = '<div class="gdp-map-fail">' + (msg || 'Map failed to load.') + '</div>';
	}

	function ensureLeafletIcons() {
		var path = (cfg && (cfg.leafletImagePath || (cfg.map && cfg.map.leafletImagePath))) || '';
		if (!path || typeof L === 'undefined' || !L.Icon || !L.Icon.Default) {
			return;
		}
		L.Icon.Default.mergeOptions({
			iconUrl: path + 'marker-icon.png',
			iconRetinaUrl: path + 'marker-icon-2x.png',
			shadowUrl: path + 'marker-shadow.png'
		});
	}

	if (!cfg || typeof L === 'undefined') {
		showMapFail(canvasEarly, (cfg && cfg.i18n && cfg.i18n.mapFail) || '');
		return;
	}

	ensureLeafletIcons();

	var state = {
		map: null,
		marker: null,
		radiusCircle: null,
		lat: cfg.location && cfg.location.lat != null ? Number(cfg.location.lat) : null,
		lng: cfg.location && cfg.location.lng != null ? Number(cfg.location.lng) : null,
		address: (cfg.location && cfg.location.address) || '',
		confirmed: !!(cfg.location && cfg.location.confirmed),
		searchTimer: null,
		busy: false
	};

	var el = {
		root: document.getElementById('geodelivery-pro-checkout-map'),
		canvas: document.getElementById('gdp-map-canvas'),
		status: document.getElementById('gdp-map-status'),
		lat: document.getElementById('geodelivery_lat'),
		lng: document.getElementById('geodelivery_lng'),
		address: document.getElementById('geodelivery_address'),
		confirmed: document.getElementById('geodelivery_confirmed'),
		search: document.getElementById('gdp-address-search'),
		results: document.getElementById('gdp-address-results'),
		btnLocate: document.getElementById('gdp-btn-locate'),
		btnConfirm: document.getElementById('gdp-btn-confirm'),
		btnEdit: document.getElementById('gdp-btn-edit')
	};

	if (!el.root || !el.canvas) {
		return;
	}

	function t(key, fallback) {
		return (cfg.i18n && cfg.i18n[key]) || fallback || key;
	}

	/** Haversine distance in km (client-side preview; server is authoritative). */
	function distanceKm(lat1, lng1, lat2, lng2) {
		var toRad = Math.PI / 180;
		var dLat = (lat2 - lat1) * toRad;
		var dLng = (lng2 - lng1) * toRad;
		var a =
			Math.sin(dLat / 2) * Math.sin(dLat / 2) +
			Math.cos(lat1 * toRad) * Math.cos(lat2 * toRad) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
		return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
	}

	function isWithinServiceRadius(lat, lng) {
		var list = cfg.warehouses && cfg.warehouses.length ? cfg.warehouses : null;
		if (list) {
			var covered = false;
			list.forEach(function (w) {
				if (!w || w.enabled === false) {
					return;
				}
				var r = Number(w.radiusKm);
				if (!r || r <= 0) {
					r = Number((cfg.warehouse && cfg.warehouse.radiusKm) || 0);
				}
				if (!r || r <= 0) {
					covered = true;
					return;
				}
				if (distanceKm(Number(w.lat), Number(w.lng), lat, lng) <= r) {
					covered = true;
				}
			});
			return covered;
		}
		var wh = cfg.warehouse || {};
		var radius = Number(wh.radiusKm);
		if (!radius || radius <= 0 || wh.lat == null || wh.lng == null) {
			return true;
		}
		return distanceKm(Number(wh.lat), Number(wh.lng), lat, lng) <= radius;
	}

	function drawWarehouses() {
		var list = cfg.warehouses && cfg.warehouses.length ? cfg.warehouses : null;
		if (list) {
			list.forEach(function (w) {
				if (!w || w.lat == null || w.lng == null) {
					return;
				}
				L.circleMarker([w.lat, w.lng], {
					radius: 6,
					color: '#0a3d38',
					fillColor: '#0d7a6f',
					fillOpacity: 1,
					weight: 2
				})
					.bindTooltip(w.name || 'Warehouse')
					.addTo(state.map);
				var r = Number(w.radiusKm);
				if (!r || r <= 0) {
					r = Number((cfg.warehouse && cfg.warehouse.radiusKm) || 0);
				}
				if (r > 0) {
					L.circle([w.lat, w.lng], {
						radius: r * 1000,
						color: '#0d7a6f',
						weight: 1,
						fillColor: '#0d7a6f',
						fillOpacity: 0.05
					}).addTo(state.map);
				}
			});
			return;
		}
		var wh = cfg.warehouse || {};
		var radiusKm = Number(wh.radiusKm);
		if (wh.lat != null && wh.lng != null && radiusKm > 0) {
			state.radiusCircle = L.circle([Number(wh.lat), Number(wh.lng)], {
				radius: radiusKm * 1000,
				color: '#0d7a6f',
				weight: 2,
				fillColor: '#0d7a6f',
				fillOpacity: 0.08
			}).addTo(state.map);
		}
	}

	/** Ray-casting PIP for GeoJSON polygon rings [lng,lat]. */
	function pointInRing(lat, lng, ring) {
		var inside = false;
		for (var i = 0, j = ring.length - 1; i < ring.length; j = i++) {
			var xi = ring[i][0];
			var yi = ring[i][1];
			var xj = ring[j][0];
			var yj = ring[j][1];
			var intersect =
				yi > lat !== yj > lat && lng < ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-12) + xi;
			if (intersect) {
				inside = !inside;
			}
		}
		return inside;
	}

	function findZoneAt(lat, lng) {
		var zones = cfg.zones || [];
		var matches = [];
		zones.forEach(function (z) {
			if (!z || z.enabled === false) {
				return;
			}
			var hit = false;
			if (z.shape === 'circle' && z.center && z.radius_m) {
				hit =
					distanceKm(z.center.lat, z.center.lng, lat, lng) * 1000 <= Number(z.radius_m);
			} else if (z.geojson && z.geojson.coordinates && z.geojson.coordinates[0]) {
				hit = pointInRing(lat, lng, z.geojson.coordinates[0]);
			}
			if (hit) {
				matches.push(z);
			}
		});
		matches.sort(function (a, b) {
			return (Number(b.priority) || 0) - (Number(a.priority) || 0);
		});
		return matches.length ? matches[0] : null;
	}

	function statusForZone(zone) {
		if (!zone) {
			return null;
		}
		if (zone.message) {
			return {
				msg: zone.message,
				type: zone.type === 'forbidden' ? 'error' : zone.type === 'free' ? 'ok' : 'info'
			};
		}
		if (zone.type === 'forbidden') {
			return { msg: t('zoneForbidden', 'موقعیت شما خارج از محدوده ارسال است'), type: 'error' };
		}
		if (zone.type === 'free') {
			return { msg: t('zoneFree', 'موقعیت شما شامل ارسال رایگان است'), type: 'ok' };
		}
		if (zone.type === 'surcharge') {
			return { msg: t('zoneSurcharge', 'این محدوده شامل هزینه ارسال اضافی است'), type: 'info' };
		}
		return null;
	}

	function drawZones() {
		var zones = cfg.zones || [];
		zones.forEach(function (z) {
			var color = z.color || '#2563eb';
			var style = { color: color, weight: 2, fillColor: color, fillOpacity: 0.18 };
			if (z.shape === 'circle' && z.center && z.radius_m) {
				L.circle([z.center.lat, z.center.lng], Object.assign({ radius: Number(z.radius_m) }, style)).addTo(
					state.map
				);
			} else if (z.geojson) {
				L.geoJSON(
					{ type: 'Feature', geometry: z.geojson, properties: {} },
					{ style: style }
				).addTo(state.map);
			}
		});
	}

	function setStatus(msg, type) {
		if (!el.status) {
			return;
		}
		el.status.textContent = msg || '';
		el.status.className = 'gdp-checkout-map__status' + (type ? ' is-' + type : '');
	}

	function syncHidden() {
		if (el.lat) {
			el.lat.value = state.lat != null ? String(state.lat) : '';
		}
		if (el.lng) {
			el.lng.value = state.lng != null ? String(state.lng) : '';
		}
		if (el.address) {
			el.address.value = state.address || '';
		}
		if (el.confirmed) {
			el.confirmed.value = state.confirmed ? '1' : '';
		}
		updateConfirmUi();
		triggerCheckoutUpdate();
	}

	function updateConfirmUi() {
		if (state.confirmed) {
			el.root.classList.add('is-confirmed');
			if (el.btnConfirm) {
				el.btnConfirm.hidden = true;
			}
			if (el.btnEdit) {
				el.btnEdit.hidden = false;
			}
		} else {
			el.root.classList.remove('is-confirmed');
			if (el.btnConfirm) {
				el.btnConfirm.hidden = false;
			}
			if (el.btnEdit) {
				el.btnEdit.hidden = true;
			}
		}
	}

	function triggerCheckoutUpdate() {
		if (typeof jQuery === 'undefined') {
			return;
		}
		jQuery(document.body).trigger('update_checkout');
	}

	function placeMarker(lat, lng, pan) {
		state.lat = Number(lat);
		state.lng = Number(lng);
		state.confirmed = false;

		if (!state.marker) {
			state.marker = L.marker([state.lat, state.lng], { draggable: true }).addTo(state.map);
			state.marker.on('dragend', function () {
				var p = state.marker.getLatLng();
				state.lat = p.lat;
				state.lng = p.lng;
				state.confirmed = false;
				state.address = '';
				syncHidden();
				setStatus(t('moved', 'موقعیت جابه‌جا شد. لطفاً تأیید کنید.'), 'info');
				reverseGeocode();
			});
		} else {
			state.marker.setLatLng([state.lat, state.lng]);
		}

		if (pan !== false) {
			state.map.setView([state.lat, state.lng], Math.max(state.map.getZoom(), 15));
		}

		syncHidden();
	}

	function post(action, data) {
		var body = new URLSearchParams();
		body.set('action', action);
		body.set('nonce', cfg.nonce || '');
		Object.keys(data || {}).forEach(function (k) {
			body.set(k, data[k]);
		});

		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: body.toString()
		}).then(function (res) {
			return res.json().then(function (json) {
				return { ok: res.ok, json: json };
			});
		});
	}

	function saveLocation(confirmed) {
		if (state.lat == null || state.lng == null) {
			setStatus(t('pickFirst', 'ابتدا روی نقشه یک نقطه انتخاب کنید.'), 'error');
			return Promise.resolve(false);
		}

		state.busy = true;
		setStatus(t('saving', 'در حال ذخیره…'), 'loading');

		return post('geodelivery_pro_save_location', {
			lat: state.lat,
			lng: state.lng,
			address: state.address || '',
			confirmed: confirmed ? '1' : ''
		})
			.then(function (res) {
				state.busy = false;
				if (!res.json || !res.json.success) {
					var msg =
						(res.json && res.json.data && res.json.data.message) ||
						t('error', 'خطایی رخ داد.');
					state.confirmed = false;
					if (
						res.json &&
						res.json.data &&
						res.json.data.location &&
						typeof res.json.data.location.lat === 'number'
					) {
						syncHidden();
					}
					if (state.marker && state.marker.dragging) {
						state.marker.dragging.enable();
					}
					setStatus(msg, 'error');
					return false;
				}
				var saved = (res.json.data && res.json.data.location) || {};
				state.confirmed = !!saved.confirmed;
				if (confirmed && !state.confirmed) {
					if (state.marker && state.marker.dragging) {
						state.marker.dragging.enable();
					}
					setStatus(
						(res.json.data && res.json.data.message) ||
							t('outside', 'موقعیت شما خارج از محدوده ارسال است'),
						'error'
					);
					syncHidden();
					return false;
				}
				if (confirmed) {
					setStatus(t('confirmed', 'ارسال به این موقعیت امکان‌پذیر است'), 'ok');
					if (state.marker && state.marker.dragging) {
						state.marker.dragging.disable();
					}
				} else {
					if (state.marker && state.marker.dragging) {
						state.marker.dragging.enable();
					}
					if (state.lat != null && !isWithinServiceRadius(state.lat, state.lng)) {
						setStatus(t('outside', 'موقعیت شما خارج از محدوده ارسال است'), 'error');
					} else {
						var zs = statusForZone(findZoneAt(state.lat, state.lng));
						if (zs && zs.type === 'error') {
							setStatus(zs.msg, 'error');
						} else if (zs) {
							setStatus(zs.msg, zs.type);
						} else {
							setStatus(t('saved', 'موقعیت ذخیره شد.'), 'info');
						}
					}
				}
				syncHidden();
				return true;
			})
			.catch(function () {
				state.busy = false;
				setStatus(t('error', 'خطایی رخ داد.'), 'error');
				return false;
			});
	}

	function reverseGeocode() {
		if (state.lat == null || state.lng == null) {
			return;
		}
		post('geodelivery_pro_reverse_geocode', { lat: state.lat, lng: state.lng })
			.then(function (res) {
				if (res.json && res.json.success && res.json.data) {
					state.address = res.json.data.address || '';
					syncHidden();
					if (state.address && el.search) {
						el.search.value = state.address;
					}
				}
			})
			.catch(function () {
				/* silent — coords still usable */
			});
	}

	function hideResults() {
		if (!el.results) {
			return;
		}
		el.results.hidden = true;
		el.results.innerHTML = '';
	}

	function showResults(items) {
		if (!el.results) {
			return;
		}
		el.results.innerHTML = '';
		if (!items || !items.length) {
			hideResults();
			setStatus(t('noResults', 'نتیجه‌ای یافت نشد.'), 'info');
			return;
		}
		items.forEach(function (item) {
			var li = document.createElement('li');
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.textContent = item.display_name;
			btn.addEventListener('click', function () {
				placeMarker(item.lat, item.lng, true);
				state.address = item.display_name || '';
				if (el.search) {
					el.search.value = state.address;
				}
				hideResults();
				syncHidden();
				setStatus(t('pickConfirm', 'موقعیت انتخاب شد. تأیید کنید.'), 'info');
				saveLocation(false);
			});
			li.appendChild(btn);
			el.results.appendChild(li);
		});
		el.results.hidden = false;
	}

	function onSearchInput() {
		var q = (el.search && el.search.value ? el.search.value : '').trim();
		clearTimeout(state.searchTimer);
		if (q.length < 3) {
			hideResults();
			return;
		}
		state.searchTimer = setTimeout(function () {
			setStatus(t('searching', 'در حال جستجو…'), 'loading');
			post('geodelivery_pro_search_address', { query: q })
				.then(function (res) {
					if (!res.json || !res.json.success) {
						var msg =
							(res.json && res.json.data && res.json.data.message) ||
							t('searchFail', 'جستجو ناموفق بود.');
						setStatus(msg, 'error');
						hideResults();
						return;
					}
					setStatus('', '');
					showResults(res.json.data.results || []);
				})
				.catch(function () {
					setStatus(t('searchFail', 'جستجو ناموفق بود.'), 'error');
				});
		}, 400);
	}

	function locateMe() {
		if (!navigator.geolocation) {
			setStatus(t('noGeo', 'مرورگر از موقعیت‌یابی پشتیبانی نمی‌کند.'), 'error');
			return;
		}
		setStatus(t('locating', 'در حال دریافت موقعیت…'), 'loading');
		navigator.geolocation.getCurrentPosition(
			function (pos) {
				placeMarker(pos.coords.latitude, pos.coords.longitude, true);
				setStatus(t('pickConfirm', 'موقعیت انتخاب شد. تأیید کنید.'), 'info');
				reverseGeocode();
				saveLocation(false);
			},
			function () {
				setStatus(t('geoDenied', 'دسترسی به موقعیت رد شد یا ناموفق بود.'), 'error');
			},
			{ enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
		);
	}

	function initMap() {
		var startLat = state.lat != null ? state.lat : Number(cfg.map.defaultLat);
		var startLng = state.lng != null ? state.lng : Number(cfg.map.defaultLng);
		var zoom = Number(cfg.map.defaultZoom) || 12;

		state.map = L.map(el.canvas, {
			scrollWheelZoom: true,
			attributionControl: true
		}).setView([startLat, startLng], zoom);

		L.tileLayer(cfg.map.tileUrl, {
			attribution: cfg.map.attribution || '',
			maxZoom: 19
		}).addTo(state.map);

		drawWarehouses();
		drawZones();

		state.map.on('click', function (e) {
			if (state.confirmed) {
				return;
			}
			placeMarker(e.latlng.lat, e.latlng.lng, false);
			state.address = '';
			setStatus(t('pickConfirm', 'موقعیت انتخاب شد. تأیید کنید.'), 'info');
			reverseGeocode();
			saveLocation(false);
		});

		if (state.lat != null && state.lng != null) {
			placeMarker(state.lat, state.lng, false);
			state.confirmed = !!(cfg.location && cfg.location.confirmed);
			syncHidden();
			if (state.confirmed) {
				setStatus(t('confirmed', 'ارسال به این موقعیت امکان‌پذیر است'), 'ok');
				if (state.marker && state.marker.dragging) {
					state.marker.dragging.disable();
				}
			}
		}

		// Fix grey tiles inside late-visible checkout layouts.
		setTimeout(function () {
			state.map.invalidateSize();
		}, 200);

		if (typeof jQuery !== 'undefined') {
			jQuery(document.body).on('updated_checkout', function () {
				if (state.map) {
					state.map.invalidateSize();
				}
			});
		}
	}

	function bindUi() {
		if (el.btnLocate) {
			el.btnLocate.addEventListener('click', function (e) {
				e.preventDefault();
				locateMe();
			});
		}
		if (el.btnConfirm) {
			el.btnConfirm.addEventListener('click', function (e) {
				e.preventDefault();
				if (state.busy) {
					return;
				}
				if (state.lat == null || state.lng == null) {
					setStatus(t('pickFirst', 'ابتدا روی نقشه یک نقطه انتخاب کنید.'), 'error');
					return;
				}
				if (!isWithinServiceRadius(state.lat, state.lng)) {
					setStatus(t('outside', 'موقعیت شما خارج از محدوده ارسال است'), 'error');
					return;
				}
				var zone = findZoneAt(state.lat, state.lng);
				if (zone && zone.type === 'forbidden') {
					var zstat = statusForZone(zone);
					setStatus(zstat ? zstat.msg : t('zoneForbidden'), 'error');
					return;
				}
				saveLocation(true).then(function (ok) {
					if (!ok) {
						return;
					}
					var zs = statusForZone(findZoneAt(state.lat, state.lng));
					if (zs) {
						setStatus(zs.msg, zs.type);
					}
				});
			});
		}
		if (el.btnEdit) {
			el.btnEdit.addEventListener('click', function (e) {
				e.preventDefault();
				state.confirmed = false;
				if (state.marker) {
					state.marker.dragging.enable();
				}
				syncHidden();
				setStatus(t('editing', 'می‌توانید موقعیت را ویرایش کنید.'), 'info');
				saveLocation(false);
			});
		}
		if (el.search) {
			el.search.addEventListener('input', onSearchInput);
			el.search.addEventListener('keydown', function (e) {
				if (e.key === 'Escape') {
					hideResults();
				}
			});
		}
		document.addEventListener('click', function (e) {
			if (!el.results || el.results.hidden) {
				return;
			}
			if (el.root.contains(e.target)) {
				return;
			}
			hideResults();
		});

		// Soft client-side gate; server still enforces on checkout_process.
		if (cfg.required && typeof jQuery !== 'undefined') {
			jQuery(function ($) {
				$(document.body).on('checkout_place_order', function () {
					if (state.confirmed) {
						return true;
					}
					setStatus(
						t('required', 'لطفاً موقعیت دقیق تحویل را روی نقشه انتخاب و تأیید کنید.'),
						'error'
					);
					if (el.root && el.root.scrollIntoView) {
						el.root.scrollIntoView({ behavior: 'smooth', block: 'center' });
					}
					return false;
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
		initMap();
		bindUi();
		updateConfirmUi();
		window.GeoDeliveryProCheckout = {
			ready: true,
			getLocation: function () {
				return {
					lat: state.lat,
					lng: state.lng,
					address: state.address,
					confirmed: state.confirmed
				};
			}
		};
	});
})();
