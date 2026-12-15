<?php $requests = $requests ?? []; ?>
<section class="card">
  <div class="card-header card-no-border"><div class="header-top"><div><h1>درخواست‌های ارجاع حقوقی اپراتورها</h1><p class="text-muted">پرونده فقط پس از تأیید مدیر ایجاد و تاریخ ارجاع حقوقی ثبت می‌شود.</p></div><span class="badge badge-light-warning"><?= to_persian_digits(count($requests)) ?> درخواست</span></div></div>
  <div class="card-body">
    <?php if ($success = flash('success')): ?><div class="notice success" role="status" aria-live="polite"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error = flash('error')): ?><div class="notice danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <nav class="proma-contract-tabs" aria-label="صف‌های پرونده حقوقی"><a href="<?= e(url('legal')) ?>">پرونده‌های حقوقی</a><a href="<?= e(url('legal/referred')) ?>">پرونده‌های ارجاع‌شده</a><a href="<?= e(url('legal/eligible')) ?>">واجد شرایط بررسی حقوقی</a><a class="active" href="<?= e(url('legal/referralRequests')) ?>">درخواست‌های اپراتورها</a></nav>
    <div class="table-wrap"><table>
      <thead><tr><th scope="col">قرارداد</th><th scope="col">مشتری</th><th scope="col">درخواست‌دهنده</th><th scope="col">علت و یادداشت</th><th scope="col">زمان ثبت</th><th scope="col">عملیات مدیر</th></tr></thead>
      <tbody>
      <?php foreach ($requests as $request): ?>
        <tr>
          <td><a href="<?= e(url('contracts/show/' . (int) $request['contract_id'])) ?>"><?= e($request['contract_number'] ?? '-') ?></a></td>
          <td><?= e($request['customer_name'] ?? '-') ?></td>
          <td><?= e($request['requester_name'] ?? '-') ?></td>
          <td><strong><?= e($request['reason'] ?? '') ?></strong><?php if (trim((string) ($request['notes'] ?? '')) !== ''): ?><small><?= nl2br(e($request['notes'])) ?></small><?php endif; ?></td>
          <td><?= e(jdatetime($request['created_at'] ?? '')) ?></td>
          <td><div class="proma-table-actions">
            <form method="post" action="<?= e(url('legal/approveReferralRequest/' . (int) $request['id'])) ?>" data-legal-referral-confirm data-contract-number="<?= e($request['contract_number'] ?? '') ?>">
              <?= csrf_field() ?><button class="btn small success" type="submit">تأیید و ایجاد پرونده</button>
            </form>
            <form method="post" action="<?= e(url('legal/rejectReferralRequest/' . (int) $request['id'])) ?>" class="form-grid">
              <?= csrf_field() ?><label>دلیل رد<input name="reason" required minlength="3" maxlength="500"></label><button class="btn small danger" type="submit">رد درخواست</button>
            </form>
          </div></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$requests): ?><tr><td colspan="6" class="empty">درخواست در انتظار تأییدی وجود ندارد.</td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</section>
