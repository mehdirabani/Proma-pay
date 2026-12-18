<?php

declare(strict_types=1);

use Proma\Plugins\Collateral\CollateralService;

require dirname(__DIR__) . '/bootstrap.php';
$root = dirname(__DIR__) . '/plugins/PromaCollateral';
require $root . '/src/CollateralService.php';

$expect = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$reject = static function (callable $call, string $message): void {
    try {
        $call();
    } catch (InvalidArgumentException $expected) {
        return;
    }
    throw new RuntimeException($message);
};

$manifest = PluginManifest::read($root);
$expect($manifest['id'] === 'proma-collateral' && $manifest['plugin_api_version'] === '1.1', 'Plugin manifest contract');
$expect(is_file(PluginManifest::providerFile($manifest)), 'Provider resolves through the core loader');
$expect(CollateralService::money('۰۰۹۹۹') === '999', 'Persian digits normalize to whole toman');
$expect(CollateralService::money('999999999999999') === '999999999999999', 'Maximum positive amount remains exact');
foreach (['0', '-1', '10.5', '1e4', '۹۹۹٬۰۰۰', '1000000000000000'] as $amount) {
    $reject(static fn() => CollateralService::money($amount), 'Reject noncanonical or out-of-range amount: ' . $amount);
}
$expect(CollateralService::date('۱۴۰۵/۰۹/۲۷') === '2026-12-18', 'Jalali dates map to the Gregorian storage date');
$expect(CollateralService::date('۱۳۹۹/۱۲/۳۰') === '2021-03-20', 'A valid leap day is accepted');
foreach (['۱۴۰۲/۱۲/۳۰', '۱۴۰۵/۰۷/۳۱', '۱۴۰۵/۰۰/۰۱', '2026-12-18'] as $date) {
    $reject(static fn() => CollateralService::date($date), 'Reject invalid or ambiguous calendar date: ' . $date);
}

$dashboard = static function (bool $showForm, ?string $inputError = null) use ($root): string {
    $queue = 'due';
    $filters = ['all' => 'همهٔ تضامین', 'due' => 'سررسیدها'];
    $route = 'plugin/collateral';
    $page = 2;
    $rows = [];
    $hasNext = false;
    $canManage = true;
    $input = ['label' => '<b>ضمانت مصنوعی</b>'];
    ob_start();
    require $root . '/views/dashboard.php';
    return (string) ob_get_clean();
};
$list = $dashboard(false);
$expect(str_contains($list, 'aria-current="page"') && str_contains($list, 'entry=new#collateral-create'), 'List identifies the active queue and links to the entry view');
$expect(!str_contains($list, 'name="initial_toman"') && str_contains($list, 'collateral-empty'), 'Empty list renders without the registration form');
$entry = $dashboard(true, 'مبلغ معتبر نیست');
$expect(str_contains($entry, 'role="alert"') && str_contains($entry, '&lt;b&gt;ضمانت مصنوعی&lt;/b&gt;'), 'Entry view preserves and escapes submitted data on error');
$expect(str_contains($entry, 'queue=due&amp;page=2') && !str_contains($entry, 'class="collateral-queues"'), 'Entry view keeps the return queue and omits list controls');

echo "PROMA_COLLATERAL_UNIT_OK\n";
