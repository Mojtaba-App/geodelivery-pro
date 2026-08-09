# نصب GeoDelivery Pro (v1.5)

نسخه پایدار فعلی برای تست واقعی روی وردپرس + ووکامرس.

## پیش‌نیازها

- WordPress 6.0 یا بالاتر
- PHP 7.4 یا بالاتر (۸٫۰+ توصیه می‌شود)
- WooCommerce 7.0 یا بالاتر (با HPOS سازگار است)
- دسترسی ادمین با قابلیت `manage_woocommerce`
- خروج به اینترنت برای کاشی‌های OSM (Leaflet از نسخه ۱٫۵٫۱ داخل پلاگین بسته‌شده و بدون CDN کار می‌کند)
- برای Nominatim/OSRM عمومی در صورت استفاده از حالت جاده‌ای

Checkout پشتیبانی‌شده:

- Classic Checkout
- Checkout block (از v1.5)

## آماده‌سازی فایل پلاگین

مسیر توسعه:

`/path/to/GeoFlow/geodelivery-pro/`

روی سرور/لوکال باید دقیقاً این ساختار باشد:

`wp-content/plugins/geodelivery-pro/geodelivery-pro.php`

روش‌ها:

1. کپی کل پوشه `geodelivery-pro` به `wp-content/plugins/`
2. یا ساخت zip از **داخل** پوشه پلاگین (ریشه zip باید `geodelivery-pro/` باشد، نه کل GeoFlow)
3. سپس **افزونه‌ها → افزودن → بارگذاری افزونه**

قبل از فعال‌سازی، WooCommerce باید فعال باشد. بدون WC پلاگین بوت کامل نمی‌شود و اخطار پیش‌نیاز نشان می‌دهد.

## نصب گام‌به‌گام (اولین بار)

1. **افزونه‌ها** → فعال‌سازی **GeoDelivery Pro**.
2. منوی **GeoDelivery** در سایدبار ادمین ظاهر می‌شود.
3. **GeoDelivery → Setup Wizard** را کامل کنید (۵ مرحله) یا Skip بزنید و دستی تنظیم کنید:
   - مرحله ۱: پین انبار اصلی + شعاع سرویس (کیلومتر)
   - مرحله ۲: کاشی نقشه / Leaflet CDN
   - مرحله ۳: هزینه پایه و per-km
   - مرحله ۴: یادآوری Zones (اختیاری)
   - مرحله ۵: نقشه Checkout و وضعیت Classic/Blocks
4. **WooCommerce → تنظیمات → ارسال → مناطق ارسال**  
   منطقهٔ مناسب (مثلاً ایران / Rest of the World برای تست) → افزودن روش **GeoDelivery Pro** → ذخیره.
5. **GeoDelivery → System Status** را باز کنید؛ موارد Setup checklist باید سبز باشند:
   - پلاگین فعال
   - انبار / مختصات
   - متد ارسال در zone ووکامرس
   - نوع Checkout (Classic یا Blocks — هر دو پشتیبانی می‌شود)
6. اگر لینک پیک بعداً ۴۰۴ داد: **GeoDelivery → Tools → Flush rewrite rules**.

راهنمای داخل ادمین: **GeoDelivery → Help & Docs** (فایل‌های `docs/*.md` از جمله INSTALL / USER / TESTING).

## تنظیم پیشنهادی برای اولین تست واقعی

مقادیر پیش‌فرض روی تهران است (`lat 35.6892`, `lng 51.3890`, شعاع ۱۵ کیلومتر). برای تست سریع:

| کجا | چه تنظیم کنید |
|-----|----------------|
| Setup Wizard / Settings → Warehouse | پین واقعی فروشگاه شما |
| Settings → Shipping | حالت `Haversine`، `base_fee` و `per_km_fee` ساده |
| Settings → Checkout | Map enabled + Location required روشن |
| Settings → Routing | فعلاً endpoint عمومی OSRM؛ برای فروش واقعی self-host توصیه می‌شود |
| Warehouses | اگر چند شعبه دارید از صفحه Warehouses اضافه کنید |

Nominatim عمومی برای جستجوی آدرس محدودیت نرخ دارد؛ برای تست کم‌حجم معمولاً کافی است. User-Agent را در Settings → Map/Geocoder به ایمیل واقعی خودتان تغییر دهید.

## تأیید نصب در ۵ دقیقه

1. یک محصول ساده بسازید و به سبد اضافه کنید.
2. به صفحه Checkout بروید (Classic یا Blocks).
3. نقشه Leaflet باید لود شود؛ پین بزنید → **Confirm**.
4. روش ارسال **GeoDelivery Pro** با هزینهٔ غیرصفر (یا رایگان طبق قوانین) ظاهر شود.
5. سفارش را ثبت کنید؛ در جزئیات سفارش ادمین مختصات / نقشه / نام انبار دیده شود.

چک‌لیست کامل سناریوها: `docs/TESTING.md`.

## منوهای ادمین (مرجع سریع)

- Settings — تب‌های General / Map / Checkout / Shipping / Routing / Warehouse / Performance / Security
- Warehouses — چند شعبه
- Zones — پلیگون‌های رایگان / اضافه / ممنوعه / عادی
- Courier — بهینه‌سازی مسیر + لینک توکن‌دار
- Tools — Export/Import، Flush cache، Flush rewrites
- System Status — محیط + Setup checklist
- Setup Wizard — راه‌اندازی اولیه
- Help & Docs — راهنما و markdown بسته‌شده

## حذف (Uninstall)

از **افزونه‌ها** غیرفعال و حذف کنید.

اگر در **Settings → General** گزینهٔ حذف داده هنگام uninstall روشن باشد، این‌ها پاک می‌شوند:

- option تنظیمات
- zones / warehouses ذخیره‌شده
- کش‌های transient مرتبط

meta سفارش‌ها (`_geodelivery_*`) برای تاریخچهٔ سفارش **باقی می‌ماند**.

## عیب‌یابی نصب

- پلاگین در لیست نیست → مسیر پوشه اشتباه است (باید `geodelivery-pro.php` در ریشه پلاگین باشد).
- فعال نمی‌شود / اخطار WC → اول WooCommerce را فعال کنید.
- نقشه سفید است → CDN Leaflet یا tile URL را در System Status / Network تب مرورگر چک کنید.
- روش ارسال نیست → متد را به shipping zone ووکامرس اضافه کنید و آدرس صورتحساب/ارسال داخل آن zone باشد.
- روی Blocks نقشه نیست → صفحه Checkout واقعاً بلوک `woocommerce/checkout` باشد؛ یک بار کش مرورگر را خالی کنید.
