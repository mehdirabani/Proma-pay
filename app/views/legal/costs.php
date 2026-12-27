<?php
$costs = $costs ?? [];
$status = $status ?? 'pending_approval';
$companyPayment = $companyPayment ?? 'all';
$search = $search ?? '';
$pagination = $pagination ?? ['total' => count($costs), 'page' => 1, 'pages' => 1, 'per_page' => count($costs) ?: 25];
$canManageCosts = !empty($canManageCosts);
$thirdPartyLedgerReady = !empty($thirdPartyLedgerReady);
$costsPageUrl = static function ($page) use ($status, $companyPayment, $search, $canManageCosts) {
    $params = [
        'page' => (int) $page > 1 ? (int) $page : null,
        'status' => $status,
        'q' => $search !== '' ? $search : null,
    ];
    if ($canManageCosts && $companyPayment !== 'all') $params['company_payment'] = $companyPayment;
    return url('legal/costs', array_filter($params, static fn ($value) => $value !== null && $value !== ''));
};
$statusLabels = [
    'pending_approval' => 'در انتظار تأیید',
    'approved' => 'تأییدشده',
    'rejected' => 'ردشده',
    'reversed' => 'برگشت‌خورده',
];
$statusClass = [
    'pending_approval' => 'warning',
    'approved' => 'success',
    'rejected' => 'danger',
    'reversed' => 'danger',
];
$companyStatusLabels = [
    'awaiting_approval' => ['در انتظار تأیید هزینه', 'warning'],
    'lawyer_reimbursement' => ['بازپرداخت به وکیل', 'info'],
    'unpaid' => ['پرداخت به مرجع نشده', 'warning'],
    'partial' => ['پرداخت جزئی به مرجع', 'info'],
    'paid' => ['پرداخت مرجع کامل', 'success'],
    'not_payable' => ['مبلغ قابل پرداخت ندارد', 'muted'],
];
?>

