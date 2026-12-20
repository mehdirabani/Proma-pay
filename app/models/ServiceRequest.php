<?php

final class ServiceRequest extends Model
{
    private const PAGE_SIZE = 25;
    private const HOURLY_LIMIT = 5;

    public const LABELS = [
        'submitted' => 'ثبت‌شده',
        'under_review' => 'در حال بررسی',
        'awaiting_customer' => 'نیازمند پاسخ مشتری',
        'completed' => 'انجام‌شده',
        'cancelled' => 'لغوشده',
        'archived' => 'بایگانی‌شده',
    ];

    private const CUSTOMER_TRANSITIONS = [
        'submitted' => ['cancelled', 'archived'],
        'awaiting_customer' => ['submitted', 'cancelled'],
        'completed' => ['archived'],
        'cancelled' => ['archived'],
    ];

    private const ADMIN_TRANSITIONS = [
        'submitted' => ['under_review', 'archived'],
        'under_review' => ['awaiting_customer', 'completed', 'archived'],
        'awaiting_customer' => ['archived'],
        'completed' => ['archived'],
        'cancelled' => ['archived'],
    ];

    public static function available(): bool
    {
        return SchemaGuard::tableExists('service_requests') && SchemaGuard::tableExists('service_request_events');
    }

    public static function allowed(string $status, bool $admin): array
    {
        return ($admin ? self::ADMIN_TRANSITIONS : self::CUSTOMER_TRANSITIONS)[$status] ?? [];
    }

    public static function listing(?int $customer, int $before, string $status = '', string $reference = ''): array
    {
        $conditions = [];
        if ($customer !== null || $status === '') {
            $conditions[] = "status <> 'archived'";
        }
        $params = [];
        if ($customer !== null) {
            $conditions[] = 'customer_id = ?';
            $params[] = $customer;
        }
        if ($status !== '') {
            $conditions[] = 'status = ?';
            $params[] = $status;
        }
        if ($reference !== '') {
            $conditions[] = 'reference = ?';
            $params[] = $reference;
        }
        if ($before !== 0) {
            $conditions[] = 'id < ?';
            $params[] = $before;
        }
        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';
        $rows = self::fetchAll(
            "SELECT id, reference, subject, status, updated_at FROM service_requests
             {$where} ORDER BY id DESC LIMIT " . (self::PAGE_SIZE + 1),
            $params
        );
        $hasMore = count($rows) > self::PAGE_SIZE;
        $rows = array_slice($rows, 0, self::PAGE_SIZE);
        return ['rows' => $rows, 'next' => $hasMore ? (int) end($rows)['id'] : null];
    }

    public static function detail(string $reference, ?int $customer, int $after = 0): array
    {
        $request = self::find($reference, $customer);
        if (!$request) {
            throw new HttpException(404);
        }
        $events = self::fetchAll(
            'SELECT id, status, message, created_at FROM service_request_events
             WHERE request_id = ? AND id > ? ORDER BY id LIMIT ' . (self::PAGE_SIZE + 1),
            [$request['id'], $after]
        );
        $hasMore = count($events) > self::PAGE_SIZE;
        $events = array_slice($events, 0, self::PAGE_SIZE);
        return ['request' => $request, 'events' => $events, 'next' => $hasMore ? (int) end($events)['id'] : null];
    }

