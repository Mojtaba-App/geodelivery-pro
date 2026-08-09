# Release Checklist — GeoDelivery Pro 1.5

برای QA عملی روی وردپرس زنده از `docs/TESTING.md` استفاده کنید. این فایل بیشتر برای بسته‌بندی انتشار است.

## Pre-release

- [ ] Version bumped in `geodelivery-pro.php` header + `GEODELIVERY_PRO_VERSION` + `readme.txt` Stable tag
- [ ] Changelog updated in `readme.txt`
- [ ] `docs/ARCHITECTURE.md` version table current
- [ ] All `php tests/*.php` pass via `tests/run-tests.sh`
- [ ] No `var_dump` / debug leftovers
- [ ] Secrets never in frontend localize payloads

## Functional QA

- [ ] Activate with WooCommerce; requirements notices OK without WC
- [ ] Setup Wizard completes; skip works
- [ ] Settings tabs save without wiping other tabs
- [ ] Classic checkout map: click, drag, geolocation, search, confirm, required validation
- [ ] Blocks checkout map: pin, confirm, rates refresh, place-order blocked if required/out of service
- [ ] Shipping method in a WC zone; Haversine fee updates after pin move
- [ ] OSRM mode with fallback fee / Haversine fallback
- [ ] Zones: free / surcharge / forbidden colors + priority
- [ ] Multi-warehouse nearest selection
- [ ] Order admin map + Map column + warehouse name
- [ ] Courier optimize → token URL → mobile page → expiry
- [ ] Tools: export/import, flush cache, flush rewrites
- [ ] Uninstall with delete flag clears options (not order meta)

## Compatibility

- [ ] HPOS orders list Map column
- [ ] Classic + Blocks Checkout (cart_checkout_blocks declared)
- [ ] RTL / Persian strings on checkout + courier page
- [ ] Mobile checkout map height / buttons

## Security

- [ ] Nonces on admin AJAX + admin-post tools
- [ ] Courier token hashed at rest; rate-limited
- [ ] Coordinate bounds enforced
- [ ] Direct PHP file access blocked (`index.php` / `ABSPATH`)

## Packaging

- [ ] Zip contains only `geodelivery-pro/` root
- [ ] No `.git`, `node_modules`, or local env files
- [ ] `readme.txt` WordPress.org format valid
- [ ] Smoke install on clean WP + WooCommerce

## Post-release roadmap reminder

- **1.6+ polish**: more geocoders  
- **2.x**: already largely present (zones, courier)  
- **3.0**: courier PWA, Iranian map providers, delivery reports  
