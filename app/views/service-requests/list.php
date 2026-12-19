<?php $listRoute = $admin ? 'service-requests/queue' : 'service-requests/mine'; ?>
<section class="card service-requests-page">
  <div class="card-body">
    <?php if (!$admin): ?><p><a href="<?= e(url('service-requests')) ?>">بازگشت به مرکز خدمات</a></p><?php endif; ?>
    <h1><?= e($title) ?></h1>
    <form method="get" action="<?= e(url()) ?>" class="mb-3">
      <input type="hidden" name="route" value="<?= e($listRoute) ?>">
      <div class="row g-2 align-items-end">
        <div class="col-md-5">
          <label for="request-reference" class="form-label">شمارهٔ پیگیری</label>
          <input id="request-reference" class="form-control" name="reference" dir="ltr" maxlength="24" pattern="[0-9a-fA-F]{24}" value="<?= e($filters['reference'] ?? '') ?>">
        </div>
        <div class="col-md-4">
          <label for="request-status" class="form-label">وضعیت</label>
          <select id="request-status" class="form-select" name="status">
            <option value="">همهٔ وضعیت‌ها</option>
            <?php foreach (ServiceRequest::LABELS as $key => $label): ?>
              <option value="<?= e($key) ?>" <?= ($filters['status'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-auto">
          <button type="submit" class="btn secondary">جستجو</button>
          <?php if ($filters): ?><a href="<?= e(url($listRoute)) ?>">پاک‌کردن فیلترها</a><?php endif; ?>
        </div>
      </div>
    </form>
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
    <?php if ($next !== null): ?><a class="btn secondary" href="<?= e(url($listRoute, ['before' => $next] + $filters)) ?>">درخواست‌های قدیمی‌تر</a><?php endif; ?>
  </div>
</section>
