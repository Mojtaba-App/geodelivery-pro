# Developer Guide — GeoDelivery Pro

## Bootstrap

- Entry: `geodelivery-pro.php`
- Autoload: `GeoDelivery_Pro_*` → `includes/**/class-*.php`
- Singleton: `GeoDelivery_Pro_Plugin::instance()`

## Extension points

| Hook / Filter | Purpose |
|---------------|---------|
| `geodelivery_pro_init` | After core boot |
| `geodelivery_pro_sanitize_settings` | Alter settings on save |
| `geodelivery_pro_shipping_calculate` | Alter fee result |
| `geodelivery_pro_router_instance` | Swap OSRM router |

## Blocks checkout (v1.5+)

- `includes/blocks/` — Bootstrap on `woocommerce_blocks_loaded`, `IntegrationInterface` enqueue, Store API namespace `geodelivery-pro`
- Frontend asset: `assets/js/blocks-checkout-map.js` (vanilla; no webpack)
- Classic map skips when Checkout block is the store default (`Frontend_Checkout_Map`)
- Validation: `woocommerce_store_api_checkout_update_order_from_request` + session sync

## Coordinates

Always store/use **lat, lng** internally. Convert with `GeoDelivery_Pro_Gis_Coordinates::to_osrm()` / `from_osrm()` for OSRM.

## Adding a geocoder provider

1. Add `interface-geocoder.php` (or extend checkout AJAX).
2. Implement Nominatim-compatible class under `includes/providers/`.
3. Wire via settings `geocoder_provider` + factory (pattern mirrors router).

## Order meta

| Key | Meaning |
|-----|---------|
| `_geodelivery_lat` / `_lng` | Delivery point |
| `_geodelivery_address` | Formatted address |
| `_geodelivery_confirmed` | yes/no |
| `_geodelivery_warehouse_id` / `_name` | Selected warehouse |

## Security checklist for new endpoints

1. `ABSPATH` guard  
2. Capability / nonce  
3. Sanitize input, escape output  
4. Validate lat ∈ [-90,90], lng ∈ [-180,180]  
5. Rate-limit public AJAX  
6. Never localize API secrets  

## Tests

Unit / pure-PHP:

```bash
bash tests/run-tests.sh
```

End-to-end on a real WordPress site: follow `docs/TESTING.md` (also under **GeoDelivery → Help & Docs**).

## Coding standards

WordPress Coding Standards, PHPDoc on public APIs, no Composer required for end users.
