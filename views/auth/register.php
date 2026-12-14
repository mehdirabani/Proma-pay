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
            <form method="post" class="theme-form auth-form active" aria-labelledby="register-form-title">
              <?= csrf_field() ?>
              <input type="hidden" name="referral_code" value="<?= e($_POST['referral_code'] ?? $referralCode ?? '') ?>">
              <h1 class="proma-auth-title" id="register-form-title">ثبت‌نام مشتری</h1>
              <p>پس از ثبت‌نام با کد ملی و چهار رقم آخر شماره موبایل ثبت‌شده وارد شوید.</p>
              <?php if ($authSuccess): ?><div class="alert alert-light-success" role="status" aria-live="polite" aria-atomic="true"><?= e($authSuccess) ?></div><?php endif; ?>
              <?php if ($authError): ?><div class="alert alert-light-danger" role="alert" aria-atomic="true" tabindex="-1" data-auth-error><?= e($authError) ?></div><?php endif; ?>

              <div class="form-group">
                <label class="col-form-label" for="register-full-name">نام و نام خانوادگی</label>
                <input class="form-control" id="register-full-name" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>" autocomplete="name">
              </div>
              <div class="form-group">
                <label class="col-form-label" for="register-national-id">کد ملی</label>
                <input class="form-control" id="register-national-id" name="national_id" required inputmode="numeric" dir="ltr" value="<?= e(to_persian_digits($_POST['national_id'] ?? '')) ?>" autocomplete="username" aria-describedby="register-national-id-help">
                <small class="text-muted" id="register-national-id-help">کد را با ۸ تا ۱۲ رقم فارسی یا انگلیسی وارد کنید.</small>
              </div>
              <div class="form-group">
                <label class="col-form-label" for="register-mobile">شماره تماس</label>
                <input class="form-control" id="register-mobile" name="mobile" required inputmode="tel" dir="ltr" value="<?= e(to_persian_digits($_POST['mobile'] ?? '')) ?>" autocomplete="tel" aria-describedby="register-mobile-help">
                <small class="text-muted" id="register-mobile-help">شماره را با قالب ۰۹xxxxxxxxx وارد کنید.</small>
              </div>
              <div class="form-group">
                <label class="col-form-label" for="register-email">ایمیل</label>
                <input class="form-control" id="register-email" name="email" type="email" dir="ltr" value="<?= e($_POST['email'] ?? '') ?>" autocomplete="email">
              </div>
              <div class="form-group mb-0">
                <button class="btn btn-primary btn-block w-100" type="submit">ساخت حساب مشتری</button>
                <div class="auth-inline-actions proma-auth-secondary-action">
                  <span>حساب دارید؟</span>
                  <a href="<?= e(url('auth/login')) ?>">ورود به سامانه</a>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
