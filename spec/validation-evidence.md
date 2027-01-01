# گزارش شواهد اعتبارسنجی RateMatic V1

- **به‌روزرسانی گزارش:** ۲ ژانویهٔ ۲۰۲۷
- **شاخه:** `feat/ratematic-v1-wp68-php84`
- **منبع canonical:** `formula-price-sync-v2.0.0-release/formula-price-sync/`
- **HEAD پایهٔ ثبت‌شده:** `ba67a59fad0556eabe84af3519ebc2ed0aa6972e`

## نتیجهٔ گیت انتشار

PHPUnit، بررسی نحو PHP، بررسی Licensing و نصب ZIP پاک موفق شدند. دو lint همچنان خطا دارند. در E2E جاری، variation و ثبت widgetها موفق شدند، اما آزمون محصول ساده پس از Quick Edit و sync در خواندن صفحهٔ فروشگاه timeout شد. بنابراین این تغییر **release-ready نیست**.

## آزمون‌های کد و پیکربندی

| گیت | محیط و فرمان | نتیجه |
|---|---|---|
| PHPUnit | PHP 8.4.28؛ `composer test` از پوشهٔ canonical | **Pass**؛ ۱۸۰ تست و ۳۱۱ assertion. درایور coverage در محیط حاضر نبود. |
| PHP syntax | PHP 8.4.28؛ `php -l` روی ۶۵ فایل PHP | **Pass**؛ بدون خطای نحوی. |
| Composer | `composer validate --no-check-publish` | **Pass**؛ `composer.json` معتبر است. Composer چند deprecation از نصب سراسری ابزار نشان داد. |
| Licensing checker | `bash scripts/remove-licensing-check.sh` | **Pass**؛ حذف‌های مجاز و نبود ارجاعات اجرایی بررسی شد. |
| WPCS | `vendor/bin/phpcs --standard=WordPress --extensions=php --report=summary includes/` | **Fail**؛ ۱۷۱ خطا و ۵۹ هشدار در ۳۴ فایل. |
| PSR-12 | `vendor/bin/phpcs --standard=PSR12 --extensions=php --report=summary tests/` | **Fail**؛ ۲۰ خطا و ۴۴ هشدار در ۶ فایل. |
| Workflow YAML | `npx --yes prettier@3.4.2 --parser yaml` روی workflowها | **Pass**؛ YAML هر دو workflow parse شد. |

`composer lint:fix` پنج مورد WPCS را در `Metaboxes.php` اصلاح کرد، اما lint همچنان شکست دارد. PHPCBF برای خطاهای باقی‌مانده مورد قابل‌اصلاح دیگری پیدا نکرد. هیچ sniff یا قاعده‌ای حذف یا خاموش نشده است.

برای PHPUnit، وابستگی‌های توسعه با Composer نصب شدند تا autoloader مربوط به PHPUnit ساخته شود. پس از آزمون، `vendor/autoload.php` tracked به نسخهٔ production شاخه بازگردانده شد. فایل‌های `vendor/`، cache و `node_modules/` نباید وارد commit شوند.

## آزمون‌های E2E واقعی