    public static function submit(int $customer, $key, $subject, $message): string
    {
        if (!is_string($key) || !preg_match('/\A[0-9a-f]{32}\z/', $key)) {
            throw new HttpException(422, 'فرم ثبت درخواست را دوباره باز کنید.');
        }
        $subject = self::validateText($subject, 160);
        $message = self::validateText($message, 3000);

        return self::atomic(static function () use ($customer, $key, $subject, $message) {
            // Serialize submission and the rate limit for this customer.
            $user = self::fetch("SELECT id FROM users WHERE id = ? AND role = 'customer' AND status = 'active' AND archived_at IS NULL FOR UPDATE", [$customer]);
            if (!$user) {
                throw new HttpException(403);
            }
            $existing = self::fetch(
                'SELECT r.reference, r.subject, r.status, e.message FROM service_requests r
                 JOIN service_request_events e ON e.id = (
                    SELECT MIN(id) FROM service_request_events WHERE request_id = r.id
                 ) WHERE r.customer_id = ? AND r.submission_key = ?',
                [$customer, $key]
            );
            if ($existing) {
                if ($existing['status'] === 'archived') {
                    throw new HttpException(409, 'این درخواست بایگانی شده است. برای ثبت درخواست تازه، فرم را دوباره باز کنید.');
                }
                if ($existing['subject'] !== $subject || $existing['message'] !== $message) {
                    throw new HttpException(409, 'این فرم قبلاً برای درخواست دیگری استفاده شده است.');
                }
                return $existing['reference'];
            }
            $recent = self::fetch(
                'SELECT COUNT(*) AS total FROM service_requests WHERE customer_id = ? AND created_at >= NOW() - INTERVAL 1 HOUR',
                [$customer]
            );
            if ((int) $recent['total'] >= self::HOURLY_LIMIT) {
                throw new HttpException(429, 'سقف ثبت درخواست در یک ساعت تکمیل شده است.');
            }
            $reference = bin2hex(random_bytes(12));
            self::execute(
                "INSERT INTO service_requests (reference, customer_id, type, status, subject, submission_key, created_at, updated_at)
                 VALUES (?, ?, 'support', 'submitted', ?, ?, NOW(), NOW())",
                [$reference, $customer, $subject, $key]
            );
            self::recordEvent((int) self::db()->lastInsertId(), $customer, 'submitted', $message);
            return $reference;
        });
    }

    public static function transition(string $reference, int $actor, bool $admin, $target, $expectedEvent, $message): void
    {
        if (!is_string($target) || !isset(self::LABELS[$target]) || !is_string($expectedEvent)
            || !ctype_digit($expectedEvent) || (int) $expectedEvent < 1) {
            throw new HttpException(422, 'وضعیت درخواست معتبر نیست.');
        }
        $message = $target === 'archived' ? '' : self::validateText($message, 3000, in_array($target, ['cancelled', 'under_review'], true));

        self::atomic(static function () use ($reference, $actor, $admin, $target, $expectedEvent, $message) {
            $request = self::find($reference, $admin ? null : $actor, true);
            if (!$request) {
                throw new HttpException(404);
            }
            $latest = self::fetch(
                'SELECT id FROM service_request_events WHERE request_id = ? ORDER BY id DESC LIMIT 1',
                [$request['id']]
            );
            if ((int) $latest['id'] !== (int) $expectedEvent || !in_array($target, self::allowed($request['status'], $admin), true)) {
                throw new HttpException(409, 'وضعیت درخواست تغییر کرده است. صفحه را دوباره باز کنید.');
            }
            self::execute('UPDATE service_requests SET status = ?, updated_at = NOW() WHERE id = ?', [$target, $request['id']]);
            self::recordEvent((int) $request['id'], $actor, $target, $message);
        });
    }

    private static function find(string $reference, ?int $customer, bool $lock = false): ?array
    {
        if (!preg_match('/\A[0-9a-f]{24}\z/', $reference)) {
            return null;
        }
        $scope = $customer === null ? '' : " AND customer_id = ? AND status <> 'archived'";
        $params = $customer === null ? [$reference] : [$reference, $customer];
        $suffix = $lock ? ' FOR UPDATE' : '';
        return self::fetch(
            "SELECT id, reference, subject, status, created_at,
               (SELECT MAX(id) FROM service_request_events WHERE request_id = r.id) AS latest_event
             FROM service_requests r WHERE reference = ?{$scope}{$suffix}",
            $params
        );
    }

    private static function validateText($text, int $maxLength, bool $optional = false): string
    {
        $text = is_string($text) ? trim($text) : null;
        if ($text === null || (!$optional && $text === '') || strlen($text) > 4 * $maxLength
            || preg_match('/\A.{0,' . $maxLength . '}\z/us', $text) !== 1) {
            throw new HttpException(422, 'متن را در محدودهٔ مجاز وارد کنید.');
        }
        return $text;
    }

    private static function recordEvent(int $request, int $actor, string $status, string $message): void
    {
        self::execute(
            'INSERT INTO service_request_events (request_id, actor_id, status, message, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$request, $actor, $status, $message]
        );
    }

    private static function atomic(callable $work)
    {
        $db = self::db();
        $db->beginTransaction();
        try {
            $result = $work();
            $db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }
}