<section class="legal-cost-workspace" aria-label="تأیید هزینه‌های حقوقی">
  <?php if ($canManageCosts && !empty($registryReady)): ?>
    <?php
    $queues = [['در انتظار تأیید', 'pending_approval', 'all']];
    if ($thirdPartyLedgerReady) {
        $queues[] = ['پرداخت‌نشده به مرجع', 'approved', 'unpaid'];
        $queues[] = ['پرداخت جزئی', 'approved', 'partial'];
        $queues[] = ['پرداخت کامل', 'approved', 'paid'];
    }
    ?>
    <nav class="legal-cost-queues" aria-label="صف‌های هزینه حقوقی">
      <?php foreach ($queues as [$queueLabel, $queueStatus, $queuePayment]): ?>
        <?php $currentQueue = $status === $queueStatus && $companyPayment === $queuePayment; ?>
        <a href="<?= e(url('legal/costs', ['status' => $queueStatus, 'company_payment' => $queuePayment === 'all' ? null : $queuePayment])) ?>"<?= $currentQueue ? ' aria-current="page"' : '' ?>><?= e($queueLabel) ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
  <div class="card legal-cost-filters">
    <?php if (empty($registryReady)): ?>
      <div class="notice warning">ساختار هزینه‌های حقوقی هنوز نصب نشده است. ابتدا بسته بروزرسانی پایگاه داده را اجرا کنید.</div>
    <?php else: ?>
      <?php if ($canManageCosts && $companyPayment !== 'all' && !$thirdPartyLedgerReady): ?>
        <div class="notice warning">دفتر پرداخت به مرجع نصب نشده است؛ برای جلوگیری از نمایش ماندهٔ نادرست، صف پرداخت قابل نمایش نیست.</div>
      <?php endif; ?>
      <form method="get" action="<?= e(url('legal/costs')) ?>" class="legal-cost-filter-form">
        <input type="hidden" name="route" value="legal/costs">
        <div class="legal-cost-filter-fields">
          <label class="legal-cost-search">جستجو
            <input name="q" value="<?= e($search) ?>" placeholder="قرارداد، مشتری، عنوان یا نوع هزینه">
          </label>
          <label>وضعیت
            <select name="status">
              <?php foreach ($statusLabels as $key => $label): ?>
                <option value="<?= e($key) ?>"<?= selected($status, $key) ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <?php if ($canManageCosts && $thirdPartyLedgerReady): ?>
            <label>پرداخت مجموعه به مرجع
              <select name="company_payment">
                <option value="all"<?= selected($companyPayment, 'all') ?>>همه</option>
                <option value="unpaid"<?= selected($companyPayment, 'unpaid') ?>>پرداخت‌نشده</option>
                <option value="partial"<?= selected($companyPayment, 'partial') ?>>پرداخت جزئی</option>
                <option value="paid"<?= selected($companyPayment, 'paid') ?>>پرداخت کامل</option>
              </select>
            </label>
          <?php endif; ?>
        </div>
        <div class="legal-cost-filter-actions">
          <button class="btn" type="submit">اعمال فیلتر</button>
          <a class="btn secondary" href="<?= e(url('legal/costs')) ?>">پاک‌سازی</a>
        </div>
      </form>
    <?php endif; ?>
  </div>
  <?php if (!empty($registryReady)): ?>
    <div class="legal-cost-results">
      <h2>هزینه‌ها</h2>
      <span><?= e(to_persian_digits($pagination['total'])) ?> مورد</span>
    </div>
    <?php if (!$costs): ?>
      <p class="card legal-cost-empty">هزینه‌ای مطابق فیلترها پیدا نشد.</p>
    <?php else: ?>
      <ul class="legal-cost-list">
        <?php foreach ($costs as $cost): ?>
          <?php
          $costId = (int) $cost['id'];
          $costStatus = $cost['approval_status'] ?? '';
          $thirdPartyPayments = $cost['third_party_payments'] ?? [];
          $reversedDisbursements = array_fill_keys(array_filter(array_column($thirdPartyPayments, 'reversal_of_id')), true);
          ?>
          <li class="legal-cost-item">
            <article aria-labelledby="legal-cost-title-<?= $costId ?>">
              <header class="legal-cost-item-header">
                <div class="legal-cost-identity">
                  <h3 id="legal-cost-title-<?= $costId ?>"><?= e($cost['title'] ?? 'هزینه حقوقی') ?></h3>
                  <div class="legal-cost-meta">
                    <a href="<?= e(url('contracts/show/' . (int) ($cost['contract_id'] ?? 0) . '#contract-legal')) ?>">قرارداد <bdi><?= e($cost['contract_number'] ?? '—') ?></bdi></a>
                    <?php if (!empty($cost['customer_name'])): ?><span><?= e($cost['customer_name']) ?></span><?php endif; ?>
                    <?php if (!empty($cost['category'])): ?><span><?= e($cost['category']) ?></span><?php endif; ?>
                  </div>
                </div>
                <div class="legal-cost-review">
                  <bdi class="legal-cost-amount"><?= money_toman($cost['amount_toman'] ?? 0) ?></bdi>
                  <span class="badge <?= e($statusClass[$costStatus] ?? 'muted') ?>"><?= e($statusLabels[$costStatus] ?? 'نامشخص') ?></span>
                </div>
              </header>

              <?php if ($costStatus === 'approved' || !empty($cost['paid_amount_toman']) || $thirdPartyPayments): ?>
                <dl class="legal-cost-metrics">
                  <div><dt>وصول از مشتری</dt><dd><bdi><?= money_toman($cost['paid_amount_toman'] ?? 0) ?></bdi></dd></div>
                  <div><dt>ماندهٔ قابل وصول</dt><dd><bdi><?= money_toman($cost['customer_receivable_toman'] ?? 0) ?></bdi></dd></div>
                  <div><dt>پرداخت به مرجع</dt><dd><bdi><?= money_toman($cost['company_paid_amount_toman'] ?? 0) ?></bdi></dd></div>
                  <?php if ($canManageCosts && $thirdPartyLedgerReady && $costStatus === 'approved'): ?>
                    <?php [$paymentLabel, $paymentClass] = $companyStatusLabels[$cost['company_payment_status'] ?? ''] ?? ['نامشخص', 'muted']; ?>
                    <div class="legal-cost-payment">
                      <dt>وضعیت پرداخت مرجع</dt>
                      <dd><span class="badge <?= e($paymentClass) ?>"><?= e($paymentLabel) ?></span></dd>
                      <?php if (empty($cost['reimburse_lawyer_id'])): ?>
                        <dd class="legal-cost-meta">ماندهٔ پرداخت <bdi><?= money_toman($cost['company_payment_remaining_toman'] ?? 0) ?></bdi></dd>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </dl>
              <?php endif; ?>
              <?php if (!empty($cost['third_party_payments'])): ?>
                <details class="legal-cost-history"><summary>تاریخچه پرداخت به مرجع</summary>
                  <ul class="proma-legal-cost-ledger">
                    <?php foreach ($cost['third_party_payments'] as $entry): ?>
                      <li>
                        <span><?= !empty($entry['is_reversal']) ? 'برگشت' : 'پرداخت' ?> · <?= e(jdate($entry['paid_at'] ?? '')) ?></span>
                        <strong><?= money_toman(abs(normalize_money($entry['amount_toman'] ?? 0))) ?></strong>
                        <small><?= e($entry['recipient'] ?? '') ?><?= !empty($entry['payment_reference']) ? ' · ' . e($entry['payment_reference']) : '' ?><?= !empty($entry['created_by_name']) ? ' · ' . e($entry['created_by_name']) : '' ?></small>
                        <?php if (!empty($entry['reversal_reason'])): ?><small>علت برگشت: <?= e($entry['reversal_reason']) ?></small><?php endif; ?>
                        <?php if ($canManageCosts && empty($entry['is_reversal']) && empty($reversedDisbursements[(int) $entry['id']])): ?><button class="btn small danger" type="button" data-open-modal="legal-disbursement-reverse-<?= (int) $entry['id'] ?>">ثبت برگشت</button><?php endif; ?>
                      </li>
                    <?php endforeach; ?>
                  </ul>
                </details>
              <?php endif; ?>

              <?php if (!empty($cost['description'])): ?><p class="legal-cost-note"><?= e($cost['description']) ?></p><?php endif; ?>
              <?php if (!empty($cost['reversal_reason']) && in_array($costStatus, ['rejected', 'reversed'], true)): ?>
                <p class="legal-cost-note"><strong>علت <?= $costStatus === 'rejected' ? 'رد' : 'برگشت' ?></strong> <?= e($cost['reversal_reason']) ?></p>
              <?php endif; ?>
              <footer class="legal-cost-item-footer">
                <div class="legal-cost-meta">
                  <span>ثبت توسط <?= e($cost['created_by_name'] ?? 'سیستم') ?></span>
                  <bdi><?= e(jdate($cost['cost_date'] ?? $cost['created_at'] ?? '')) ?></bdi>
                  <?php if (!empty($cost['approved_by_name'])): ?><span>تأیید توسط <?= e($cost['approved_by_name']) ?></span><?php endif; ?>
                  <?php if (!empty($cost['reimburse_lawyer_id'])): ?><span>متقاضی بازپرداخت <?= e($cost['reimbursement_lawyer_name'] ?? 'وکیل پرونده') ?></span><?php endif; ?>
                </div>
                <?php if ($canManageCosts && in_array($costStatus, ['pending_approval', 'approved'], true)): ?>
                  <div class="legal-cost-actions">
                    <?php if (!empty($cost['can_pay_to_authority'])): ?>
                      <button class="btn small" type="button" data-open-modal="legal-cost-third-party-<?= $costId ?>">ثبت پرداخت به مرجع</button>
                    <?php endif; ?>
                    <?php if ($costStatus === 'approved' && empty($cost['reimburse_lawyer_id']) && !empty($cost['assigned_lawyer_id'])): ?>
                      <form method="post" action="<?= e(url('legal/markLawyerReimbursement/' . $costId)) ?>">
                        <?= csrf_field() ?>
                        <button class="btn small secondary" type="submit">ثبت طلب وکیل</button>
                      </form>
                    <?php endif; ?>
                    <?php if ($costStatus === 'pending_approval'): ?>
                      <?php if ((int) ($cost['created_by'] ?? 0) !== (int) Auth::id() || ($canSelfApproveLegalCost ??= LegalCaseCostService::canSelfApprove((int) Auth::id()))): ?>
                        <form method="post" action="<?= e(url('legal/approveCost/' . $costId)) ?>">
                          <?= csrf_field() ?>
                          <button class="btn small success" type="submit">تأیید</button>
                        </form>
                      <?php else: ?>
                        <small class="muted">تأیید باید توسط مدیر دیگری انجام شود.</small>
                      <?php endif; ?>
                    <?php endif; ?>
                    <button class="btn small danger" type="button" data-open-modal="legal-cost-reverse-<?= $costId ?>"><?= $costStatus === 'pending_approval' ? 'رد' : 'برگشت' ?></button>
                  </div>
                <?php endif; ?>
              </footer>
            </article>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?= render_pagination($pagination, $costsPageUrl) ?>
  <?php endif; ?>
