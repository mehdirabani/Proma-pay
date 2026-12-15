# بازبینی نقش مشتری و پنل مشتری — ۳۰ اکتبر ۲۰۲۶

**نوع بررسی:** سورس checkout محلی، بدون اتصال به پایگاه داده یا محیط `/test/`  
**نسخه مبنا:** `7.1.0` از `package.json` و `config/version.php`  
**شاخه/commit مبنا:** `codex/v704-lawyer-settlement` / `f795a15`  
**وضعیت:** تحویل اصلاحات محلی؛ بازبینی انتشار مسدود است.

## مرز اجرا و ایمنی

کد PHP سفارشی با Router پویا در `app/core/Router.php` اجرا می‌شود. چون محیط ایزوله و پایگاه دادهٔ آزمایشی قابل تأیید نبود، هیچ درخواست نوشتنی به `/test/`، پایگاه داده، پیامک، درگاه یا حساب واقعی ارسال نشد. گزارش قدیمی، رفتار زندهٔ ۲۹–۳۰ اکتبر را ثبت می‌کند؛ این checkout به‌عنوان همان build زنده فرض نشده است. PHP CLI در محیط در دسترس نیست، بنابراین تست‌های PHP این گزارش `NOT_RUN` هستند.

## Customer Route Inventory و Permission Matrix

