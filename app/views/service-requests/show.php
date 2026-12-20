<?php
$detailRoute = 'service-requests/show/' . $request['reference'];
$backRoute = $admin ? 'service-requests/queue' : 'service-requests/mine';
$backLabel = 'بازگشت به فهرست درخواست‌ها';
$pageHeading = $request['subject'];
$actions = [
    'submitted' => 'ارسال پاسخ',
    'under_review' => 'شروع بررسی',
    'awaiting_customer' => 'درخواست توضیح از مشتری',
    'completed' => 'ثبت نتیجه و بستن درخواست',
    'cancelled' => 'لغو درخواست',
];
$allowed = ServiceRequest::allowed($request['status'], $admin);
$canArchive = in_array('archived', $allowed, true);
$allowed = array_diff($allowed, ['archived']);
?>
<div class="service-workspace">
  <?php require __DIR__ . '/header.php'; ?>
  <dl class="service-panel service-summary">
    <div><dt>شمارهٔ پیگیری</dt><dd><bdi dir="ltr"><?= e($request['reference']) ?></bdi></dd></div>
    <div><dt>زمان ثبت</dt><dd><?= e(jdatetime($request['created_at'])) ?></dd></div>
    <div><dt>وضعیت فعلی</dt><dd><?php $status = $request['status']; require __DIR__ . '/status.php'; ?></dd></div>
  </dl>
  <div class="service-detail<?= ($allowed || $canArchive) ? ' service-detail--with-actions' : '' ?>">
    <section class="service-panel" aria-labelledby="timeline-heading">
      <h2 id="timeline-heading">تاریخچهٔ درخواست</h2>
      <?php if ($events): ?>
        <ol class="service-timeline" role="list">
          <?php foreach ($events as $event): ?>
            <li>
              <div class="service-timeline__heading">
                <strong><?= e(ServiceRequest::LABELS[$event['status']] ?? 'تغییر وضعیت') ?></strong>
                <span><?= e(jdatetime($event['created_at'])) ?></span>
              </div>
              <?php if ($event['message'] !== ''): ?><p><?= nl2br(e($event['message'])) ?></p><?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ol>
      <?php else: ?><p>رویداد دیگری برای نمایش وجود ندارد.</p><?php endif; ?>
      <?php if ($next !== null): ?><a class="btn secondary" href="<?= e(url($detailRoute, ['after' => $next])) ?>">رویدادهای بعدی</a><?php endif; ?>
    </section>
    <?php if ($allowed || $canArchive): ?>
      <section class="service-panel" aria-labelledby="action-heading">
        <h2 id="action-heading">اقدام روی درخواست</h2>
        <?php if ($allowed): ?>
        <form class="service-fields" method="post" action="<?= e(url('service-requests/update/' . $request['reference'])) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="event" value="<?= e($request['latest_event']) ?>">
          <div class="service-field">
            <label for="request-action">اقدام</label>
            <select id="request-action" class="form-select" name="status" required>
              <option value="">انتخاب کنید</option>
              <?php foreach ($allowed as $status): ?><option value="<?= e($status) ?>"><?= e($actions[$status]) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="service-field">
            <label for="request-reply">پیام قابل مشاهده برای طرفین</label>
            <textarea id="request-reply" class="form-control" name="message" rows="4" maxlength="3000" aria-describedby="request-reply-help"></textarea>
            <p id="request-reply-help">برای درخواست توضیح، ارسال پاسخ و ثبت نتیجه، پیام الزامی است.</p>
          </div>
          <div class="service-actions"><button class="btn primary" type="submit">ثبت اقدام</button></div>
        </form>
        <?php endif; ?>
        <?php if ($canArchive): ?>
          <details>
            <summary class="service-workspace__link">حذف از فهرست</summary>
            <form class="service-fields" method="post" action="<?= e(url('service-requests/update/' . $request['reference'])) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="event" value="<?= e($request['latest_event']) ?>">
              <input type="hidden" name="status" value="archived">
              <p>درخواست بایگانی می‌شود. مدیر همچنان می‌تواند سابقهٔ آن را مشاهده کند.</p>
              <div class="service-actions"><button class="btn danger" type="submit">تأیید حذف از فهرست</button></div>
            </form>
          </details>
        <?php endif; ?>
      </section>
    <?php endif; ?>
  </div>
</div>
