<?php
$listRoute = $admin ? 'service-requests/queue' : 'service-requests/mine';
$backRoute = $admin ? 'dashboard' : 'service-requests';
$backLabel = $admin ? 'بازگشت به داشبورد' : 'بازگشت به مرکز خدمات';
?>
<div class="service-workspace">
  <?php require __DIR__ . '/header.php'; ?>
  <form class="service-panel service-filter" method="get" action="<?= e(url()) ?>" aria-label="جستجوی درخواست‌ها">
    <input type="hidden" name="route" value="<?= e($listRoute) ?>">
    <div class="service-field">
      <label for="request-reference">شمارهٔ پیگیری</label>
      <input id="request-reference" class="form-control" name="reference" dir="ltr" maxlength="24" pattern="[0-9a-fA-F]{24}" value="<?= e($filters['reference'] ?? '') ?>">
    </div>
    <div class="service-field">
      <label for="request-status">وضعیت</label>
      <select id="request-status" class="form-select" name="status">
        <option value="">همهٔ وضعیت‌ها</option>
        <?php foreach (ServiceRequest::LABELS as $key => $label): ?>
          <?php if (!$admin && $key === 'archived') continue; ?>
          <option value="<?= e($key) ?>" <?= ($filters['status'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="service-actions">
      <button type="submit" class="btn <?= $admin ? 'primary' : 'secondary' ?>"><i data-feather="search" aria-hidden="true"></i> جستجو</button>
      <?php if ($filters): ?><a class="service-workspace__link" href="<?= e(url($listRoute)) ?>">پاک‌کردن فیلترها</a><?php endif; ?>
    </div>
  </form>

  <section class="service-panel" aria-labelledby="requests-heading">
    <div class="service-panel__header">
      <h2 id="requests-heading">فهرست درخواست‌ها</h2>
      <?php if (!$admin): ?><a class="btn primary" href="<?= e(url('service-requests/create')) ?>"><i data-feather="plus" aria-hidden="true"></i> ثبت درخواست</a><?php endif; ?>
    </div>
    <?php if (!$rows): ?>
      <div class="service-empty">
        <span class="service-icon" aria-hidden="true"><i data-feather="inbox"></i></span>
        <p><?= $filters ? 'درخواستی مطابق این فیلترها پیدا نشد.' : 'هنوز درخواستی ثبت نشده است.' ?></p>
      </div>
    <?php else: ?>
      <ul class="service-results">
        <?php foreach ($rows as $item): ?>
          <?php $status = $item['status']; ?>
          <li>
            <a class="service-results__item" href="<?= e(url('service-requests/show/' . $item['reference'])) ?>">
              <span class="service-results__subject">
                <strong><?= e($item['subject']) ?></strong>
                <span>شمارهٔ پیگیری <bdi dir="ltr"><?= e($item['reference']) ?></bdi></span>
              </span>
              <?php require __DIR__ . '/status.php'; ?>
              <span class="service-results__date"><?= e(jdatetime($item['updated_at'])) ?></span>
              <i data-feather="chevron-left" aria-hidden="true"></i>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <?php if ($next !== null): ?><a class="btn secondary" href="<?= e(url($listRoute, ['before' => $next] + $filters)) ?>">درخواست‌های قدیمی‌تر</a><?php endif; ?>
  </section>
</div>
