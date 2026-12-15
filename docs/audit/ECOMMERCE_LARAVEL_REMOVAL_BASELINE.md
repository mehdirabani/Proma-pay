# ممیزی مبنا و نتیجهٔ حذف فروشگاه داخلی و پیاده‌سازی مستقل Laravel

> بخش‌های «موجودی و تصمیم‌ها» snapshot شاخهٔ مبنا پیش از تغییرات هستند. نتیجهٔ اجرا، Commitها و وضعیت QA در انتهای همین سند آمده‌اند و وضعیت جاری را مشخص می‌کنند.

**تاریخ ممیزی:** ۱۴۰۵/۰۸/۰۱ (2026-10-23)  
**مخزن:** `mehdirabani/Proma-pay`  
**شاخه هدف:** `cleanup/remove-internal-ecommerce-and-laravel-20261023`  
**SHA مبنا:** `173d013b81f736f90692f604bfaf841bdbba8c61`

## وضعیت Git و روش ممیزی

- `git fetch origin` با موفقیت انجام شد. `origin/main` و شاخه پاک‌سازی هر دو در SHA مبنا هستند و اختلاف commit ندارند.
- Checkout اصلی کاربر تغییرات محلی متعددی داشت: حذف محلی پوشه Laravel، تغییر فایل‌های افزونه `PromaSignConnect` و مسیرهای محلی `.appsec-forge/`، `backups/` و `storage/`. این موارد در Checkout اصلی باقی ماندند و ممیزی/کار اجرایی در worktree تمیز شاخه هدف انجام می‌شود.
- مقایسه فایل‌های ردیابی‌شده Git با نسخه مبنا انجام شد. پوشه `laravel/` در نسخه مبنا ۲۱۴ فایل ردیابی‌شده دارد.
- برنامه اصلی یک MVC سفارشی PHP با Router، مدل‌ها و Plugin Manager خود پروژه است. `package.json` ریشه صرفاً ابزار دسکتاپ Electron را تعریف می‌کند و Composer در ریشه وجود ندارد.

## موجودی و تصمیم‌ها

