# مشخصات: گیت کیفیت و بستهٔ انتشار — V1

وضعیت: مصوب برای V1؛ نتایج اجرا در `validation-evidence.md` ثبت می‌شوند.

## هدف

یک مسیر تکرارپذیر CI برای تست افزونهٔ مرجع روی PHP 8.4+ و WordPress 6.8+ بسازد، تست‌های PHPUnit و Playwright را اجرا کند، ZIP تمیز بسازد و محتوای artifact را اعتبارسنجی کند.

## ساختار / اجزا

- `.github/workflows/ratematic-release-gate.yml`: trigger روی pull request و push به شاخه‌های انتشار/اصلی و dispatch دستی؛ setup PHP 8.4؛ Composer test/lint؛ تست automation؛ Playwright smoke/e2e روی WordPress 6.8؛ package؛ upload artifact.
- `blueprint.json`: آماده‌سازی WordPress 6.8، `fa_IR` و افزونه/محیط مورد نیاز؛ تنها نسخهٔ تست WooCommerce و Elementor که pin یا فراهم‌سازی‌اش قابل‌تکرار است استفاده شود.
- `scripts/build-release-zip.sh`: ساخت ZIP از `formula-price-sync-v2.0.0-release/formula-price-sync/` با نام root plugin ثابت، حذف cache/dev tests/فایل‌های محلی غیرقابل انتشار و حفظ assetهای لازم. خروجی `dist/formula-price-sync.zip` باشد.
- `scripts/remove-licensing-check.sh`: در وضعیت فعلی پروژه، مستند مشترک این اسکریپت را الزام می‌کند که وجود `includes/Licensing/` و references تجاری را شکست دهد. این شرط با محتوای package مرجع تعارض دارد؛ تا تصمیم صریح دربارهٔ فهرست حذف‌های پیشنهادی، اسکریپت نباید زیرسیستم را حذف/دستکاری کند. اینکه گیت روی شاخه موقت سبز شود در این وضعیت ممکن نیست و باید پیش از release حل شود.
- `tests/automation/`: تست قراردادهای workflow و ZIP؛ `tests/e2e/`: Playwright؛ PHPUnit در `formula-price-sync-v2.0.0-release/formula-price-sync/tests/` مرجع باشد تا root تست قدیمی/ناقص به‌عنوان سورس production اشتباه گرفته نشود.
- `.github/workflows/ci.yml` قدیمی یا بازنشسته/هماهنگ شود تا گیت مستقل متناقض اجرا نشود؛ هر تغییر یا حذف workflow فعلی در فهرست حذف‌های پیشنهادی ذکر شده و پیش از حذف نیازمند تأیید است.

## دستورات هدف

- PHP: `cd formula-price-sync-v2.0.0-release/formula-price-sync && composer install --no-interaction --prefer-dist && composer test && composer lint`
- Automation: `python3 -m unittest discover -s tests/automation -v`
- Release check: `bash scripts/remove-licensing-check.sh` سپس `bash scripts/build-release-zip.sh` و آزمون ZIP.
- E2E: `cd tests/e2e && npm ci && npx playwright install --with-deps chromium && npx playwright test`.

## معیار پذیرش

- CI باید PHP 8.4 را واقعاً اجرا کند و محیط smoke را روی WP 6.8 بالا بیاورد؛ صرفاً lint یا static grep کافی نیست.
- PHPUnit شامل تست‌های رفتاری جدید برای sync/Quick Edit/CSV/shortcodes/widget registration/helperهای تاریخ باشد.
- Playwright flow: فعال‌سازی افزونه در WP 6.8، تنظیم و sync محصول ساده/variation و مشاهدهٔ قیمت frontend، Quick Edit، زیرمنوی calculator و خروجی widget/shortcode، دانلود CSV و انتخاب تاریخ جلالی.
- ZIP نهایی فقط یک پوشهٔ سطح اول `formula-price-sync/` و فایل‌های production لازم داشته باشد؛ تست‌ها و dev dependencyها وارد بسته نشوند؛ ZIP قابل بازکردن و دارای فایل entrypoint و `vendor/autoload.php` لازم باشد.
- گیت نباید مرحلهٔ شکست‌خورده را نادیده بگیرد، حذف تست/اسکن امنیتی انجام دهد یا artifact بسازد اگر gate قبلی ناموفق است.
- workflow حداکثر گیت‌های خواسته‌شده را اجرا کند و خروجی شواهد/آرتیفکت را نگه دارد.

## مرزها

- انجام بده: اجرای واقعی تست، ساخت ZIP از سورس مرجع، نگهداری فایل‌های CI و artifact قابل اثبات.
- نیازمند تصمیم جداگانه: secrets بیرونی، انتشار خودکار عمومی، انتشار release GitHub، تغییر مستندات حذف License، حذف/بازنشسته‌کردن `.github/workflows/ci.yml`.
- انجام نده: جعل تست سبز، تغییر expectation برای عبور، خاموش کردن branch checks، یا ادعای موفقیت پیش از اجرای workflow واقعی در GitHub.

## معیار موفقیت

Workflow با اجرای موفق محلی یا GitHub روی PHP 8.4 و WP 6.8 همهٔ تست‌ها را پاس کند و ZIP قابل نصب بسازد. تا رفع تعارض licensing، وضعیت گیت نهایی «مسدود» است و نباید release-ready اعلام شود.

## خارج از دامنه

انتشار خودکار به WordPress.org/مارکت یا استقرار روی فروشگاه واقعی.

## پرسش‌های مسدودکننده

1. آیا زیرسیستم `includes/Licensing/` طبق فایل مشترک پروژه باید حذف شود؟ فهرست پیشنهادی: پوشهٔ `includes/Licensing/` و references آن در bootstrap، Admin Menu، DB_Installer، readme و تست‌ها. این تغییر رفتار فعال‌سازی/محدودسازی محصول را حذف می‌کند و تا تأیید صریح اعمال نمی‌شود.
2. آیا `.github/workflows/ci.yml` پس از افزودن گیت جدید حذف شود یا به گیت واحد تبدیل/ارجاع دهد؟ پیش‌فرض امن: حفظ هر دو workflow و هماهنگ‌سازی‌شان؛ حذف فایل نیازمند تأیید است.
3. مجوز افزودن font Tanha-FD باید در ماژول UX نهایی شود.
