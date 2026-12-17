<?php
$line = '................................';
$replacements = array_fill_keys(ContractDocument::variables(), $line);
foreach (['company_name', 'company_representative_name', 'company_representative_national_id', 'company_address', 'company_postal_code', 'company_phone'] as $key) {
    $replacements['{{' . $key . '}}'] = e(($settings[$key] ?? '') ?: $line);
}
$replacements['{{document_title}}'] = 'قرارداد فروش اقساطی';
$replacements['{{items_table}}'] = '<table><thead><tr><th>مدل کالا</th><th>شماره سریال اول</th><th>شماره سریال دوم</th></tr></thead><tbody>'
    . str_repeat('<tr><td>&nbsp;</td><td></td><td></td></tr>', 2) . '</tbody></table>';
$replacements['{{installments_guarantees_table}}'] = '<p>جدول مبلغ و سررسید اقساط در پیوست همین فرم تکمیل شود.</p>';
$replacements['{{guarantors_section}}'] = '<p>نام و نام خانوادگی ضامن: ' . $line . ' · کد ملی: ' . $line . ' · تلفن: ' . $line . '</p>';
$replacements['{{signature_section}}'] = '<p class="blank-signatures">امضای مجموعه ................................  امضای مشتری ................................  امضای ضامن ................................</p>';
$body = ContractTemplateRenderer::render($template['body_source'], $template['body_format'], $replacements);
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>قالب خام قرارداد</title>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/components/payment-report.css')) ?>">
  <script defer src="<?= e(asset_url('assets/js/booklet-print.js')) ?>"></script>
  <style>
    .blank-contract .blank-signatures{margin-block:28px;break-inside:avoid}
    .blank-contract header{margin-block-end:20px}
    .blank-contract table{width:100%;margin-block:12px}
    .blank-contract td{height:28px}
    .blank-contract .blank-fields{margin-block:12px 20px}
    .blank-contract .blank-tools{margin-block-end:20px}
    @media print{.blank-contract .blank-tools{display:none}.blank-schedule{break-before:page}}
  </style>
</head>
<body class="payment-report-print blank-contract">
  <main>
    <div class="blank-tools">
      <button class="payment-report-print-action" type="button" data-print-booklet>چاپ یا ذخیره پی‌دی‌اف</button>
      <form method="get" action="<?= e(url('contracts/printBlank')) ?>">
        <input type="hidden" name="route" value="contracts/printBlank">
        <label>ردیف‌های پیوست اقساط <input type="number" name="rows" min="1" max="60" value="<?= $scheduleRows ?>"></label>
        <button type="submit">تنظیم</button>
      </form>
    </div>
    <header>
      <h1>فرم خام قرارداد</h1>
      <p>شماره قرارداد .............................  تاریخ .............................  تعداد اقساط ............</p>
    </header>
    <div class="blank-fields">
      <p>نام مشتری ........................................  کد ملی .............................  تلفن .............................</p>
      <p>نشانی مشتری ..........................................................................................................</p>
    </div>
    <section><?= $body ?></section>
    <section class="blank-schedule">
      <h2>پیوست برنامه اقساط</h2>
      <p>شماره قرارداد .............................  تاریخ .............................</p>
      <table>
        <thead><tr><th>ردیف</th><th>سررسید</th><th>مبلغ به تومان</th><th>شناسه ضمانت یا توضیح</th></tr></thead>
        <tbody>
          <?php for ($row = 1; $row <= $scheduleRows; $row++): ?>
            <tr><td><?= to_persian_digits($row) ?></td><td></td><td></td><td></td></tr>
          <?php endfor; ?>
        </tbody>
      </table>
    </section>
  </main>
</body>
</html>