| بخش | موجودی و وابستگی مشاهده‌شده | خطر | تصمیم اجرایی |
|---|---|---|---|
| Laravel | ۲۱۴ فایل در `laravel/` شامل `artisan`، `composer.json/lock`، اپ مستقل، migrationها، منابع UI و تست‌ها؛ به Core ریشه متصل نیست. README، راهنمای معماری و دو اسکریپت ساخت Candidate هنوز آن را معرفی یا فیلتر می‌کنند. | حذف Git به‌تنهایی فایل‌های نسخه نصب‌شده را حذف نمی‌کند؛ فایل‌های محلی و داده‌های خارج از Git نباید پاک شوند. | حذف پیاده‌سازی ردیابی‌شده از شاخه؛ حذف ارجاع‌های فعال در Build/Docs؛ افزودن حذف محدود و قابل rollback فایل‌های قدیمی به بسته Update. فایل‌های محلی خارج از فهرست ردیابی‌شده دست‌نخورده می‌مانند. |
| Core فروشگاه داخلی | `app/controllers/EcommerceController.php`، `app/models/Ecommerce.php` و ۱۱ View زیر `app/views/ecommerce/`. Controller و Model تمام عملیات محصول، سبد، سفارش نقدی و درخواست اقساطی وابسته به چهار جدول `ecommerce_*` هستند. | باقی‌ماندن یک Call Site می‌تواند کلاس حذف‌شده را صدا بزند یا سفارش جدید بسازد. | حذف Controller، Model و Viewها؛ جست‌وجو و پاک‌سازی Call Siteها؛ پاسخ 410 برای مسیر قدیمی `ecommerce/*` پیش از Plugin Router. |
| Router و ناوبری | `app/core/Router.php` در حال حاضر مسیر فروشگاه را به Dashboard یا صفحه ورود Redirect می‌کند. منو، سبد Header و پیوندهای فروشگاه در `app/views/layouts/app.php` هستند. | Redirect مسیر قدیمی، رفتار مبهم ایجاد می‌کند و ممکن است تست‌های قدیمی را به‌اشتباه موفق بدانند. | پاسخ امن 410 بدون Redirect؛ حذف منو، سبد و Routeهای عملیاتی؛ حفظ احراز هویت و Plugin Router برای بقیه مسیرها. |
| داشبورد و تاریخچه | `DashboardController` سفارش‌های داخلی را به Dashboard مشتری می‌دهد؛ `app/views/dashboard/customer.php` سفارش‌های فروشگاه را نمایش می‌دهد. `app/views/portal/history.php` هم CTA فروشگاه دارد؛ سوابق قراردادها در همان View مستقل‌اند. | حذف کلی بخش تاریخچه می‌تواند سابقه قرارداد و اقساط را مخفی کند. | حذف فقط بلوک سفارش داخلی و CTA فروشگاه؛ حفظ قراردادها، ضمانت‌ها، پرداخت‌ها و سوابق مبتنی بر قرارداد. |
| تنظیمات و Email | `app/models/Settings.php`, `app/controllers/SettingsController.php`, `app/views/settings/index.php`, `app/helpers/functions.php` و `app/helpers/EmailService.php` شامل فلگ‌ها، متن Landing و قالب سفارش هستند. فلگ‌های runtime فعلی `false` برمی‌گردانند. تنظیمات عمومی SMTP و ایمیل در همان View/Service هستند. | حذف تنظیمات عمومی یا دست‌کاری رکوردهای نصب قبلی می‌تواند ایمیل‌های بازیابی رمز و اعلان‌های مالی را مختل کند. | حذف فرم‌ها، Defaultها، Checkboxها و ایمیل سفارش؛ نگه‌داشتن رکوردهای قدیمی دیتابیس بدون تغییر و حفظ SMTP/ایمیل عمومی. |
| نصب و دیتابیس | `install.php` و `database/proma-pay-install.sql` چهار جدول `ecommerce_products`, `ecommerce_orders`, `ecommerce_order_items`, `ecommerce_installment_requests` را می‌سازند و نصب‌کننده دو فلگ فروشگاه را Seed می‌کند. سه Migration فروشگاه در `database/migrations/` وجود دارد. این جداول در Call Siteهای Core فروشگاه مصرف می‌شوند؛ وابستگی ساختاری به جداول قرارداد/قسط/پرداخت پیدا نشد. | حذف جدول‌های نصب تازه با حذف داده جداول نصب‌های قبلی اشتباه گرفته شود؛ Migration بازنشسته می‌تواند دوباره جدول بسازد. | حذف DDL/Seed و Migrationهای بازنشسته از مسیر نصب و انتشار؛ هیچ `DROP` یا `TRUNCATE` اجرا نشود؛ جدول‌ها و تنظیمات قدیمی روی نصب موجود باقی بمانند تا سیاست آرشیو/نگهداری جداگانه تعیین شود. |
| به‌روزرسانی | `app/helpers/ScriptUpdateService.php` فایل‌های معرفی‌شده در Manifest را با بکاپ پایگاه داده و Snapshot فایل جایگزین می‌کند و در شکست Rollback دارد، اما Manifest فعلی حذف فایل ندارد. | فایل حذف‌شده از Git در Upgrade نصب موجود باقی می‌ماند. حذف بازگشتی یا بر اساس ورودی آزاد نیز خطر Path Traversal و از دست‌رفتن داده دارد. | پشتیبانی از فهرست صریح فایل‌های بازنشسته، اعتبارسنجی مسیر و نوع فایل، Snapshot قبل از حذف و Rollback هم‌تراز با جایگزینی فایل؛ بدون حذف بازگشتی پوشه یا داده نصب. |
| Assetها | bundle در `assets/css/app.css` سبک‌های فروشگاه دارد. `html/RTL/assets/js/ecommerce.js`، SCSS و Pug فروشگاه و تصاویر نام‌برده در درخواست نیز وجود دارند. چند CSS/JS خروجی vendor در همان درخت اصطلاحات فروشگاهی دارد. | جست‌وجوی واژه‌ای ممکن است کلاس‌ها، آیکن‌ها یا منابع عمومی را به‌اشتباه حذف کند. | فقط View/Asset با مصرف‌کننده فروشگاه حذف شود؛ bundleهای عمومی بر پایه selector و importهای واقعی پاک‌سازی شوند؛ کتابخانه و آیکن مشترک حفظ شوند. |
| پلاگین‌ها و WooCommerce | پوشه‌های `PromaAffiliate` و `PromaInventoryPartners` و دیگر پلاگین‌های رسمی وجود دارند. جست‌وجوی فایل‌های پلاگین، پیاده‌سازی مستقیمی از WooCommerce پیدا نکرد. | حذف پلاگین بر پایه واژه‌هایی مانند محصول، سفارش یا شریک می‌تواند اتصال‌های مستقل فروشنده و حسابداری را تضعیف کند. | هیچ پلاگین رسمی حذف یا تضعیف نشود؛ تست‌های Affiliate/Accounting حفظ شوند. مستندات نتیجه ممیزی را روشن می‌کنند و وجود افزونه WooCommerce مستقل را ادعا نمی‌کنند مگر کد واقعی آن موجود باشد. |
| تست و مستندات | `tests/static_v138.php` مستقیماً `app/models/Ecommerce.php` را می‌خواند؛ `tests/http_v141_role_smoke.php` Routeهای فروشگاه را در مسیرهای موفق قرار می‌دهد. چند سند جاری فروشگاه یا Laravel را قابلیت فعال معرفی می‌کنند. اسناد ممیزی، Release و تاریخچه نیز شواهد تاریخی دارند. | تست/سند قدیمی بعد از حذف کد نادرست یا شکسته می‌ماند. | جایگزینی تست‌های جاری با تست‌های ضدبازگشت در Release Gate؛ اصلاح اسناد جاری و برچسب‌گذاری گزارش‌های تاریخی بدون بازنویسی تاریخچه. |

