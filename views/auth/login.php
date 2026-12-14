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
            <form method="post" class="theme-form auth-form active" aria-labelledby="login-form-title">
              <?= csrf_field() ?>
              <h1 class="proma-auth-title" id="login-form-title">ورود به سامانه</h1>
              <p>شناسه خود را وارد کنید؛ سامانه نوع حساب شما را به صورت خودکار تشخیص می‌دهد.</p>
              <?php if ($authSuccess): ?><div class="alert alert-light-success" role="status" aria-live="polite" aria-atomic="true"><?= e($authSuccess) ?></div><?php endif; ?>
              <?php if ($authError): ?><div class="alert alert-light-danger" role="alert" aria-atomic="true" tabindex="-1" data-auth-error><?= e($authError) ?></div><?php endif; ?>

              <div class="form-group">
                <label class="col-form-label" for="login-identifier">شناسه ورود</label>
                <input class="form-control" id="login-identifier" name="identifier" required autocomplete="username" placeholder="نام کاربری، کد ملی، موبایل یا ایمیل">
              </div>
              <div class="form-group">
                <label class="col-form-label" for="login-password">رمز عبور</label>
                <div class="form-input position-relative">
                  <input class="form-control" id="login-password" name="password" type="password" required autocomplete="current-password" placeholder="رمز عبور" aria-describedby="login-password-help">
                  <button class="show-hide" type="button" data-password-toggle aria-controls="login-password" aria-label="نمایش رمز عبور" aria-pressed="false"><span aria-hidden="true">نمایش</span></button>
                </div>
                <small class="text-muted" id="login-password-help">رمز عبور حساب خود را وارد کنید.</small>
              </div>
              <div class="form-group mb-0">
                <div class="auth-inline-actions">
                  <a href="<?= e(url('auth/forgotPassword')) ?>">فراموشی رمز عبور؟</a>
                </div>
                <small class="text-muted">پس از چند تلاش ناموفق، ورود ممکن است موقتاً محدود شود.</small>
                <button class="btn btn-primary btn-block w-100" type="submit">ورود</button>
                <div class="auth-inline-actions proma-auth-secondary-action">
                  <span>هنوز حساب مشتری ندارید؟</span>
                  <a href="<?= e(url('auth/register')) ?>">ثبت‌نام مشتری</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