</section>

<?php if ($canManageCosts): foreach ($costs as $cost): ?>
  <?php $costId = (int) $cost['id']; ?>
  <?php if (in_array($cost['approval_status'] ?? '', ['pending_approval', 'approved'], true)): ?>
  <?php $costAction = $cost['approval_status'] === 'pending_approval' ? 'رد' : 'برگشت'; ?>
  <div class="modal" id="legal-cost-reverse-<?= $costId ?>">
    <div class="modal-content">
      <div class="modal-header">
        <h3><?= e($costAction) ?> هزینه حقوقی</h3>
        <button class="icon-btn" type="button" data-close-modal aria-label="بستن"><?= proma_icon('close') ?></button>
      </div>
      <form method="post" action="<?= e(url('legal/reverseCost/' . $costId)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="expected_status" value="<?= e($cost['approval_status']) ?>">
        <div class="modal-body form-grid">
          <p><?= e($cost['title']) ?> · <?= money_toman($cost['amount_toman']) ?></p>
          <label>علت <?= e($costAction) ?>
            <textarea name="reason" rows="4" required minlength="3" maxlength="1000"></textarea>
          </label>
        </div>
        <div class="modal-footer">
          <button class="btn danger" type="submit">ثبت <?= e($costAction) ?></button>
          <button class="btn secondary" type="button" data-close-modal>انصراف</button>
        </div>
      </form>
    </div>
  </div>
  <?php endif; ?>
  <?php if (!empty($cost['can_pay_to_authority'])): ?>
    <div class="modal" id="legal-cost-third-party-<?= $costId ?>">
      <div class="modal-content">
        <div class="modal-header">
          <h3>ثبت پرداخت مجموعه به مرجع ثالث</h3>
          <button class="icon-btn" type="button" data-close-modal aria-label="بستن"><?= proma_icon('close') ?></button>
        </div>
        <form method="post" action="<?= e(url('legal/recordThirdPartyCostPayment/' . $costId)) ?>">
          <?= csrf_field() ?>
          <div class="modal-body form-grid two">
            <div class="notice info full">این فرم پرداخت بانکی را آغاز نمی‌کند؛ پرداخت انجام‌شدهٔ مجموعه به مرجع را در دفتر هزینه ثبت می‌کند و مبلغ وصول‌شده یا مانده بدهی مشتری را تغییر نمی‌دهد. سقف باقیمانده: <?= money_toman($cost['company_payment_remaining_toman'] ?? 0) ?>.</div>
            <input type="hidden" name="idempotency_key" value="<?= e(bin2hex(random_bytes(24))) ?>">
            <label>مبلغ پرداخت‌شده<input name="amount_toman" data-money inputmode="numeric" required max="<?= (int) ($cost['company_payment_remaining_toman'] ?? 0) ?>"></label>
            <label>مرجع یا دریافت‌کننده<input name="recipient" maxlength="190" required></label>
            <label>تاریخ پرداخت<input name="paid_at" data-jalali-input inputmode="numeric" value="<?= e(jdate(date('Y-m-d'))) ?>" required></label>
            <label>شناسه پیگیری<input name="payment_reference" maxlength="190"></label>
            <label class="full">شرح<textarea name="note" rows="3" maxlength="2000"></textarea></label>
          </div>
          <div class="modal-footer"><button class="btn success" type="submit">ثبت پرداخت مجموعه</button><button class="btn secondary" type="button" data-close-modal>انصراف</button></div>
        </form>
      </div>
    </div>
  <?php endif; ?>
  <?php $thirdPartyPayments = $cost['third_party_payments'] ?? []; $reversedDisbursements = []; foreach ($thirdPartyPayments as $ledgerEntry) { if (!empty($ledgerEntry['reversal_of_id'])) $reversedDisbursements[(int) $ledgerEntry['reversal_of_id']] = true; } ?>
  <?php foreach ($thirdPartyPayments as $entry): ?>
    <?php if (!empty($entry['is_reversal']) || !empty($reversedDisbursements[(int) $entry['id']])) continue; ?>
    <div class="modal" id="legal-disbursement-reverse-<?= (int) $entry['id'] ?>">
      <div class="modal-content">
        <div class="modal-header"><h3>برگشت پرداخت به مرجع ثالث</h3><button class="icon-btn" type="button" data-close-modal aria-label="بستن"><?= proma_icon('close') ?></button></div>
        <form method="post" action="<?= e(url('legal/reverseThirdPartyCostPayment/' . (int) $entry['id'])) ?>">
          <?= csrf_field() ?>
          <div class="modal-body form-grid"><div class="notice warning">این رویداد حذف نمی‌شود؛ یک رویداد برگشت ممیزی‌پذیر ثبت خواهد شد و ماندهٔ بدهی مشتری تغییر نمی‌کند.</div><label>علت برگشت<textarea name="reason" rows="3" required minlength="3"></textarea></label></div>
          <div class="modal-footer"><button class="btn danger" type="submit">ثبت برگشت پرداخت</button><button class="btn secondary" type="button" data-close-modal>انصراف</button></div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
<?php endforeach; endif; ?>
