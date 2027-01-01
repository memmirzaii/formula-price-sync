# تصمیم‌های تأییدشدهٔ V1

تاریخ: 2026-12-30

این تصمیم‌ها به‌تأیید صریح کاربر رسیده‌اند و پرسش‌های باز/فرض‌های پیشین مشخصات را supersede می‌کنند.

| موضوع | تصمیم اجرایی |
|---|---|
| مسیر کد | `formula-price-sync-v2.0.0-release/formula-price-sync/` تنها سورس مرجع |
| حذف لایسنس | حذف کامل `includes/Licensing/` و تمام مراجع/تنظیمات/متون/تست‌های وابسته؛ حذف مجاز است |
| CI | `ratematic-release-gate.yml` گیت واحد؛ `ci.yml` نگه داشته و به workflow واحد ارجاع می‌دهد؛ حذف فایل CI فقط در فهرست پیشنهادی و بدون اعمال |
| فونت | استفاده از فایل‌های Tanha-FD موجود در `assets/fonts/tanha/`؛ مستندسازی منبع و مجوز؛ عدم جایگزینی با فونت دیگر |
| Elementor | پنج widget و shortcode: طلا، سکه، ارز، ماشین‌حساب هوشمند، جدول نرخ؛ تنظیمات حداقلی عنوان، واحد، منبع/زمان و دقت اعشار؛ fallback بدون Elementor |
| CSV/جلالی | تاریخ خالی بدون فیلتر؛ UI جلالی سال/ماه/روز؛ payload تاریخ Gregorian `YYYY-MM-DD`; BOM, پاکسازی buffer و خنثی‌سازی CSV formula injection |
| Quick Edit | فعال‌سازی، قفل، منبع، واحد ارز و فیلدهای محاسباتی؛ مقادیر ارسال‌نشده حفظ شوند |
| پیشنهاد حذف | `spec/proposed-deletions.md` فقط فهرست باشد؛ هیچ حذف فیزیکی UI/UX بدون تأیید جداگانه |
| ترتیب | price-sync → admin-widgets → history-calendar و admin-ux همزمان → quality-release |
| آزمون نهایی | PHP 8.4، WordPress 6.8، PHPUnit، WP Playground CLI، Playwright و ZIP واقعی |
