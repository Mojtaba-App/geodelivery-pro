/**
 * Blocks checkout map (vanilla JS + Leaflet + Store API extension data).
 */
(function () {
	'use strict';

	var cfg = window.geoDeliveryProBlocks;

	function ensureIcons() {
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
		return;
	}

	ensureIcons();

	var state = {
		map: null,
		marker: null,
		circle: null,
		lat: cfg.location && cfg.location.lat != null ? Number(cfg.location.lat) : null,
		lng: cfg.location && cfg.location.lng != null ? Number(cfg.location.lng) : null,
		address: (cfg.location && cfg.location.address) || '',
		confirmed: !!(cfg.location && cfg.location.confirmed),
		busy: false,
		mounted: false
	};

	function t(key, fallback) {
		return (cfg.i18n && cfg.i18n[key]) || fallback || key;
	}

	function haversineKm(aLat, aLng, bLat, bLng) {
		var R = 6371;
		var dLat = ((bLat - aLat) * Math.PI) / 180;
		var dLng = ((bLng - aLng) * Math.PI) / 180;
		var la1 = (aLat * Math.PI) / 180;
		var la2 = (bLat * Math.PI) / 180;
		var h =
			Math.sin(dLat / 2) * Math.sin(dLat / 2) +
			Math.cos(la1) * Math.cos(la2) * Math.sin(dLng / 2) * Math.sin(dLng / 2);
		return 2 * R * Math.asin(Math.sqrt(h));
	}

	function withinRadius(lat, lng) {
		var list = Array.isArray(cfg.warehouses) ? cfg.warehouses : [];
		if (list.length) {
			return list.some(function (w) {
				if (!w || w.lat == null || w.lng == null) return false;
				var r = w.radiusKm != null ? Number(w.radiusKm) : Number(cfg.warehouse.radiusKm || 0);
				if (!(r > 0)) return true;
				return haversineKm(lat, lng, Number(w.lat), Number(w.lng)) <= r;
			});
		}
		var wh = cfg.warehouse || {};
		var r = Number(wh.radiusKm || 0);
		if (!(r > 0) || wh.lat == null) return true;
		return haversineKm(lat, lng, Number(wh.lat), Number(wh.lng)) <= r;
	}

	function setStatus(el, msg, type) {
		if (!el) return;
		el.textContent = msg || '';
		el.className = 'gdp-blocks-map__status' + (type ? ' is-' + type : '');
	}

	function pushExtensionData() {
		try {
			if (window.wp && wp.data && wp.data.dispatch) {
				var d = wp.data.dispatch('wc/store/checkout');
				if (d && typeof d.setExtensionData === 'function') {
					d.setExtensionData(cfg.namespace || 'geodelivery-pro', {
						lat: state.lat,
						lng: state.lng,
						address: state.address || '',
						confirmed: !!state.confirmed
					});
				}
			}
		} catch (e) {
			/* ignore */
		}
	}

	function refreshCart() {
		try {
			if (window.wp && wp.data && wp.data.dispatch) {
				var cart = wp.data.dispatch('wc/store/cart');
				if (cart) {
					if (typeof cart.invalidateResolutionForStore === 'function') {
						cart.invalidateResolutionForStore();
					}
					if (typeof cart.receiveCart === 'function' === false && typeof cart.applyCoupon === 'function') {
						/* noop */
					}
				}
			}
		} catch (e2) {
			/* ignore */
		}
		// Force a lightweight GET so shipping packages rebuild from session.
		try {
			fetch((window.wpApiSettings && wpApiSettings.root ? wpApiSettings.root : '/wp-json/') + 'wc/store/v1/cart', {
				credentials: 'same-origin',
				headers: { Accept: 'application/json' }
			}).then(function () {
				if (window.wp && wp.data && wp.data.dispatch('wc/store/cart') && wp.data.dispatch('wc/store/cart').invalidateResolutionForStore) {
					wp.data.dispatch('wc/store/cart').invalidateResolutionForStore();
				}
			});
		} catch (e3) {
			/* ignore */
		}
	}

	function post(action, data) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		Object.keys(data || {}).forEach(function (k) {
			body.append(k, data[k] == null ? '' : data[k]);
		});
		return fetch(cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body }).then(function (r) {
			return r.json().then(function (json) {
				return { ok: r.ok, json: json };
			});
		});
	}

	function save(confirmed, statusEl) {
		if (state.lat == null || state.lng == null) {
			setStatus(statusEl, t('pickFirst'), 'error');
			return Promise.resolve(false);
		}
		state.busy = true;
		setStatus(statusEl, t('saving'), 'loading');
		return post('geodelivery_pro_save_location', {
			lat: state.lat,
			lng: state.lng,
			address: state.address || '',
			confirmed: confirmed ? '1' : ''
		})
			.then(function (res) {
				state.busy = false;
				if (!res.json || !res.json.success) {
					state.confirmed = false;
					var msg =
						(res.json && res.json.data && res.json.data.message) || t('error');
					setStatus(statusEl, msg, 'error');
					pushExtensionData();
					return false;
				}
				var saved = (res.json.data && res.json.data.location) || {};
				state.confirmed = !!saved.confirmed;
				if (confirmed && !state.confirmed) {
					setStatus(statusEl, (res.json.data && res.json.data.message) || t('outside'), 'error');
					pushExtensionData();
					return false;
				}
				setStatus(
					statusEl,
					state.confirmed ? t('confirmed') : t('pickConfirm'),
					state.confirmed ? 'ok' : 'info'
				);
				pushExtensionData();
				refreshCart();
				updateUi();
				return true;
			})
			.catch(function () {
				state.busy = false;
				setStatus(statusEl, t('error'), 'error');
				return false;
			});
	}

	function placeMarker(lat, lng) {
		state.lat = lat;
		state.lng = lng;
		state.confirmed = false;
		if (state.marker) {
			state.marker.setLatLng([lat, lng]);
		} else {
			state.marker = L.marker([lat, lng], { draggable: true }).addTo(state.map);
			state.marker.on('dragend', function () {
				var p = state.marker.getLatLng();
				placeMarker(p.lat, p.lng);
				save(false, document.getElementById('gdp-blocks-status'));
			});
		}
		drawRadius();
		updateUi();
	}

	function drawRadius() {
		if (state.circle) {
			state.map.removeLayer(state.circle);
			state.circle = null;
		}
		var wh = cfg.warehouse || {};
		var r = Number(wh.radiusKm || 0);
		if (r > 0 && wh.lat != null && wh.lng != null) {
			state.circle = L.circle([wh.lat, wh.lng], {
				radius: r * 1000,
				color: '#0d7a6f',
				weight: 2,
				fillOpacity: 0.08
			}).addTo(state.map);
		}
	}

	function updateUi() {
		var root = document.getElementById('gdp-blocks-map-root');
		if (!root) return;
		root.classList.toggle('is-confirmed', !!state.confirmed);
		var btnC = document.getElementById('gdp-blocks-confirm');
		var btnE = document.getElementById('gdp-blocks-edit');
		if (btnC) btnC.hidden = !!state.confirmed;
		if (btnE) btnE.hidden = !state.confirmed;
	}

	function buildPanel() {
		var wrap = document.createElement('div');
		wrap.id = 'gdp-blocks-map-root';
		wrap.className = 'gdp-blocks-map' + (state.confirmed ? ' is-confirmed' : '');
		wrap.innerHTML =
			'<h3 class="gdp-blocks-map__title"></h3>' +
			'<div id="gdp-blocks-leaflet" class="gdp-blocks-map__canvas" role="application"></div>' +
			'<p id="gdp-blocks-status" class="gdp-blocks-map__status" aria-live="polite"></p>' +
			'<div class="gdp-blocks-map__actions">' +
			'<button type="button" class="gdp-blocks-map__btn" id="gdp-blocks-locate"></button>' +
			'<button type="button" class="gdp-blocks-map__btn gdp-blocks-map__btn--primary" id="gdp-blocks-confirm"></button>' +
			'<button type="button" class="gdp-blocks-map__btn" id="gdp-blocks-edit" hidden></button>' +
			'</div>';
		wrap.querySelector('.gdp-blocks-map__title').textContent = t('title');
		wrap.querySelector('#gdp-blocks-locate').textContent = t('locateBtn');
		wrap.querySelector('#gdp-blocks-confirm').textContent = t('confirmBtn');
		wrap.querySelector('#gdp-blocks-edit').textContent = t('editBtn');
		return wrap;
	}

	function findMountPoint() {
		return (
			document.querySelector('.wp-block-woocommerce-checkout-shipping-address-block') ||
			document.querySelector('.wp-block-woocommerce-checkout-shipping-methods-block') ||
			document.querySelector('.wc-block-components-address-form') ||
			document.querySelector('.wp-block-woocommerce-checkout-fields-block') ||
			document.querySelector('.wp-block-woocommerce-checkout')
		);
	}

	function initMap(panel) {
		var el = panel.querySelector('#gdp-blocks-leaflet');
		var centerLat = state.lat != null ? state.lat : Number(cfg.map.defaultLat);
		var centerLng = state.lng != null ? state.lng : Number(cfg.map.defaultLng);
		state.map = L.map(el, { scrollWheelZoom: false }).setView(
			[centerLat, centerLng],
			Number(cfg.map.defaultZoom || 12)
		);
		L.tileLayer(cfg.map.tileUrl, {
			attribution: cfg.map.attribution || '',
			maxZoom: 19
		}).addTo(state.map);

		drawRadius();
		if (state.lat != null && state.lng != null) {
			placeMarker(state.lat, state.lng);
			if (state.confirmed) {
				state.confirmed = true;
				if (state.marker && state.marker.dragging) state.marker.dragging.disable();
			}
		}

		state.map.on('click', function (e) {
			if (state.confirmed || state.busy) return;
			placeMarker(e.latlng.lat, e.latlng.lng);
			setStatus(panel.querySelector('#gdp-blocks-status'), t('pickConfirm'), 'info');
			save(false, panel.querySelector('#gdp-blocks-status'));
		});

		panel.querySelector('#gdp-blocks-locate').addEventListener('click', function () {
			if (!navigator.geolocation) {
				setStatus(panel.querySelector('#gdp-blocks-status'), t('error'), 'error');
				return;
			}
			navigator.geolocation.getCurrentPosition(
				function (pos) {
					placeMarker(pos.coords.latitude, pos.coords.longitude);
					state.map.setView([state.lat, state.lng], Math.max(state.map.getZoom(), 15));
					save(false, panel.querySelector('#gdp-blocks-status'));
				},
				function () {
					setStatus(panel.querySelector('#gdp-blocks-status'), t('error'), 'error');
				},
				{ enableHighAccuracy: true, timeout: 10000 }
			);
		});

		panel.querySelector('#gdp-blocks-confirm').addEventListener('click', function () {
			if (state.busy) return;
			if (state.lat == null) {
				setStatus(panel.querySelector('#gdp-blocks-status'), t('pickFirst'), 'error');
				return;
			}
			if (!withinRadius(state.lat, state.lng)) {
				setStatus(panel.querySelector('#gdp-blocks-status'), t('outside'), 'error');
				return;
			}
			save(true, panel.querySelector('#gdp-blocks-status')).then(function (ok) {
				if (ok && state.marker && state.marker.dragging) state.marker.dragging.disable();
			});
		});

		panel.querySelector('#gdp-blocks-edit').addEventListener('click', function () {
			state.confirmed = false;
			if (state.marker && state.marker.dragging) state.marker.dragging.enable();
			updateUi();
			save(false, panel.querySelector('#gdp-blocks-status'));
		});

		setTimeout(function () {
			state.map.invalidateSize();
		}, 120);
		pushExtensionData();
		updateUi();
	}

	function mount() {
		if (state.mounted || document.getElementById('gdp-blocks-map-root')) {
			state.mounted = true;
			return;
		}
		var target = findMountPoint();
		if (!target) return;
		var panel = buildPanel();
		if (target.classList.contains('wp-block-woocommerce-checkout') || target.classList.contains('wp-block-woocommerce-checkout-fields-block')) {
			target.insertBefore(panel, target.firstChild);
		} else {
			target.parentNode.insertBefore(panel, target.nextSibling);
		}
		state.mounted = true;
		initMap(panel);
	}

	function boot() {
		mount();
		var tries = 0;
		var timer = setInterval(function () {
			tries += 1;
			mount();
			if (state.mounted || tries > 40) clearInterval(timer);
		}, 500);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
