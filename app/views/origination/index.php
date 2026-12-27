<section class="card" aria-labelledby="origination-title">
  <div class="card-header">
    <h2 id="origination-title">درخواست‌های اقساطی در انتظار بررسی</h2>
  </div>
  <?php if (!$available): ?>
    <div class="card-body"><p>جدول درخواست‌های پذیرندگان در این نصب در دسترس نیست.</p></div>
  <?php elseif (!$requests): ?>
    <div class="card-body"><p>درخواستی در این صفحه وجود ندارد.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th scope="col">شناسه درخواست</th>
            <th scope="col">پذیرنده / سایت</th>
            <th scope="col">اصل اعتبار</th>
            <th scope="col">مدت (ماه)</th>
            <th scope="col">ثبت سفارش</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($requests as $request): ?>
            <tr>
              <th scope="row"><bdi><?= e($request['contract_request_uuid']) ?></bdi></th>
              <td><?= to_persian_digits($request['merchant_id']) ?> / <?= to_persian_digits($request['site_id']) ?></td>
              <td><?= money_toman($request['financed_principal_toman']) ?></td>
              <td><?= to_persian_digits($request['months']) ?></td>
              <td><bdi><?= e($request['created_at']) ?></bdi></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <?php if ($cursor || $next): ?>
    <nav class="card-body" aria-label="صفحه‌بندی درخواست‌ها">
      <?php if ($cursor): ?><a class="btn secondary" href="<?= e(url('origination')) ?>">صفحه اول</a><?php endif; ?>
      <?php if ($next): ?><a class="btn secondary" href="<?= e(url('origination', ['before' => $next])) ?>">درخواست‌های قدیمی‌تر</a><?php endif; ?>
    </nav>
  <?php endif; ?>
</section>
