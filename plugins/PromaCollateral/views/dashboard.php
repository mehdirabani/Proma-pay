<?php
use Proma\Plugins\Collateral\CollateralService;

$physicalLabels = [
    'pending' => 'در انتظار دریافت', 'received' => 'دریافت‌شده', 'returned' => 'مستردشده',
    'released' => 'آزادشده', 'legal_followup' => 'پیگیری حقوقی',
];
$source = in_array($queue, ['legacy', 'merchant'], true);
$listUrl = url($route, ['queue' => $queue, 'page' => $page]);
$createUrl = url($route, ['queue' => $queue, 'page' => $page, 'entry' => 'new']) . '#collateral-create';
$queueTitle = [
    'all' => 'تضامین عملیاتی',
    'incomplete' => 'تضامین ناقص',
    'due' => 'پیگیری سررسیدها',
    'legacy' => 'اسناد ضمانت قرارداد',
    'merchant' => 'چک‌های صیادی فروشندگان',
];
$queueNote = [
    'incomplete' => 'در انتظار دریافت اصل ضمانت یا تکمیل وضعیت صیاد.',
    'due' => 'موارد سررسید گذشته و سررسیدهای ۳۰ روز آینده.',
    'legacy' => 'وضعیت دریافت و محل نگهداری این اسناد باید جداگانه احراز شود.',
    'merchant' => 'وضعیت‌ها از موتور ضمانت فروشندگان خوانده می‌شوند.',
];
?>
<section class="proma-collateral" dir="rtl">
    <?php if (!$showForm): ?>
    <section class="card collateral-panel collateral-workspace" aria-labelledby="collateral-queue">
        <header class="collateral-heading">
            <div>
                <h2 id="collateral-queue"><?= e($queueTitle[$queue]) ?></h2>
                <?php if (isset($queueNote[$queue])): ?><p class="collateral-muted"><?= e($queueNote[$queue]) ?></p><?php endif; ?>
            </div>
            <?php if ($canManage): ?>
                <div class="collateral-screen-actions">
                    <a class="btn btn-primary" href="<?= e($createUrl) ?>">ثبت ضمانت جدید</a>
                </div>
            <?php endif; ?>
        </header>
        <nav class="collateral-queues" aria-label="صف‌های تضامین">
            <?php foreach ($filters as $key => $label): ?>
                <a class="collateral-tab" <?= $key === $queue ? 'aria-current="page"' : '' ?>
                   href="<?= e(url($route, ['queue' => $key])) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if (!$rows): ?>
            <div class="collateral-empty">
                <span class="collateral-empty-icon" aria-hidden="true"><i data-feather="inbox"></i></span>
                <p><?= $queue === 'all' && $page === 1 ? 'هنوز ضمانتی ثبت نشده است.' : 'موردی برای نمایش در این صف وجود ندارد.' ?></p>
            </div>
        <?php else: ?>
            <ul class="collateral-register" role="list">
                <?php foreach ($rows as $row): ?>
                    <li class="collateral-record">
                        <div class="collateral-record-title">
                            <?php if (!$source): ?>
                                <a class="collateral-item-link" href="<?= e(url($route . '/view/' . $row['id'])) ?>"><?= e($row['label']) ?></a>
                                <span class="collateral-muted"><?= e(CollateralService::KINDS[$row['kind']]) ?></span>
                            <?php elseif ($queue === 'merchant'): ?>
                                <strong>چک صیادی فروشنده</strong>
                            <?php else: ?>
                                <strong><?= e($row['guarantee_type']) ?></strong>
                                <span class="collateral-muted">تعداد <?= e(to_persian_digits($row['guarantee_count'])) ?></span>
                            <?php endif; ?>
                            <span class="collateral-muted">شناسهٔ قرارداد <bdi dir="ltr"><?= e($row['contract_id']) ?></bdi></span>
                        </div>
                        <dl class="collateral-record-meta">
                            <?php if (!$source): ?>
                                <div><dt>ارزش اولیه</dt><dd><?= e(money_toman($row['initial_toman'])) ?></dd></div>
                                <div><dt>سررسید</dt><dd><?= $row['due_on'] ? e(jdate($row['due_on'])) : 'ثبت نشده' ?></dd></div>
                                <div>
                                    <dt>نگهداری</dt>
                                    <dd><span class="collateral-status <?= $row['storage_location'] === null ? 'is-pending' : 'is-ready' ?>"><?= $row['storage_location'] !== null ? 'دریافت‌شده' : 'در انتظار دریافت' ?></span></dd>
                                </div>
                                <?php if ($row['kind'] === 'cheque'): ?>
                                    <div><dt>صیاد</dt><dd><?= e(CollateralService::SAYAD[$row['sayad_status']]) ?></dd></div>
                                <?php endif; ?>
                            <?php elseif ($queue === 'merchant'): ?>
                                <div><dt>مبلغ چک</dt><dd><bdi dir="ltr"><?= e(to_persian_digits($row['cheque_amount_rial'])) ?></bdi> ریال</dd></div>
                                <div><dt>سررسید</dt><dd><?= e(jdate($row['cheque_due_date'])) ?></dd></div>
                                <div><dt>نگهداری</dt><dd><?= e($physicalLabels[$row['physical_status']] ?? 'نیازمند بررسی') ?></dd></div>
                                <div><dt>صیاد</dt><dd><?= e(CollateralService::SAYAD[$row['sayad_status']] ?? 'ردشده') ?></dd></div>
                            <?php else: ?>
                                <div><dt>مبلغ سند</dt><dd><?= e(money_toman($row['guarantee_amount'])) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($page > 1 || $hasNext): ?>
            <nav class="collateral-actions" aria-label="صفحه‌بندی تضامین">
                <?php if ($page > 1): ?><a class="collateral-neutral" href="<?= e(url($route, ['queue' => $queue, 'page' => $page - 1])) ?>">صفحهٔ قبل</a><?php endif; ?>
                <?php if ($hasNext): ?><a class="collateral-neutral" href="<?= e(url($route, ['queue' => $queue, 'page' => $page + 1])) ?>">صفحهٔ بعد</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>
    <?php else: ?>
        <section class="card collateral-panel collateral-entry" aria-labelledby="collateral-create">
            <header class="collateral-heading">
                <h2 id="collateral-create" tabindex="-1">ثبت ضمانت قرارداد مستقیم</h2>
                <a class="collateral-neutral" href="<?= e($listUrl) ?>">بازگشت به فهرست</a>
            </header>
            <?php if ($inputError): ?><p class="collateral-alert" role="alert"><?= e($inputError) ?></p><?php endif; ?>
            <form method="post" action="<?= e(url($route . '/create', ['queue' => $queue, 'page' => $page])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="request_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <div class="proma-form-grid">
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="collateral-contract">شناسهٔ عددی قرارداد</label>
                        <input class="proma-form-control" id="collateral-contract" name="contract_id" required dir="ltr" inputmode="numeric" maxlength="19" value="<?= e($input['contract_id'] ?? '') ?>">
                    </div>
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="collateral-kind">نوع ضمانت</label>
                        <select class="proma-form-control" id="collateral-kind" name="kind" required>
                            <option value="">انتخاب نوع</option>
                            <?php foreach (CollateralService::KINDS as $kind => $label): ?>
                                <option value="<?= e($kind) ?>" <?= ($input['kind'] ?? '') === $kind ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="collateral-label">عنوان ضمانت</label>
                        <input class="proma-form-control" id="collateral-label" name="label" required maxlength="100" value="<?= e($input['label'] ?? '') ?>">
                    </div>
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="collateral-value">ارزش اولیه به تومان</label>
                        <input class="proma-form-control" id="collateral-value" name="initial_toman" required dir="ltr" inputmode="numeric" maxlength="15" value="<?= e($input['initial_toman'] ?? '') ?>">
                    </div>
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="collateral-valued">تاریخ ارزش‌گذاری شمسی</label>
                        <input class="proma-form-control" id="collateral-valued" name="valued_on" required dir="ltr" maxlength="10" aria-describedby="collateral-date-format" value="<?= e($input['valued_on'] ?? jdate(date('Y-m-d'))) ?>">
                        <small class="proma-form-help" id="collateral-date-format">سال/ماه/روز، نمونه ۱۴۰۵/۰۹/۲۷</small>
                    </div>
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="collateral-due">سررسید شمسی (اختیاری)</label>
                        <input class="proma-form-control" id="collateral-due" name="due_on" dir="ltr" maxlength="10" aria-describedby="collateral-date-format" value="<?= e($input['due_on'] ?? '') ?>">
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">ذخیرهٔ ضمانت</button>
            </form>
        </section>
    <?php endif; ?>
</section>
