<div class="row">
  <div class="col-xl-4">
    <section class="card proma-profile-card">
      <div class="card-body">
        <?php $profileAvatar = avatar_key_for($user['avatar_key'] ?? null, $user['id'] ?? $user['full_name']); ?>
        <div class="proma-avatar-choice <?= e($profileAvatar) ?>" aria-label="<?= e($user['full_name']) ?>"><img data-avatar-image src="<?= e(user_avatar_asset_url($user)) ?>" alt="آواتار <?= e($user['full_name']) ?>"></div>
        <h4><?= e($user['full_name']) ?> <?php if (!empty($identityVerified)): ?><span class="badge badge-light-info" title="مدارک هویتی تأیید شده">✓ آبی</span><?php endif; ?></h4>
        <p><?= e(role_label($user['role'])) ?></p>
        <?php if ($latestRequest): ?>
          <span class="badge badge-light-<?= e(badge_class($latestRequest['status'])) ?>"><?= e(ProfileRequest::statusLabel($latestRequest['status'])) ?></span>
          <?php if (in_array($latestRequest['status'] ?? '', ['partial', 'rejected'], true)): ?>
            <form method="post" action="<?= e(url('profile/respond/' . (int) $latestRequest['id'])) ?>" class="proma-profile-response">
              <?= csrf_field() ?>
              <label>پاسخ به نتیجه بررسی<textarea name="customer_response" rows="2" required><?= e($latestRequest['customer_response'] ?? '') ?></textarea></label>
              <button class="btn small secondary" type="submit"><i data-feather="send"></i> ثبت پاسخ</button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
        <form method="post" action="<?= e(url('profile/updateAvatar')) ?>" class="proma-profile-avatar-form" data-disable-on-submit>
          <?= csrf_field() ?>
          <span class="field-title">انتخاب آواتار</span>
          <div class="proma-avatar-options">
            <?php foreach ($avatars as $avatar): ?>
              <label title="انتخاب <?= e($avatar) ?>">
                <input type="radio" name="avatar_key" value="<?= e($avatar) ?>"<?= checked($profileAvatar, $avatar) ?>>
                <span class="proma-avatar-choice <?= e($avatar) ?>" aria-label="<?= e($avatar) ?>"><img data-avatar-image src="<?= e(avatar_asset_url($avatar)) ?>" alt="<?= e($avatar) ?>"></span>
              </label>
            <?php endforeach; ?>
          </div>
          <p class="proma-form-help">تغییر آواتار فوری است و به تایید مدیریت نیاز ندارد.</p>
          <button class="btn small secondary" type="submit">ذخیره آواتار</button>
        </form>
        <form method="post" action="<?= e(url('profile/uploadAvatar')) ?>" enctype="multipart/form-data" class="proma-profile-avatar-upload" data-disable-on-submit>
          <?= csrf_field() ?>
          <label>بارگذاری تصویر شخصی<input type="file" name="avatar" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required></label>
          <p class="proma-form-help">JPEG، PNG یا WebP؛ حداکثر ۵ مگابایت و ابعاد ۶۴ تا ۴۰۹۶ پیکسل.</p>
          <button class="btn small" type="submit"><i data-feather="upload"></i> بارگذاری تصویر</button>
        </form>
        <?php if (!empty($user['avatar_path'])): ?>
          <form method="post" action="<?= e(url('profile/removeAvatar')) ?>" data-disable-on-submit>
            <?= csrf_field() ?>
            <button class="btn small danger" type="submit"><i data-feather="trash-2"></i> حذف تصویر شخصی</button>
          </form>
        <?php endif; ?>
      </div>
    </section>
  </div>
  <div class="col-xl-8">
    <section class="card">
      <div class="card-header card-no-border"><h5>ویرایش پروفایل</h5></div>
      <div class="card-body">
        <form method="post" action="<?= e(url('profile/update')) ?>" class="form-grid two">
          <?= csrf_field() ?>
          <label>نام کامل<input name="full_name" value="<?= e($user['full_name']) ?>" required></label>
          <label>موبایل<input name="mobile" value="<?= e($user['mobile']) ?>" required inputmode="tel"></label>
          <label>تلفن دوم<input name="secondary_phone" value="<?= e($user['secondary_phone']) ?>" inputmode="tel"></label>
          <label>ایمیل<input name="email" value="<?= e($user['email']) ?>" type="email" dir="ltr"></label>
          <label class="full">آدرس<textarea name="address"><?= e($user['address'] ?? '') ?></textarea></label>
          <div class="full notice info"><?= Auth::role() === 'admin' ? 'تغییرات مشخصات مدیر بلافاصله ذخیره می‌شود.' : 'اصلاح مشخصات پس از بررسی و تایید مدیریت روی حساب اعمال می‌شود.' ?></div>
          <div class="full"><button class="btn" type="submit"><?= Auth::role() === 'admin' ? 'ذخیره مشخصات' : 'ارسال برای تایید مدیریت' ?></button></div>
        </form>
      </div>
    </section>
  </div>
