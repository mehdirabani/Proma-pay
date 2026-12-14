<?php
$settings = Settings::allKeyed();
$systemName = $settings['system_name'] ?? app_config('app_name', 'پروما');
$logoText = $settings['logo_text'] ?? $systemName;
$logoPath = trim((string) ($settings['logo_path'] ?? ''));
$logoIconPath = trim((string) ($settings['logo_icon_path'] ?? ''));
$authError = flash('error');
$authSuccess = flash('success');
?>
<div class="container-fluid p-0">
  <div class="row m-0">
    <div class="col-12 p-0">
      <div class="login-card login-dark proma-login-card">
        <div>
          <div>
            <a class="logo proma-login-logo" href="<?= e(url('auth/login')) ?>">
              <?php if ($logoIconPath): ?><img class="proma-uploaded-logo sm" src="<?= e(asset_url($logoIconPath)) ?>" alt="<?= e($logoText) ?>"><?php endif; ?>
              <?php if ($logoPath): ?><img class="proma-uploaded-logo" src="<?= e(asset_url($logoPath)) ?>" alt="<?= e($logoText) ?>"><?php else: ?><span><?= e($logoText) ?></span><?php endif; ?>
            </a>
          </div>
          <div class="login-main">
            <form method="post" class="theme-form auth-form active" aria-labelledby="reset-password-title">
              <?= csrf_field() ?>
              <h1 class="proma-auth-title" id="reset-password-title">ثبت رمز جدید</h1>
              <p>اگر کد بازیابی دریافت کرده‌اید، آن را وارد کنید.</p>
              <?php if ($authSuccess): ?><div class="alert alert-light-success" role="status" aria-live="polite" aria-atomic="true"><?= e($authSuccess) ?></div><?php endif; ?>
              <?php if ($authError): ?><div class="alert alert-light-danger" role="alert" aria-atomic="true" tabindex="-1" data-auth-error><?= e($authError) ?></div><?php endif; ?>

              <div class="form-group">
                <label class="col-form-label" for="reset-code">کد بازیابی</label>
                <input class="form-control" id="reset-code" name="code" inputmode="numeric" pattern="[0-9۰-۹]{6}" maxlength="6" required autocomplete="one-time-code" aria-describedby="reset-code-help">
                <small class="text-muted" id="reset-code-help">کد شش‌رقمی پیامک‌شده را وارد کنید.</small>
              </div>
              <?php if (!empty($isCustomerReset)): ?>
                <p class="text-muted">پس از تأیید کد، رمز مشتری همان چهار رقم آخر شماره موبایل ثبت‌شده خواهد بود.</p>
              <?php else: ?>
                <div class="form-group">
                  <label class="col-form-label" for="reset-password">رمز عبور جدید</label>
                  <div class="form-input position-relative">
                    <input class="form-control" id="reset-password" name="password" type="password" minlength="8" maxlength="128" required autocomplete="new-password" aria-describedby="reset-password-help">
                    <button class="show-hide" type="button" data-password-toggle aria-controls="reset-password" aria-label="نمایش رمز عبور" aria-pressed="false"><span aria-hidden="true">نمایش</span></button>
                  </div>
                  <small class="text-muted" id="reset-password-help">رمز عبور باید بین ۸ تا ۱۲۸ نویسه باشد.</small>
                </div>
                <div class="form-group">
                  <label class="col-form-label" for="reset-password-confirmation">تکرار رمز عبور جدید</label>
                  <input class="form-control" id="reset-password-confirmation" name="password_confirmation" type="password" minlength="8" maxlength="128" required autocomplete="new-password">
                </div>
              <?php endif; ?>
              <div class="form-group mb-0">
                <button class="btn btn-primary btn-block w-100" type="submit">تغییر رمز عبور</button>
                <div class="auth-inline-actions">
                  <a href="<?= e(url('auth/forgotPassword')) ?>">دریافت کد جدید</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
