<?php $listRoute = $admin ? 'service-requests/queue' : 'service-requests/mine'; ?>
<section class="card">
  <div class="card-body">
    <?php if (!$admin): ?><p><a href="<?= e(url('service-requests')) ?>">بازگشت به مرکز خدمات</a></p><?php endif; ?>
    <h1><?= e($title) ?></h1>
    <?php if (!$rows): ?>
      <p>درخواستی برای نمایش وجود ندارد.</p>
    <?php else: ?>
      <ul class="list-group mb-3">
        <?php foreach ($rows as $item): ?>
          <li class="list-group-item text-break">
            <a href="<?= e(url('service-requests/show/' . $item['reference'])) ?>"><?= e($item['subject']) ?></a>
            <div><bdi dir="ltr"><?= e($item['reference']) ?></bdi></div>
            <div><?= e(ServiceRequest::LABELS[$item['status']] ?? 'وضعیت نامشخص') ?> · <?= e(jdatetime($item['updated_at'])) ?></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($next !== null): ?><a class="btn secondary" href="<?= e(url($listRoute, ['before' => $next])) ?>">درخواست‌های قدیمی‌تر</a><?php endif; ?>
  </div>
</section>
