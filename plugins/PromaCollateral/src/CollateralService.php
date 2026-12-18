<?php

declare(strict_types=1);

namespace Proma\Plugins\Collateral;

use DateTimeImmutable;
use InvalidArgumentException;
use Model;
use SchemaGuard;
use Throwable;

final class CollateralService
{
    public const KINDS = ['cheque' => 'چک صیادی', 'promissory' => 'سفته', 'gold' => 'طلا', 'other' => 'سایر'];
    public const SAYAD = ['not_applicable' => 'نامرتبط', 'pending' => 'در انتظار ثبت', 'registered' => 'ثبت‌شده', 'confirmed' => 'تأیید ذی‌نفع'];
    public const EVENTS = [
        'created' => 'ثبت ضمانت و ارزش اولیه',
        'received' => 'دریافت اصل ضمانت',
        'moved' => 'انتقال محل نگهداری',
        'sayad_registered' => 'ثبت مدرک صیاد',
        'sayad_confirmed' => 'ثبت مدرک تأیید ذی‌نفع',
    ];
    public const PAGE_SIZE = 25;

    public static function listItems(string $queue, int $page): array
    {
        switch ($queue) {
            case 'incomplete':
                $where = "WHERE storage_location IS NULL OR sayad_status IN ('pending', 'registered')";
                break;
            case 'due':
                $where = 'WHERE due_on <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)';
                break;
            default:
                $where = '';
        }
        $order = $queue === 'due' ? 'due_on, id' : 'id DESC';
        $offset = (max(1, min(10000, $page)) - 1) * self::PAGE_SIZE;
        $limit = self::PAGE_SIZE + 1;
        return Model::fetchAll(
            "SELECT id, contract_id, kind, label, initial_toman, valued_on, due_on, storage_location, sayad_status
             FROM plugin_collateral_items $where ORDER BY $order LIMIT $limit OFFSET $offset"
        );
    }

    public static function sourceRows(string $source, int $page): array
    {
        $offset = (max(1, min(10000, $page)) - 1) * self::PAGE_SIZE;
        $limit = self::PAGE_SIZE + 1;
        if ($source === 'merchant') {
            if (!SchemaGuard::tableExists('merchant_cheque_guarantees')) {
                return [];
            }
            return Model::fetchAll(
                "SELECT id, contract_id, cheque_amount_rial, cheque_due_date, physical_status, sayad_status
                 FROM merchant_cheque_guarantees ORDER BY id DESC LIMIT $limit OFFSET $offset"
            );
        }
        return Model::fetchAll(
            "SELECT id, contract_id, guarantee_type, guarantee_count, guarantee_amount
             FROM contract_guarantees ORDER BY id DESC LIMIT $limit OFFSET $offset"
        );
    }

