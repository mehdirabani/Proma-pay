<section class="card service-requests-page">
  <div class="card-body">
    <p><a href="<?= e(url('service-requests')) ?>">بازگشت به مرکز خدمات</a></p>
    <h1><?= e($title) ?></h1>
    <?php if ($error !== ''): ?><p class="alert alert-light-danger" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="<?= e(url('service-requests/store')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="submission_key" value="<?= e($key) ?>">
      <div class="mb-3">
        <label for="request-subject" class="form-label">موضوع</label>
        <input id="request-subject" class="form-control" name="subject" required maxlength="160" value="<?= e($subject) ?>">
      </div>
      <div class="mb-3">
        <label for="request-message" class="form-label">شرح درخواست</label>
        <textarea id="request-message" class="form-control" name="message" rows="5" required maxlength="3000" aria-describedby="request-message-help"><?= e($message) ?></textarea>
        <p id="request-message-help">رمز، کد تأیید، شماره کارت و مدارک هویتی را در پیام وارد نکنید.</p>
      </div>
      <button class="btn primary" type="submit">ثبت درخواست</button>
    </form>
  </div>
</section>
