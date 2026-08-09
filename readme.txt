=== GeoDelivery Pro for WooCommerce ===
Contributors: geodeliverypro
Tags: woocommerce, shipping, map, leaflet, delivery, osm, geolocation
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Smart map-based delivery for WooCommerce — مشتری موقعیت را روی نقشه انتخاب می‌کند؛ هزینه فاصله/محدوده، چند انبار و مسیر پیک.

== Description ==

GeoDelivery Pro lets customers pick a precise delivery location on a map at checkout, then calculates shipping from your warehouse using radius, road distance (OSRM), or geofenced zones. Includes multi-warehouse selection and courier route optimization.

**Features (v1.5):**

* Checkout Leaflet map (Classic + WooCommerce Blocks) with confirm / edit location
* WooCommerce shipping method (Haversine, OSRM, hybrid, zones)
* Multi-warehouse nearest selection
* Delivery zones with Leaflet Draw (free / surcharge / forbidden)
* Courier route optimizer (OSRM Trip) + secure tokenized courier page
* Setup wizard, Tools (import/export, cache flush), System Status, Help & Docs

Classic Checkout and WooCommerce Blocks Checkout are supported (map + session location + shipping).

== Installation ==

1. Upload the `geodelivery-pro` folder to `/wp-content/plugins/` (zip root must be that folder).
2. Activate the plugin (WooCommerce must be active first).
3. Complete **GeoDelivery → Setup Wizard** (or skip) and pin your warehouse.
4. Add **GeoDelivery Pro** to a WooCommerce shipping zone.
5. Open **GeoDelivery → System Status** and confirm the setup checklist.
6. If courier links 404: **GeoDelivery → Tools → Flush rewrite rules**.

Full guide: `docs/INSTALL.md`. Live QA checklist: `docs/TESTING.md`. Store manager guide: `docs/USER.md` (also under **GeoDelivery → Help & Docs**).

== Frequently Asked Questions ==

= Does it work with WooCommerce Blocks checkout? =

Yes (v1.5+). The delivery map loads on the Checkout block; confirm a pin so shipping rates refresh. Classic Checkout remains fully supported. Address search is currently available on Classic checkout.

= Which map tiles are used? =

OpenStreetMap by default. You can set a custom tile URL. Follow the tile provider's usage policy.

== Changelog ==

= 1.5.2 =
* Fix Shop Manager settings save (Settings API capability aligned with manage_woocommerce).
* Fix Leaflet tile URL templates surviving sanitize (placeholders {s}/{z}/{x}/{y}).
* Escape zone/warehouse names in admin list UI; remove unused UI theme control; packaging for GitHub (LICENSE, README, .gitignore).

= 1.5.1 =
* Bundled Leaflet (fixes blank maps when CDN blocked); simplified 3-step Persian setup wizard; RTL/LTR layout polish; map/form spacing fixes.

= 1.5.0 =
* WooCommerce Blocks Checkout map (IntegrationInterface + Store API extensions), server validation on Store API checkout, cart_checkout_blocks declared compatible.

= 1.4.0 =
* Shared admin navigation; expanded fa_IR translations; courier phone masking option; settings sanitize + phone-mask tests.

= 1.3.0 =
* Help & Docs admin hub (inline markdown docs), plugin action/meta links, POT + fa_IR translations, settings quick links.

= 1.2.0 =
* Setup UX: warehouse map pin in Setup Wizard, live WC shipping-zone detection, courier public route map, shared setup status helper.

= 1.1.0 =
* Hardening: server-side radius/zone checks on confirm + checkout; Blocks checkout admin warning; outbound URL SSRF guards; System Status setup checklist; place-order client gate; new serviceability / URL / courier-token tests.

= 1.0.0 =
* Milestone 8: setup wizard, Tools (export/import, flush cache/rewrites), docs, release checklist, courier page hardening, System Status extras. Production MVP release.

= 0.7.0 =
* Milestone 7: route optimizer (OSRM Trip + nearest neighbor), secure tokenized courier page, admin Courier planner.

= 0.6.0 =
* Milestone 6: multi-warehouse manager, nearest-warehouse selection, per-warehouse radius, order warehouse meta, checkout warehouse overlay.

= 0.5.0 =
* Milestone 5: zone manager, Leaflet Draw editor, GeoJSON validation, point-in-polygon, free/surcharge/forbidden/normal rules, checkout zone overlay.

= 0.4.0 =
* Milestone 4: OSRM router provider, road-distance billing, routing cache, fallback fee / Haversine fallback, Routing settings tab.

= 0.3.0 =
* Milestone 3: GeoDelivery Pro shipping method, Haversine calculator, service radius, free-shipping threshold, checkout radius overlay.

= 0.2.0 =
* Milestone 2: checkout map (Leaflet), geolocation, address search, confirm/edit, session + order meta, checkout validation, admin/customer order location display.

= 0.1.0 =
* Milestone 1: bootstrap, activation, admin settings, assets, security/cache/logger foundations.