## مرز داده و قابلیت‌های محافظت‌شده

- جداول `ecommerce_*` در نصب‌های موجود حذف، خالی یا بازنویسی نمی‌شوند. حذف منطق برنامه به معنی حذف فیزیکی داده نیست.
- جداول، Migrationها و داده‌های قرارداد، ضمانت، اقساط، پرداخت، تسویه، حسابداری، کمیسیون، KYC و وصول مطالبات خارج از دامنه حذف هستند.
- در نصب تازه DDL و Seed فروشگاه اجرا نخواهد شد.
- هیچ کد یا تنظیم WooCommerce مستقلی در پلاگین‌های فعلی یافت نشد. افزونه‌های رسمی شریک/موجودی، Affiliate و Accounting به‌عنوان قابلیت‌های مستقل محافظت می‌شوند.

## نتیجهٔ اجرا و شواهد QA — 2026-10-23

### وضعیت تغییرات

- شاخهٔ مبنا: `173d013b81f736f90692f604bfaf841bdbba8c61` (`origin/main` در آغاز کار).
- شاخهٔ کار: `cleanup/remove-internal-ecommerce-and-laravel-20261023`؛ نسخهٔ برنامه به V7.0.4 Candidate تغییر کرد.
- تعداد ۲۱۴ فایل Laravel از Git حذف شدند. Controller، Model و ۱۱ View فروشگاه داخلی نیز حذف شدند.
- DDL چهار جدول و دو تنظیم Seed فروشگاه از نصب تازه حذف و سه migration بازنشسته حذف شدند. هیچ فرمان `DROP`, `TRUNCATE` یا `DELETE` برای دادهٔ مشتری اجرا نشد.
- مسیرهای قدیمی `ecommerce/*` با HTTP 410 رد می‌شوند. قراردادها، اقساط، پرداخت‌ها و تاریخچهٔ قرارداد حفظ شده‌اند. SMTP، ایمیل عمومی و بازیابی رمز حفظ شده‌اند.
- شش افزونهٔ رسمی حفظ شدند. ممیزی Core و افزونه‌ها Connector اجرایی WooCommerce پیدا نکرد؛ قابلیت اتصال آینده باید از افزونه یا API مستقل عرضه شود.
- Assetهای عمومی vendor حذف نشدند چون مصرف‌کننده‌های مستقل قالب دارند؛ CSS فروشگاه در stylesheet اختصاصی برنامه پاک شده است.

### سازگاری ارتقا

