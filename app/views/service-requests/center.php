<section class="card service-requests-page">
  <div class="card-body">
    <h1><?= e($title) ?></h1>
    <h2><i data-feather="message-square" aria-hidden="true"></i> پشتیبانی</h2>
    <p>مشکل فنی یا سؤال خود را ثبت کنید و پاسخ را در همین سامانه پیگیری کنید.</p>
    <?php if ($available): ?>
      <a class="btn primary" href="<?= e(url('service-requests/create')) ?>">ثبت درخواست پشتیبانی</a>
      <a class="btn secondary" href="<?= e(url('service-requests/mine')) ?>">درخواست‌های من</a>
    <?php else: ?>
      <p role="status">ثبت درخواست پشتیبانی موقتاً در دسترس نیست.</p>
    <?php endif; ?>
    <h2>قراردادها، پرداخت‌ها و تضامین</h2>
    <p>جزئیات قراردادها، پرداخت‌های قبلی و ضمانت‌ها از مسیرهای زیر در دسترس‌اند.</p>
    <ul>
      <li><a href="<?= e(url('portal/contracts')) ?>">قراردادهای من</a></li>
      <li><a href="<?= e(url('installments/panel')) ?>">اقساط و پرداخت‌ها</a></li>
      <li><a href="<?= e(url('portal/history')) ?>">سوابق خرید</a></li>
      <li><a href="<?= e(url('portal/guaranteed')) ?>">ضمانت‌های من</a></li>
    </ul>
  </div>
</section>
