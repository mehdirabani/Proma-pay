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

echo "PROMA_COLLATERAL_UNIT_OK\n";
