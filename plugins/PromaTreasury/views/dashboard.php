<?php

use Proma\Plugins\Treasury\TreasuryForecast;

$base = 'plugin/treasury';
$money = static fn ($value) => e(to_persian_digits(preg_replace('/\B(?=(\d{3})+(?!\d))/', '٬', (string) $value)));
$key = static fn () => '<input type="hidden" name="request_key" value="' . bin2hex(random_bytes(16)) . '">';
$action = static fn (string $name) => e(url($base . '/' . $name));
$labels = ['optimistic' => 'خوش‌بینانه، وصول در سررسید', 'base' => 'پایه، ۷ روز تأخیر وصول', 'pessimistic' => 'بدبینانه، ۲۱ روز تأخیر وصول'];
$planLabels = ['receipt' => 'دریافت مورد انتظار', 'obligation' => 'تعهد پرداخت', 'purchase' => 'خرید کالا'];
$accountOptions = static function () use ($accounts): void {
    foreach ($accounts as $account) {
        echo '<option value="' . (int) $account['id'] . '">' . e($account['name']) . '</option>';
    }
};
?>
<section class="treasury" aria-labelledby="treasury-title">
  <header>
    <h1 id="treasury-title">مرکز مدیریت نقدینگی</h1>
    <p>مانده و جریان وجه در <?= e(jdate($today)) ?> · مبالغ به تومان</p>
  </header>
  <?php if ($inputError): ?><p role="alert"><?= e($inputError) ?></p><?php endif; ?>
  <?php if (!$accounts): ?><p role="status">برای شروع، صندوق یا حساب بانکی و ماندهٔ ابتدای روز را ثبت کنید.</p><?php endif; ?>
  <?php if ($schedule['incomplete']): ?><p role="status"><?= e(to_persian_digits($schedule['incomplete'])) ?> قسط نیازمند بررسی از پیش‌بینی کنار گذاشته شد.</p><?php endif; ?>

  <div class="treasury-grid">
    <section class="card treasury-card">
      <h2>ماندهٔ ثبت‌شده</h2>
      <p class="treasury-amount"><?= $accounts ? $money($opening) : '—' ?></p>
      <?php if ($accounts): ?>
      <ul class="treasury-accounts">
        <?php foreach ($accounts as $account): ?>
          <li><span><?= e($account['name']) ?> <small><?= $account['kind'] === 'cash' ? 'صندوق' : 'بانک' ?></small></span><bdi><?= $money($account['balance']) ?></bdi></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
    <section class="card treasury-card">
      <h2>کسری در سناریوی پایه</h2>
      <?php if ($accounts): ?>
        <p class="treasury-amount"><?= $forecasts['base']['shortfall'] ? e(jdate($forecasts['base']['shortfall'])) : 'بدون کسری در افق' ?></p>
        <p>کمترین مانده <bdi><?= $money($forecasts['base']['minimum']) ?></bdi> · حداقل ذخیره <bdi><?= $money($reserve) ?></bdi></p>
      <?php else: ?><p>پس از تعریف حساب، پیش‌بینی نمایش داده می‌شود.</p><?php endif; ?>
    </section>
  </div>

  <?php if ($canManage): ?>
  <section class="card treasury-card">
    <h2>ثبت عملیات</h2>
    <details>
      <summary>تعریف صندوق یا حساب بانکی</summary>
      <form class="treasury-form" method="post" action="<?= $action('account') ?>">
        <?= csrf_field() ?>
        <label>نام حساب<input name="title" maxlength="100" required></label>
        <label>نوع حساب<select name="kind"><option value="cash">صندوق</option><option value="bank">حساب بانکی</option></select></label>
        <label>ماندهٔ ابتدای روز<input name="amount" inputmode="numeric" dir="ltr" maxlength="14" value="0" required></label>
        <label>تاریخ مبنا<input name="date" dir="ltr" value="<?= e(jdate($today)) ?>" required></label>
        <div><button class="btn" type="submit">ثبت حساب</button></div>
      </form>
    </details>
    <?php if ($accounts): ?>
    <details>
      <summary>ثبت دریافت، پرداخت یا انتقال</summary>
      <p>برای دریافت، مقصد را انتخاب کنید. برای پرداخت، مبدأ را انتخاب کنید. برای انتقال داخلی، هر دو حساب را انتخاب کنید.</p>
      <form class="treasury-form" method="post" action="<?= $action('movement') ?>">
        <?= csrf_field(), $key() ?>
        <label>شرح گردش<input name="title" maxlength="180" required></label>
        <label>تاریخ ورود یا خروج وجه<input name="date" dir="ltr" value="<?= e(jdate($today)) ?>" required></label>
        <label>مبلغ<input name="amount" inputmode="numeric" dir="ltr" maxlength="14" required></label>
        <label>حساب مبدأ<select name="from"><option value="">انتخاب حساب</option><?php $accountOptions(); ?></select></label>
        <label>حساب مقصد<select name="to"><option value="">انتخاب حساب</option><?php $accountOptions(); ?></select></label>
        <label>شناسهٔ پرداخت هسته، در صورت تطبیق وصول<input name="payment_id" inputmode="numeric" dir="ltr" maxlength="16"></label>
        <label>شناسهٔ برنامهٔ دستی، در صورت تسویه<input name="plan_id" inputmode="numeric" dir="ltr" maxlength="16"></label>
        <div><button class="btn" type="submit">ثبت گردش</button></div>
      </form>
    </details>
    <?php endif; ?>
    <details>
      <summary>ثبت برنامهٔ دریافت یا تعهد</summary>
      <form class="treasury-form" method="post" action="<?= $action('plan') ?>">
        <?= csrf_field(), $key() ?>
        <label>عنوان<input name="title" maxlength="180" required></label>
        <label>نوع برنامه<select name="kind"><?php foreach ($planLabels as $value => $label): ?><option value="<?= e($value) ?>"><?= e($label) ?></option><?php endforeach; ?></select></label>
        <label>تاریخ سررسید<input name="date" dir="ltr" value="<?= e(jdate($today)) ?>" required></label>
        <label>مبلغ<input name="amount" inputmode="numeric" dir="ltr" maxlength="14" required></label>
        <div><button class="btn" type="submit">ثبت برنامه</button></div>
      </form>
    </details>
  </section>
  <?php endif; ?>

  <?php if ($accounts): ?>
  <section class="card treasury-card">
    <h2>پیش‌بینی ۱۳ هفته</h2>
    <p>فرض‌های وصول بر اساس اصل اقساط سررسیدشده در افق گزارش‌اند. دریافت‌های دستی و تعهدات در تاریخ ثبت‌شده لحاظ می‌شوند. برنامه‌های گذشتهٔ باز در ابتدای افق قرار می‌گیرند.</p>
    <form class="treasury-form" method="post" action="<?= $action('preview') ?>">
      <?= csrf_field() ?>
      <label>حداقل ذخیره<input name="reserve" inputmode="numeric" dir="ltr" maxlength="14" value="<?= e($reserve) ?>" required></label>
      <label>مبلغ خرید فرضی<input name="purchase_amount" inputmode="numeric" dir="ltr" maxlength="14" value="<?= e($purchase['amount'] ?? '') ?>"></label>
      <label>تاریخ پرداخت خرید فرضی<input name="purchase_date" dir="ltr" placeholder="۱۴۰۵/۱۰/۰۱" value="<?= e(isset($purchase['date']) ? jdate($purchase['date']) : '') ?>"></label>
      <div><button class="btn" type="submit">محاسبهٔ سناریوها</button></div>
    </form>
    <?php if ($purchase): ?><p role="status">خرید فرضی به مبلغ <bdi><?= $money($purchase['amount']) ?></bdi> در <?= e(jdate($purchase['date'])) ?> در پیش‌بینی لحاظ شده است.</p><?php endif; ?>
    <?php foreach ($forecasts as $scenario => $projection): ?>
      <details <?= $scenario === 'base' ? 'open' : '' ?>>
        <summary><?= e($labels[$scenario]) ?></summary>
        <p>اولین روز کسری <?= $projection['shortfall'] ? e(jdate($projection['shortfall'])) : 'بدون کسری' ?> · کمترین مانده <bdi><?= $money($projection['minimum']) ?></bdi> · ماندهٔ پایان <bdi><?= $money($projection['ending']) ?></bdi></p>
        <?php foreach ([false, true] as $monthly): ?>
        <table class="treasury-table">
          <caption><?= $monthly ? 'جمع‌بندی ماهانهٔ شمسی' : 'جریان هفتگی' ?></caption>
          <thead><tr><th scope="col">دوره</th><th scope="col">ورودی</th><th scope="col">خروجی</th><th scope="col">مانده</th></tr></thead>
          <tbody>
          <?php foreach (TreasuryForecast::periods($projection['daily'], $monthly) as $period => $flow): ?>
            <tr><th scope="row"><?= e($monthly ? to_persian_digits($period) : jdate($period)) ?></th><td><?= $money($flow['in']) ?></td><td><?= $money($flow['out']) ?></td><td><?= $money($flow['balance']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php endforeach; ?>
      </details>
    <?php endforeach; ?>
  </section>
  <?php endif; ?>

  <section class="card treasury-card">
    <h2>برنامه‌های باز در افق گزارش</h2>
    <?php if (!$plans): ?><p>برنامهٔ بازی در این افق وجود ندارد.</p><?php endif; ?>
    <?php foreach (array_slice($plans, 0, 100) as $plan): ?>
      <article class="treasury-record">
        <h3><?= e($plan['title']) ?></h3>
        <p>برنامه <bdi><?= (int) $plan['id'] ?></bdi> · <?= e($planLabels[$plan['kind']]) ?> · <?= e(jdate($plan['due_date'])) ?> · مانده <bdi><?= $money($plan['remaining']) ?></bdi></p>
        <?php if ($canManage): ?>
        <form method="post" action="<?= $action('cancelPlan') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $plan['id'] ?>">
          <button type="submit" class="btn secondary">لغو ماندهٔ برنامه</button>
        </form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if (count($plans) > 100): ?><p>۱۰۰ برنامهٔ اول نمایش داده شده‌اند. پیش‌بینی همهٔ برنامه‌های باز در افق را در بر می‌گیرد.</p><?php endif; ?>
  </section>

  <section class="card treasury-card">
    <h2>گردش‌های ثبت‌شده</h2>
    <?php if (!$movements): ?><p>گردشی در این صفحه وجود ندارد.</p><?php endif; ?>
    <?php foreach (array_slice($movements, 0, 25) as $row): ?>
      <article class="treasury-record">
        <h3><?= e($row['memo']) ?></h3>
        <p>گردش <bdi><?= (int) $row['id'] ?></bdi> · <?= e(jdate($row['effective_date'])) ?> · <bdi><?= $money($row['amount_toman']) ?></bdi></p>
        <?php if ($row['from_name']): ?><p>مبدأ <?= e($row['from_name']) ?></p><?php endif; ?>
        <?php if ($row['to_name']): ?><p>مقصد <?= e($row['to_name']) ?></p><?php endif; ?>
        <?php if ($row['payment_source']): ?><p>مرجع وصول <bdi dir="ltr"><?= e($row['payment_source']) ?></bdi></p><?php endif; ?>
        <?php if (!empty($row['source_review'])): ?><p role="status">وصول در هسته تغییر کرده است. گردش را با صورتحساب بررسی کنید.</p><?php endif; ?>
        <?php if ($row['reversal_of']): ?><p>ثبت معکوس گردش <bdi><?= (int) $row['reversal_of'] ?></bdi></p><?php endif; ?>
        <?php if ($row['reversed_by']): ?><p>با گردش <bdi><?= (int) $row['reversed_by'] ?></bdi> معکوس شده است.</p><?php endif; ?>
        <?php if ($canManage && !$row['reversal_of'] && !$row['reversed_by']): ?>
        <details>
          <summary>معکوس کردن گردش</summary>
          <form class="treasury-form" method="post" action="<?= $action('reverse') ?>">
            <?= csrf_field(), $key() ?><input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
            <label>دلیل اصلاح<input name="title" maxlength="180" required></label>
            <label>تاریخ اصلاح<input name="date" dir="ltr" value="<?= e(jdate($today)) ?>" required></label>
            <div><button class="btn secondary" type="submit">ثبت معکوس</button></div>
          </form>
        </details>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <nav class="treasury-nav" aria-label="صفحه‌بندی گردش">
      <?php if ($page > 1): ?><a href="<?= e(url($base, ['page' => $page - 1])) ?>">صفحهٔ قبل</a><?php endif; ?>
      <?php if (count($movements) > 25 && $page < 10000): ?><a href="<?= e(url($base, ['page' => $page + 1])) ?>">صفحهٔ بعد</a><?php endif; ?>
    </nav>
  </section>

  <?php if ($accounts): ?>
  <section class="card treasury-card">
    <h2>مقایسه با برنامهٔ ذخیره‌شده</h2>
    <?php if ($canManage): ?>
      <form method="post" action="<?= $action('snapshot') ?>">
        <?= csrf_field(), $key() ?><input type="hidden" name="reserve" value="<?= e($reserve) ?>">
        <button class="btn secondary" type="submit">ذخیرهٔ سناریوی پایه</button>
      </form>
    <?php endif; ?>
    <?php if ($variance): ?>
      <p>آخرین برنامه <?= e(jdatetime($variance['created_at'])) ?></p>
      <?php if (!$variance['days']): ?><p>مقایسه از روز بعد از ذخیره شروع می‌شود.</p><?php else: ?>
      <table class="treasury-table">
        <caption>جریان خالص برنامه و عملکرد</caption>
        <thead><tr><th scope="col">تاریخ</th><th scope="col">برنامه</th><th scope="col">واقعی</th><th scope="col">انحراف</th></tr></thead>
        <tbody>
        <?php foreach ($variance['days'] as $date => $flow):
            $plannedNet = $flow['in'] - $flow['out'];
            $actualNet = TreasuryForecast::add($flow['actual_in'], -$flow['actual_out']); ?>
          <tr><th scope="row"><?= e(jdate($date)) ?></th><td><?= $money($plannedNet) ?></td><td><?= $money($actualNet) ?></td><td><?= $money(TreasuryForecast::add($actualNet, -$plannedNet)) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    <?php else: ?><p>هنوز برنامه‌ای برای مقایسه ذخیره نشده است.</p><?php endif; ?>
  </section>
  <div class="treasury-grid">
    <section class="card treasury-card">
      <h2>تطبیق مانده با صورتحساب</h2>
      <?php if ($statementDifference !== null): ?><p role="status">اختلاف ماندهٔ ثبت‌شده با صورتحساب امروز <bdi><?= $money($statementDifference) ?></bdi></p><?php endif; ?>
      <form class="treasury-form" method="post" action="<?= $action('preview') ?>">
        <?= csrf_field() ?>
        <label>حساب<select name="statement_account" required><option value="">انتخاب کنید</option><?php $accountOptions(); ?></select></label>
        <label>ماندهٔ صورتحساب امروز<input name="statement_amount" inputmode="numeric" maxlength="14" dir="ltr" required></label>
        <div><button class="btn secondary" type="submit">محاسبهٔ اختلاف</button></div>
      </form>
    </section>
    <section class="card treasury-card">
      <h2>برآورد سرمایه در گردش</h2>
      <p>برای برآورد امروز، موجودی کالا، مطالبات و بدهی‌های جاری را از گزارش‌های مبنا وارد کنید. ماندهٔ وجه از خزانه خوانده می‌شود.</p>
      <?php if ($workingCapital !== null): ?><p role="status">دارایی جاری منهای بدهی جاری <bdi><?= $money($workingCapital) ?></bdi></p><?php endif; ?>
      <form class="treasury-form" method="post" action="<?= $action('preview') ?>">
        <?= csrf_field() ?>
        <label>موجودی کالا<input name="capital_inventory" inputmode="numeric" maxlength="14" dir="ltr" required></label>
        <label>مطالبات جاری<input name="capital_receivables" inputmode="numeric" maxlength="14" dir="ltr" required></label>
        <label>سایر دارایی‌های جاری<input name="capital_other_assets" inputmode="numeric" maxlength="14" dir="ltr" required></label>
        <label>بدهی‌های جاری<input name="capital_liabilities" inputmode="numeric" maxlength="14" dir="ltr" required></label>
        <div><button class="btn secondary" type="submit">برآورد سرمایه در گردش</button></div>
      </form>
    </section>
  </div>
  <?php endif; ?>
</section>
