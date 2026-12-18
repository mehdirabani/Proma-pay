<?php

declare(strict_types=1);

namespace Proma\Plugins\Treasury;

use DateTimeImmutable;
use InvalidArgumentException;
use Model;
use PortfolioRiskAnalyticsService;
use Throwable;

final class TreasuryService
{
    public static function money(string $value, bool $zero = false): int
    {
        $value = trim(\to_english_digits($value));
        if (!preg_match('/\A[0-9]{1,14}\z/', $value) || (!$zero && (int) $value === 0)) {
            throw new InvalidArgumentException('مبلغ را به تومان صحیح وارد کنید.');
        }
        return (int) $value;
    }

    public static function date(string $value): string
    {
        $value = trim(\to_english_digits($value));
        $date = \parse_jalali_date($value);
        $parsed = $date ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
        if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < '1900-01-01' || $date > '2199-12-31') {
            throw new InvalidArgumentException('تاریخ معتبر وارد کنید.');
        }
        if (str_contains($value, '/') && \to_english_digits(\jdate($date)) !== $value) {
            throw new InvalidArgumentException('تاریخ شمسی را به صورت چهار رقم سال، دو رقم ماه و دو رقم روز وارد کنید.');
        }
        return $date;
    }

    private static function label(array $input, string $key, int $max = 180): string
    {
        $value = trim($input[$key] ?? '');
        if ($value === '' || mb_strlen($value) > $max) {
            throw new InvalidArgumentException('عنوان یا شرح معتبر وارد کنید.');
        }
        return $value;
    }

    private static function id(array $input, string $key): ?int
    {
        $value = trim(\to_english_digits($input[$key] ?? ''));
        if ($value === '') {
            return null;
        }
        if (!preg_match('/\A[1-9][0-9]{0,15}\z/', $value)) {
            throw new InvalidArgumentException('شناسه معتبر وارد کنید.');
        }
        return (int) $value;
    }

    private static function requestKey(array $input): string
    {
        $key = $input['request_key'] ?? '';
        if (!preg_match('/\A[a-f0-9]{32}\z/', $key)) {
            throw new InvalidArgumentException('فرم را دوباره باز کنید.');
        }
        return $key;
    }

    public static function account(array $input, int $actor): void
    {
        $kind = $input['kind'] ?? '';
        $date = self::date($input['date'] ?? '');
        if (!in_array($kind, ['cash', 'bank'], true) || $date > date('Y-m-d')) {
            throw new InvalidArgumentException('نوع حساب و تاریخ مبنای معتبر انتخاب کنید.');
        }
        $name = self::label($input, 'title', 100);
        try {
            Model::execute('INSERT INTO plugin_treasury_accounts (name, kind, opening_toman, opening_date, actor_id)
                VALUES (?, ?, ?, ?, ?)', [$name, $kind, self::money($input['amount'] ?? '', true), $date, $actor]);
        } catch (\PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) {
                throw new InvalidArgumentException('حسابی با این نام وجود دارد.');
            }
            throw $error;
        }
    }

    public static function movement(array $input, int $actor): void
    {
        $from = self::id($input, 'from');
        $to = self::id($input, 'to');
        $payment = self::id($input, 'payment_id');
        $plan = self::id($input, 'plan_id');
        $date = self::date($input['date'] ?? '');
        $amount = self::money($input['amount'] ?? '');
        $memo = self::label($input, 'title');
        $key = self::requestKey($input);
        if ($from === $to || $date > date('Y-m-d') || ($from && $to && $plan) || ($payment && $from)) {
            throw new InvalidArgumentException('حساب‌ها، تاریخ و مرجع گردش را بررسی کنید.');
        }
        $hash = hash('sha256', json_encode([$from, $to, $payment, $plan, $date, $amount, $memo, $actor], JSON_THROW_ON_ERROR));

        self::transaction(static function () use ($from, $to, $payment, $plan, $date, $amount, $memo, $key, $hash, $actor): void {
            self::lockAccounts([$from, $to], $date);
            if (self::alreadyRecorded($key, $hash)) {
                return;
            }
            $source = $payment ? self::paymentSource($payment, $amount, $date) : null;
            if ($plan) {
                $row = Model::fetch('SELECT id, kind, amount_toman, cancelled_at FROM plugin_treasury_plans WHERE id = ? FOR UPDATE', [$plan]);
                if (!$row || $row['cancelled_at'] || ($row['kind'] === 'receipt') !== ($to !== null)) {
                    throw new InvalidArgumentException('برنامه با نوع گردش سازگار نیست یا لغو شده است.');
                }
                $settled = Model::fetch('SELECT COALESCE(SUM(CASE WHEN reversal_of IS NULL THEN amount_toman ELSE -CAST(amount_toman AS SIGNED) END), 0) AS total
                    FROM plugin_treasury_movements WHERE plan_id = ?', [$plan]);
                if ($amount > (int) $row['amount_toman'] - (int) $settled['total']) {
                    throw new InvalidArgumentException('مبلغ از ماندهٔ برنامه بیشتر است.');
                }
            }
            try {
                Model::execute('INSERT INTO plugin_treasury_movements
                    (request_key, request_hash, from_account, to_account, amount_toman, effective_date, memo, payment_source, payment_id, plan_id, actor_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$key, $hash, $from, $to, $amount, $date, $memo, $source, $payment, $plan, $actor]);
            } catch (\PDOException $error) {
                if (($error->errorInfo[1] ?? null) === 1062) {
                    if (self::alreadyRecorded($key, $hash)) {
                        return;
                    }
                    throw new InvalidArgumentException('این دریافت قبلاً با خزانه تطبیق داده شده است.');
                }
                throw $error;
            }
        });
    }

    public static function reverse(array $input, int $actor): void
    {
        $id = self::id($input, 'id');
        $key = self::requestKey($input);
        $date = self::date($input['date'] ?? '');
        $memo = self::label($input, 'title');
        $hash = hash('sha256', json_encode([$id, $date, $memo, $actor], JSON_THROW_ON_ERROR));
        self::transaction(static function () use ($id, $key, $date, $memo, $hash, $actor): void {
            // Resolve sides first, then acquire locks in the same order as posting.
            $original = Model::fetch('SELECT * FROM plugin_treasury_movements WHERE id = ?', [$id]);
            if (!$original || $original['reversal_of'] || $date < $original['effective_date'] || $date > date('Y-m-d')) {
                throw new InvalidArgumentException('گردش یا تاریخ ثبت معکوس معتبر نیست.');
            }
            self::lockAccounts([$original['to_account'], $original['from_account']], $date);
            if (self::alreadyRecorded($key, $hash)) {
                return;
            }
            if ($original['plan_id']) {
                Model::fetch('SELECT id FROM plugin_treasury_plans WHERE id = ? FOR UPDATE', [$original['plan_id']]);
            }
            if (Model::fetch('SELECT id FROM plugin_treasury_movements WHERE reversal_of = ? FOR UPDATE', [$id])) {
                throw new InvalidArgumentException('این گردش قبلاً معکوس شده است.');
            }
            Model::execute('INSERT INTO plugin_treasury_movements
                (request_key, request_hash, from_account, to_account, amount_toman, effective_date, memo, plan_id, reversal_of, actor_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$key, $hash, $original['to_account'], $original['from_account'],
                    $original['amount_toman'], $date, $memo, $original['plan_id'], $id, $actor]);
        });
    }

    public static function plan(array $input, int $actor): void
    {
        $kind = $input['kind'] ?? '';
        if (!in_array($kind, ['receipt', 'obligation', 'purchase'], true)) {
            throw new InvalidArgumentException('نوع برنامه معتبر نیست.');
        }
        Model::execute('INSERT INTO plugin_treasury_plans (request_key, title, kind, due_date, amount_toman, actor_id)
            VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id', [
                self::requestKey($input), self::label($input, 'title'), $kind,
                self::date($input['date'] ?? ''), self::money($input['amount'] ?? ''), $actor,
            ]);
    }

    public static function cancelPlan(array $input, int $actor): void
    {
        Model::execute('UPDATE plugin_treasury_plans SET cancelled_at = NOW(), cancelled_by = ?
            WHERE id = ? AND cancelled_at IS NULL', [$actor, self::id($input, 'id')]);
    }

    public static function snapshot(array $input, int $actor): void
    {
        $today = date('Y-m-d');
        $data = self::dashboard($today, self::money($input['reserve'] ?? '0', true), null, false);
        if (!$data['accounts'] || $data['schedule']['incomplete'] > 0) {
            throw new InvalidArgumentException('ابتدا حساب‌ها و پوشش اطلاعات اقساط را بررسی کنید.');
        }
        Model::execute('INSERT INTO plugin_treasury_snapshots (request_key, as_of, projection, actor_id)
            VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id', [
                self::requestKey($input), $today, json_encode($data['forecasts']['base']['daily'], JSON_THROW_ON_ERROR), $actor,
            ]);
    }

    public static function dashboard(string $today, int $reserve, ?array $purchase, bool $history = true, int $page = 1): array
    {
        return PortfolioRiskAnalyticsService::readOnlySnapshot(static function () use ($today, $reserve, $purchase, $history, $page): array {
            $accounts = Model::fetchAll('SELECT a.*, a.opening_toman + COALESCE(i.total, 0) - COALESCE(o.total, 0) AS balance
                FROM plugin_treasury_accounts a
                LEFT JOIN (SELECT to_account, SUM(amount_toman) AS total FROM plugin_treasury_movements
                    WHERE effective_date <= ? AND to_account IS NOT NULL GROUP BY to_account) i ON i.to_account = a.id
                LEFT JOIN (SELECT from_account, SUM(amount_toman) AS total FROM plugin_treasury_movements
                    WHERE effective_date <= ? AND from_account IS NOT NULL GROUP BY from_account) o ON o.from_account = a.id
                ORDER BY a.name LIMIT 501', [$today, $today]);
            if (count($accounts) > 500) {
                throw new \RuntimeException('Treasury account limit exceeded.');
            }
            $opening = 0;
            foreach ($accounts as $account) {
                $opening = TreasuryForecast::add($opening, self::databaseMoney($account['balance']));
            }
            $end = (new DateTimeImmutable($today))->modify('+' . (TreasuryForecast::DAYS - 1) . ' days')->format('Y-m-d');
            $plans = Model::fetchAll('SELECT p.*, p.amount_toman - COALESCE(m.settled, 0) AS remaining
                FROM plugin_treasury_plans p
                LEFT JOIN (SELECT plan_id, SUM(CASE WHEN reversal_of IS NULL THEN amount_toman ELSE -CAST(amount_toman AS SIGNED) END) AS settled
                    FROM plugin_treasury_movements WHERE plan_id IS NOT NULL AND effective_date <= ? GROUP BY plan_id) m ON m.plan_id = p.id
                WHERE p.cancelled_at IS NULL AND p.due_date <= ? AND p.amount_toman > COALESCE(m.settled, 0)
                ORDER BY p.due_date, p.id LIMIT 2001', [$today, $end]);
            if (count($plans) > 2000) {
                throw new \RuntimeException('Treasury open-plan limit exceeded.');
            }
            foreach ($plans as &$plan) {
                $plan['remaining'] = self::databaseMoney($plan['remaining']);
            }
            unset($plan);
            $schedule = PortfolioRiskAnalyticsService::treasurySchedule($today, $end);
            $forecasts = [];
            foreach (['optimistic' => 0, 'base' => 7, 'pessimistic' => 21] as $name => $delay) {
                $forecasts[$name] = TreasuryForecast::project($today, $opening, $schedule['scheduled'], $plans, $delay, $reserve, $purchase);
            }
            $offset = ($page - 1) * 25;
            $movements = $history ? Model::fetchAll('SELECT m.*, f.name AS from_name, t.name AS to_name, r.id AS reversed_by
                FROM plugin_treasury_movements m
                LEFT JOIN plugin_treasury_accounts f ON f.id = m.from_account
                LEFT JOIN plugin_treasury_accounts t ON t.id = m.to_account
                LEFT JOIN plugin_treasury_movements r ON r.reversal_of = m.id
                ORDER BY m.effective_date DESC, m.id DESC LIMIT 26 OFFSET ' . (int) $offset) : [];
            foreach ($movements as &$movement) {
                if ($movement['payment_id'] && !$movement['reversed_by']) {
                    $current = \TreasuryPaymentSource::confirmed((int) $movement['payment_id']);
                    $movement['source_review'] = !$current || $current['key'] !== $movement['payment_source']
                        || $current['amount'] !== self::databaseMoney($movement['amount_toman']);
                }
            }
            unset($movement);
            $variance = $history ? self::variance($today) : [];
            return compact('accounts', 'opening', 'plans', 'schedule', 'forecasts', 'movements', 'variance');
        });
    }

    private static function variance(string $today): array
    {
        $snapshot = Model::fetch('SELECT as_of, projection, created_at FROM plugin_treasury_snapshots ORDER BY id DESC LIMIT 1');
        if (!$snapshot) {
            return [];
        }
        $planned = json_decode($snapshot['projection'], true, 512, JSON_THROW_ON_ERROR);
        // The snapshot includes the recorded cash position for its creation day.
        $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
        $end = min($yesterday, array_key_last($planned));
        $actual = Model::fetchAll('SELECT m.effective_date,
            SUM(CASE WHEN IF(o.id IS NULL, m.from_account, o.from_account) IS NULL
                THEN IF(o.id IS NULL, CAST(m.amount_toman AS SIGNED), -CAST(m.amount_toman AS SIGNED)) ELSE 0 END) AS cash_in,
            SUM(CASE WHEN IF(o.id IS NULL, m.to_account, o.to_account) IS NULL
                THEN IF(o.id IS NULL, CAST(m.amount_toman AS SIGNED), -CAST(m.amount_toman AS SIGNED)) ELSE 0 END) AS cash_out
            FROM plugin_treasury_movements m LEFT JOIN plugin_treasury_movements o ON o.id = m.reversal_of
            WHERE (m.from_account IS NULL OR m.to_account IS NULL) AND m.effective_date > ? AND m.effective_date <= ?
            GROUP BY m.effective_date', [$snapshot['as_of'], $end]);
        $rows = [];
        foreach ($actual as $day) {
            $rows[$day['effective_date']] = ['in' => self::databaseMoney($day['cash_in']), 'out' => self::databaseMoney($day['cash_out'])];
        }
        foreach ($planned as $date => &$row) {
            if ($date <= $snapshot['as_of'] || $date > $end) {
                unset($planned[$date]);
                continue;
            }
            $row['actual_in'] = $rows[$date]['in'] ?? 0;
            $row['actual_out'] = $rows[$date]['out'] ?? 0;
        }
        unset($row);
        return ['created_at' => $snapshot['created_at'], 'days' => $planned];
    }

    private static function databaseMoney($value): int
    {
        $integer = filter_var((string) $value, FILTER_VALIDATE_INT);
        if ($integer === false || $integer === PHP_INT_MIN) {
            throw new \OverflowException('Treasury balance exceeds the supported range.');
        }
        return $integer;
    }

    private static function lockAccounts(array $accounts, string $date): void
    {
        sort($accounts, SORT_NUMERIC);
        foreach (array_filter($accounts) as $id) {
            $row = Model::fetch('SELECT opening_date FROM plugin_treasury_accounts WHERE id = ? FOR UPDATE', [$id]);
            if (!$row || $date < $row['opening_date']) {
                throw new InvalidArgumentException('تاریخ گردش باید در تاریخ مبنای حساب یا پس از آن باشد.');
            }
        }
    }

    private static function alreadyRecorded(string $key, string $hash): bool
    {
        $existing = Model::fetch('SELECT request_hash FROM plugin_treasury_movements WHERE request_key = ? FOR UPDATE', [$key]);
        if ($existing && !hash_equals($existing['request_hash'], $hash)) {
            throw new InvalidArgumentException('این فرم قبلاً برای ثبت گردش دیگری استفاده شده است.');
        }
        return (bool) $existing;
    }

    private static function paymentSource(int $id, int $amount, string $settledDate): string
    {
        $source = \TreasuryPaymentSource::confirmed($id);
        if (!$source || $source['amount'] !== $amount || $source['date'] > $settledDate) {
            throw new InvalidArgumentException('شناسه، مبلغ یا تاریخ با دریافت قطعی هسته سازگار نیست.');
        }
        return $source['key'];
    }

    private static function transaction(callable $work): void
    {
        for ($attempt = 1; ; $attempt++) {
            Model::begin();
            try {
                $work();
                Model::commit();
                return;
            } catch (Throwable $error) {
                Model::rollBack();
                if ($attempt === 3 || !($error instanceof \PDOException) || ($error->errorInfo[1] ?? null) !== 1213) {
                    throw $error;
                }
            }
        }
    }
}
