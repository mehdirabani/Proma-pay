# گزارش بازآرایی ساختار پروژه — ۲۰۲۶/۱۲/۱۵

کد آزمایش‌شده: `8b1b10bd900c9e22de95792fba2b2ea46f6f7c17`، نسخه برنامه `7.1.1`.
بسته‌های PHP از checkout تمیز همین کامیت ساخته شدند؛ manifest وضعیت
`source_tree_clean: true` را ثبت می‌کند. تغییرات ثبت‌نشده پیشین مربوط به استقرار،
در workspace اصلی حفظ شده‌اند و وارد کامیت‌ها یا بسته‌های PHP نهایی نشده‌اند.

## تغییرات

- ۲۶۷ فایل PHP زیر `app/controllers`، `app/core`، `app/helpers`، `app/models` و `app/views` متمرکز شدند.
- autoload، router، قالب‌ها، مسیر تنظیمات و storage، بکاپ، نصب‌کننده، افزونه‌ها و آزمون‌ها با مسیرهای جدید هماهنگ شدند.
- نام ۳۰ اسکریپت ساخت و عملیات به kebab-case تبدیل و ارجاع‌های اجرایی آن‌ها اصلاح شد.
- خروجی‌های جدید به `bild/` منتقل شدند؛ آرشیوهای `dist/` برای baseline ارتقا حفظ شدند.
- ۳۸ اسکیل یکتا نصب یا با نسخه نصب‌شده تطبیق داده شد. نسخه متفاوت محلی با پیشوند `proma-pay-` نصب می‌شود؛ نسخه موجود بازنویسی نمی‌شود.
- فایل‌های تاریخی ممیزی و گزارش نسخه‌ها حفظ شدند. مستندات جاری و قواعد قالب‌بندی به‌روزرسانی شدند.
- نسخه cache سرویس‌ورکر با نسخه برنامه هماهنگ و چند بررسی قدیمی با رفتار فعلی برنامه تطبیق داده شد.

## بررسی‌های انجام‌شده

| بررسی | نتیجه |
|---|---|
| PHP 8.2.29: تحلیل نحوی ۷۳۰ فایل برنامه و تست | موفق |
| ۱۱۳ اجرای تست در گیت محلی، شامل بررسی دسکتاپ | موفق؛ بدون skip |
| مسیر کنترلر، رندر قالب و inventory انتقال فایل‌ها | موفق |
| بکاپ و rollback فایل‌های بازنشسته | موفق |
| manifest و SHA-256 بسته Core، Update، Full و افزونه‌ها | موفق |
| پذیرش targetها و retirementهای Update توسط کد واقعی updater نسخه 7.1.0 | موفق |
| اجرای HTTP بسته استخراج‌شده: health/live و CSS برنامه و قالب RTL | موفق |
| بارگذاری توابع و قالب از entry pointهای سازگاری قدیمی | موفق |
| نصب وابستگی‌های Node با frozen lockfile | موفق؛ pnpm 10.34.10 |
| ساخت نصب‌کننده NSIS ویندوز | موفق |
| بررسی ASAR تولیدشده | فقط `electron/main.js`، `electron/preload.js` و `package.json` |

فایل‌های واسط قدیمی فقط هنگام بسته‌بندی تولید می‌شوند و منطق برنامه را تکرار
نمی‌کنند. این واسط‌ها لازم‌اند چون updater نصب‌های قبلی، allowlist حذف مسیرهای
جدید را نمی‌شناسد. سازگاری manifest با کد واقعی نسخه قبلی بررسی شده است؛ این
بررسی، اجرای migrationهای دیتابیس را شبیه‌سازی نمی‌کند.

## خروجی‌ها

- `bild/candidates/v7.1.1-layout-20261215/core/`: Core و Full Installer.
- `bild/candidates/v7.1.1-layout-20261215/updates/`: Update تفاضلی از 7.1.0 و manifest.
- `bild/candidates/v7.1.1-layout-20261215/plugins/`: هفت افزونه مستقل و manifestها.
- `bild/plugins/pre-release/proma-pay-woocommerce/`: بسته WooCommerce نسخه `0.8.0-rc.7`.
- `bild/desktop/proma-pay Setup 7.1.1.exe`: نصب‌کننده ویندوز؛ بدون امضای دیجیتال.
- `bild/reports/`: لاگ‌ها و inventory محلی checksumها.

وضعیت خروجی PHP برابر `LOCAL_STATIC_UNIT_PASSED_INTEGRATION_BLOCKED` است.
گیت دیتابیس، گردش‌های HTTP وابسته به دیتابیس و availability محیط تولید اجرا
نشده‌اند؛ محیط دیتابیس آزمایشی ایزوله برای این اجرا تنظیم نبود. خروجی candidate
است و تأیید انتشار production محسوب نمی‌شود.

## بازتولید

```powershell
powershell -File scripts/install-skills.ps1
pnpm install --frozen-lockfile
php scripts/build.php
pnpm build:desktop
```

پیش‌نیازها و قواعد ساخت در [راهنمای ساختار پروژه](../PROJECT_STRUCTURE.md) آمده‌اند.
