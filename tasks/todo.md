# کارهای RateMatic V1

## انجام‌شده و آزموده‌شده

- [x] PHPUnit واقعی روی PHP 8.4.28: **۱۸۰ تست و ۳۱۱ assertion موفق**.
- [x] بررسی نحو PHP روی ۶۵ فایل: Pass؛ Composer validation، Licensing checker و parse فایل‌های workflow نیز Pass.
- [x] Quick Edit برای تنظیمات قیمت‌گذاری و اجرای sync با کیبورد بررسی شد؛ ذخیره و اجرای sync انجام شد.
- [x] E2E محصول متغیر: ذخیره و بازخوانی فیلدهای variation و تغییر قیمت قابل‌خرید پس از sync موفق شد.
- [x] E2E Elementor: هر پنج widget با شناسه‌های `fps-gold`، `fps-coin`، `fps-currency`، `fps-calculator` و `fps-rates-table` ثبت شدند.
- [x] مرور کوتاه دسترس‌پذیری: ۹ نام دسترس‌پذیر تنظیمات، فوکوس و کیبورد Quick Edit، حلقهٔ focus و نسبت‌های کنتراست ثبت شدند.
- [x] CSV/جلالی و حفظ مالیات صفر آزمون واحد دارند؛ این آزمون‌ها در مجموعهٔ PHPUnit موفق بودند.
- [x] Tanha-FD و اسناد منبع/مجوز upstream حفظ شدند؛ فونت جایگزین اضافه نشد.
- [x] فقط دو فایل Licensing تأییدشده و ارجاعات اجرایی مربوط حذف شدند؛ حذف فیزیکی UI/UX انجام نشد.
- [x] `.github/workflows/ci.yml` حفظ و به release gate واحد ارجاع داده شد. YAML هر دو workflow parse شد؛ lint برای تکمیل E2E قابل‌مشاهده می‌ماند و `final-gate` شکست lint یا E2E را به Fail کل workflow تبدیل می‌کند. Licensing checker پیش از ساخت ZIP اجرا می‌شود.
- [x] ZIP از منبع canonical ساخته و همان artifact در WordPress پاک نصب و فعال شد.
  - فایل: `dist/formula-price-sync-v1-20270102-0158.zip`
  - اندازه: **۲۲۹٬۱۲۰ بایت**؛ SHA-256: `4bc2a7038ae6e0a0784133cc2dd4716d2801255265c1cd48d595d7162e2e6b61`
  - ۱۰۱ ورودی، فقط ریشهٔ `formula-price-sync/`، CRC معتبر؛ نصب پاک **Pass** (۱ تست Playwright، ۲۶٫۴ ثانیه).
- [x] `spec/validation-evidence.md` با نتایج فعلی به‌روز شد.

## باز

- [ ] E2E محصول ساده روی WooCommerce 10.4.0: پس از Quick Edit و sync، درخواست storefront timeout می‌شود؛ اجرای مجدد روی سایت تازه نیز آن را بازتولید کرد. علت هنوز مشخص نشده است. این سناریو **Fail** است.
- [ ] Lint سبز شود، بدون حذف یا خاموش‌کردن sniffها. نتیجهٔ جاری: WPCS **۱۷۱ خطا و ۵۹ هشدار در ۳۴ فایل**؛ PSR-12 **۲۰ خطا و ۴۴ هشدار در ۶ فایل**. PHPCBF پنج مورد WPCS را اصلاح کرد؛ مورد خودکار دیگری باقی نماند.
- [ ] تغییرات فقط روی شاخهٔ `feat/ratematic-v1-wp68-php84` commit و push شوند؛ `vendor/`، `node_modules/`، cache، `tests/e2e/test-results/` و ZIP خروجی را stage نکن.
- [ ] پس از push، Draft PR ساخته و اجرای واقعی GitHub Actions ثبت شود. بسته‌بندی workflow به lint موفق وابسته است.
- [ ] تا رفع شکست lint و E2E ساده و بررسی remote Actions، انتشار **release-ready نیست**.

گزارش فرمان‌ها، محیط‌ها، محدودیت‌ها و شواهد کامل در `spec/validation-evidence.md` است. مبدأ همهٔ تغییرات افزونه، پوشهٔ canonical معرفی‌شده در ابتدای گزارش است.
