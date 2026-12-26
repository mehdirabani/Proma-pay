# Proma Pay

سامانه فارسی RTL برای مدیریت قرارداد، اقساط، پرداخت‌ها، مشتریان، پرونده‌های حقوقی و گفت‌وگوی داخلی.

## راه‌اندازی سریع

1. فایل‌ها را در مسیر وب‌سرور قرار دهید؛ برای XAMPP مسیر پیشنهادی `C:/xampp/htdocs/pay` است.
2. دیتابیس خالی MySQL/MariaDB بسازید.
3. برای بسته انتقالی، آدرس `http://localhost/pay/installer.php` را باز کنید تا دیتابیس همراه بسته import شود.
4. اگر نصب کاملاً تازه و بدون دیتای انتقالی می‌خواهید، آدرس `http://localhost/pay/install.php` را باز کنید.
5. برای درگاه پرداخت، در تنظیمات فقط آدرس پایه سایت را وارد کنید؛ سامانه مسیر `index.php?route=payments/callback` را خودش اضافه می‌کند.

## نیازمندی‌ها

راهنمای تست، انتشار خودکار از GitHub و بازگشت نسخه در [docs/AUTO_DEPLOY.md](docs/AUTO_DEPLOY.md) آمده است.

- PHP >= 8.1
- Recommended PHP: 8.2+
- Tested up to: PHP 8.4
- MySQL >= 5.7 یا MariaDB >= 10.3
- افزونه‌های PHP: PDO, pdo_mysql, mbstring, openssl, json, fileinfo, curl
- افزونه اختیاری: gd
- Apache mod_rewrite برای مسیرهای تمیزتر پیشنهاد می‌شود.

## نکته امنیتی

فایل `config/database.php` و `installed.lock` مخصوص هر نصب هستند و نباید در نسخه انتشار یا فایل ZIP مارکت قرار بگیرند. فایل نمونه در `config/database.sample.php` قرار دارد.

بعد از نصب بسته انتقالی روی هاست، فایل `installer.php` و فایل `database/proma-pay-install.sql` را حذف کنید یا خارج از دسترس وب قرار دهید.

## نکته SSL و دامنه

برنامه لینک‌های داخلی و assetها را نسبی می‌سازد تا روی HTTP/HTTPS و پشت Cloudflare یا reverse proxy خطای mixed content ایجاد نشود. اگر درگاه پرداخت فعال است، در تنظیمات > درگاه پرداخت، مقدار «نشانی پایه بازگشت» را با `https://` دامنه اصلی وارد کنید.

اگر مرورگر خطای `ERR_CONNECTION_TIMED_OUT` نشان می‌دهد، این معمولاً مشکل کد PHP یا گواهی SSL نیست و باید DNS، اتصال هاست، firewall، وضعیت وب‌سرور و تنظیمات SSL/CDN هاست بررسی شود.

## اطلاعات توسعه‌دهنده

- نام توسعه‌دهنده: مهدی ربانی
- ایمیل: pgm.mehdirabani@gmail.com
- گیت‌هاب: https://github.com/mehdirabani/

## اعلان خودکار رویدادهای تقویم

برای ارسال خودکار یادآوری رویدادهای تقویم، یکی از روش‌های زیر را هر ۵ یا ۱۵ دقیقه یک‌بار در Cron Job هاست اجرا کنید:

```bash
php /path/to/project/cron/calendar_reminders.php
```

یا از route امن وب استفاده کنید. مقدار `SECRET_TOKEN` همان «توکن امن Cron» در بخش تنظیمات > اعلان‌های تقویم است:

```text
https://example.com/index.php?route=cron/calendar-reminders&token=SECRET_TOKEN
```

## پنل پیامکی و بازیابی رمز

برای بازیابی رمز عبور، از تنظیمات > پنل پیامکی، کلید API و شماره فرستنده IPPanel را وارد کنید. سامانه از Edge API با آدرس `https://edge.ippanel.com/v1/api/send` استفاده می‌کند. اگر کد پترن بازیابی رمز وارد شود پیام با روش `pattern` ارسال می‌شود؛ در غیر این صورت روش `webservice` استفاده می‌شود.

## نسخه‌گذاری

نسخه‌ها از SemVer پیروی می‌کنند: اصلاح سازگار PATCH، قابلیت سازگار MINOR و تغییر ناسازگار API، MAJOR را افزایش می‌دهد. اعداد در ۹ سرریز نمی‌شوند؛ پس از `1.9.9` می‌توان `1.9.10` داشت. نام نسخه‌ها عددی و بدون پسوند RC است؛ وضعیت آزمون و تایید عملیاتی جداگانه گزارش می‌شود. هر تغییر مستقل با کامیت استاندارد، نسخه جدید، ساخت جداگانه و تگ `v<version>` ثبت می‌شود. بسته‌ها و تگ‌های منتشرشده بازنویسی نمی‌شوند. جزئیات در [روال نسخه‌بندی](docs/releases/VERSIONING.md) و `AGENTS.md` آمده است.

## توسعه و ساخت خروجی

کد اصلی PHP در `app/` نگهداری می‌شود. راهنمای پوشه‌ها، سازگاری ارتقا و اسکیل‌های توسعه در [راهنمای ساختار پروژه](docs/PROJECT_STRUCTURE.md) آمده است. راهنمای نصب در [docs/INSTALLATION.md](docs/INSTALLATION.md) و نیازمندی‌ها در [docs/REQUIREMENTS.md](docs/REQUIREMENTS.md) قرار دارند.

```powershell
php scripts/build.php
```

فرمان ساخت، بررسی PHP و تست‌های ایستا و واحد را اجرا می‌کند و بسته نصب، آپدیت تفاضلی، افزونه‌ها و نصب‌کننده کامل را همراه با manifest و SHA-256 در `bild/candidates/` می‌سازد و بررسی می‌کند. این خروجی candidate است؛ تأیید تست دیتابیس و HTTP به محیط آزمایشی ایزوله نیاز دارد.

`pnpm test` گیت کامل QA را اجرا می‌کند و به `PROMA_TEST_DB_DSN` برای دیتابیس دورریختنی `proma_qa_v204`، `PROMA_QA_BASE_URL` روی loopback و `PROMA_TEST_ALLOW_DESTRUCTIVE=1` نیاز دارد. حساب دیتابیس QA باید بتواند schemaهای موقت آزمون را بسازد و پاک کند. `pnpm test:static` بررسی PHP و آزمون‌های ایستا و واحد را اجرا می‌کند. تنظیم حساب‌های آزمایشی HTTP در [راهنمای QA](docs/platform-upgrade/HANDOFF.md) آمده است.

`pnpm build` فرمان ساخت بالا را اجرا می‌کند. `pnpm build:desktop` خروجی دسکتاپ را در `bild/core/v<hyphenated-version>/desktop/` می‌سازد. بسته‌های قدیمی برای مبنای ارتقا در `bild/archive/` حفظ شده‌اند. اسکیل‌ها بیرون از پروژه در پوشه Codex نصب شده‌اند و کپی‌های اضافی آن‌ها از روت حذف شده‌اند. مسیرهای عمومی برنامه و شناسه افزونه‌ها ثابت هستند.
