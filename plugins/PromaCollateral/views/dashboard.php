<?php
use Proma\Plugins\Collateral\CollateralService;

$physicalLabels = [
    'pending' => 'در انتظار دریافت', 'received' => 'دریافت‌شده', 'returned' => 'مستردشده',
    'released' => 'آزادشده', 'legal_followup' => 'پیگیری حقوقی',
];
$source = in_array($queue, ['legacy', 'merchant'], true);
?>
<section class="proma-collateral" dir="rtl">
    <?php if ($inputError): ?>
        <p class="card collateral-panel" role="alert"><?= e($inputError) ?></p>
    <?php endif; ?>

    <nav class="card collateral-panel collateral-actions" aria-label="صف‌های تضامین">
        <?php foreach ($filters as $key => $label): ?>
            <a class="btn <?= $key === $queue ? 'btn-primary' : 'collateral-neutral' ?>"
               <?= $key === $queue ? 'aria-current="page"' : '' ?>
               href="<?= e(url($route, ['queue' => $key])) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <?php if ($canManage): ?>
            <a class="btn collateral-neutral" href="#collateral-create">ثبت ضمانت</a>
        <?php endif; ?>
    </nav>

    <section class="card collateral-panel" aria-labelledby="collateral-queue">
        <h2 id="collateral-queue"><?= e($filters[$queue]) ?></h2>
        <?php if ($queue === 'legacy'): ?>
            <p>اطلاعات سند قرارداد برای بررسی سوابق نمایش داده می‌شود. دریافت و محل نگهداری این اسناد باید جداگانه احراز شود.</p>
        <?php elseif ($queue === 'merchant'): ?>
            <p>وضعیت این چک‌ها از موتور ضمانت فروشندگان خوانده می‌شود.</p>
        <?php endif; ?>

        <?php if (!$rows): ?>
            <p>موردی در این صف وجود ندارد.</p>
        <?php else: ?>
            <ul class="collateral-list">
                <?php foreach ($rows as $row): ?>
                    <li>
                        <?php if (!$source): ?>
                            <a class="collateral-item-link" href="<?= e(url($route . '/view/' . $row['id'])) ?>"><?= e($row['label']) ?></a>
                            <span><?= e(CollateralService::KINDS[$row['kind']]) ?></span>
                            <span><?= e(money_toman($row['initial_toman'])) ?></span>
                            <span><?= $row['storage_location'] !== null ? 'دریافت‌شده' : 'در انتظار دریافت' ?></span>
                            <?php if ($row['kind'] === 'cheque'): ?>
                                <span><?= e(CollateralService::SAYAD[$row['sayad_status']]) ?></span>
                            <?php endif; ?>
                            <?php if ($row['due_on']): ?><span>سررسید <?= e(jdate($row['due_on'])) ?></span><?php endif; ?>
                        <?php elseif ($queue === 'merchant'): ?>
                            <strong>چک صیادی فروشنده</strong>
                            <span dir="ltr"><?= e(to_persian_digits($row['cheque_amount_rial'])) ?></span><span>ریال</span>
                            <span><?= e($physicalLabels[$row['physical_status']] ?? 'نیازمند بررسی') ?></span>
                            <span><?= e(CollateralService::SAYAD[$row['sayad_status']] ?? 'ردشده') ?></span>
                            <span>سررسید <?= e(jdate($row['cheque_due_date'])) ?></span>
                        <?php else: ?>
                            <strong><?= e($row['guarantee_type']) ?></strong>
                            <span>تعداد <?= e(to_persian_digits($row['guarantee_count'])) ?></span>
                            <span><?= e(money_toman($row['guarantee_amount'])) ?></span>
                        <?php endif; ?>
                        <span>شناسهٔ قرارداد <bdi dir="ltr"><?= e($row['contract_id']) ?></bdi></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($page > 1 || $hasNext): ?>
            <nav class="collateral-actions" aria-label="صفحه‌بندی تضامین">
                <?php if ($page > 1): ?><a class="btn collateral-neutral" href="<?= e(url($route, ['queue' => $queue, 'page' => $page - 1])) ?>">صفحهٔ قبل</a><?php endif; ?>
                <?php if ($hasNext): ?><a class="btn collateral-neutral" href="<?= e(url($route, ['queue' => $queue, 'page' => $page + 1])) ?>">صفحهٔ بعد</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>

    <?php if ($canManage): ?>
        <section class="card collateral-panel" aria-labelledby="collateral-create">
            <h2 id="collateral-create" tabindex="-1">ثبت ضمانت قرارداد مستقیم</h2>
            <form method="post" action="<?= e(url($route . '/create')) ?>">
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