- Updater تازه، `retired_files` را فقط برای مسیرهای allowlist‌شده می‌پذیرد، نوع و مسیر فایل، checksum قبلی، symlinkها و تکرار مسیر را پیش‌بررسی می‌کند، سپس بکاپ پایگاه‌داده و snapshot فایل می‌گیرد. در شکست migration فایل‌ها و دیتابیس بازگردانی می‌شوند.
- Updater نسخهٔ 7.0.3 فیلد `retired_files` را نمی‌شناسد. بستهٔ 7.0.4 ابتدا از پنل نصب می‌شود؛ سپس از ریشهٔ نصب، `php retire-core-files.php --package=<نام-بسته.zip> --confirm=RETIRE-CORE-FILES` را اجرا کنید. این ابزار فقط وقتی نسخهٔ فعلی و checksum تمام فایل‌های بسته با Manifest برابرند، بکاپ می‌گیرد و فایل‌های allowlist‌شده را پاک می‌کند. فایل دست‌کاری‌شده باعث توقف می‌شود. نصب تازه این مرحله را نیاز ندارد.
- در صورت شکست مرحلهٔ CLI، فایل‌هایی که همان مرحله حذف کرده است از snapshot برمی‌گردند و بکاپ پایگاه‌داده باقی می‌ماند؛ نسخهٔ 7.0.4 نصب‌شده باقی می‌ماند و پاک‌سازی قابل تکرار است. بکاپ خودکار Update کد قبلی Core را نگه نمی‌دارد، بنابراین برای Rollback کامل نسخه باید بستهٔ Core نسخهٔ 7.0.3 را پیش از ارتقا جداگانه نگه داشت و دوباره deploy کرد. این انتشار migration دیتابیس ندارد؛ Restore پایگاه‌داده فقط در صورت نیاز به بازگرداندن تغییرات دیتابیسی هم‌زمان لازم است. جداول و تنظیمات قدیمی فروشگاه در دیتابیس با این انتشار دست‌نخورده می‌مانند.

### تست‌ها و محدودیت انتشار

| بررسی | وضعیت | شواهد |
|---|---|---|
| موجودی ایستا: نبود مسیر ردیابی‌شده Laravel، نبود کد فروشگاه و حفظ شش افزونه | PASS | بررسی inventory مستقل در worktree؛ تست دائمی در `tests/retired_modules_invariants.php` افزوده شد |
| `git diff --check` | PASS | روی تغییرات شاخه اجرا شد |
| `php tools/release-gate.php --static-only` و PHP lint | NOT RUN | PHP CLI در محیط پیدا نشد |
| تست نهایی‌سازی حذف با checksum اشتباه/درست | NOT RUN | `tests/update_retired_file_finalize.php` به gate افزوده شد؛ نیازمند PHP و ZipArchive |
| تست rollback حذف فایل پس از شکست migration | NOT RUN | `tests/update_retired_file_rollback.php` به gate افزوده شد؛ نیازمند PHP و ZipArchive |
| نصب تازهٔ Full Install روی DB خالی | NOT RUN | پایگاه QA دورریختنی در دسترس نیست |
| Upgrade از V7.0.3 و صحت داده‌های مالی | NOT RUN | پایگاه QA دورریختنی و بستهٔ baseline در دسترس نیست |
| HTTP، UI، ایمیل واقعی، Backup/Restore و تست‌های مالی | NOT RUN | محیط HTTP/DB/SMTP و مرورگر آزمون در این اجرا فراهم نبود |

### Commitها و انتشار GitHub

| مرحله | SHA | Commit |
|---|---|---|
| ممیزی مبنا | `83faa31aae52de8ce87e2aea6adf5d66fd98173b` | `docs: audit retired ecommerce and laravel dependencies` |
| حذف Laravel | `2ce80793f06516dafd468010aa2949d2b26ef768` | `refactor: remove abandoned laravel implementation` |
| حذف Core فروشگاه | `d328e1e32518a1bd90afba02b353883be63ecca8` | `refactor: remove legacy internal ecommerce core` |
| پاک‌سازی رابط و تنظیمات | `2e6946a081d902346ef412c62b3d6563c74bfa1b` | `refactor: remove ecommerce settings and interface` |
| دیتابیس و ارتقا | `c2943729c51059bc82f9960ffbabedd895764bc7` | `refactor: retire ecommerce schema and upgrade artifacts safely` |
| تست و مستندات | `7667c80bdcca2d7b8126dd2591436f1db512395a` | `test: enforce retired module removal invariants` |

مقایسهٔ `origin/main...cleanup/remove-internal-ecommerce-and-laravel-20261023` شامل ۲۳۰ فایل حذف‌شده، ۳۷ فایل اصلاح‌شده و ۶ فایل افزوده‌شده است.

Pull Request [#15](https://github.com/mehdirabani/Proma-pay/pull/15) به `main` باز است و با شاخهٔ هدف conflict ندارد. برای SHA بررسی‌شده CI status checkی ثبت نشده است. تا اجرای gate و آزمون‌های Full Install/Upgrade روی محیط QA ایزوله، این شاخه برای Merge تأیید QA کامل ندارد و Merge نشده است.
