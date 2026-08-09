# GeoDelivery Pro

Smart map-based delivery for **WooCommerce**. Customers pin a delivery location on OpenStreetMap (Leaflet); shipping is priced by distance, road routing (OSRM), or geofenced zones. Includes multi-warehouse selection and a secure courier route page.

**Version:** 1.5.2 · **License:** [GPL-2.0-or-later](LICENSE)

## Features

- Checkout map on **Classic** and **WooCommerce Blocks** checkout
- Shipping modes: fixed, Haversine, OSRM, zones / hybrid
- Multi-warehouse nearest selection + service radius
- Delivery zones with Leaflet Draw (free / surcharge / forbidden)
- Courier route optimizer (OSRM Trip) + tokenized public courier link
- Setup wizard, Tools (import/export), System Status, Help hub
- HPOS compatible · RTL / Persian storefront strings · bundled Leaflet (no CDN required)

## Requirements

- WordPress 6.0+
- PHP 7.4+
- WooCommerce 7.0+

## Quick install

1. Copy this folder to `wp-content/plugins/geodelivery-pro/`
2. Activate **WooCommerce**, then activate **GeoDelivery Pro**
3. Open **GeoDelivery → Setup Wizard** and pin your warehouse
4. Add **GeoDelivery Pro** to a WooCommerce shipping zone
5. Confirm checklist under **GeoDelivery → System Status**

Full guides: [`docs/INSTALL.md`](docs/INSTALL.md) · [`docs/USER.md`](docs/USER.md) · [`docs/TESTING.md`](docs/TESTING.md)

## Development

```bash
# Unit smoke tests (no WordPress bootstrap required)
bash tests/run-tests.sh
```

Architecture notes: [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) · hooks: [`docs/DEVELOPER.md`](docs/DEVELOPER.md)

## Notes

- Default geocoder/router endpoints use public Nominatim / OSRM demos — fine for light testing; self-host or use a commercial provider for production and set a real User-Agent.
- Blocks checkout supports pin / confirm / shipping refresh; address search is currently Classic-only.
- Shop managers (`manage_woocommerce`) can save settings.

## Changelog

See [`readme.txt`](readme.txt) for the WordPress.org-style changelog.