    public static function detail(string $id, int $historyPage): ?array
    {
        if (!self::positiveInteger($id)) {
            return null;
        }
        $row = Model::fetch('SELECT id, contract_id, kind, label, initial_toman, valued_on, due_on, storage_location,
                    sayad_status, (SELECT MAX(e.id) FROM plugin_collateral_events e WHERE e.item_id = i.id) AS last_event_id
             FROM plugin_collateral_items i WHERE i.id = ?', [$id]);
        if (!$row) {
            return null;
        }
        $offset = (max(1, min(10000, $historyPage)) - 1) * self::PAGE_SIZE;
        $limit = self::PAGE_SIZE + 1;
        $row['events'] = Model::fetchAll(
            "SELECT operation, actor_id, previous_location, next_location, reference, created_at
             FROM plugin_collateral_events WHERE item_id = ? ORDER BY id DESC LIMIT $limit OFFSET $offset", [$id]
        );
        return $row;
    }

    public static function create(array $input, int $actor): string
    {
        $key = self::requestKey($input);
        $contract = \to_english_digits(trim($input['contract_id'] ?? ''));
        $kind = $input['kind'] ?? '';
        if (!self::positiveInteger($contract) || !isset(self::KINDS[$kind])) {
            throw new InvalidArgumentException('شناسهٔ قرارداد و نوع ضمانت را بررسی کنید.');
        }
        $label = self::text($input, 'label', 100, 'عنوان ضمانت');
        $amount = self::money($input['initial_toman'] ?? '');
        $valuedOn = self::date($input['valued_on'] ?? '');
        if ($valuedOn > date('Y-m-d')) {
            throw new InvalidArgumentException('تاریخ ارزش‌گذاری نمی‌تواند در آینده باشد.');
        }
        $dueOn = trim($input['due_on'] ?? '') === '' ? null : self::date($input['due_on']);
        $sayad = $kind === 'cheque' ? 'pending' : 'not_applicable';
        $fields = [$contract, $kind, $label, $amount, $valuedOn, $dueOn, $sayad];
        $hash = self::fingerprint([$actor, ...$fields]);

        return self::transaction(static function () use ($contract, $key, $hash, $fields, $actor): string {
            $existing = Model::fetch('SELECT id, request_hash FROM plugin_collateral_items WHERE request_key = ?', [$key]);
            if ($existing) {
                self::checkRetry($existing, $hash);
                return (string) $existing['id'];
            }
            $owner = Model::fetch("SELECT id FROM contracts WHERE id = ? AND status NOT IN ('cancelled', 'deleted') FOR UPDATE", [$contract]);
            if (!$owner) {
                throw new InvalidArgumentException('قرارداد قابل ثبت یافت نشد.');
            }
            if (SchemaGuard::tableExists('merchant_contract_links') &&
                Model::fetch('SELECT contract_id FROM merchant_contract_links WHERE contract_id = ? LIMIT 1', [$contract])) {
                throw new InvalidArgumentException('ضمانت قرارداد فروشگاهی از مسیر ضمانت فروشندگان پیگیری می‌شود.');
            }
            Model::execute(
                'INSERT INTO plugin_collateral_items
                    (contract_id, kind, label, initial_toman, valued_on, due_on, sayad_status, request_key, request_hash)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id = id',
                [...$fields, $key, $hash]
            );
            $saved = Model::fetch('SELECT id, request_hash FROM plugin_collateral_items WHERE request_key = ? FOR UPDATE', [$key]);
            self::checkRetry($saved, $hash);
            $id = (string) $saved['id'];
            $event = Model::fetch('SELECT id FROM plugin_collateral_events WHERE item_id = ? AND request_key = ? FOR UPDATE', [$id, $key]);
            if (!$event) {
                self::appendEvent($id, 'created', $actor, null, null, null, $key, $hash);
            }
            return $id;
        });
    }

    public static function update(string $id, array $input, int $actor): void
    {
        $key = self::requestKey($input);
        $operation = $input['operation'] ?? '';
        $expected = $input['last_event_id'] ?? '';
        if (!isset(self::EVENTS[$operation]) || $operation === 'created' || !self::positiveInteger($id) || !self::positiveInteger($expected)) {
            throw new InvalidArgumentException('عملیات ضمانت معتبر نیست.');
        }
        $physical = in_array($operation, ['received', 'moved'], true);
        $location = $physical ? self::text($input, 'location', 120, 'محل نگهداری') : null;
        $reference = self::text($input, 'reference', 120, 'ارجاع رسید یا مدرک');
        $hash = self::fingerprint([$actor, $operation, $expected, $location, $reference]);

        self::transaction(static function () use ($id, $key, $operation, $actor, $expected, $physical, $location, $reference, $hash): void {
            $item = Model::fetch('SELECT storage_location, sayad_status FROM plugin_collateral_items WHERE id = ? FOR UPDATE', [$id]);
            if (!$item) {
                throw new InvalidArgumentException('ضمانت یافت نشد.');
            }
            $existing = Model::fetch('SELECT request_hash FROM plugin_collateral_events WHERE item_id = ? AND request_key = ?', [$id, $key]);
            if ($existing) {
                self::checkRetry($existing, $hash);
                return;
            }
            $last = Model::fetch('SELECT id FROM plugin_collateral_events WHERE item_id = ? ORDER BY id DESC LIMIT 1', [$id]);
            if ((string) ($last['id'] ?? '') !== $expected) {
                throw new InvalidArgumentException('سوابق ضمانت تغییر کرده است. وضعیت تازه را بررسی کنید.');
            }
            $previous = $item['storage_location'];
            if ($physical) {
                if (($operation === 'received' && $previous !== null)
                    || ($operation === 'moved' && ($previous === null || $previous === $location))) {
                    throw new InvalidArgumentException('وضعیت فعلی نگهداری با این عملیات سازگار نیست.');
                }
                Model::execute('UPDATE plugin_collateral_items SET storage_location = ? WHERE id = ?', [$location, $id]);
            } else {
                $confirm = $operation === 'sayad_confirmed';
                if ($item['sayad_status'] !== ($confirm ? 'registered' : 'pending')) {
                    throw new InvalidArgumentException('وضعیت فعلی صیاد با این عملیات سازگار نیست.');
                }
                Model::execute('UPDATE plugin_collateral_items SET sayad_status = ? WHERE id = ?', [$confirm ? 'confirmed' : 'registered', $id]);
            }
            self::appendEvent($id, $operation, $actor, $physical ? $previous : null, $location, $reference, $key, $hash);
        });
    }

    public static function money(string $amount): string
    {
        $amount = trim(\to_english_digits($amount));
        $canonical = ltrim($amount, '0');
        if (!preg_match('/\A[0-9]{1,15}\z/', $amount) || $canonical === '') {
            throw new InvalidArgumentException('ارزش اولیه را به تومان صحیح و بدون جداکننده وارد کنید.');
        }
        return $canonical;
    }

    public static function date(string $date): string
    {
        $date = trim(\to_english_digits($date));
        if (!preg_match('/\A(1[34][0-9]{2})\/([0-9]{2})\/([0-9]{2})\z/', $date, $parts)) {
            throw new InvalidArgumentException('تاریخ شمسی را به صورت ۱۴۰۵/۰۹/۲۷ وارد کنید.');
        }
        [, $year, $month, $day] = $parts;
        $value = null;
        if ((int) $month >= 1 && (int) $month <= 12 && (int) $day >= 1 && (int) $day <= 31) {
            [$gy, $gm, $gd] = \jalali_to_gregorian((int) $year, (int) $month, (int) $day);
            if (checkdate($gm, $gd, $gy) && \gregorian_to_jalali($gy, $gm, $gd) === [(int) $year, (int) $month, (int) $day]) {
                $value = new DateTimeImmutable(sprintf('%04d-%02d-%02d', $gy, $gm, $gd));
            }
        }
        if (!$value) {
            throw new InvalidArgumentException('تاریخ شمسی معتبر نیست.');
        }
        return $value->format('Y-m-d');
    }

    private static function positiveInteger(string $value): bool
    {
        return preg_match('/\A[1-9][0-9]{0,18}\z/', $value) === 1;
    }

    private static function text(array $input, string $key, int $limit, string $label): string
    {
        $value = trim($input[$key] ?? '');
        if ($value === '' || !preg_match('/\A[^\p{Cc}]{1,' . $limit . '}\z/u', $value)) {
            throw new InvalidArgumentException($label . ' را بررسی کنید.');
        }
        return $value;
    }

    private static function requestKey(array $input): string
    {
        $key = $input['request_key'] ?? '';
        if (!preg_match('/\A[0-9a-f]{32}\z/', $key)) {
            throw new InvalidArgumentException('شناسهٔ درخواست معتبر نیست. صفحه را دوباره بارگیری کنید.');
        }
        return $key;
    }

    private static function fingerprint(array $value): string
    {
        return hash('sha256', json_encode($value, JSON_THROW_ON_ERROR));
    }

    private static function checkRetry(array $saved, string $hash): void
    {
        if (!hash_equals($saved['request_hash'], $hash)) {
            throw new InvalidArgumentException('این شناسهٔ درخواست قبلاً با اطلاعات دیگری ثبت شده است.');
        }
    }

    private static function appendEvent(string $id, string $operation, int $actor, ?string $previous, ?string $next, ?string $reference, string $key, string $hash): void
    {
        Model::execute(
            'INSERT INTO plugin_collateral_events
                (item_id, operation, actor_id, previous_location, next_location, reference, request_key, request_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [$id, $operation, $actor, $previous, $next, $reference, $key, $hash]
        );
    }

    private static function transaction(callable $work)
    {
        Model::begin();
        try {
            $result = $work();
            Model::commit();
            return $result;
        } catch (Throwable $error) {
            Model::rollBack();
            throw $error;
        }
    }
}
