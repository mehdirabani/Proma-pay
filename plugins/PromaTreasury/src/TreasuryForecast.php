<?php

declare(strict_types=1);

namespace Proma\Plugins\Treasury;

use DateTimeImmutable;
use OverflowException;

final class TreasuryForecast
{
    public const DAYS = 91;

    public static function add(int $left, int $right): int
    {
        $sum = $left + $right;
        if (!is_int($sum) || $sum === PHP_INT_MIN) {
            throw new OverflowException('Treasury balance exceeds the supported range.');
        }
        return $sum;
    }

    public static function project(string $asOf, int $opening, array $scheduled, array $plans, int $delay, int $reserve, ?array $purchase = null): array
    {
        $day = new DateTimeImmutable($asOf);
        $flows = [];
        foreach ($scheduled as $date => $amount) {
            $expected = (new DateTimeImmutable($date))->modify("+{$delay} days")->format('Y-m-d');
            $flows[$expected]['in'] = self::add($flows[$expected]['in'] ?? 0, $amount);
        }
        if ($purchase !== null) {
            $plans[] = ['kind' => 'purchase', 'due_date' => $purchase['date'], 'remaining' => $purchase['amount']];
        }
        foreach ($plans as $plan) {
            $date = max($plan['due_date'], $asOf);
            $direction = $plan['kind'] === 'receipt' ? 'in' : 'out';
            $flows[$date][$direction] = self::add($flows[$date][$direction] ?? 0, $plan['remaining']);
        }
        $balance = $minimum = $opening;
        $shortfall = $opening < $reserve ? $asOf : null;
        $daily = [];
        for ($offset = 0; $offset < self::DAYS; $offset++, $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $in = $flows[$date]['in'] ?? 0;
            $out = $flows[$date]['out'] ?? 0;
            $balance = self::add($balance, $in - $out);
            $minimum = min($minimum, $balance);
            if ($balance < $reserve && $shortfall === null) {
                $shortfall = $date;
            }
            $daily[$date] = ['in' => $in, 'out' => $out, 'balance' => $balance];
        }

        return ['daily' => $daily, 'minimum' => $minimum, 'shortfall' => $shortfall, 'ending' => $balance];
    }

    public static function periods(array $daily, bool $monthly): array
    {
        $result = [];
        $first = new DateTimeImmutable(array_key_first($daily));
        foreach ($daily as $date => $flow) {
            $key = $monthly
                ? substr(\to_english_digits(\jdate($date)), 0, 7)
                : $first->modify('+' . (intdiv((int) $first->diff(new DateTimeImmutable($date))->days, 7) * 7) . ' days')->format('Y-m-d');
            $result[$key] ??= ['in' => 0, 'out' => 0];
            $result[$key]['in'] = self::add($result[$key]['in'], $flow['in']);
            $result[$key]['out'] = self::add($result[$key]['out'], $flow['out']);
            $result[$key]['balance'] = $flow['balance'];
        }

        return $result;
    }
}