| مسیر/عملیات | روش و Controller | مجوز و دامنهٔ سورس | عملیات/دادهٔ حساس | نتیجهٔ بازبینی |
|---|---|---|---|---|
| داشبورد مشتری | `GET dashboard`، `DashboardController` | نقش customer؛ قرارداد و قسط با شناسه نشست بارگذاری می‌شود | خواندن قرارداد، اقساط، پرداخت‌های اخیر و ضمانت‌های مرتبط | فقط سورس بررسی شد؛ نشست مشتری دیگری برای آزمون موجود نبود. فهرست ضمانت داشبورد به Query کمینه‌شده تغییر کرد. |
| قراردادهای من | `GET portal/contracts`، `PortalController::contracts` | نقش customer؛ `Contract::all(customer_id = Auth::id())` | مشاهده قراردادهای خود و نام ضامن‌های همان قرارداد؛ جزئیات/چاپ از مسیرهای جداگانه | دامنهٔ مالکیت در Query وجود دارد؛ آزمون IDOR اجرایی `NOT_RUN`. شناسه‌های تماس غیرضروری ضامن از Query حذف شد. |
| جزئیات، چاپ و دفترچه | `GET contracts/show/{id}`, `printDocument/{id}`, `booklet/{id}`، `ContractsController` | ورود؛ `authorizeContractAccess` برای customer تطبیق `customer_id` می‌کند؛ دفترچه نیز تطبیق مالکیت مستقل دارد | سند، اقساط، پرداخت و فایل قرارداد خود | کنترل سورس مشاهده شد؛ تست مثبت/منفی با دو مشتری مصنوعی `NOT_RUN`. ضامن از این مجوز جزئیات برخوردار نیست. |
| سوابق خرید | `GET portal/history`، `PortalController::history` | نقش customer؛ شناسه‌های قرارداد از `customer_id = Auth::id()` گرفته می‌شود | خلاصه پرداخت، اقساط، اقلام سند، فیلتر و صفحه‌بندی | BUG-006 در گزارش زنده `CONFIRMED`؛ action فرم اکنون از ریشهٔ برنامه ارسال و route پنهان صریحاً حفظ می‌شود. تطبیق runtime با `/test/` `INCONCLUSIVE`. |
| ضمانت‌های من | `GET portal/guaranteed`، `PortalController::guaranteed` | نقش customer؛ رابطهٔ `contract_guarantors.guarantor_id = Auth::id()` | نمایش فقط شماره و وضعیت قرارداد؛ جستجو فقط روی شماره قرارداد | View عمومی قراردادها حذف شد؛ Query جدید فقط `contract_number`, `status` را برمی‌گرداند. Empty، no-result و error از هم تفکیک شده‌اند. تست runtime `NOT_RUN`. |
| اقساط | `GET installments/panel`، `InstallmentsController::panel` | نقش customer؛ `Installment::all(customer_id = Auth::id())` و گروه پرداخت با شناسه مشتری نشست | خواندن بدهی/اقساط خود؛ آغاز درخواست پرداخت | کنترل scope در سورس مشاهده شد؛ محاسبه‌ها و IDOR با DB ایزوله آزموده نشدند. |
| پرداخت آنلاین و کارت‌به‌کارت | `POST payments/gateway`, `gatewayGroup`, `cardTransfer`، `PaymentsController` | نقش customer و فقط POST؛ قسط یا قرارداد به `Auth::id()` تطبیق داده می‌شود | ایجاد درخواست درگاه یا رسید؛ تغییر پرداخت قطعی در مسیر تأیید/Callback | بررسی ایستا؛ هیچ درگاه یا انتقال وجهی فراخوانی نشد. تست تکرار، هم‌زمانی و callback `NOT_RUN`. |
| فایل رسید پرداخت | `GET payments/receiptFile/{id}`، `PaymentsController` | ورود؛ مدیر یا همان `payment_receipts.customer_id` | دریافت فایل رسید | کنترل مالکیت در سورس وجود دارد؛ آزمون فایل/IDOR `NOT_RUN`. |
| پروفایل و مدارک | `GET profile`; `POST update`, `changePassword`, `updateAvatar`, `uploadAvatar`, `removeAvatar`, `uploadIdentity`; `GET identityFile/{id}` | ورود؛ تغییر مشخصات برای غیرمدیر به صف درخواست می‌رود؛ تغییر رمز customer به حساب نشست محدود است؛ فایل مدرک فقط مالک یا مدیر | اطلاعات تماس، رمز، آواتار و مدارک | کنترل‌های سورس مشاهده شد. `avatarFile/{id}` قبلاً برای customer هر شناسه‌ای را می‌پذیرفت؛ اکنون برای مشتری فقط شناسه خودش را می‌پذیرد. آزمون اجرایی `NOT_RUN`. |
| اعلان‌ها | `GET notifications`, `feed`; `POST read`, `archive`, `delete`, `bulkDelete`, `subscribe`, `unsubscribe`; `GET open/{id}` | ورود؛ Queryها و تغییر وضعیت با `Auth::id()` محدودند | مشاهده/خواندن/بایگانی/حذف اعلان و اشتراک همین کاربر | کنترل مالکیت سورس مشاهده شد؛ آزمون شناسهٔ اعلان مشتری دیگر `NOT_RUN`. |
| تقویم | `GET calendar`; `POST store/delete` | ورود؛ رویدادهای قابل‌مشاهده و اقساط خود؛ customer در فهرست نقش‌های نوشتن نیست | مشاهدهٔ تاریخ سررسید؛ CRUD رویداد برای admin/operator/lawyer | scope مشتری در Query اقساط دیده شد؛ دادهٔ چند مشتری/منطقه زمانی `NOT_RUN`. |
| گفت‌وگو و پیوست | `GET chat`; `POST send/fetch/markRead`; `GET attachment/{id}` | ورود؛ تماس با `Chat::allowed`, کانال با `Chat::canViewChannel`; پیوست فقط شرکت‌کننده یا عضو کانال | خواندن/ارسال پیام، تغییر خوانده‌شدن، دریافت فایل | کنترل مالکیت در سورس مشاهده شد؛ آزمون واقعی پیام انجام نشد. در GET صفحه، تغییر `markRead` خودکار حذف شده و فقط POST انجام می‌شود. |
| مدیریت پرداخت/قرارداد و مسیرهای مدیریتی | `payments/index/export`, `contracts/index/export`, `installments/index/export` و مدیریت مالی | مدیر یا نقش مدیریتی مجاز؛ مسیرهای مشاهده مشتری جدا هستند | داده و عملیات مدیریتی | کنترل‌ها در کنترلرها بررسی شدند؛ ماتریس کامل همهٔ routeهای مدیریتی و APIها تست HTTP نشده است. |