</div>

<?php if (Auth::role() !== 'customer'): ?>
  <section class="card" aria-labelledby="staff-mfa-title">
    <div class="card-header card-no-border"><h5 id="staff-mfa-title">ورود دومرحله‌ای کارکنان</h5></div>
    <div class="card-body">
      <?php if ($success = flash('success')): ?><div class="notice success" role="status" aria-live="polite"><?= e($success) ?></div><?php endif; ?>
      <?php if ($error = flash('error')): ?><div class="notice danger" role="alert"><?= e($error) ?></div><?php endif; ?>
      <?php if (!empty($mfaRecoveryNotice)): ?>
        <div class="notice warning" role="alert"><strong>کدهای بازیابی فقط همین یک بار نمایش داده می‌شوند.</strong> آن‌ها را در جای امن ذخیره کنید.</div>
        <ul class="proma-mfa-recovery-codes" dir="ltr"><?php foreach ($mfaRecoveryNotice as $recoveryCode): ?><li><code><?= e($recoveryCode) ?></code></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if (!empty($mfaEnabled)): ?>
        <div class="notice success" role="status">ورود دومرحله‌ای برای حساب شما فعال است.</div>
        <form method="post" action="<?= e(url('profile/mfa')) ?>" class="form-grid two" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="disable">
          <label>رمز فعلی<input type="password" name="current_password" autocomplete="current-password" required></label>
          <label>کد برنامه یا بازیابی<input name="code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" required></label>
          <div class="full"><button class="btn danger" type="submit">غیرفعال‌کردن MFA</button></div>
        </form>
      <?php elseif (!empty($mfaSetupSecret)): ?>
        <div class="notice info">این کلید را در برنامهٔ احراز هویت وارد کنید، سپس کد شش‌رقمی را برای تأیید ثبت کنید.</div>
        <code class="proma-mfa-secret" dir="ltr"><?= e($mfaSetupSecret) ?></code>
        <form method="post" action="<?= e(url('profile/mfa')) ?>" class="form-grid two" autocomplete="off">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="enable">
          <label>رمز فعلی<input type="password" name="current_password" autocomplete="current-password" required></label>
          <label>کد برنامه<input name="code" inputmode="numeric" autocomplete="one-time-code" dir="ltr" pattern="[0-9۰-۹٠-٩]{6}" minlength="6" maxlength="6" required></label>
          <div class="full"><button class="btn" type="submit">تأیید و فعال‌سازی</button></div>
        </form>
      <?php else: ?>
        <p>با فعال‌سازی، ورود بعد از رمز عبور به کد یک‌بارمصرف برنامه یا کد بازیابی نیاز خواهد داشت.</p>
        <?php if (empty($mfaEncryptionReady)): ?>
          <div class="notice warning">کلید رمزنگاری MFA هنوز روی سرور تنظیم نشده است؛ مدیر سرور باید PROMA_MFA_ENCRYPTION_KEY را پیکربندی کند.</div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('profile/mfa')) ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="start">
          <button class="btn" type="submit"<?= empty($mfaEncryptionReady) ? ' disabled' : '' ?>>راه‌اندازی MFA</button>
        </form>
      <?php endif; ?>
    </div>
  </section>
