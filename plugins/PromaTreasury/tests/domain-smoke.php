<?php

declare(strict_types=1);

use Proma\Plugins\Treasury\TreasuryForecast as Forecast;
use Proma\Plugins\Treasury\TreasuryService as Treasury;

require dirname(__DIR__, 3) . '/app/helpers/functions.php';
require dirname(__DIR__) . '/src/TreasuryForecast.php';
require dirname(__DIR__) . '/src/TreasuryService.php';

$assert = static function (bool $valid, string $message): void {
    if (!$valid) {
        throw new RuntimeException($message);
    }
};
$assert(Treasury::money('۱۰۰۰۰') === 10000, 'Persian digit input');
$assert(Treasury::date(jdate('2026-12-18')) === '2026-12-18', 'Jalali round trip');
foreach (['2026-02-31', '1405/13/01', '1405/07/31'] as $date) {
    try {
        Treasury::date($date);
        throw new RuntimeException('Invalid date accepted: ' . $date);
    } catch (InvalidArgumentException $expected) {
    }
}
foreach (['1.5', '-5', '100000000000000'] as $amount) {
    try {
        Treasury::money($amount);
        throw new RuntimeException('Invalid amount accepted: ' . $amount);
    } catch (InvalidArgumentException $expected) {
    }
}

$start = '2026-12-18';
$scheduled = ['2026-12-22' => 100_000_000];
$plans = [['kind' => 'obligation', 'due_date' => '2026-12-21', 'remaining' => 60_000_000]];
$purchase = ['date' => '2026-12-20', 'amount' => 180_000_000];
$base = Forecast::project($start, 200_000_000, $scheduled, $plans, 0, 0, $purchase);
$assert(count($base['daily']) === 91, 'Thirteen weeks');
$assert(count(Forecast::periods($base['daily'], false)) === 13, 'Weekly buckets');
$assert($base['shortfall'] === '2026-12-21' && $base['minimum'] === -40_000_000 && $base['ending'] === 60_000_000, 'Synthetic store purchase scenario');
$delay = Forecast::project($start, 200_000_000, $scheduled, $plans, 21, 0, $purchase);
$assert($delay['daily']['2026-12-22']['in'] === 0 && $delay['daily']['2027-01-12']['in'] === 100_000_000, 'Delayed scenario');
$assert(Forecast::add(9_007_199_254_740_992, 1) === 9_007_199_254_740_993, 'No loss beyond floating-point precision');
try {
    Forecast::add(PHP_INT_MAX, 1);
    throw new RuntimeException('Expected overflow');
} catch (OverflowException $expected) {
}

echo "PROMA_TREASURY_DOMAIN_OK\n";
