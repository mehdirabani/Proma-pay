<?php
use Proma\Plugins\Collateral\CollateralService;

$detailRoute = $route . '/view/' . $item['id'];
$operations = [];
if ($canManage) {
    $operations[] = $item['storage_location'] === null ? 'received' : 'moved';
    if ($item['sayad_status'] === 'pending') {
        $operations[] = 'sayad_registered';
    } elseif ($item['sayad_status'] === 'registered') {
        $operations[] = 'sayad_confirmed';
    }
}
?>
<section class="proma-collateral" dir="rtl">
    <header class="card collateral-panel">
        <div class="collateral-heading">
            <h2><?= e($item['label']) ?></h2>
            <a class="btn collateral-neutral" href="<?= e(url($route)) ?>">بازگشت به مرکز تضامین</a>
        </div>
        <dl class="collateral-summary">
            <div><dt>شناسهٔ ضمانت</dt><dd><bdi dir="ltr"><?= e($item['id']) ?></bdi></dd></div>
            <div><dt>شناسهٔ قرارداد</dt><dd><bdi dir="ltr"><?= e($item['contract_id']) ?></bdi></dd></div>
            <div><dt>نوع</dt><dd><?= e(CollateralService::KINDS[$item['kind']]) ?></dd></div>
            <div><dt>ارزش اولیه</dt><dd><?= e(money_toman($item['initial_toman'])) ?></dd></div>
            <div><dt>تاریخ ارزش‌گذاری</dt><dd><?= e(jdate($item['valued_on'])) ?></dd></div>
            <div><dt>سررسید</dt><dd><?= $item['due_on'] ? e(jdate($item['due_on'])) : 'ثبت نشده' ?></dd></div>
            <div><dt>نگهداری فیزیکی</dt><dd><?= $item['storage_location'] === null ? 'در انتظار دریافت' : e($item['storage_location']) ?></dd></div>
            <?php if ($item['kind'] === 'cheque'): ?>
                <div><dt>وضعیت صیاد</dt><dd><?= e(CollateralService::SAYAD[$item['sayad_status']]) ?></dd></div>
            <?php endif; ?>
        </dl>
    </header>

    <?php if ($inputError): ?><p class="card collateral-panel" role="alert"><?= e($inputError) ?></p><?php endif; ?>

    <section class="card collateral-panel" aria-labelledby="collateral-history">
        <h2 id="collateral-history">تاریخچهٔ عملیات</h2>
        <?php if (!$events): ?>
            <p>در این صفحه رویدادی وجود ندارد.</p>
        <?php else: ?>
            <ol class="collateral-list collateral-history" role="list">
                <?php foreach ($events as $event): ?>
                    <li>
                        <div class="collateral-event-heading">
                            <strong><?= e(CollateralService::EVENTS[$event['operation']]) ?></strong>
                            <time class="collateral-muted" datetime="<?= e(str_replace(' ', 'T', $event['created_at'])) ?>"><?= e(jdatetime($event['created_at'])) ?></time>
                        </div>
                        <div class="collateral-actions collateral-muted">
                            <span>شناسهٔ ثبت‌کننده <bdi dir="ltr"><?= e($event['actor_id']) ?></bdi></span>
                            <?php if ($event['previous_location'] !== null): ?><span>از <?= e($event['previous_location']) ?></span><?php endif; ?>
                            <?php if ($event['next_location'] !== null): ?><span>به <?= e($event['next_location']) ?></span><?php endif; ?>
                            <?php if ($event['reference'] !== null): ?><span>ارجاع <?= e($event['reference']) ?></span><?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if ($page > 1 || $hasNext): ?>
            <nav class="collateral-actions" aria-label="صفحه‌بندی تاریخچه">
                <?php if ($page > 1): ?><a class="btn collateral-neutral" href="<?= e(url($detailRoute, ['page' => $page - 1])) ?>">صفحهٔ قبل</a><?php endif; ?>
                <?php if ($hasNext): ?><a class="btn collateral-neutral" href="<?= e(url($detailRoute, ['page' => $page + 1])) ?>">صفحهٔ بعد</a><?php endif; ?>
            </nav>
        <?php endif; ?>
    </section>

    <?php foreach ($operations as $operation): ?>
        <?php $physical = in_array($operation, ['received', 'moved'], true); ?>
        <section class="card collateral-panel" aria-labelledby="<?= e('title-' . $operation) ?>">
            <h2 id="<?= e('title-' . $operation) ?>"><?= e(CollateralService::EVENTS[$operation]) ?></h2>
            <form method="post" action="<?= e(url($route . '/update/' . $item['id'])) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="request_key" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <input type="hidden" name="operation" value="<?= e($operation) ?>">
                <input type="hidden" name="last_event_id" value="<?= e($item['last_event_id']) ?>">
                <div class="proma-form-grid">
                    <?php if ($physical): ?>
                        <div class="proma-form-field">
                            <label class="proma-form-label" for="<?= e('location-' . $operation) ?>">کد یا نام محل نگهداری</label>
                            <input class="proma-form-control" id="<?= e('location-' . $operation) ?>" name="location" required maxlength="120">
                        </div>
                    <?php endif; ?>
                    <div class="proma-form-field">
                        <label class="proma-form-label" for="<?= e('reference-' . $operation) ?>"><?= $physical ? 'ارجاع رسید' : 'ارجاع مدرک بررسی‌شده' ?></label>
                        <input class="proma-form-control" id="<?= e('reference-' . $operation) ?>" name="reference" required maxlength="120">
                    </div>
                </div>
                <button class="btn btn-primary" type="submit"><?= e(CollateralService::EVENTS[$operation]) ?></button>
            </form>
        </section>
    <?php endforeach; ?>
</section>