## یافته‌ها، اصلاحات و وضعیت

| شناسه | وضعیت | شواهد و علت | اصلاح/محدودیت |
|---|---|---|---|
| BUG-006 — جستجوی سوابق خرید | `FIXED_IN_SOURCE`; runtime `INCONCLUSIVE` | گزارش زنده تأیید کرده route پس از ارسال از دست می‌رود. checkout از قبل route در action و hidden input داشت؛ علت حذف آن در build زنده با این سورس قابل تعیین نیست. | فرم با action ریشهٔ برنامه و hidden `route=portal/history` ارسال می‌شود؛ پیوندهای صفحه‌بندی `q`, `status` و route را تولید می‌کنند. Refresh/Back/Forward و رفتار live اجرا نشد. |
| UX-003 — فهرست ضمانت‌ها | `FIXED_IN_SOURCE`; runtime `NOT_RUN` | ممیزی قدیمی نبود فهرست/حالت خالی را گزارش کرد، اما علت یا دادهٔ نشست نامشخص بود. checkout از View فهرست قرارداد استفاده می‌کرد. | View اختصاصی با حالت داده، بدون رکورد، بدون نتیجه و خطای دریافت ساخته شد. تفاوت نسخه/دادهٔ زنده همچنان تعیین‌تکلیف نشده است. |
| CUS-PRIV-001 — حریم خصوصی ضامن | `CONFIRMED` در سورس پیشین؛ `FIXED_IN_SOURCE` | مسیر ضمانت از `Contract::paginated` و `app/views/contracts/index.php` استفاده می‌کرد؛ آن View نام/تصویر/شماره موبایل مشتری اصلی، مبالغ، تأخیرها، مانده و Timeline پرداخت را رندر می‌کرد و جستجو فیلدهای هویتی مشتری اصلی را هم می‌پوشاند. | مسیر ضمانت از Query و View اختصاصی استفاده می‌کند؛ Query فقط شماره و وضعیت قرارداد را می‌گیرد؛ جستجو نیز فقط شماره قرارداد را می‌پوشاند. قواعد تجاری نمایش اطلاعات گسترده‌تر باید جداگانه تأیید شوند. |
| CUS-IDOR-001 — مالکیت قرارداد | `FIXED_IN_SOURCE`; آزمون منفی `NOT_RUN` | جزئیات قرارداد در `authorizeContractAccess` و دفترچه در handler خودش مالکیت customer را تطبیق می‌دهند؛ مجوز ضامن برای مشاهدهٔ جزئیات وجود ندارد. | بدون تغییر مجوز؛ آزمون Customer A/B با دادهٔ مصنوعی به پایگاه دادهٔ مجزا و PHP نیاز دارد. |
| CUS-IDOR-002 — فایل آواتار | `FIXED_IN_SOURCE`; آزمون منفی `NOT_RUN` | `avatarFile/{id}` برای customer احراز‌شده قبل از اصلاح به شناسهٔ خود محدود نبود. | customer اکنون فقط آواتار شناسهٔ خودش را دریافت می‌کند؛ شناسهٔ دیگر پاسخ 404 دارد. نقش‌های مدیر/اپراتور مطابق مسیر قبلی باقی‌اند. |
| CUS-DATA-001 — صحت اقساط و مانده | `NOT_RUN` | پرامپت مجموعهٔ سناریوهای پرداخت جزئی، اصلاحیه، تسویه و مرز تاریخ را لازم می‌داند؛ DB آزمایشی ایزوله موجود نیست. | هیچ قاعده مالی یا داده‌ای تغییر نکرد. محاسبات frontend/backend و دادهٔ تاریخی نیاز به اجرای integration دارد. |
| CUS-PAY-001 / CUS-RECEIPT-001 | `NOT_RUN` | تأیید رسید، callback درگاه، Idempotency و تراکنش واقعی نیازمند Mock/DB ایزوله‌اند. | هیچ پرداخت/رسید/Callback اجرا نشد. بررسی ایستا، تطبیق مالکیت ورودی customer و Pending-before-approval را نشان داد. |
| RISK-001 — رمز آغازین مشتری | `DECISION_RECORDED` | کاربر صریحاً انتخاب کرد رمز اولیهٔ مشتری همان چهار رقم پایانی موبایل بماند. سیاست و کد فعلی نیز همین رفتار PIN را دارند. | این اصلاحات PIN، بازیابی، مهاجرت حساب، الزام تغییر رمز یا حالت رمز شخصی اختیاری موجود را تغییر نمی‌دهند. محدودسازی ورود در گزارش تهدید قبلی مستند است؛ اجرای آزمون throttle `NOT_RUN`. |

