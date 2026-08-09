# Language files

Text domain: `geodelivery-pro`

## Files

| File | Purpose |
|------|---------|
| `geodelivery-pro.pot` | Template (all extractable strings) |
| `geodelivery-pro-fa_IR.po` | Persian source translations (~245 UI strings) |
| `geodelivery-pro-fa_IR.mo` | Compiled Persian (loaded when locale is `fa_IR`) |

## Regenerate POT

```bash
php bin/make-pot.php
```

Or with WP-CLI:

```bash
wp i18n make-pot . languages/geodelivery-pro.pot --domain=geodelivery-pro
```

## Compile MO after editing PO

```bash
msgfmt -o languages/geodelivery-pro-fa_IR.mo languages/geodelivery-pro-fa_IR.po
```

Checkout / courier customer strings are already authored in Persian in PHP; admin UI uses English msgids with `fa_IR` translations.
