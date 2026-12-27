# حسابرسی Proma Origination

مبنای درخواستی: تگ v7.9.7 برابر با `8e05d2bd821b534c0987d44989df7ee0cc64ba9f`. نقطه شروع توسعه: v7.9.13 برابر با `210c4a8e363dcd8a7766a2de457c3d685ace27d4`. شاخه اصلی روی origin در زمان بررسی `aa9e7e4` بود. شاخه توسعه از v7.9.13 ایجاد شد. شاخه‌های Collateral و Customer Self Service به‌ترتیب در `b36c9a9` و `c5547b7` بررسی شدند و ادغام کامل شاخه‌ها برنامه این مرحله نیست.

گراف محلی همین کامیت را پوشش می‌دهد: ۱۶۰۶ فایل، ۱۳٬۷۹۷ گره، ۲۰٬۹۳۲ یال و صفر توکن semantic. گزارش سلامت ۳۸ یال با مقصد/مبدأ ناموجود و ۱۰۹۲ یال هم‌مبدأ و هم‌مقصد ادغام‌شده دارد. اتصال‌های اجرایی از PHP و SQL تأیید شوند.

| حوزه | وضعیت | مسیر و مرز استفاده مجدد |
|---|---|---|
| مشتری، ثبت‌نام و پرتال | EXISTING_COMPLETE | `AuthController`، `CustomersController`، `Customer360Service` و `app/views/portal`؛ هویت فعلی با شناسه مشتری. |
| KYC، مدارک و اصلاح پروفایل | EXISTING_INCOMPLETE | `IdentityDocument`، `FileRecord`، `FileManagerController`، `ProfileRequest` و `ProfileReviewsController`؛ بازبینی داخلی موجود، snapshot و چک‌لیست مخصوص پرونده لازم است. |
| امتیاز، ریسک و پروفایل | EXISTING_INCOMPLETE | `CreditRiskEngine`، `RiskController`، `PortfolioRiskAnalyticsService` و `customer_credit_profiles`؛ امتیاز مشتری و دلایل آن با snapshot زمان تصمیم تکمیل شود. آزمون `integration_portfolio_risk_analytics_v704.php`. |
| قرارداد، الحاقیه و اقساط | EXISTING_COMPLETE | `ContractsController`، `Contract`، `ContractAmendmentService`، `Installment`؛ `ContractRequest` کلید تکرار ساخت قرارداد است. استفاده مجدد از مسیر ساخت و محاسبه موجود. |
| بدهی، پرداخت و حسابداری | REQUIRES_VERIFICATION | `FinancialDebtEngine`، `FinancialLedgerService`، `PaymentRequest`، `PromaAccounting`؛ آزمون‌های یکپارچهٔ مالی و reconciliation در مخزن موجودند. سیستم جدید نباید پرداخت یا ثبت حسابداری مستقل بسازد. |
| مدیریت اعتبار و رزرو | EXISTING_INCOMPLETE | `MerchantLiquidityRepository` و تسویه پذیرنده مربوط به وجوه پذیرنده است. رزرو اعتبار مشتری با چرخه عمر پرونده شناسایی نشد. |
| ضمانت و وثیقه | EXISTING_INCOMPLETE | `ContractDocument`، `ContractGuarantorService`، `MerchantChequeGuaranteeRepository` و شاخه مستقل Collateral؛ ثبت حضانت باید پس از تعیین نسخه قابل نصب بررسی شود. |
| محصولات، سبد و Checkout | EXISTING_INCOMPLETE | `plugins/wordpress-plugins/proma-pay-woocommerce`؛ Checkout افزونه و quote پایدار دارند. منبع قیمت و ثبت سفارش از مسیر کنونی حفظ شود. |
| درخواست خرید اقساطی | EXISTING_INCOMPLETE | `MerchantApiGatewayRepository::submitContractRequest` در `merchant_api_order_requests`؛ تا pending_review ثبت می‌کند. کنترل scope، tenant و تکرار دارد. `integration_merchant_public_api_phase5.php` مسیر را پوشش می‌دهد. |
| درخواست خدمات مشتری | EXISTING_COMPLETE | `ServiceRequestsController`، `ServiceRequest` و `app/views/service-requests`؛ گردش خدمات مشتری و تغییرات پس از قرارداد دامنه مستقلی دارند. تست `integration_customer_service_requests.php`. |
| اعلان، گفت‌وگو و تقویم | REQUIRES_VERIFICATION | `Notification`، `NotificationsController`، Chat و مسیرهای تقویم؛ ارسال و دسترسی برای هر رویداد جدید باید جداگانه بررسی شوند. |
| کاربران، دسترسی و ممیزی | EXISTING_COMPLETE | `Auth`، `ContractPermission`، `AuditLog`، `MerchantAuditLog`؛ پرونده جدید نیازمند مجوز مستقل و محدودیت شعبه/پذیرنده است. |
| پذیرنده، API، Webhook و افزونه | EXISTING_INCOMPLETE | `MerchantAccessContext`، `MerchantPortalController`، `MerchantApiGateway` و `MerchantApiPluginIntegration`؛ API و outbox موجودند. تحویل واقعی Webhook و زمان‌بندی مجدد در محیط هدف باید راستی‌آزمایی شود. |
| کارهای پس‌زمینه | REQUIRES_VERIFICATION | `cron/` و outbox پذیرنده؛ اجرای زمان‌بندی، retry و مشاهده‌پذیری مخصوص پرونده نیازمند آزمون است. |

وضعیت‌ها قابلیت استفاده مجدد را نشان می‌دهند. اطمینان امنیتی، عملکردی و سازگاری برای هر adapter در ماتریس آزمون ثبت می‌شود.
