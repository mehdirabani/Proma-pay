<?php
$settings = $settings ?? Settings::allKeyed();
$printProfile = $printProfile ?? ContractPrintProfile::load($settings);
$logoPath = trim((string) ($settings['contract_logo_path'] ?? $settings['logo_path'] ?? ''));
$logoIconPath = trim((string) ($settings['logo_icon_path'] ?? ''));
$printLogoPath = $logoPath ?: $logoIconPath;
$logoText = trim((string) ($settings['company_name'] ?? $settings['logo_text'] ?? $settings['system_name'] ?? 'پرما پی'));
?>
<!doctype html>
<html lang="fa" dir="rtl" style="<?= e(ContractPrintProfile::styleVariables($printProfile)) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>سوابق پرداخت <?= e($customer['full_name']) ?></title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/contract-print.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/payment-report.css')) ?>">
</head>
<body class="payment-report-print">
  <main class="contract-print-page contract-print-body">
    <header class="proma-contract-letterhead">
      <section class="proma-letterhead-number"><small>گزارش مشتری</small><strong><?= e(to_persian_digits($customer['id'])) ?></strong></section>
      <section class="proma-letterhead-logo"><?php if ($printLogoPath): ?><img src="<?= e(asset_url($printLogoPath)) ?>" alt="لوگوی <?= e($logoText) ?>"><?php else: ?><span class="proma-letterhead-logo-fallback"><?= e($logoText) ?></span><?php endif; ?></section>
      <section class="proma-letterhead-meta"><span>تاریخ گزارش: <?= e(jdate(date('Y-m-d'))) ?></span><span>نام مشتری: <?= e($customer['full_name']) ?></span></section>
      <section class="proma-letterhead-title"><h1>سوابق پرداخت مشتری</h1><p>گزارش رسمی سوابق پرداخت ثبت‌شده در سامانه</p></section>
    </header>
    <div class="payment-report-print-meta"><p>کد ملی: <?= e(to_persian_digits($customer['national_id'] ?? '—')) ?> · موبایل: <?= e(to_persian_digits($customer['mobile'] ?? '—')) ?> · تعداد رکورد: <?= to_persian_digits(count($payments)) ?></p></div>
    <div class="table-wrap"><table class="payment-report-table"><thead><tr><th>تاریخ</th><th>قرارداد</th><th>قسط</th><th>نوع</th><th>مبلغ</th><th>روش</th><th>وضعیت</th></tr></thead><tbody>
      <?php foreach ($payments as $payment): ?><tr><td><?= e(jdatetime($payment['paid_at'] ?: ($payment['payment_date'] ?: $payment['created_at']))) ?></td><td><?= e($payment['contract_number'] ?? '') ?></td><td><?= !empty($payment['installment_number']) ? to_persian_digits($payment['installment_number']) : '—' ?></td><td><?= e(payment_type_label($payment['payment_type'] ?? 'installment')) ?></td><td><?= money_toman($payment['amount'] ?? 0) ?></td><td><?= e(payment_method_label($payment['method'] ?? '')) ?></td><td><?= e(status_label($payment['status'] ?? '')) ?></td></tr><?php endforeach; ?>
      <?php if (!$payments): ?><tr><td colspan="7">پرداختی برای این مشتری ثبت نشده است.</td></tr><?php endif; ?></tbody></table></div>
    <footer>مبالغ به تومان است. این گزارش بر اساس پرداخت‌های ثبت‌شده تولید شده است.</footer>
  </main>
</body>
</html>
