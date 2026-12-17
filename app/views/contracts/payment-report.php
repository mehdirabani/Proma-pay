<?php $totals = $paymentReport['summary']; ?>
<dl class="payment-report-totals">
  <div><dt>کل دریافتی معتبر</dt><dd><?= money_toman($totals['received']) ?></dd></div>
  <div><dt>اصل بدهی ثبت‌شده</dt><dd><?= money_toman($totals['principal']) ?></dd></div>
  <div><dt>جریمه ثبت‌شده</dt><dd><?= money_toman($totals['penalty']) ?></dd></div>
</dl>
<?php if ($totals['unclassified']): ?>
  <p><?= to_persian_digits($totals['unclassified']) ?> پرداخت موفق تفکیک کامل مبلغ ندارد. خط تیره یعنی سهم آن بخش ثبت نشده است.</p>
<?php endif; ?>
<div class="table-wrap">
  <table class="payment-report-table">
    <thead><tr><th>شناسه</th><th>تاریخ</th><th>نوع و روش</th><th>مبلغ ثبت‌شده</th><th>سهم اصل</th><th>سهم جریمه</th><th>وضعیت</th></tr></thead>
    <tbody>
      <?php foreach ($paymentReport['rows'] as $row): ?>
        <tr>
          <td><?= to_persian_digits((int) $row['id']) ?>
            <?php if (!empty($row['gateway_ref_id'])): ?><br><small>مرجع <bdi><?= e($row['gateway_ref_id']) ?></bdi></small><?php endif; ?></td>
          <td><?= e(jdatetime($row['paid_at'] ?? $row['payment_date'] ?? $row['created_at'])) ?>
            <?php if (!empty($row['payment_date']) && $row['payment_date'] !== substr((string) ($row['paid_at'] ?? $row['created_at']), 0, 10)): ?>
              <br><small>تاریخ پرداخت <?= e(jdate($row['payment_date'])) ?></small>
            <?php endif; ?></td>
          <td><?= e(payment_type_label($row['payment_type'] ?? 'installment')) ?>
            <?php if (!empty($row['installment_number'])): ?> · <?= to_persian_digits($row['installment_number']) ?><?php endif; ?>
            <br><small><?= e(payment_method_label($row['method'])) ?></small></td>
          <td><?= money_toman($row['amount']) ?></td>
          <td><?= $row['report_principal'] === null ? '—' : money_toman($row['report_principal']) ?></td>
          <td><?= $row['report_penalty'] === null ? '—' : money_toman($row['report_penalty']) ?></td>
          <td><?= e(status_label($row['report_status'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$paymentReport['rows']): ?><tr><td colspan="7">پرداختی برای این قرارداد ثبت نشده است.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