## تست‌ها

- `tests/static_customer_portal_hardening_20261030.php` افزوده شد تا scope Query ضمانت، حداقل‌سازی خروجی، route فرم‌ها، مالکیت آواتار و حفظ سیاست PIN را بررسی کند. اجرا نشد: PHP CLI در PATH نیست.
- تست‌های integration موجود برای اقساط/پرداخت، رسید، قرارداد و محاسبهٔ مالی با DB ایزوله اجرا نشدند.
- هیچ Customer A/B مصنوعی ساخته نشد؛ اتصال به DB یا `/test/` انجام نشد.
- آزمون مرورگر برای فرم‌های سوابق و ضمانت‌ها، رابط responsive مشتری، صفحه‌خوان و فرایندهای پرداخت در این محیط انجام نشد.

## ماتریس تغییر فایل مشتری

| فایل | تغییر | ریسک/تست |
|---|---|---|
| `app/models/Contract.php` | Query صفحه‌بندی‌شدهٔ ضمانت مشتری، با scope ضامن و خروجی محدود | تست SQL با MariaDB `NOT_RUN`؛ جستجوی escape شده نیازمند اجراست. |
| `app/controllers/PortalController.php`, `app/controllers/DashboardController.php` | محدودسازی Queryهای ضمانت در صفحهٔ قراردادها و داشبورد، جداسازی حالت خطا و View اختصاصی | تست کنترلر/DB `NOT_RUN`. |
| `app/views/portal/guaranteed.php` | فهرست خصوصی و Empty/Error/No-result states؛ بدون دادهٔ بدهکار | رندر مرورگر و responsive `NOT_RUN`. |
| `app/views/portal/history.php` | action ریشه + route پنهان برای ارسال GET | باگ زنده/مرورگر `INCONCLUSIVE`. |
| `app/views/dashboard/customer.php` | نمایش متن بی‌نام برای رابطهٔ ضمانت به‌جای نام مشتری اصلی | رندر مرورگر `NOT_RUN`. |
| `app/controllers/ProfileController.php` | محدودیت دریافت آواتار مشتری به خود حساب | تست منفی با دو شناسه `NOT_RUN`. |
| `tests/static_customer_portal_hardening_20261030.php` | تست‌های ایستای نقش مشتری | PHP CLI موجود نیست؛ `NOT_RUN`. |

## دروازهٔ انتشار

**نتیجه: `RELEASE_BLOCKED`.** اصلاحات فعلی فقط در checkout هستند. تطبیق build زنده، تست‌های مثبت/منفی حریم خصوصی، صحت مالی، پرداخت/رسید با Mock و DB ایزوله، تست responsive و اجرای تست‌های PHP هنوز باقی است. گزارش‌ها و پرامپت‌های دیگر نقش‌ها و تأیید نهایی کاربر نیز باید تکمیل شوند. هیچ نسخه، Tag، Push یا Deploy انجام نشده است.
