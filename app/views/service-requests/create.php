<?php
$backRoute = 'service-requests';
$backLabel = 'بازگشت به مرکز خدمات';
$pageDescription = 'موضوع و جزئیات را وارد کنید. پس از ثبت، شمارهٔ پیگیری را دریافت می‌کنید.';
?>
<div class="service-workspace service-workspace--form">
  <?php require __DIR__ . '/header.php'; ?>
  <form class="service-panel service-fields" method="post" action="<?= e(url('service-requests/store')) ?>">
    <?php if ($error !== ''): ?><p class="service-panel__notice service-panel__notice--error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?= csrf_field() ?>
    <input type="hidden" name="submission_key" value="<?= e($key) ?>">
    <div class="service-field">
      <label for="request-subject">موضوع</label>
      <input id="request-subject" class="form-control" name="subject" required maxlength="160" value="<?= e($subject) ?>">
    </div>
    <div class="service-field">
      <label for="request-message">شرح درخواست</label>
      <textarea id="request-message" class="form-control" name="message" rows="5" required maxlength="3000" aria-describedby="request-message-help"><?= e($message) ?></textarea>
      <p id="request-message-help">رمز، کد تأیید، شماره کارت و مدارک هویتی را در پیام وارد نکنید.</p>
    </div>
    <div class="service-actions">
      <button class="btn primary" type="submit">ثبت درخواست</button>
      <a class="btn secondary" href="<?= e(url($backRoute)) ?>">انصراف</a>
    </div>
  </form>
</div>