<?php endif; ?>

<?php if (Auth::role() === 'customer'): ?>
  <section class="card">
    <div class="card-header card-no-border"><h5>تغییر رمز عبور</h5></div>
    <div class="card-body">
      <?php if ($success = flash('success')): ?><div class="notice success" role="status" aria-live="polite"><?= e($success) ?></div><?php endif; ?>
      <?php if ($error = flash('error')): ?><div class="notice danger" role="alert"><?= e($error) ?></div><?php endif; ?>
      <p class="muted">رمز اولیه چهار رقم آخر موبایل است. برای امنیت بیشتر می‌توانید پس از ورود، با تأیید رمز فعلی یک رمز شخصی ۸ تا ۱۲۸ نویسه‌ای بگذارید.</p>
      <form method="post" action="<?= e(url('profile/changePassword')) ?>" class="form-grid two" autocomplete="off">
        <?= csrf_field() ?>
        <label>رمز فعلی<input name="current_password" type="password" required autocomplete="current-password"></label>
        <span></span>
        <label>رمز جدید<input name="password" type="password" minlength="8" maxlength="128" required autocomplete="new-password"></label>
        <label>تکرار رمز جدید<input name="password_confirmation" type="password" minlength="8" maxlength="128" required autocomplete="new-password"></label>
        <div class="full"><button class="btn" type="submit">ذخیره رمز جدید</button></div>
      </form>
    </div>
  </section>
<?php endif; ?>

<section class="card">
  <div class="card-header card-no-border"><h5>مدارک هویتی</h5></div>
  <div class="card-body">
    <?php if (IdentityDocument::hasPendingForUser((int) Auth::id())): ?>
      <div class="notice info">مدارک هویتی در حال بررسی است. ارسال مجدد پس از تصمیم مدیریت امکان‌پذیر است.</div>
    <?php else: ?>
    <form method="post" action="<?= e(url('profile/uploadIdentity')) ?>" enctype="multipart/form-data" class="form-grid three">
      <?= csrf_field() ?>
      <label>تصویر کارت ملی<input type="file" name="national_card" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
      <label>تصویر شناسنامه<input type="file" name="birth_certificate" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
      <label>توضیحات<input name="identity_note" placeholder="در صورت نیاز"></label>
      <div class="full notice info">حداکثر حجم هر تصویر ۱۰ مگابایت است. مدارک جدید تا زمان تأیید مدیریت جایگزین مدارک قبلی نمی‌شوند.</div>
      <div class="full"><button class="btn" type="submit">ارسال برای بررسی</button></div>
    </form>
    <?php endif; ?>

    <div class="table-wrap" style="margin-top:16px">
      <table>
        <thead><tr><th scope="col">نوع مدرک</th><th scope="col">وضعیت</th><th scope="col">بارگذاری</th><th scope="col">بررسی</th><th scope="col">فایل</th></tr></thead>
        <tbody>
        <?php foreach (($identityDocuments ?? []) as $document): ?>
          <tr>
            <td><?= e(IdentityDocument::typeLabel($document['document_type'])) ?></td>
            <td><span class="badge <?= e(badge_class($document['status'])) ?>"><?= e($document['status'] === 'pending' ? 'در حال بررسی' : status_label($document['status'])) ?></span></td>
            <td><?= e(jdatetime($document['uploaded_at'])) ?></td>
            <td><?= !empty($document['reviewed_at']) ? e(jdatetime($document['reviewed_at'])) : '-' ?></td>
            <td>
              <?php if (!empty($document['file_path'])): ?>
                <a class="btn small secondary" href="<?= e(url('profile/identityFile/' . $document['id'])) ?>" target="_blank">مشاهده</a>
              <?php else: ?>
                <span class="badge muted">فایل بررسی و حذف شد</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($identityDocuments)): ?><tr><td colspan="5" class="empty">مدرکی بارگذاری نشده است.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
