<?php
$contracts = $contracts ?? [];
$query = trim((string) ($query ?? ''));
$pagination = $pagination ?? ['page' => 1, 'pages' => 1, 'total' => count($contracts), 'per_page' => 24];
$loadError = !empty($loadError);
$firstResult = $pagination['total'] > 0 ? (($pagination['page'] - 1) * $pagination['per_page']) + 1 : 0;
$lastResult = min($pagination['total'], $pagination['page'] * $pagination['per_page']);
?>
<section class="customer-history-page" aria-labelledby="customer-guaranteed-title">
  <header class="customer-history-hero">
    <div class="customer-history-hero__copy">
      <span class="customer-history-eyebrow"><i data-feather="shield" aria-hidden="true"></i> پرونده‌های مرتبط با شما</span>
      <h1 id="customer-guaranteed-title">ضمانت‌های من</h1>
      <p>فهرست قراردادهایی که در سامانه به‌عنوان ضامن آن‌ها ثبت شده‌اید.</p>
    </div>
    <div class="customer-history-hero__actions">
      <a class="ch-button ch-button--light" href="<?= e(url('portal/contracts')) ?>"><i data-feather="file-text" aria-hidden="true"></i> قراردادهای من</a>
    </div>
    <div class="customer-history-hero__mark" aria-hidden="true"><i data-feather="shield"></i></div>
  </header>

  <section class="customer-history-workspace" aria-label="فهرست ضمانت‌ها">
    <div class="customer-history-workspace__heading">
      <div>
        <span class="customer-history-section-kicker">اطلاعات محدود به رابطه ضمانت</span>
        <h2><i data-feather="lock" aria-hidden="true"></i> قراردادهای ضمانت‌شده</h2>
        <p>برای حفظ حریم خصوصی طرف‌های قرارداد، این فهرست فقط شماره و وضعیت قرارداد را نمایش می‌دهد.</p>
      </div>
      <?php if (!$loadError): ?><span class="customer-history-count"><?= to_persian_digits($pagination['total']) ?> مورد</span><?php endif; ?>
    </div>

    <form class="customer-history-filters" method="get" action="<?= e(url()) ?>">
      <input type="hidden" name="route" value="portal/guaranteed">
      <label class="customer-history-search">
        <span class="visually-hidden">جستجو با شماره قرارداد</span>
        <i data-feather="search" aria-hidden="true"></i>
        <input type="search" name="q" value="<?= e($query) ?>" placeholder="جستجو با شماره قرارداد" autocomplete="off">
      </label>
      <button class="ch-button ch-button--primary" type="submit"><i data-feather="search" aria-hidden="true"></i> جستجو</button>
      <?php if ($query !== ''): ?><a class="ch-button ch-button--quiet" href="<?= e(url('portal/guaranteed')) ?>">پاک‌کردن جستجو</a><?php endif; ?>
    </form>

    <?php if ($loadError): ?>
      <div class="customer-history-empty" role="alert">
        <div class="customer-history-empty__icon"><i data-feather="alert-circle" aria-hidden="true"></i></div>
        <h3>دریافت فهرست ضمانت‌ها انجام نشد</h3>
        <p>لطفاً کمی بعد دوباره تلاش کنید. این وضعیت به معنی نبودن ضمانت نیست.</p>
      </div>
    <?php elseif (!$contracts): ?>
      <div class="customer-history-empty" role="status" aria-live="polite" aria-atomic="true">
        <div class="customer-history-empty__icon"><i data-feather="shield" aria-hidden="true"></i></div>
        <?php if ($query !== ''): ?>
          <h3>ضمانتی با این شماره قرارداد پیدا نشد</h3>
          <p>شماره واردشده را بررسی کنید یا جستجو را پاک کنید.</p>
          <div class="customer-history-empty__actions"><a class="ch-button ch-button--primary" href="<?= e(url('portal/guaranteed')) ?>">نمایش همه ضمانت‌ها</a></div>
        <?php else: ?>
          <h3>ضمانتی برای حساب شما ثبت نشده است</h3>
          <p>اگر فکر می‌کنید این فهرست کامل نیست، با پشتیبانی سامانه تماس بگیرید.</p>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="customer-history-list">
        <?php foreach ($contracts as $contract): ?>
          <article class="customer-purchase-card">
            <div class="customer-purchase-card__top">
              <div class="customer-purchase-product">
                <span class="customer-purchase-product__icon"><i data-feather="shield" aria-hidden="true"></i></span>
                <div>
                  <span class="customer-history-section-kicker">قرارداد ضمانت‌شده</span>
                  <h3>شماره قرارداد: <bdi><?= e($contract['contract_number'] ?? '—') ?></bdi></h3>
                </div>
              </div>
              <div class="customer-purchase-contract">
                <span>وضعیت قرارداد</span>
                <strong class="customer-purchase-status <?= e(badge_class($contract['status'] ?? '')) ?>"><?= e(status_label($contract['status'] ?? '')) ?></strong>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="customer-history-pagination">
        <span>نمایش <?= to_persian_digits($firstResult) ?> تا <?= to_persian_digits($lastResult) ?> از <?= to_persian_digits($pagination['total']) ?> قرارداد</span>
        <?php if ($pagination['pages'] > 1): ?>
          <nav aria-label="صفحه‌های ضمانت‌ها">
            <?php if ($pagination['page'] > 1): ?><a href="<?= e(url('portal/guaranteed', ['q' => $query ?: null, 'page' => $pagination['page'] - 1])) ?>" aria-label="صفحه قبل"><i data-feather="chevron-right" aria-hidden="true"></i></a><?php endif; ?>
            <span>صفحه <?= to_persian_digits($pagination['page']) ?> از <?= to_persian_digits($pagination['pages']) ?></span>
            <?php if ($pagination['page'] < $pagination['pages']): ?><a href="<?= e(url('portal/guaranteed', ['q' => $query ?: null, 'page' => $pagination['page'] + 1])) ?>" aria-label="صفحه بعد"><i data-feather="chevron-left" aria-hidden="true"></i></a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</section>
