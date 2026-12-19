<?php
$shortcuts = [
    ['portal/contracts', 'file-text', 'قراردادهای من', 'مشاهدهٔ قراردادها و جزئیات آن‌ها'],
    ['installments/panel', 'calendar', 'اقساط و پرداخت‌ها', 'بررسی سررسید و پرداخت اقساط'],
    ['portal/history', 'clock', 'سوابق خرید', 'مشاهدهٔ سابقهٔ خرید و قراردادهای قبلی'],
    ['portal/guaranteed', 'shield', 'ضمانت‌های من', 'مشاهدهٔ قراردادهایی که ضامن آن‌ها هستید'],
];
$backRoute = 'dashboard';
$backLabel = 'بازگشت به داشبورد';
$pageDescription = 'درخواست‌های پشتیبانی را ثبت و پیگیری کنید و به خدمات قرارداد و پرداخت دسترسی داشته باشید.';
?>
<div class="service-workspace">
  <?php require __DIR__ . '/header.php'; ?>

  <div class="service-workspace__services">
    <section class="service-panel service-panel--primary" aria-labelledby="support-heading">
      <span class="service-icon" aria-hidden="true"><i data-feather="headphones"></i></span>
      <h2 id="support-heading">پشتیبانی</h2>
      <p>سؤال یا مشکل خود را برای تیم پشتیبانی بفرستید.</p>
      <?php if ($available): ?>
        <a class="btn primary" href="<?= e(url('service-requests/create')) ?>">
          <i data-feather="plus" aria-hidden="true"></i> ثبت درخواست پشتیبانی
        </a>
      <?php else: ?>
        <p class="service-panel__notice" role="status">ثبت درخواست پشتیبانی موقتاً در دسترس نیست.</p>
      <?php endif; ?>
    </section>
    <section class="service-panel" aria-labelledby="tracking-heading">
      <span class="service-icon" aria-hidden="true"><i data-feather="inbox"></i></span>
      <h2 id="tracking-heading">پیگیری درخواست</h2>
      <p>وضعیت درخواست‌ها و پاسخ‌های پشتیبانی را ببینید.</p>
      <?php if ($available): ?>
        <a class="btn secondary" href="<?= e(url('service-requests/mine')) ?>">درخواست‌های من</a>
      <?php else: ?>
        <p class="service-panel__notice">پیگیری درخواست‌ها موقتاً در دسترس نیست.</p>
      <?php endif; ?>
    </section>
  </div>

  <section class="service-workspace__shortcuts" aria-labelledby="shortcuts-heading">
    <h2 id="shortcuts-heading">قرارداد، پرداخت و ضمانت</h2>
    <ul class="service-shortcuts">
      <?php foreach ($shortcuts as [$route, $icon, $label, $description]): ?>
        <li>
          <a class="service-shortcuts__item" href="<?= e(url($route)) ?>">
            <span class="service-icon" aria-hidden="true"><i data-feather="<?= e($icon) ?>"></i></span>
            <span class="service-shortcuts__content">
              <strong><?= e($label) ?></strong>
              <span><?= e($description) ?></span>
            </span>
            <i class="service-shortcuts__arrow" data-feather="chevron-left" aria-hidden="true"></i>
          </a>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>
