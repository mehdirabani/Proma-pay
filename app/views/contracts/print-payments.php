<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>گزارش پرداخت قرارداد <?= e($contract['contract_number']) ?></title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/contract-print.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/payment-report.css')) ?>">
  <script defer src="<?= e(asset_url('assets/js/booklet-print.js')) ?>"></script>
</head>
<body class="payment-report-print" style="<?= e(ContractPrintProfile::styleVariables(ContractPrintProfile::load(Settings::allKeyed()))) ?>">
  <main class="contract-print-page contract-print-body">
    <button class="payment-report-print-action" type="button" data-print-booklet>چاپ یا ذخیره به‌صورت پی‌دی‌اف</button>
    <header>
      <p>گزارش مالی پیوست پرونده</p>
      <h1>سوابق پرداخت قرارداد</h1>
      <p>قرارداد <bdi><?= e($contract['contract_number']) ?></bdi> · <?= e($contract['customer_name']) ?></p>
      <p>زمان تهیه گزارش <?= e(jdatetime(date('Y-m-d H:i:s'))) ?></p>
    </header>
    <?php require __DIR__ . '/payment-report.php'; ?>
    <footer>مبالغ به تومان است. جمع دریافتی شامل پرداخت‌های موفق و اصلاح‌نشده است. سهم اصل و جریمه بر مبنای تخصیص ثبت‌شده نمایش داده می‌شود.</footer>
  </main>
</body>
</html>
