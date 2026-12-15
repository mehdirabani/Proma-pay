# Proma Pay landing page and presentation

این پوشه شامل صفحهٔ معرفی فارسی و راست‌چین (`index.html`) و ارائهٔ تعاملی (`presentation.html`) است. هر دو صفحه مستقل از مسیریابی PHP سامانه‌اند و از Tailwind CSS 3 استفاده می‌کنند.

## اجرا

از ریشهٔ مخزن، سرور PHP را اجرا کنید و این نشانی‌ها را باز کنید:

```powershell
python -m http.server 8000 --bind 127.0.0.1
```

- `http://localhost:8000/docs/presentation/`
- `http://localhost:8000/docs/presentation/presentation.html`

فایل‌های فونت از مجموعهٔ Yekan Bakh موجود در `assets/fonts/woff2` بارگیری می‌شوند. برای اجرا، به CDN یا سرویس ثالث نیازی نیست.

## بازسازی CSS

CSS تولیدشده در مخزن قرار می‌گیرد تا صفحه بدون نصب وابستگی در مرورگر اجرا شود. برای بازسازی آن از Tailwind CLI استفاده کنید:

```powershell
npm exec --yes --package=tailwindcss@3.4.17 -- tailwindcss -c ./docs/presentation/tailwind.config.cjs -i ./docs/presentation/assets/css/tailwind.input.css -o ./docs/presentation/assets/css/tailwind.css --minify
```

## بررسی محصول و دارایی‌ها

| حوزه | وضعیت بررسی‌شده | مبنای مشاهده |
| --- | --- | --- |
| پروندهٔ مشتری | پیاده‌سازی‌شده | `app/controllers/CustomersController.php`، `app/models/Customer360Service.php` و نماهای مشتری |
| قرارداد و مستندات | پیاده‌سازی‌شده | `app/models/Contract.php` و `app/views/contracts/` |
| برنامهٔ اقساط | پیاده‌سازی‌شده | ساخت اقساط در `app/models/Contract.php` و نماهای قرارداد |
| پرداخت و سابقه | پیاده‌سازی‌شده | `app/models/Payment.php` و `app/controllers/PaymentsController.php` |
| معوقات و وصول | پیاده‌سازی‌شده | `app/models/Installment.php`، `app/controllers/CollectionsController.php` و `app/controllers/OverdueController.php` |
| گزارش‌ها و تنظیمات مالی | پیاده‌سازی‌شده | `app/controllers/DashboardController.php`، `app/views/dashboard/admin.php` و `app/views/settings/` |
| WooCommerce | پیاده‌سازی محدود به محیط آزمایشی | `plugins/wordpress-plugins/proma-pay-woocommerce/readme.txt` و کد افزونه؛ فقط توکن‌های `pmp_test_` پذیرفته می‌شوند |
| برنامهٔ توسعهٔ آینده | نامشخص | سند roadmap عمومی در فایل‌های بررسی‌شده پیدا نشد؛ قابلیت آینده‌ای فرض نشده است |

در مخزن، فونت Yekan Bakh موجود است؛ اما لوگوی Proma Pay و تصویر واقعی داشبورد/ماژول‌های محصول پیدا نشد. به همین دلیل از لوگوی قالب CUBA استفاده نشده و نمودارهای صفحه فقط پیش‌نمایش مفهومی با مقادیر خالی هستند. نمای WooCommerce نیز به‌عنوان مفهوم معرفی شده است، نه تصویر واقعی افزونه.

## کنترل‌های ارائه

- دکمه‌های قبلی و بعدی
- کلیدهای `Arrow Left` و `Arrow Right` و `Space`
- خروج از حالت تمام‌صفحه با `Escape`
- Swipe افقی روی موبایل
- نمایش شماره و نوار پیشرفت

ترتیب میان‌برها: `Arrow Right` و `Space` اسلاید بعدی، `Arrow Left` اسلاید قبلی.
