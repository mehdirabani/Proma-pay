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
            <form method="post" class="theme-form auth-form active" aria-labelledby="forgot-password-title">
              <?= csrf_field() ?>
              <h1 class="proma-auth-title" id="forgot-password-title">فراموشی رمز عبور</h1>
              <p>شناسه حساب را وارد کنید. اگر حساب فعالی وجود داشته باشد، راهنمای بازیابی ارسال می‌شود.</p>
              <?php if ($authSuccess): ?><div class="alert alert-light-success" role="status" aria-live="polite" aria-atomic="true"><?= e($authSuccess) ?></div><?php endif; ?>
              <?php if ($authError): ?><div class="alert alert-light-danger" role="alert" aria-atomic="true" tabindex="-1" data-auth-error><?= e($authError) ?></div><?php endif; ?>

              <div class="form-group">
                <label class="col-form-label" for="forgot-identifier">شناسه حساب</label>
                <input class="form-control" id="forgot-identifier" name="identifier" required autocomplete="username" placeholder="نام کاربری، کد ملی، موبایل یا ایمیل">
              </div>
              <div class="form-group mb-0">
                <button class="btn btn-primary btn-block w-100" type="submit">ارسال کد بازیابی</button>
                <div class="auth-inline-actions">
                  <a href="<?= e(url('auth/login')) ?>">بازگشت به ورود</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