E2E با WP Playground CLI 3.1.73، WordPress 6.8.13، PHP 8.4.29، WooCommerce 10.4.0، Elementor 4.4.6، Playwright 1.55.0 و Chromium 140.0.7339.16 اجرا شد. WooCommerce 10.4.0 از [بستهٔ رسمی WordPress.org](https://downloads.wordpress.org/plugin/woocommerce.10.4.0.zip) دریافت شد. [یادداشت رسمی انتشار WooCommerce 10.4](https://developer.woocommerce.com/2025/11/25/woocommerce-10-4-pre-release-updates/) نیز ثبت نسخه را مستند می‌کند. Header بستهٔ رسمی حداقل WordPress 6.8 و PHP 7.4 را اعلام می‌کند.

| سناریو | نتیجهٔ اجرای جاری |
|---|---|
| محصول ساده: Quick Edit، ذخیره و sync، سپس خواندن storefront | **Fail**؛ درخواست `apiRequestContext.get` برای صفحهٔ فروشگاه پس از sync timeout شد. همان مشکل در اجرای مجدد روی سایت تازه با ۶ worker بازتولید شد. پیش از sync، درخواست storefront پاسخ می‌داد. علت قطعی هنوز مشخص نشده و به افزونه یا WooCommerce نسبت داده نمی‌شود. |
| محصول متغیر: ذخیرهٔ variation، بازخوانی فیلدها، sync و تأیید قیمت قابل‌خرید | **Pass**؛ قیمت variation پس از sync تغییر کرد. |
| Elementor: ثبت `fps-gold`، `fps-coin`، `fps-currency`، `fps-calculator` و `fps-rates-table` | **Pass**؛ هر پنج widget در Elementor پیدا شدند. این آزمون ثبت در ویرایشگر را بررسی می‌کند. |
| اجرای suite روی Blueprint | **۲ Pass، ۱ Fail، ۱ Skip**؛ آزمون ZIP در اجرای source-mount عمداً skip شد. |
| نصب artifact نهایی روی WordPress پاک، بدون mount سورس | **Pass**؛ همان ZIP نصب و فعال شد؛ Playwright: `1 passed` در ۲۶٫۴ ثانیه. |

اجرای قدیمی‌تر روی WooCommerce 9.9.5 چهار E2E را Pass کرده بود. آن نتیجه جایگزین شکست جاری روی WooCommerce 10.4.0 نیست. آزمون variation جاری از فرم variation ووکامرس استفاده می‌کند؛ موفقیت آن به‌تنهایی نتیجهٔ محصول ساده را پوشش نمی‌دهد.

## مرور دسترس‌پذیری

`AdminAccessibilityTest` نام دسترس‌پذیر ۹ فیلد تنظیمات، زمان‌بندی و اعلان‌ها را بررسی می‌کند و در PHPUnit موفق بود. آزمون صفحه‌کلید Quick Edit را با فوکوس و Enter باز کرد، فیلدها و toggleها را تغییر داد و ذخیره و sync را اجرا کرد. سپس آزمون فروشگاه به timeout بالا رسید. CSS حلقهٔ `:focus-visible` سه‌پیکسلی با فاصلهٔ دو پیکسل دارد.

نسبت‌های کنتراست محاسبه‌شده از رنگ‌های stylesheet چنین بود: primary روی سفید ۵٫۰۲:۱؛ success روی سفید ۵٫۴۸:۱؛ warning روی پس‌زمینهٔ خودش ۶٫۳۷:۱؛ error برابر ۵٫۹۱:۱؛ info برابر ۵٫۴۹:۱. دکمهٔ CSV در بررسی UI قبلی ۴۵ پیکسل ارتفاع و نسبت متن ۵٫۰۲:۱ داشت. این مرور کوتاه است و ممیزی جامع WCAG نیست.

## ZIP نهایی و نصب پاک

ZIP با `scripts/build-release-zip.sh` از منبع canonical و PHP محلی 8.4.28 ساخته شد. همان بایت‌ها در Playground جداگانهٔ WordPress 6.8/PHP 8.4، از مسیر آپلود افزونه نصب و فعال شدند.

- فایل: `dist/formula-price-sync-v1-20270102-0158.zip`
- اندازه: **۲۲۹٬۱۲۰ بایت**
- SHA-256: `4bc2a7038ae6e0a0784133cc2dd4716d2801255265c1cd48d595d7162e2e6b61`
- ساختار: **۱۰۱ ورودی**، ریشهٔ واحد `formula-price-sync/`، CRC معتبر.
- ZIP شامل تست‌ها، cache یا manifestهای Composer نیست؛ autoloader بسته production است.

فونت‌های `Tanha-FD.woff2` و `Tanha-FD.woff` و اسناد منبع و مجوز upstream در `assets/fonts/tanha/` حفظ شده‌اند. فونت جایگزین اضافه نشده است.

## CI، حذف‌ها و وضعیت باز

`.github/workflows/ci.yml` حفظ شده و به `.github/workflows/ratematic-release-gate.yml` ارجاع می‌دهد. اجرای lint موقتاً `continue-on-error` دارد تا آزمون مستقل E2E کامل شود. job بسته‌بندی فقط پس از lint موفق اجرا می‌شود. job نهایی با `if: always()` نتیجهٔ PHPUnit/lint، E2E و بسته‌بندی را کنترل می‌کند؛ پس lint ناموفق یا بسته‌بندی skip‌شده، کل workflow را Fail می‌کند. پیش از ساخت ZIP نیز `scripts/remove-licensing-check.sh` اجرا می‌شود. YAML محلی parse شده، اما اجرای GitHub Actions هنوز باید پس از push ثبت شود.

حذف فیزیکی محدود به دو فایل تأییدشدهٔ `includes/Licensing/Zhaket_Guard.php` و `includes/Licensing/index.php` و ارجاعات مربوط بوده است. حذف فیزیکی UI/UX انجام نشده است. `spec/proposed-deletions.md` فهرست حذف پیشنهادی را نگه می‌دارد.

موارد باز عبارت‌اند از رفع خطاهای WPCS و PSR-12 بدون خاموش‌کردن قواعد، تعیین علت timeout محصول ساده، و ثبت نتیجهٔ remote Actions. تا رفع گیت‌های شکست‌خورده و اجرای remote، وضعیت انتشار **release-ready نیست**.
