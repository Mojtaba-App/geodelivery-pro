# GeoDelivery Pro — Architecture & Implementation Plan

## Summary

**GeoDelivery Pro** (`geodelivery-pro`) is a WooCommerce extension that captures customer delivery coordinates on checkout (Leaflet + OSM), prices shipping via Haversine / OSRM / zones / polygons, supports warehouses, and optimizes courier routes.

## Design decisions

| Decision | Choice | Why |
|----------|--------|-----|
| Architecture | OOP + SPL autoload, `GeoDelivery_Pro_` prefix | WP-friendly, no Composer required for end users |
| Settings | Single option array + Settings API | Atomic save, easy export later |
| Shipping | WC Shipping Method API (M3) | Native cart totals / taxes / zones |
| Maps | Leaflet 1.9 + configurable tiles | OSS, no Google billing |
| Geocode | Provider interface → Nominatim first | Swappable (Neshan, Balad, Mapbox) |
| Routing | Provider interface → OSRM | Self-hostable; Trip API for courier |
| Cache | Transients (`gdp_c_*`) | Zero infra; flushable |
| Coords | Internal always `lat,lng`; OSRM adapter flips | Prevent lat/lng bugs |
| Security | Nonces, `manage_woocommerce`, coord bounds, rate limits | Storefront + admin |
| Assets | Conditional enqueue only | No global Leaflet tax |
| HPOS | Declared compatible | Modern WC |
| Blocks | Compatible (v1.5+) | Classic + Checkout block map |

## Directory structure

```
geodelivery-pro/
  geodelivery-pro.php          # Bootstrap, constants, WC gates
  uninstall.php
  readme.txt
  languages/
  includes/
    class-autoloader.php
    class-plugin.php           # Singleton orchestrator
    class-activator.php
    class-deactivator.php
    class-assets.php
    class-security.php
    class-settings.php
    class-logger.php
    class-cache.php
    admin/                     # Menus, settings UI, zones (later)
    frontend/                  # Checkout map (M2), order display
    shipping/                  # WC method + calculator (M3+)
    gis/                       # Haversine, PIP, zones, warehouses
    providers/                 # Geocoder / Router interfaces
    routing/                   # Trip optimizer, courier pages
  assets/css|js/
  templates/
  docs/
  tests/
```

Slight deviation from the brief: `class-autoloader.php` was added so new modules drop in without editing a giant require list.

## Module map

```
Plugin
 ├── Settings / Security / Logger / Cache / Assets
 ├── Admin (Menu, Settings, Zones, Warehouses, Courier, Onboarding, Tools, Status, Help)
 ├── Frontend (Checkout Map, Order Display)
 ├── Blocks (Bootstrap, Integration, Store API)
 ├── Shipping (Method, Calculator)
 ├── GIS (Haversine, PIP, ZoneManager, WarehouseManager, GeoJSON)
 ├── Providers (Router, OSRM)
 └── Routing (Optimizer, CourierRoute)
```

## Version roadmap

| Version | Scope |
|---------|--------|
| **1.5 / Blocks** | Checkout block map + Store API + compat declared — **current** |
| **1.4 / polish** | Shared admin nav, expanded FA i18n, courier phone mask, more tests |
| **1.3 / docs+i18n** | Help hub, POT/fa_IR, plugin links |
| **1.2 / setup UX** | Wizard map pin, WC zone detection, courier public map |
| **1.1 / hardening** | Server confirm validation, Blocks warning, URL SSRF guards, setup checklist, extra tests |
| **1.0 / M8** | UX polish, onboarding, Tools, docs, tests, hardening |
| **0.7 / M7** | Courier route optimization, OSRM Trip, secure courier page |
| **0.6 / M6** | Multi-warehouse, nearest warehouse selection |
| **0.5 / M5** | Zones / geofence, Leaflet Draw, GeoJSON, point-in-polygon |
| **0.4 / M4** | OSRM road distance, routing cache, fallback fee |
| **0.3 / M3** | WC shipping method, Haversine fees, circular service radius |
| **0.2 / M2** | Checkout Leaflet map, session/order meta, validation, order display |
| **0.1 / M1** | Bootstrap, settings, assets, status |
| **1.6+** | Extra geocoders, polish |
| **3.0** | Iranian providers, courier PWA, delivery reports |

## Implementation milestones

1. **M1** — Bootstrap / settings / assets ✅
2. **M2** — Checkout map + session/order meta + validation ✅
3. **M3** — Shipping method + Haversine + base fees ✅
4. **M4** — OSRM + cache + fallback fee ✅
5. **M5** — Zones / polygons / Leaflet Draw / PIP ✅
6. **M6** — Multi-warehouse nearest selection ✅
7. **M7** — Route optimizer + secure courier URL ✅
8. **M8** — UX polish, hardening, docs, tests ✅ (v1.0.0)

## Docs

- `INSTALL.md` — install & quick setup
- `USER.md` — store manager guide
- `DEVELOPER.md` — hooks, meta, tests
- `RELEASE_CHECKLIST.md` — QA before shipping a release
- `ARCHITECTURE.md` — this file

## Shipping calculation (target)

```
fee = base + (distance_km * per_km)
fee = clamp(fee, min_fee, max_fee?)
if cart >= free_min → 0
if outside radius / forbidden zone → unavailable
if in free polygon → 0
if in surcharge zone → fee += surcharge
if router down → fallback_fee (configurable)
origin = nearest warehouse within radius
```

## Security checklist (ongoing)

- `ABSPATH` / `WP_UNINSTALL_PLUGIN` guards
- Sanitize in / escape out
- Nonces on forms & AJAX
- Capability `manage_woocommerce`
- Lat ∈ [-90,90], Lng ∈ [-180,180]
- No secrets in `wp_localize_script`
- Courier tokens: high entropy + TTL + hashed at rest
- Courier page: `noindex`, `Referrer-Policy`, `nosniff`
- Rate-limit public geocode/search endpoints
- Logs scrub PII

## Performance checklist (ongoing)

- Leaflet only on checkout / map admin / order screens
- Debounced search
- Transient cache for geocode/route
- Avoid heavy GIS on every `init`
- Point-in-polygon optimized for admin-sized polygons
