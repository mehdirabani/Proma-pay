# گزارش تحویل Proma Pay 7.1.1 — ۲۰۲۶/۱۲/۱۶

نتیجه: بسته نصب آزمایشی و گزارش محدودیت‌ها طبق انتخاب کاربر تحویل می‌شود.
تأیید انتشار Stable یا production صادر نشده است.

## شواهد تأییدشده

- سورس بسته‌های نهایی: `f984aa49e078ace3731b0c12a104395723f6a638`؛ checkout تمیز.
- بررسی نحوی ۷۳۱ فایل PHP و ۱۱۴ اجرای تست ایستا/واحد موفق بود.
- Core، Full، Update و هفت افزونه با manifest و SHA-256 بررسی شدند.
- نصب‌کننده Windows ساخته شد و ASAR فقط سه فایل مجاز پوسته را داشت.
- MariaDB موقت روی loopback و دیتادایرکتوری اختصاصی راه‌اندازی شد؛ داده نصب واقعی دست‌کاری نشد.
- schema اولیه وارد و seed کاربران QA و Accounting انجام شد.
- گیت کامل دیتابیس/HTTP روی سورس `6188aa16562ac7955dd07d5e351397a6f6550bca` اجرا شد: ۳۴ آزمون یکپارچه، ۲۳ موفق و ۱۱ ناموفق.
- پس از مشاهده جدول‌های جاافتاده، schema نصب تازه اصلاح شد. import schema جدید و ورود مدیر با `Auth::login` و خواندن وضعیت MFA روی دیتابیس خالی موفق بود.

## موارد حل‌نشده برای تأیید انتشار

سه آزمون به دلیل محدودیت ایمنی نام دیتابیس خود اجرا نشدند. به fixture مستقل با
نام‌های الزامی `proma_qa_contract_amendment_<10-hex>` و
`proma_qa_collection_ops_<10-hex>` نیاز دارند. این guardها تضعیف نشدند:

- `integration_v139_custom_installments.php`
- `integration_collection_operations_v704.php`
- `integration_contract_installment_management_v157.php`

هشت آزمون دیگر در اجرای پیش از اصلاح schema ناموفق بودند:

- `integration_plugin_role_extension.php`: جدول MFA در schema نصب نبود.
- `integration_plugin_runtime_path_reconcile_v4.php`: assertion وضعیت افزونه فعال پاس نشد.
- `integration_legal_financial_summary_v158.php`: بررسی مجوز تأیید هزینه حقوقی پاس نشد.
- `integration_guarantor_document_v159.php`: assertion سند ضامن پاس نشد.
- `http_v141_role_smoke.php` و `http_v143_modal_smoke.php`: smoke نقش‌ها و رابط پاس نشد.
- `E2E/AccountingDashboardHttpTest.php`: پاسخ موردانتظار داشبورد حسابداری دریافت نشد.
- `Plugins/AccountingFailureHttpTest.php`: ورود مدیر fixture موفق نبود.

ورود مدیر روی schema اصلاح‌شده جداگانه پاس شد. این نتیجه به معنی تأیید دوباره
هشت آزمون بالا نیست؛ مجموعه کامل باید با fixtureهای صحیح تکرار شود.

گیت `tools/availability-gate.php` برای Stable به فایل معتبر
`PROMA_PRODUCTION_AVAILABILITY_EVIDENCE` نیاز دارد. چنین شواهدی در این تحویل
ارائه نشد. افزونه Partnership Ledger نسخه آلفا دارد و برای استفاده آزمایشی است.

## شواهد محلی

- `bild/reports/release-20261216/final-build.log`
- `bild/reports/release-20261216/full-release-gate.log`
- `bild/reports/release-20261216/fresh-install.log`
- `bild/reports/release-20261216/database-qa-result.json`

کپی اسکیل‌ها، cacheها، cloneهای QA و پوشه‌های موقت از روت پاک شده‌اند. بکاپ‌ها
در `storage/backups/legacy-root/` و آرشیوهای قبلی در `bild/archive/` حفظ شده‌اند.
