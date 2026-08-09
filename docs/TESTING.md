# تست واقعی روی وردپرس — GeoDelivery Pro v1.5

چک‌لیست عملی برای QA روی محیط واقعی (لوکال یا staging). واحد تست‌های PHP (`tests/run-tests.sh`) را جایگزین این سند نمی‌کند؛ این سند رفتار end-to-end است.

نصب پایه: `docs/INSTALL.md`. راهنمای مدیر: `docs/USER.md`.

## ۰) آماده‌سازی محیط

- [ ] WP + WooCommerce فعال؛ یک محصول ساده و قابل خرید
- [ ] پوشه پلاگین در `wp-content/plugins/geodelivery-pro/`
- [ ] GeoDelivery Pro فعال؛ نسخه در Help برابر **1.5.0**
- [ ] **GeoDelivery → System Status**: بدون خطای پیش‌نیاز؛ Setup checklist را یادداشت کنید
- [ ] متد **GeoDelivery Pro** در یک shipping zone ووکامرس اضافه شده
- [ ] حالت Shipping روی **Haversine** با `per_km_fee` قابل مشاهده (مثلاً عدد بزرگ برای دیدن تغییر)
- [ ] Location required روشن
- [ ] دو مرورگر یا حالت ناشناس برای مشتری؛ یک نشست ادمین جدا

پیشنهاد: مختصات انبار را جایی بگذارید که می‌شناسید (خانه/دفتر) تا داخل/خارج شعاع را دستی تشخیص دهید.

## ۱) نصب و ویزارد

- [ ] فعال‌سازی بدون Fatal Error
- [ ] Setup Wizard پنج مرحله را ذخیره می‌کند
- [ ] Skip wizard هم بدون قفل‌شدن منوها کار می‌کند
- [ ] ذخیره یک تب Settings، تب‌های دیگر را پاک نمی‌کند

## ۲) Classic Checkout

پیش‌فرض فروشگاه را Classic کنید (صفحه Checkout بدون بلوک `woocommerce/checkout`، یا shortcode کلاسیک).

- [ ] نقشه Leaflet دیده می‌شود (کاشی‌ها لود می‌شوند)
- [ ] کلیک → marker
- [ ] کشیدن marker
- [ ] Confirm → پیام موفقیت / سرویس‌پذیر
- [ ] نرخ **GeoDelivery Pro** در لیست ارسال ظاهر یا به‌روز می‌شود
- [ ] جابه‌جایی پین به خارج شعاع → Confirm → خطای خارج از محدوده؛ ثبت سفارش مسدود (اگر required)
- [ ] پین داخل شعاع → Place order موفق
- [ ] در ادمین سفارش: lat/lng، آدرس تقریبی، نام انبار، باکس نقشه

## ۳) Blocks Checkout

صفحه Checkout را روی بلوک ووکامرس بگذارید (یا فروشگاه جدید با Blocks پیش‌فرض).

- [ ] System Status: Badge Blocks (supported) یا پیام info (نه خطای ناسازگاری)
- [ ] فقط **یک** نقشه GeoDelivery روی صفحه (نه دوتایی Classic+Blocks)
- [ ] پین + Confirm
- [ ] بعد از Confirm، بخش Shipping / Totals تازه می‌شود
- [ ] بدون Confirm و با Location required → ثبت سفارش خطا می‌دهد
- [ ] خارج شعاع / منطقه forbidden → خطای Store API / پیام واضح
- [ ] سفارش موفق → meta مثل Classic

## ۴) هزینه و حالت‌های Shipping

برای هر حالت یک سفارش آزمایشی کوچک:

- [ ] Fixed — فقط base_fee
- [ ] Haversine — فاصله بیشتر = هزینه بیشتر
- [ ] OSRM — اگر روتر عمومی در دسترس است هزینه جاده‌ای؛ قطع عمدی endpoint → fallback_fee یا Haversine fallback
- [ ] Hybrid — zone رایگان داخل پلیگون سبز، هزینه صفر یا پیام رایگان
- [ ] Zone only — خارج همه zoneها سرویس نشود (اگر require match)

## ۵) Zones

- [ ] رسم پلیگون free دور انبار → پین داخل = رایگان
- [ ] رسم forbidden روی یک نقطه → Confirm رد می‌شود
- [ ] surcharge اضافه می‌کند
- [ ] اولویت بین دو zone هم‌پوشان درست عمل می‌کند

## ۶) چند انبار

- [ ] دو warehouse با مختصات دور از هم و شعاع مشخص
- [ ] پین نزدیک انبار B → سفارش انبار B را نشان دهد
- [ ] خارج همه شعاع‌ها → غیرقابل سرویس

## ۷) Courier

- [ ] حداقل ۲–۳ سفارش با لوکیشن
- [ ] Courier → انتخاب → Optimize → لینک ساخته شود
- [ ] باز کردن لینک در موبایل/ناشناس: نقشه، لیست توقف، لینک ناوبری
- [ ] Mask phone: نمایش ماسک + دکمه tel درست
- [ ] بعد از TTL یا لینک جعلی → رد دسترسی
- [ ] اگر ۴۰۴: Tools → Flush rewrite rules → لینک تازه

## ۸) Tools و داده

- [ ] Export JSON تنظیمات
- [ ] تغییر یک تنظیم → Import فایل قبلی → برگشت
- [ ] Flush cache بدون Fatal
- [ ] Flush rewrites بدون Fatal

## ۹) سازگاری و UI

- [ ] لیست سفارشات HPOS: ستون/داده Map در صورت فعال بودن HPOS
- [ ] RTL (فا) روی Checkout و صفحه پیک خوانا است
- [ ] موبایل: ارتفاع نقشه و دکمه‌های Confirm قابل لمس
- [ ] تداخل قالب: با یک قالب پیش‌فرض WC (مثل Storefront یا Twenty Twenty-Four) هم دود کنید اگر قالب فروشگاهی سفارشی نقشه را شکست

## ۱۰) امنیت سریع

- [ ] کاربر بدون `manage_woocommerce` صفحات GeoDelivery را نمی‌بیند
- [ ] لینک پیک بدون توکن معتبر کار نمی‌کند
- [ ] مختصات خارج بازه (±۹۰ / ±۱۸۰) از UI/API پذیرفته نمی‌شود

## نتیجه تست

تاریخ: __________  
محیط (URL): __________  
WP / WC / PHP: __________  
Checkout: Classic / Blocks / هر دو  
نتیجه کلی: Pass / Fail  

مشکلات:

1. …
2. …

بعد از Pass پایدار، می‌توانید zip انتشار را طبق `docs/RELEASE_CHECKLIST.md` ببندید.
