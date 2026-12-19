<?php
$detailRoute = 'service-requests/show/' . $request['reference'];
$actions = [
    'submitted' => 'ارسال پاسخ',
    'under_review' => 'شروع بررسی',
    'awaiting_customer' => 'درخواست توضیح از مشتری',
    'completed' => 'ثبت نتیجه و بستن درخواست',
    'cancelled' => 'لغو درخواست',
];
$allowed = ServiceRequest::allowed($request['status'], $admin);
?>
<section class="card service-requests-page">
  <div class="card-body">
    <p><a href="<?= e(url($admin ? 'service-requests/queue' : 'service-requests/mine')) ?>">بازگشت به فهرست درخواست‌ها</a></p>
    <h1 class="text-break"><?= e($request['subject']) ?></h1>
    <p>شمارهٔ پیگیری <bdi dir="ltr"><?= e($request['reference']) ?></bdi></p>
    <p>وضعیت فعلی · <?= e(ServiceRequest::LABELS[$request['status']] ?? 'نامشخص') ?></p>
    <h2>تاریخچهٔ درخواست</h2>
    <?php if ($events): ?>
      <ol class="list-group mb-3">
        <?php foreach ($events as $event): ?>
          <li class="list-group-item text-break">
            <strong><?= e(ServiceRequest::LABELS[$event['status']] ?? 'تغییر وضعیت') ?></strong>
            <span><?= e(jdatetime($event['created_at'])) ?></span>
            <?php if ($event['message'] !== ''): ?><p><?= nl2br(e($event['message'])) ?></p><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php else: ?><p>رویداد دیگری برای نمایش وجود ندارد.</p><?php endif; ?>
    <?php if ($next !== null): ?><p><a href="<?= e(url($detailRoute, ['after' => $next])) ?>">رویدادهای بعدی</a></p><?php endif; ?>
    <?php if ($allowed): ?>
      <form method="post" action="<?= e(url('service-requests/update/' . $request['reference'])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="event" value="<?= e($request['latest_event']) ?>">
        <div class="mb-3">
          <label for="request-action" class="form-label">اقدام</label>
          <select id="request-action" class="form-select" name="status" required>
            <option value="">انتخاب کنید</option>
            <?php foreach ($allowed as $status): ?><option value="<?= e($status) ?>"><?= e($actions[$status]) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label for="request-reply" class="form-label">پیام قابل مشاهده برای طرفین</label>
          <textarea id="request-reply" class="form-control" name="message" rows="4" maxlength="3000" aria-describedby="request-reply-help"></textarea>
          <p id="request-reply-help">برای درخواست توضیح، ارسال پاسخ و ثبت نتیجه، پیام الزامی است.</p>
        </div>
        <button class="btn primary" type="submit">ثبت اقدام</button>
      </form>
    <?php endif; ?>
  </div>
</section>
