# انتشار خودکار و بازگشت نسخه

Workflow در `.github/workflows/deploy.yml` روی هر push و PR تست‌های syntax، تمام `static_*.php` و دو smoke دامنه افزونه Ledger و تست‌های rollback را اجرا می‌کند. فقط push روی شاخه پیش‌فرض مخزن (یا اجرای دستی روی همان شاخه)، بعد از موفقیت تست‌ها، منتشر می‌شود. تست‌های integration مالی نیازمند دیتابیس ایزوله در این workflow هنوز اجرا نمی‌شوند. این workflow جایگزین پذیرش کامل مالی نیست.

## پیش‌نیاز سرور

این روش برای Linux دارای SSH، Python >= 3.12، PHP 8.3 با افزونه‌های README و وب‌سرور با پشتیبانی symlink است. برای هاست فاقد SSH یا Windows باید adapter متناسب نوشته شود. ریشه وب باید `/srv/proma/current` باشد؛ Apache باید AllowOverride و FollowSymLinks را فعال کند. در Nginx، قواعد منع دسترسی `.htaccess` باید معادل‌سازی شوند و PHP-FPM باید مسیر واقعی فایل را دریافت کند. مسیر root و shared باید خارج از وب باشند.

یک‌بار مدیر سرور ساختار زیر را از نصب سالم موجود تهیه کند. هنگام انتقال اولیه، سرویس و workerها را متوقف کنید تا داده‌ای از دست نرود؛ نسخه اصلی را نگه دارید:

```text
/srv/proma/
  current -> releases/bootstrap
  releases/bootstrap/          # کپی سورس نصب سالم
  shared/config/database.php   # تنظیمات واقعی نصب
  shared/installed.lock
  shared/storage/              # تمام داده‌های storage فعلی
```

در bootstrap هم سه مسیر داده بالا باید symlink به shared باشند. کاربر PHP به storage شامل backups دسترسی نوشتن داشته باشد؛ کاربر انتشار به releases و current. Cronها و workerها باید از current اجرا شوند و پردازش‌های طولانی پس از تعویض نسخه restart شوند. افزونه نصب‌شده و سفارشی‌سازی محلی باید ابتدا وارد Git شوند؛ فایل‌های خارج از Git در انتشار جدید کپی نمی‌شوند. `.env` در برنامه فعلی بارگذاری نمی‌شود؛ اگر نصب شما آن را مصرف می‌کند، پیش از فعال‌سازی باید به shared اضافه شود.

اسکریپت `scripts/deploy.py` را به `/opt/proma-deploy/deploy.py` کپی کنید؛ این نسخه عملیاتی عمداً خارج از webroot و مستقل از نسخه برنامه است. `/opt/proma-deploy/config.json`:

```json
{
  "root": "/srv/proma",
  "url": "https://pay.example.com",
  "php": "/usr/bin/php",
  "reload_command": ["sudo", "-n", "/usr/local/sbin/proma-reload"]
}
```

`proma-reload` یک اسکریپت متعلق به root با دستورهای ثابت برای reload سرویس PHP-FPM و restart workerهای همین برنامه باشد. sudo فقط اجرای همین اسکریپت ثابت را مجاز کند. reload باید cache کد قبلی را پاک کند. URL باید مستقیم به origin بدون cache سلامت اشاره کند و TLS معتبر داشته باشد. بررسی release در پاسخ سلامت مانع قبول‌شدن نسخه قدیمی از cache می‌شود. smoke صفحه login نیز باید HTTP 200 با فیلد password بدهد؛ با middleware اختصاصی ورود آن را تطبیق دهید.

## تنظیم GitHub

در environment به نام `production`، secrets زیر را تنظیم کنید:

- `DEPLOY_SSH_KEY`: کلید خصوصی اختصاصی کاربر انتشار.
- `DEPLOY_KNOWN_HOSTS`: کلید میزبان SSH که از مسیر قابل اعتماد تأیید شده است.

Variables همان environment:

- `DEPLOY_HOST`: hostname یا IPv4 سرور.
- `DEPLOY_USER`: کاربر اختصاصی انتشار.
- `DEPLOY_PORT`: پورت SSH؛ پیش‌فرض 22.

برای انتشار بدون دخالت، environment نباید تأیید دستی اجباری داشته باشد. شاخه پیش‌فرض را محافظت کنید. اجرای هم‌زمان انتشار هم در GitHub و هم با flock سرور محدود است. تنظیم محیط و secrets طبق [مستندات GitHub](https://docs.github.com/en/actions/how-tos/deploy/configure-and-manage-deployments/manage-environments) انجام می‌شود.

## رفتار شکست و محدودیت داده

قبل از تعویض، سلامت نسخه فعلی و syntax نسخه جدید بررسی می‌شود. بعد از تعویض اتمیک symlink و reload، سلامت live و ready، SHA نسخه و صفحه ورود بررسی می‌شوند. شکست، نسخه قبلی را برمی‌گرداند و دوباره سلامت آن را بررسی می‌کند؛ job شکست‌خورده باقی می‌ماند. نسخه‌ها خودکار حذف نمی‌شوند تا rollback و بررسی خطا ممکن بماند. پاک‌سازی دوره‌ای archiveهای `/tmp/proma-*` و releaseهای قدیمی با رعایت current و pending بر عهده مدیر سرور است.

اگر فرایند با SIGKILL یا قطع برق قطع شود، `pending.json` حفظ می‌شود و اجرای بعدی ابتدا به نسخه قبلی برمی‌گردد. بازیابی فوری در خرابی کامل میزبان تضمین نمی‌شود. برای بازیابی دستی همین اسکریپت را با یک archive سالم دوباره اجرا کنید. اگر سلامت پس از rollback شکست بخورد، journal برای پیگیری حفظ می‌شود.

**بازگشت خودکار مربوط به کد است.** این مسیر migration اجرا نمی‌کند و دیتابیس را restore نمی‌کند؛ بازگردانی دیتابیس می‌تواند پرداخت‌های ثبت‌شده پس از انتشار را از بین ببرد. هر انتشار باید با schema و داده نسخه قبلی سازگار باشد (expand/contract)، از جمله تغییراتی که خود برنامه یا افزونه‌ها هنگام درخواست ایجاد می‌کنند. انتشار دارای migration ناسازگار باید خارج از این مسیر و با برنامه نگهداری انجام شود. قبل از فعال‌سازی production، روی staging با دیتابیس مستقل یک انتشار سالم و یک شکست عمدی smoke را آزمایش کنید.
