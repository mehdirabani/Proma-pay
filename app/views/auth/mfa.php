<section class="card proma-auth-card" aria-labelledby="mfa-title">
  <div class="card-header"><h1 id="mfa-title"><?= e($title) ?></h1></div>
  <div class="card-body">
    <?php if ($success = flash('success')): ?><div class="notice success" role="status" aria-live="polite"><?= e($success) ?></div><?php endif; ?>
    <?php if ($error = flash('error')): ?><div class="notice danger" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if (!empty($enrollmentRequired)): ?>
      <p>ورود کارکنان باید با یک برنامهٔ احراز هویت تکمیل شود. حساب را با واردکردن کلید زیر در برنامه‌ای مانند Google Authenticator یا Microsoft Authenticator اضافه کنید.</p>
      <label for="mfa-secret">کلید راه‌اندازی</label>
      <code id="mfa-secret" class="proma-mfa-secret" dir="ltr"><?= e($setupSecret ?? '') ?></code>
      <details><summary>نشانی راه‌اندازی دستی</summary><code class="proma-mfa-secret" dir="ltr"><?= e($provisioningUri ?? '') ?></code></details>
      <p class="proma-form-help">پس از ثبت کد شش‌رقمی، ده کد بازیابی یک‌بار نمایش داده می‌شود. آن‌ها را در جای امن نگه دارید.</p>
    <?php else: ?>
      <p>کد شش‌رقمی برنامهٔ احراز هویت یا یکی از کدهای بازیابی را وارد کنید.</p>
    <?php endif; ?>
    <form method="post" action="<?= e(url('auth/mfa')) ?>" class="form-grid">
      <?= csrf_field() ?>
      <label for="mfa-code"><?= !empty($enrollmentRequired) ? 'کد برنامه برای تأیید راه‌اندازی' : 'کد تأیید' ?>
        <input id="mfa-code" name="code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" pattern="[0-9A-Za-z۰-۹٠-٩-]{6,24}" minlength="6" maxlength="24" required autofocus>
      </label>
      <button class="btn" type="submit"><?= !empty($enrollmentRequired) ? 'فعال‌سازی و ورود' : 'تأیید و ورود' ?></button>
    </form>
    <form method="post" action="<?= e(url('auth/logout')) ?>" class="mt-2">
      <?= csrf_field() ?>
      <button class="btn secondary" type="submit">لغو ورود</button>
    </form>
  </div>
</section>
