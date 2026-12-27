# نقشه وابستگی

- Checkout → MerchantApiGateway → Tenant و Scope → MerchantApiGatewayRepository → سفارش و Quote موجود → بررسی پرونده با پیوند یکتا.
- پرتال و اپراتور → احراز هویت موجود → مالکیت مشتری و دسترسی کارشناس → پرونده.
- پرونده → IdentityDocument و FileRecord → snapshot نتیجه احراز و مدارک.
- ارزیابی → FinancialDebtEngine و CreditRiskEngine → snapshot ارزیابی و دلایل → تصمیم نسخه‌دار.
- پیشنهاد پذیرفته‌شده → کنترل ظرفیت اعتبار و شرایط → رزرو و ضمانت → Contract::createWithInstallments.
- عملیات دامنه → Timeline و Audit → outbox → Notification و webhook موجود.
- وضعیت مرور پذیرنده باید از همان order و contract link خوانده شود. پذیرنده از مسیر API موجود و tenant context عبور می‌کند.
