<?php

class Contract extends Model
{
    protected static $schemaReady = false;
    private static $approvedScheduleSyncAmendmentId = null;

    public static function ensureSchema()
    {
        if (self::$schemaReady) {
            return;
        }
        // Contract schema is provisioned by installation and migrations, never by a page request.
        self::$schemaReady = true;
    }

    public static function all($filters = [])
    {
        self::ensureSchema();
        $params = [];
        $where = self::listWhere($filters, $params);
        $sql = "SELECT c.*, u.full_name AS customer_name, u.mobile, u.national_id, u.secondary_phone, u.avatar_key, u.avatar_path, u.avatar_version,
                op.full_name AS operator_name,
                (SELECT COUNT(*) FROM legal_cases lc WHERE lc.contract_id = c.id AND lc.status NOT IN ('closed', 'archived') AND lc.archived_at IS NULL) AS legal_case_count
                FROM contracts c
                JOIN users u ON u.id = c.customer_id
                LEFT JOIN users op ON op.id = c.assigned_operator_id"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY c.id DESC';
        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . max(1, min(100, (int) $filters['limit']));
        }
        return self::fetchAll($sql, $params);
    }

    public static function paginated(array $filters = [])
    {
        self::ensureSchema();
        $params = [];
        $where = self::listWhere($filters, $params);
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        // The users join is only necessary when a search predicate refers to
        // customer fields. Avoiding it on normal page navigation keeps the
        // count query inexpensive on shared MySQL instances.
        $countJoin = !empty($filters['search']) ? ' JOIN users u ON u.id = c.customer_id' : '';
        $count = self::fetch(
            "SELECT COUNT(*) AS total
             FROM contracts c
             {$countJoin}
             {$whereSql}",
            $params
        );
        $total = (int) ($count['total'] ?? 0);
        $perPage = max(6, min(60, (int) ($filters['per_page'] ?? 24)));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $offset = ($page - 1) * $perPage;
        $rows = self::fetchAll(
            "SELECT c.*, u.full_name AS customer_name, u.mobile, u.national_id, u.secondary_phone, u.avatar_key, u.avatar_path, u.avatar_version,
             op.full_name AS operator_name,
             (SELECT COUNT(*) FROM legal_cases lc WHERE lc.contract_id = c.id AND lc.status NOT IN ('closed', 'archived') AND lc.archived_at IS NULL) AS legal_case_count
             FROM contracts c
             JOIN users u ON u.id = c.customer_id
             LEFT JOIN users op ON op.id = c.assigned_operator_id
             {$whereSql}
             ORDER BY c.id DESC
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );
        return [
            'items' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    /**
     * Return only the minimum contract identity needed by a guarantor portal.
     * A guarantor must not inherit the contract owner's customer, payment, or
     * financial data through the general-purpose contract listing query.
     */
    public static function guaranteedForCustomer(int $customerId, string $query = '', int $page = 1, int $perPage = 24): array
    {
        self::ensureSchema();
        if ($customerId <= 0) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'pages' => 1, 'per_page' => max(6, min(60, $perPage))];
        }

        $query = trim(to_english_digits($query));
        $params = [$customerId];
        $searchSql = '';
        if ($query !== '') {
            $escapedQuery = strtr($query, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $searchSql = " AND c.contract_number LIKE ? ESCAPE '!'";
            $params[] = '%' . $escapedQuery . '%';
        }

        $count = self::fetch(
            "SELECT COUNT(*) AS total
             FROM contracts c
             WHERE EXISTS (
                SELECT 1 FROM contract_guarantors cg
                WHERE cg.contract_id = c.id AND cg.guarantor_id = ?
             ){$searchSql}",
            $params
        );
        $total = (int) ($count['total'] ?? 0);
        $perPage = max(6, min(60, $perPage));
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, $page));
        $offset = ($page - 1) * $perPage;

        return [
            'items' => self::fetchAll(
                "SELECT c.contract_number, c.status
                 FROM contracts c
                 WHERE EXISTS (
                    SELECT 1 FROM contract_guarantors cg
                    WHERE cg.contract_id = c.id AND cg.guarantor_id = ?
                 ){$searchSql}
                 ORDER BY c.id DESC
                 LIMIT {$perPage} OFFSET {$offset}",
                $params
            ),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'per_page' => $perPage,
        ];
    }

    protected static function listWhere(array $filters, array &$params)
    {
        $where = [];
        if (!empty($filters['customer_id'])) {
            $where[] = 'c.customer_id = ?';
            $params[] = (int) $filters['customer_id'];
        }
        if (!empty($filters['guarantor_id'])) {
            $where[] = 'EXISTS (SELECT 1 FROM contract_guarantors cg WHERE cg.contract_id = c.id AND cg.guarantor_id = ?)';
            $params[] = (int) $filters['guarantor_id'];
        }
        if (!empty($filters['operator_id'])) {
            $where[] = 'c.assigned_operator_id = ?';
            $params[] = (int) $filters['operator_id'];
        }
        if (!empty($filters['search'])) {
            $query = trim(to_english_digits((string) $filters['search']));
            $needle = '%' . $query . '%';
            $where[] = '(c.contract_number LIKE ? OR u.full_name LIKE ? OR u.national_id LIKE ? OR u.mobile LIKE ? OR u.secondary_phone LIKE ?
                OR EXISTS (SELECT 1 FROM contract_items ci WHERE ci.contract_id = c.id AND (ci.imei_1 = ? OR ci.imei_2 = ?)))';
            array_push($params, $needle, $needle, $needle, $needle, $needle, $query, $query);
        }
        return $where;
    }

    public static function find($id)
    {
        self::ensureSchema();
        return self::fetch(
            "SELECT c.*, u.full_name AS customer_name, u.father_name AS customer_father_name,
             u.issued_from AS customer_issued_from, u.mobile, u.national_id, u.secondary_phone,
             u.address AS customer_address
             FROM contracts c JOIN users u ON u.id = c.customer_id WHERE c.id = ?",
            [(int) $id]
        );
    }

    public static function guarantors($contractId)
    {
        return self::fetchAll(
            'SELECT u.* FROM contract_guarantors cg JOIN users u ON u.id = cg.guarantor_id WHERE cg.contract_id = ? ORDER BY u.full_name',
            [(int) $contractId]
        );
    }

    /**
     * Fetch guarantors for a page of contracts in one query. Contract list
     * pages render several dialogs per row, so per-contract lookups easily
     * exhaust the small PHP/MySQL worker pools common on shared hosting.
     */
    public static function guarantorsForContracts(array $contractIds)
    {
        $contractIds = array_values(array_unique(array_filter(array_map('intval', $contractIds))));
        if (!$contractIds) {
            return [];
        }

        $result = array_fill_keys($contractIds, []);
        $placeholders = implode(',', array_fill(0, count($contractIds), '?'));
        $rows = self::fetchAll(
            "SELECT cg.contract_id, u.*
             FROM contract_guarantors cg
             JOIN users u ON u.id = cg.guarantor_id
             WHERE cg.contract_id IN ({$placeholders})
             ORDER BY cg.contract_id ASC, u.full_name ASC",
            $contractIds
        );
        foreach ($rows as $row) {
            $result[(int) $row['contract_id']][] = $row;
        }
        return $result;
    }

    public static function guarantorPeople($contractId)
    {
        if (class_exists('ContractDocument')) {
            ContractDocument::ensureSchema();
        }
        return self::fetchAll(
            'SELECT full_name, mobile, relationship FROM contract_guarantor_people WHERE contract_id = ? AND mobile IS NOT NULL AND mobile != "" ORDER BY full_name',
            [(int) $contractId]
        );
    }

    public static function guarantorContacts($contractId)
    {
        $contacts = [];
        foreach (self::guarantors((int) $contractId) as $user) {
            if (!empty($user['mobile'])) {
                $contacts[] = ['full_name' => $user['full_name'], 'mobile' => $user['mobile'], 'relationship' => 'ضامن'];
            }
            if (!empty($user['secondary_phone'])) {
                $contacts[] = ['full_name' => $user['full_name'], 'mobile' => $user['secondary_phone'], 'relationship' => 'شماره دوم ضامن'];
            }
        }
        foreach (self::guarantorPeople((int) $contractId) as $person) {
            $contacts[] = $person;
        }
        return $contacts;
    }

    /**
     * Build a contact directory for the contracts visible on one list page.
     *
     * This deliberately uses three bounded queries instead of calling
     * guarantors() for every displayed record. Shared hosting installations
     * have small PHP/MySQL worker pools and an N+1 lookup here made opening a
     * follow-up queue unnecessarily expensive.
     */
    public static function contactDirectoryForContracts(array $contractIds, bool $includeGuarantors = true): array
    {
        self::ensureSchema();
        $contractIds = array_values(array_unique(array_filter(array_map('intval', $contractIds))));
        if (!$contractIds) {
            return [];
        }

        if ($includeGuarantors && class_exists('ContractDocument')) {
            ContractDocument::ensureSchema();
        }

        $directory = array_fill_keys($contractIds, []);
        $placeholders = implode(',', array_fill(0, count($contractIds), '?'));
        $add = static function (int $contractId, string $name, string $phone, string $relationship) use (&$directory): void {
            $phone = trim(to_english_digits($phone));
            if ($phone === '' || !isset($directory[$contractId])) {
                return;
            }
            foreach ($directory[$contractId] as $existing) {
                if (($existing['phone'] ?? '') === $phone) {
                    return;
                }
            }
            $directory[$contractId][] = [
                'name' => trim($name) ?: 'بدون نام',
                'phone' => $phone,
                'relationship' => trim($relationship) ?: 'تماس',
            ];
        };

        $customers = self::fetchAll(
            "SELECT c.id AS contract_id, u.full_name, u.mobile, u.secondary_phone
             FROM contracts c JOIN users u ON u.id = c.customer_id
             WHERE c.id IN ({$placeholders})",
            $contractIds
        );
        foreach ($customers as $customer) {
            $contractId = (int) $customer['contract_id'];
            $add($contractId, (string) $customer['full_name'], (string) ($customer['mobile'] ?? ''), 'مشتری');
            $add($contractId, (string) $customer['full_name'], (string) ($customer['secondary_phone'] ?? ''), 'شماره دوم مشتری');
        }

        if (!$includeGuarantors) {
            return $directory;
        }

        $guarantors = self::fetchAll(
            "SELECT cg.contract_id, u.full_name, u.mobile, u.secondary_phone
             FROM contract_guarantors cg JOIN users u ON u.id = cg.guarantor_id
             WHERE cg.contract_id IN ({$placeholders})
             ORDER BY cg.contract_id ASC, u.full_name ASC",
            $contractIds
        );
        foreach ($guarantors as $guarantor) {
            $contractId = (int) $guarantor['contract_id'];
            $add($contractId, (string) $guarantor['full_name'], (string) ($guarantor['mobile'] ?? ''), 'ضامن');
            $add($contractId, (string) $guarantor['full_name'], (string) ($guarantor['secondary_phone'] ?? ''), 'شماره دوم ضامن');
        }

        $people = self::fetchAll(
            "SELECT contract_id, full_name, mobile, relationship
             FROM contract_guarantor_people
             WHERE contract_id IN ({$placeholders}) AND mobile IS NOT NULL AND mobile != ''
             ORDER BY contract_id ASC, full_name ASC",
            $contractIds
        );
        foreach ($people as $person) {
            $add((int) $person['contract_id'], (string) $person['full_name'], (string) $person['mobile'], (string) ($person['relationship'] ?? 'ضامن'));
        }

        return $directory;
    }

    public static function search($query, $limit = 12, array $filters = [])
    {
        self::ensureSchema();
        $query = trim(to_english_digits((string) $query));
        if (mb_strlen($query, 'UTF-8') < 2) {
            return [];
        }
        $needle = '%' . $query . '%';
        $params = ['cancelled', $needle, $needle, $needle, $needle, $needle, $query, $query];
        $where = [
            'c.status != ?',
            '(c.contract_number LIKE ? OR u.full_name LIKE ? OR u.national_id LIKE ? OR u.mobile LIKE ? OR u.secondary_phone LIKE ?
                OR EXISTS (SELECT 1 FROM contract_items ci WHERE ci.contract_id = c.id AND (ci.imei_1 = ? OR ci.imei_2 = ?)))',
        ];
        if (!empty($filters['operator_id'])) {
            $where[] = 'c.assigned_operator_id = ?';
            $params[] = (int) $filters['operator_id'];
        }
        if (!empty($filters['eligible_legal'])) {
            $where[] = "EXISTS (
                SELECT 1 FROM installments i
                WHERE i.contract_id = c.id
                AND i.status NOT IN ('paid', 'cancelled')
                AND i.due_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            )";
        }
        if (!empty($filters['without_open_legal_case'])) {
            $where[] = "NOT EXISTS (
                SELECT 1 FROM legal_cases lc
                WHERE lc.contract_id = c.id AND lc.status NOT IN ('closed', 'archived') AND lc.archived_at IS NULL
            )";
        }
        $limit = max(1, min(25, (int) $limit));
        return self::fetchAll(
            "SELECT c.id, c.contract_number, c.status, c.assigned_operator_id,
                    u.full_name AS customer_name, u.mobile, u.national_id,
                    op.full_name AS operator_name
             FROM contracts c
             JOIN users u ON u.id = c.customer_id
             LEFT JOIN users op ON op.id = c.assigned_operator_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY c.id DESC
             LIMIT {$limit}",
            $params
        );
    }

    public static function installmentStats($contractId)
    {
        return self::fetch(
            "SELECT COUNT(*) AS total,
             SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid,
             SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
             SUM(CASE WHEN status NOT IN ('paid', 'cancelled') THEN 1 ELSE 0 END) AS active_remaining,
             SUM(CASE WHEN status NOT IN ('paid', 'cancelled') AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue,
             COALESCE(SUM(CASE WHEN status NOT IN ('paid', 'cancelled') THEN GREATEST(base_amount - paid_amount, 0) ELSE 0 END),0) AS outstanding
             FROM installments
             WHERE contract_id = ?",
            [(int) $contractId]
        ) ?: ['total' => 0, 'paid' => 0, 'cancelled' => 0, 'active_remaining' => 0, 'overdue' => 0, 'outstanding' => 0];
    }

    /**
     * Aggregated counterpart of installmentStats() for contract index pages.
     * This prevents one aggregate query per visible card.
     */
    public static function installmentStatsForContracts(array $contractIds)
    {
        $contractIds = array_values(array_unique(array_filter(array_map('intval', $contractIds))));
        if (!$contractIds) {
            return [];
        }

        $empty = [
            'total' => 0,
            'paid' => 0,
            'cancelled' => 0,
            'active_remaining' => 0,
            'overdue' => 0,
            'outstanding' => 0,
        ];
        $result = [];
        foreach ($contractIds as $contractId) {
            $result[$contractId] = $empty;
        }

        $placeholders = implode(',', array_fill(0, count($contractIds), '?'));
        $rows = self::fetchAll(
            "SELECT contract_id,
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) AS paid,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled,
                    SUM(CASE WHEN status NOT IN ('paid', 'cancelled') THEN 1 ELSE 0 END) AS active_remaining,
                    SUM(CASE WHEN status NOT IN ('paid', 'cancelled') AND due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue,
                    COALESCE(SUM(CASE WHEN status NOT IN ('paid', 'cancelled') THEN GREATEST(base_amount - paid_amount, 0) ELSE 0 END), 0) AS outstanding
             FROM installments
             WHERE contract_id IN ({$placeholders})
             GROUP BY contract_id",
            $contractIds
        );
        foreach ($rows as $row) {
            $contractId = (int) $row['contract_id'];
            $result[$contractId] = [
                'total' => (int) ($row['total'] ?? 0),
                'paid' => (int) ($row['paid'] ?? 0),
                'cancelled' => (int) ($row['cancelled'] ?? 0),
                'active_remaining' => (int) ($row['active_remaining'] ?? 0),
                'overdue' => (int) ($row['overdue'] ?? 0),
                'outstanding' => normalize_money($row['outstanding'] ?? 0),
            ];
        }
        return $result;
    }

    public static function cancellationSummary($contractId)
    {
        $contractId = (int) $contractId;
        $installments = self::fetch(
            "SELECT COUNT(*) AS total_installments,
                    SUM(CASE WHEN status NOT IN ('paid', 'cancelled') THEN 1 ELSE 0 END) AS active_installments,
                    SUM(CASE WHEN status = 'paid' OR paid_amount > 0 THEN 1 ELSE 0 END) AS paid_installments,
                    SUM(CASE WHEN due_date < CURDATE() AND status NOT IN ('paid', 'cancelled') AND GREATEST(base_amount - paid_amount, 0) > 0 THEN 1 ELSE 0 END) AS overdue_installments,
                    COALESCE(SUM(CASE WHEN status NOT IN ('paid', 'cancelled') THEN GREATEST(base_amount - paid_amount, 0) ELSE 0 END), 0) AS outstanding_amount
             FROM installments
             WHERE contract_id = ?",
            [$contractId]
        ) ?: [];
        $payments = self::fetch(
            "SELECT COUNT(*) AS confirmed_payment_count, COALESCE(SUM(amount), 0) AS confirmed_payment_amount
             FROM payments
             WHERE contract_id = ? AND status = 'paid' AND COALESCE(is_corrected, 0) = 0",
            [$contractId]
        ) ?: [];
        $legalCaseCount = (int) (self::fetch('SELECT COUNT(*) AS total FROM legal_cases WHERE contract_id = ?', [$contractId])['total'] ?? 0);
        $documentCount = self::contractDependencyCount('generated_contract_documents', $contractId)
            + self::contractDependencyCount('contract_document_versions', $contractId);
        $accountingCount = self::contractDependencyCount('plugin_accounting_sales', $contractId)
            + self::contractDependencyCount('plugin_accounting_commissions', $contractId)
            + self::contractDependencyCount('accounting_ledger_entries', $contractId);
        return [
            'total_installments' => (int) ($installments['total_installments'] ?? 0),
            'active_installments' => (int) ($installments['active_installments'] ?? 0),
            'paid_installments' => (int) ($installments['paid_installments'] ?? 0),
            'overdue_installments' => (int) ($installments['overdue_installments'] ?? 0),
            'outstanding_amount' => normalize_money($installments['outstanding_amount'] ?? 0),
            'confirmed_payment_count' => (int) ($payments['confirmed_payment_count'] ?? 0),
            'confirmed_payment_amount' => normalize_money($payments['confirmed_payment_amount'] ?? 0),
            'legal_case_count' => $legalCaseCount,
            'document_count' => $documentCount,
            'accounting_relation_count' => $accountingCount,
        ];
    }

    public static function createWithInstallments(array $data, array $guarantorIds = [], array $items = [], array $guarantee = [], array $guarantorPeople = [])
    {
        self::ensureSchema();
        self::begin();
        try {
            self::validateFinancialData($data);
            $customer = self::fetch(
                "SELECT id, status, archived_at FROM users
                 WHERE id = ? AND role = 'customer' AND status = 'active' AND archived_at IS NULL
                 LIMIT 1 FOR UPDATE",
                [(int) ($data['customer_id'] ?? 0)]
            );
            if (!$customer) {
                throw new InvalidArgumentException('فقط مشتری فعال و بایگانی‌نشده می‌تواند قرارداد جدید داشته باشد.');
            }
            $settings = Settings::allKeyed();
            $prefix = trim((string) ($settings['contract_prefix'] ?? 'PR')) ?: 'PR';
            $format = trim((string) ($settings['contract_number_format'] ?? '')) ?: ($prefix . '-{SERIAL:6}');
            $serial = max((int) $settings['contract_next_serial'], self::maxSerial() + 1);
            $contractNumber = self::uniqueNumber($format, $prefix, $serial);

            self::execute(
                'INSERT INTO contracts
                 (customer_id, contract_number, prefix, serial, principal_amount, down_payment_amount, monthly_interest_rate, interest_type, months, start_date, first_due_date, status, assigned_operator_id, seller_user_id, marketer_user_id, notes, created_at)
                 VALUES (:customer_id, :contract_number, :prefix, :serial, :principal_amount, :down_payment_amount, :monthly_interest_rate, :interest_type, :months, :start_date, :first_due_date, :status, :assigned_operator_id, :seller_user_id, :marketer_user_id, :notes, NOW())',
                [
                    'customer_id' => (int) $data['customer_id'],
                    'contract_number' => $contractNumber,
                    'prefix' => $prefix,
                    'serial' => $serial,
                    'principal_amount' => normalize_money($data['principal_amount']),
                    'down_payment_amount' => normalize_money($data['down_payment_amount'] ?? 0),
                    'monthly_interest_rate' => MoneyMath::rateLabel(MoneyMath::rateUnits($data['monthly_interest_rate'] ?? 0)),
                    'interest_type' => $data['interest_type'] === 'compound' ? 'compound' : 'simple',
                    'months' => (int) to_english_digits($data['months']),
                    'start_date' => $data['start_date'],
                    'first_due_date' => $data['first_due_date'],
                    'status' => 'active',
                    'assigned_operator_id' => $data['assigned_operator_id'] ?? null,
                    'seller_user_id' => $data['seller_user_id'] ?? null,
                    'marketer_user_id' => $data['marketer_user_id'] ?? null,
                    'notes' => $data['notes'] ?? '',
                ]
            );
            $contractId = (int) self::lastInsertId();
            $guarantorIds = array_merge($guarantorIds, ContractGuarantorService::customerIds($guarantorPeople, (int) $data['customer_id']));
            self::syncGuarantors($contractId, $guarantorIds, (int) $data['customer_id']);
            ContractDocument::snapshotLinkedGuarantors($contractId, $data['created_by'] ?? null);
            ContractDocument::saveItems($contractId, $items);
            ContractDocument::saveGuarantee($contractId, $guarantee);
            ContractDocument::saveGuarantorPeople($contractId, $guarantorPeople);
            self::generateInstallments($contractId, $data);
            // A new contract keeps the policy that was active at creation;
            // later setting changes must not silently change its legal terms.
            LegalEligibilityService::snapshotForContract($contractId, $data['created_by'] ?? null);
            Payment::syncDownPayment($contractId, $data['created_by'] ?? null, normalize_money($data['down_payment_amount'] ?? 0), $data['start_date']);
            ContractAmendmentService::recordCreationBaseline($contractId, $data['created_by'] ?? null);
            ContractDocument::generate($contractId, $data['created_by'] ?? null);
            Settings::set('contract_next_serial', (string) ($serial + 1));
            ContractDocument::log($contractId, 'create_contract', null, [
                'contract' => $data,
                'items' => $items,
                'guarantee' => $guarantee,
                'guarantor_people' => $guarantorPeople,
            ], 'ثبت قرارداد', $data['created_by'] ?? null);
            if (class_exists('SystemOutbox')) {
                SystemOutbox::safeEnqueuePluginHook('contract.created', [
                    'contract_id' => $contractId,
                    'customer_id' => (int) $data['customer_id'],
                    'actor_user_id' => !empty($data['created_by']) ? (int) $data['created_by'] : null,
                    'seller_user_id' => !empty($data['seller_user_id']) ? (int) $data['seller_user_id'] : null,
                    'marketer_user_id' => !empty($data['marketer_user_id']) ? (int) $data['marketer_user_id'] : null,
                ], 'contract', $contractId);
            }
            if (!empty($data['request_uuid'])) {
                if (ContractRequest::complete((string) $data['request_uuid'], $contractId) !== 1) {
                    throw new RuntimeException('ثبت شناسه یکتای قرارداد کامل نشد. لطفاً دوباره تلاش کنید.');
                }
            }
            self::commit();
            if (class_exists('SystemOutbox')) {
                SystemOutbox::processPending(25);
            }
            return $contractId;
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }

    public static function updateContract($id, array $data, array $guarantorIds = [], array $items = [], array $guarantee = [], array $guarantorPeople = [], bool $adminEdit = false)
    {
        self::ensureSchema();
        $current = self::find((int) $id);
        if (!$current) {
            throw new InvalidArgumentException('قرارداد پیدا نشد.');
        }
        if (($current['status'] ?? '') === 'cancelled') {
            throw new InvalidArgumentException('قرارداد لغو شده قابل ویرایش نیست.');
        }
        self::begin();
        try {
            $lockedCurrent = self::fetch('SELECT * FROM contracts WHERE id = ? FOR UPDATE', [(int) $id]);
            if (!$lockedCurrent) throw new InvalidArgumentException('قرارداد پیدا نشد.');
            $current = $lockedCurrent;
            if (($current['status'] ?? '') === 'cancelled') {
                throw new InvalidArgumentException('قرارداد لغو شده قابل ویرایش نیست.');
            }
            if (self::financialTermsChanged($current, $data)) {
                throw new InvalidArgumentException('شرایط مالی و ردیف‌های اقساط را در بخش اصلاحیه‌های قرارداد ثبت کنید.');
            }
            if (SchemaGuard::tableExists('merchant_contract_links')
                && SchemaGuard::tableExists('merchant_cheque_guarantees')) {
                MerchantChequeGuaranteeRepository::lockForContractScheduleEdit((int) $id);
                MerchantChequeGuaranteeRepository::assertScheduleDateChangeAllowed(
                    (int) $id,
                    (string) ($data['first_due_date'] ?? ($current['first_due_date'] ?? ''))
                );
            }
            $targetCustomerId = (int) ($data['customer_id'] ?? 0);
            if ($targetCustomerId !== (int) ($current['customer_id'] ?? 0)) {
                $targetCustomer = self::fetch(
                    "SELECT id, status, archived_at FROM users WHERE id = ? AND role = 'customer' LIMIT 1 FOR UPDATE",
                    [$targetCustomerId]
                );
                if (!$targetCustomer
                    || ($targetCustomer['status'] ?? '') !== 'active'
                    || !empty($targetCustomer['archived_at'])) {
                    throw new InvalidArgumentException('قرارداد را نمی‌توان به مشتری غیرفعال یا بایگانی‌شده منتقل کرد.');
                }
            }
            $old = [
                'contract' => self::find((int) $id),
                'items' => ContractDocument::items((int) $id),
                'guarantees' => ContractDocument::guarantees((int) $id),
                'guarantor_people' => ContractDocument::guarantorPeople((int) $id),
            ];
            $detailChanges = self::contractDetailChanges((int) $id, $old, $guarantorIds, $items, $guarantee, $guarantorPeople);
            if ($adminEdit) {
                $submitted = $data['submitted_detail_fields'] ?? ['guarantors', 'items', 'guarantee', 'guarantor_people'];
                $keys = ['links' => 'guarantors', 'items' => 'items', 'guarantee' => 'guarantee', 'people' => 'guarantor_people'];
                $detailChanges = array_filter($detailChanges, static fn (string $change): bool => in_array($keys[$change], $submitted, true));
            }
            if ($detailChanges && (!$adminEdit || !self::fetch("SELECT id FROM users WHERE id = ? AND role = 'admin' AND status = 'active' AND archived_at IS NULL", [(int) ($data['updated_by'] ?? 0)]))) {
                throw new InvalidArgumentException('ویرایش کالا، ضمانت یا ضامن فقط برای مدیر فعال مجاز است.');
            }
            if (in_array('items', $detailChanges, true)) ContractDocument::saveItems((int) $id, $items);
            if (in_array('guarantee', $detailChanges, true)) {
                if (count($old['guarantees']) > 1) throw new InvalidArgumentException('این قرارداد چند ضمانت دارد و فرم تک‌ردیفی نمی‌تواند آن‌ها را جایگزین کند.');
                ContractDocument::saveGuarantee((int) $id, $guarantee);
            }
            if (in_array('people', $detailChanges, true)) ContractDocument::saveGuarantorPeople((int) $id, $guarantorPeople);
            if (in_array('links', $detailChanges, true)) self::syncGuarantors((int) $id, $guarantorIds, $targetCustomerId);
            self::execute(
                'UPDATE contracts SET customer_id = :customer_id, principal_amount = :principal_amount,
                 down_payment_amount = :down_payment_amount,
                 monthly_interest_rate = :monthly_interest_rate, interest_type = :interest_type,
                 months = :months, start_date = :start_date, first_due_date = :first_due_date,
                  assigned_operator_id = :assigned_operator_id, seller_user_id = :seller_user_id,
                  marketer_user_id = :marketer_user_id, notes = :notes WHERE id = :id',
                [
                    'id' => (int) $id,
                    'customer_id' => (int) $data['customer_id'],
                    'principal_amount' => normalize_money($data['principal_amount']),
                    'down_payment_amount' => normalize_money($data['down_payment_amount'] ?? 0),
                    'monthly_interest_rate' => MoneyMath::rateLabel(MoneyMath::rateUnits($data['monthly_interest_rate'] ?? 0)),
                    'interest_type' => $data['interest_type'] === 'compound' ? 'compound' : 'simple',
                    'months' => (int) to_english_digits($data['months']),
                    'start_date' => $data['start_date'],
                    'first_due_date' => $data['first_due_date'],
                    'assigned_operator_id' => $data['assigned_operator_id'] ?? null,
                    'seller_user_id' => $data['seller_user_id'] ?? null,
                    'marketer_user_id' => $data['marketer_user_id'] ?? null,
                    'notes' => $data['notes'] ?? '',
                ]
            );
            if (SchemaGuard::tableExists('merchant_contract_links')
                && SchemaGuard::tableExists('merchant_cheque_guarantees')) {
                MerchantChequeGuaranteeRepository::assertCurrentScheduleMatchesConfirmedGuarantee((int) $id);
            }
            if (($current['status'] ?? '') === 'closed') {
                self::execute(
                    "UPDATE contracts SET status = 'active', updated_at = NOW()
                     WHERE id = ? AND status IN ('closed', 'completed')
                     AND EXISTS (SELECT 1 FROM installments WHERE contract_id = ? AND status NOT IN ('paid', 'cancelled'))",
                    [(int) $id, (int) $id]
                );
            }
            self::syncCompletionStatuses((int) $id);
            ContractDocument::log((int) $id, 'update_contract', $old, [
                'contract' => $data,
                'items' => $items,
                'guarantee' => $guarantee,
                'guarantor_people' => $guarantorPeople,
            ], $data['change_reason'] ?? 'ویرایش قرارداد', $data['updated_by'] ?? null);
            if (class_exists('SystemOutbox')) {
                SystemOutbox::safeEnqueuePluginHook('contract.updated', [
                    'contract_id' => (int) $id,
                    'customer_id' => (int) $data['customer_id'],
                    'actor_user_id' => !empty($data['updated_by']) ? (int) $data['updated_by'] : null,
                    'seller_user_id' => !empty($data['seller_user_id']) ? (int) $data['seller_user_id'] : null,
                    'marketer_user_id' => !empty($data['marketer_user_id']) ? (int) $data['marketer_user_id'] : null,
                ], 'contract', (int) $id);
            }
            self::commit();
            if (class_exists('SystemOutbox')) {
                SystemOutbox::processPending(25);
            }
            return true;
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }

    public static function bulkUpdate(array $data, $adminId = null)
    {
        self::ensureSchema();
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($data['contract_ids'] ?? [])))));
        if (!$ids) {
            throw new InvalidArgumentException('حداقل یک قرارداد را انتخاب کنید.');
        }
        $ids = array_slice($ids, 0, 500);
        $mode = $data['bulk_mode'] ?? 'assign_operator';
        if (!in_array($mode, ['assign_operator', 'replace_operator'], true)) {
            throw new InvalidArgumentException('نوع عملیات دسته‌جمعی معتبر نیست.');
        }
        $newOperatorId = !empty($data['assigned_operator_id']) ? (int) $data['assigned_operator_id'] : null;
        if (!$newOperatorId) {
            throw new InvalidArgumentException('اپراتور مقصد را انتخاب کنید.');
        }
        self::assertActiveOperator($newOperatorId);
        $fromOperatorId = !empty($data['from_operator_id']) ? (int) $data['from_operator_id'] : null;
        if ($mode === 'replace_operator') {
            if (!$fromOperatorId) {
                throw new InvalidArgumentException('برای جایگزینی، اپراتور قبلی را انتخاب کنید.');
            }
            self::assertActiveOperator($fromOperatorId);
        }
        $status = in_array($data['status'] ?? '', ['active', 'referred', 'completed', 'closed'], true) ? $data['status'] : null;
        $reason = trim((string) ($data['change_reason'] ?? 'ویرایش دسته‌جمعی قراردادها'));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = $ids;
        $extraWhere = '';
        if ($mode === 'replace_operator') {
            $extraWhere = ' AND assigned_operator_id = ?';
            $params[] = $fromOperatorId;
        }
        $before = self::fetchAll("SELECT id, assigned_operator_id, status FROM contracts WHERE id IN ({$placeholders}) AND status != 'cancelled'{$extraWhere}", $params);
        if (!$before) {
            return ['updated' => 0];
        }
        $targetIds = array_map('intval', array_column($before, 'id'));
        $targetPlaceholders = implode(',', array_fill(0, count($targetIds), '?'));
        $sets = ['assigned_operator_id = ?'];
        $updateParams = [$newOperatorId];
        if ($status) {
            $sets[] = 'status = ?';
            $updateParams[] = $status;
        }
        $sets[] = 'updated_at = NOW()';
        array_push($updateParams, ...$targetIds);

        self::begin();
        try {
            self::execute(
                'UPDATE contracts SET ' . implode(', ', $sets) . " WHERE id IN ({$targetPlaceholders})",
                $updateParams
            );
            foreach ($before as $old) {
                ContractDocument::log(
                    (int) $old['id'],
                    'bulk_update_contract',
                    $old,
                    [
                        'assigned_operator_id' => $newOperatorId,
                        'status' => $status ?: ($old['status'] ?? null),
                        'mode' => $mode,
                    ],
                    $reason,
                    $adminId
                );
            }
            self::commit();
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
        return ['updated' => count($targetIds)];
    }

    protected static function assertActiveOperator($operatorId)
    {
        $user = User::find((int) $operatorId);
        if (!$user || ($user['role'] ?? '') !== 'operator' || ($user['status'] ?? '') !== 'active') {
            throw new InvalidArgumentException('اپراتور انتخاب‌شده معتبر یا فعال نیست.');
        }
    }

    public static function deleteContract($id)
    {
        throw new InvalidArgumentException('برای حذف قرارداد باید شناسه مدیر و علت حذف ثبت شود.');
    }

    public static function deletionPreview($id)
    {
        $contractId = (int) $id;
        $contract = self::fetch('SELECT * FROM contracts WHERE id = ? LIMIT 1', [$contractId]);
        if (!$contract) {
            throw new InvalidArgumentException('قرارداد پیدا نشد.');
        }
        $payments = self::fetch(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'paid' AND COALESCE(is_corrected, 0) = 0 THEN 1 ELSE 0 END) AS effective,
                    COALESCE(SUM(CASE WHEN status = 'paid' AND COALESCE(is_corrected, 0) = 0 THEN amount ELSE 0 END), 0) AS effective_amount,
                    SUM(CASE WHEN method IN ('zibal','zarinpal') AND status IN ('paid','pending') THEN 1 ELSE 0 END) AS gateway_count
             FROM payments WHERE contract_id = ?",
            [$contractId]
        ) ?: [];
        $installments = self::fetch('SELECT COUNT(*) AS total, SUM(CASE WHEN status = \'paid\' OR paid_amount > 0 THEN 1 ELSE 0 END) AS paid FROM installments WHERE contract_id = ?', [$contractId]) ?: [];
        $legal = (int) (self::fetch('SELECT COUNT(*) AS total FROM legal_cases WHERE contract_id = ?', [$contractId])['total'] ?? 0);
        $dependencyCounts = [
            'payment_correction_count' => self::contractDependencyCount('payment_corrections', $contractId),
            'payment_receipt_count' => self::contractDependencyCount('payment_receipts', $contractId),
            'payment_group_count' => self::contractDependencyCount('payment_groups', $contractId),
            'payment_allocation_count' => self::contractDependencyCount('payment_allocations', $contractId),
            'generated_document_count' => self::contractDependencyCount('generated_contract_documents', $contractId),
            'document_version_count' => self::contractDependencyCount('contract_document_versions', $contractId),
            'bulk_operation_count' => self::contractDependencyCount('installment_bulk_operations', $contractId),
            'operator_call_count' => self::contractDependencyCount('operator_calls', $contractId),
            'accounting_sale_count' => self::contractDependencyCount('plugin_accounting_sales', $contractId),
            'accounting_sale_log_count' => self::contractDependencyCount('plugin_accounting_sales_logs', $contractId),
            'accounting_commission_count' => self::contractDependencyCount('plugin_accounting_commissions', $contractId),
            'accounting_ledger_count' => self::contractDependencyCount('accounting_ledger_entries', $contractId),
            'zarinpal_transaction_count' => self::contractDependencyCount('proma_zarinpal_transactions', $contractId),
            'contract_request_count' => self::contractDependencyCount('contract_requests', $contractId),
            'medal_relation_count' => self::contractDependencyCount('user_medals', $contractId),
            'file_relation_count' => self::contractDependencyCount('file_relations', $contractId),
        ];
        $blockingDependencies = [];
        foreach ([
            'payment_count' => (int) ($payments['total'] ?? 0),
            'payment_correction_count' => $dependencyCounts['payment_correction_count'],
            'payment_receipt_count' => $dependencyCounts['payment_receipt_count'],
            'payment_group_count' => $dependencyCounts['payment_group_count'],
            'payment_allocation_count' => $dependencyCounts['payment_allocation_count'],
            'legal_case_count' => $legal,
            'generated_document_count' => $dependencyCounts['generated_document_count'],
            'document_version_count' => $dependencyCounts['document_version_count'],
            'operator_call_count' => $dependencyCounts['operator_call_count'],
            'accounting_sale_count' => $dependencyCounts['accounting_sale_count'],
            'accounting_sale_log_count' => $dependencyCounts['accounting_sale_log_count'],
            'accounting_commission_count' => $dependencyCounts['accounting_commission_count'],
            'accounting_ledger_count' => $dependencyCounts['accounting_ledger_count'],
            'zarinpal_transaction_count' => $dependencyCounts['zarinpal_transaction_count'],
        ] as $key => $count) {
            if ($count > 0) {
                $blockingDependencies[] = $key;
            }
        }
        return [
            'contract' => $contract,
            'payment_count' => (int) ($payments['total'] ?? 0),
            'effective_payment_count' => (int) ($payments['effective'] ?? 0),
            'effective_payment_amount' => (string) ($payments['effective_amount'] ?? '0'),
            'gateway_payment_count' => (int) ($payments['gateway_count'] ?? 0) + $dependencyCounts['zarinpal_transaction_count'],
            'installment_count' => (int) ($installments['total'] ?? 0),
            'paid_installment_count' => (int) ($installments['paid'] ?? 0),
            'legal_case_count' => $legal,
            'dependencies' => $dependencyCounts,
            'blocking_dependencies' => $blockingDependencies,
            'blocking_dependency_labels' => array_values(array_intersect_key([
                'payment_count' => 'پرداخت‌ها',
                'payment_correction_count' => 'اصلاحیه‌های مالی',
                'payment_receipt_count' => 'رسیدهای پرداخت',
                'payment_group_count' => 'گروه‌های پرداخت',
                'payment_allocation_count' => 'تخصیص پرداخت',
                'legal_case_count' => 'پرونده‌های حقوقی',
                'generated_document_count' => 'اسناد تولیدشده',
                'document_version_count' => 'نسخه‌های سند قرارداد',
                'operator_call_count' => 'پیگیری‌های اپراتور',
                'accounting_sale_count' => 'فروش حسابداری',
                'accounting_sale_log_count' => 'لاگ فروش حسابداری',
                'accounting_commission_count' => 'کمیسیون‌ها',
                'accounting_ledger_count' => 'اسناد دفتر حسابداری',
                'zarinpal_transaction_count' => 'تراکنش‌های زرین‌پال',
            ], array_flip($blockingDependencies))),
            'eligible_for_permanent_delete' => !$blockingDependencies,
        ];
    }

    protected static function contractDependencyCount($table, $contractId)
    {
        $allowedTables = [
            'payment_corrections' => 'contract_id',
            'payment_receipts' => 'contract_id',
            'payment_groups' => 'contract_id',
            'payment_allocations' => 'contract_id',
            'generated_contract_documents' => 'contract_id',
            'contract_document_versions' => 'contract_id',
            'installment_bulk_operations' => 'contract_id',
            'operator_calls' => 'contract_id',
            'plugin_accounting_sales' => 'contract_id',
            'plugin_accounting_sales_logs' => 'contract_id',
            'plugin_accounting_commissions' => 'contract_id',
            'accounting_ledger_entries' => 'contract_id',
            'proma_zarinpal_transactions' => 'contract_id',
            'contract_requests' => 'contract_id',
            'user_medals' => 'related_contract_id',
            'file_relations' => 'entity_id',
        ];
        if (!isset($allowedTables[$table])) {
            throw new InvalidArgumentException('جدول وابستگی قرارداد معتبر نیست.');
        }
        if (!self::contractTableExists($table)) {
            return 0;
        }
        $where = '`' . $allowedTables[$table] . '` = ?';
        $params = [(int) $contractId];
        if ($table === 'file_relations') {
            $where .= " AND entity_type = 'contract'";
        }
        return (int) (self::fetch('SELECT COUNT(*) AS total FROM `' . $table . '` WHERE ' . $where, $params)['total'] ?? 0);
    }

    protected static function contractTableExists($table)
    {
        return (bool) self::fetch(
            'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1',
            [(string) $table]
        );
    }

    protected static function contractDependencyRows($table, $contractId)
    {
        $allowedTables = [
            'payment_corrections' => 'contract_id',
            'payment_receipts' => 'contract_id',
            'payment_groups' => 'contract_id',
            'payment_allocations' => 'contract_id',
            'generated_contract_documents' => 'contract_id',
            'contract_document_versions' => 'contract_id',
            'installment_bulk_operations' => 'contract_id',
            'operator_calls' => 'contract_id',
            'plugin_accounting_sales' => 'contract_id',
            'plugin_accounting_sales_logs' => 'contract_id',
            'plugin_accounting_commissions' => 'contract_id',
            'accounting_ledger_entries' => 'contract_id',
            'proma_zarinpal_transactions' => 'contract_id',
            'contract_requests' => 'contract_id',
            'user_medals' => 'related_contract_id',
        ];
        if (!isset($allowedTables[$table]) || !self::contractTableExists($table)) {
            return [];
        }
        return self::fetchAll('SELECT * FROM `' . $table . '` WHERE `' . $allowedTables[$table] . '` = ?', [(int) $contractId]);
    }

    protected static function contractDeletionSnapshot(array $contract, array $summary)
    {
        $contractId = (int) $contract['id'];
        $snapshot = [
            'contract' => $contract,
            'installments' => self::fetchAll('SELECT * FROM installments WHERE contract_id = ?', [$contractId]),
            'payments' => self::fetchAll('SELECT * FROM payments WHERE contract_id = ?', [$contractId]),
            'legal_cases' => self::fetchAll('SELECT * FROM legal_cases WHERE contract_id = ?', [$contractId]),
            'change_logs' => self::fetchAll('SELECT * FROM contract_change_logs WHERE contract_id = ?', [$contractId]),
            'deletion_preview' => $summary,
        ];
        foreach ([
            'payment_corrections', 'payment_receipts', 'payment_groups', 'payment_allocations',
            'generated_contract_documents', 'contract_document_versions', 'installment_bulk_operations',
            'operator_calls', 'plugin_accounting_sales', 'plugin_accounting_sales_logs',
            'plugin_accounting_commissions', 'accounting_ledger_entries', 'proma_zarinpal_transactions',
            'contract_requests', 'user_medals',
        ] as $table) {
            $snapshot[$table] = self::contractDependencyRows($table, $contractId);
        }
        if (self::contractTableExists('payment_requests')) {
            $snapshot['payment_requests'] = self::fetchAll(
                'SELECT pr.* FROM payment_requests pr
                 WHERE pr.installment_id IN (SELECT id FROM installments WHERE contract_id = ?)
                    OR pr.payment_id IN (SELECT id FROM payments WHERE contract_id = ?)',
                [$contractId, $contractId]
            );
        }
        if (self::contractTableExists('proma_zarinpal_logs') && self::contractTableExists('proma_zarinpal_transactions')) {
            $snapshot['proma_zarinpal_logs'] = self::fetchAll(
                'SELECT zl.* FROM proma_zarinpal_logs zl
                 JOIN proma_zarinpal_transactions zt ON zt.id = zl.transaction_id
                 WHERE zt.contract_id = ?',
                [$contractId]
            );
        }
        if (self::contractTableExists('file_relations')) {
            $snapshot['file_relations'] = self::fetchAll("SELECT * FROM file_relations WHERE entity_type = 'contract' AND entity_id = ?", [$contractId]);
        }
        return $snapshot;
    }

    protected static function purgeContractHistory($contractId, $adminId, $reason)
    {
        $contractId = (int) $contractId;
        $purged = 0;
        if (self::contractTableExists('plugin_accounting_commissions')) {
            $posted = (int) (self::fetch(
                "SELECT COUNT(*) AS total FROM plugin_accounting_commissions
                 WHERE contract_id = ? AND (posted_ledger_entry_id IS NOT NULL OR status = 'posted')",
                [$contractId]
            )['total'] ?? 0);
            $commissionService = 'Proma\\Plugins\\Accounting\\Services\\CommissionService';
            if ($posted > 0 && !class_exists($commissionService)) {
                throw new InvalidArgumentException('این قرارداد دارای سند حسابداری ثبت‌شده است. ابتدا افزونه حسابداری را فعال کنید تا سند معکوس به‌صورت ایمن ثبت شود.');
            }
            if (class_exists($commissionService)) {
                $commissionService::reverseForContract($contractId, (int) $adminId, 'معکوس‌سازی پیش از حذف قرارداد: ' . $reason);
            }
        }

        if (self::contractTableExists('accounting_ledger_entries')) {
            $purged += self::execute('UPDATE accounting_ledger_entries SET contract_id = NULL, commission_id = NULL WHERE contract_id = ?', [$contractId]);
        }
        foreach (['plugin_accounting_sales_logs', 'plugin_accounting_commissions', 'plugin_accounting_sales'] as $table) {
            if (self::contractTableExists($table)) {
                $purged += self::execute('DELETE FROM `' . $table . '` WHERE contract_id = ?', [$contractId]);
            }
        }

        if (self::contractTableExists('proma_zarinpal_logs') && self::contractTableExists('proma_zarinpal_transactions')) {
            $purged += self::execute(
                'DELETE FROM proma_zarinpal_logs WHERE transaction_id IN (SELECT id FROM proma_zarinpal_transactions WHERE contract_id = ?)',
                [$contractId]
            );
        }
        if (self::contractTableExists('proma_zarinpal_transactions')) {
            $purged += self::execute('DELETE FROM proma_zarinpal_transactions WHERE contract_id = ?', [$contractId]);
        }
        if (self::contractTableExists('payment_requests')) {
            $purged += self::execute(
                'DELETE FROM payment_requests
                 WHERE installment_id IN (SELECT id FROM installments WHERE contract_id = ?)
                    OR payment_id IN (SELECT id FROM payments WHERE contract_id = ?)',
                [$contractId, $contractId]
            );
        }
        foreach (['payment_allocations', 'payment_groups', 'installment_bulk_operations', 'contract_document_versions'] as $table) {
            if (self::contractTableExists($table)) {
                $purged += self::execute('DELETE FROM `' . $table . '` WHERE contract_id = ?', [$contractId]);
            }
        }
        if (self::contractTableExists('contract_requests')) {
            $purged += self::execute('UPDATE contract_requests SET contract_id = NULL, updated_at = NOW() WHERE contract_id = ?', [$contractId]);
        }
        if (self::contractTableExists('user_medals')) {
            $purged += self::execute(
                'UPDATE user_medals SET related_contract_id = NULL, related_payment_id = NULL
                 WHERE related_contract_id = ? OR related_payment_id IN (SELECT id FROM payments WHERE contract_id = ?)',
                [$contractId, $contractId]
            );
        }
        if (self::contractTableExists('file_relations')) {
            $purged += self::execute("DELETE FROM file_relations WHERE entity_type = 'contract' AND entity_id = ?", [$contractId]);
        }
        if (self::contractTableExists('files')) {
            $purged += self::execute("UPDATE files SET related_entity_type = NULL, related_entity_id = NULL, updated_at = NOW() WHERE related_entity_type = 'contract' AND related_entity_id = ?", [$contractId]);
        }
        if (self::contractTableExists('system_outbox')) {
            $purged += self::execute("DELETE FROM system_outbox WHERE status IN ('pending','failed') AND aggregate_type = 'contract' AND aggregate_id = ?", [$contractId]);
        }
        return $purged;
    }

    public static function deleteContractSafely($id, $adminId, $reason, $typedContractNumber, $purgeDependencies = false, $gatewayWarningAccepted = false)
    {
        $contractId = (int) $id;
        $reason = trim((string) $reason);
        if ($contractId <= 0 || $reason === '') {
            throw new InvalidArgumentException('علت حذف قرارداد الزامی است.');
        }
        self::begin();
        try {
            $contract = self::fetch('SELECT * FROM contracts WHERE id = ? FOR UPDATE', [$contractId]);
            if (!$contract) {
                throw new InvalidArgumentException('قرارداد پیدا نشد.');
            }
            if (!hash_equals((string) ($contract['contract_number'] ?? ''), trim((string) $typedContractNumber))) {
                throw new InvalidArgumentException('شماره قرارداد را دقیقاً مطابق قرارداد وارد کنید.');
            }
            $summary = self::deletionPreview($contractId);
            if (empty($summary['eligible_for_permanent_delete']) && !$purgeDependencies) {
                throw new InvalidArgumentException('برای حذف این قرارداد باید گزینه حذف سوابق وابسته را به‌صورت صریح فعال کنید.');
            }
            if ((int) ($summary['gateway_payment_count'] ?? 0) > 0 && !$gatewayWarningAccepted) {
                throw new InvalidArgumentException('این قرارداد سابقه درگاه پرداخت دارد. هشدار بازگشت‌نخوردن وجه بانکی را جداگانه تأیید کنید.');
            }
            $snapshot = self::contractDeletionSnapshot($contract, $summary);
            $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            if ($snapshotJson === false) {
                throw new RuntimeException('آرشیو ایمن قرارداد ساخته نشد؛ حذف متوقف شد.');
            }
            $gatewayWarning = (int) ($summary['gateway_payment_count'] ?? 0) > 0
                ? 'سوابق درگاه با تأیید مدیر حذف شد؛ هیچ بازگشت وجه بانکی انجام نشده است.'
                : null;
            self::execute(
                'INSERT INTO contract_deletion_archives (contract_id, contract_number, customer_id, deletion_reason, gateway_warning, corrected_payment_count, snapshot_json, deleted_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$contractId, $contract['contract_number'], (int) $contract['customer_id'], $reason, $gatewayWarning, (int) ($summary['effective_payment_count'] ?? 0), $snapshotJson, (int) $adminId]
            );
            $purgedRows = $purgeDependencies ? self::purgeContractHistory($contractId, $adminId, $reason) : 0;
            AuditLog::record('contract', 'deleted', 'contract', $contractId, [
                'actor_user_id' => $adminId,
                'customer_id' => (int) $contract['customer_id'],
                'contract_id' => $contractId,
                'description' => $purgeDependencies ? 'حذف دائمی قرارداد و سوابق وابسته پس از آرشیو کامل' : 'حذف دائمی قرارداد آزمایشی یا اشتباهی پس از آرشیو',
                'old_values' => ['contract_number' => $contract['contract_number']],
                'new_values' => ['reason' => $reason, 'dependencies' => $summary['blocking_dependencies'], 'purged_rows' => $purgedRows, 'gateway_warning_accepted' => (bool) $gatewayWarningAccepted],
            ]);
            if (self::contractDependencyCount('installment_bulk_operations', $contractId) > 0) {
                self::execute('DELETE FROM installment_bulk_operations WHERE contract_id = ?', [$contractId]);
            }
            self::execute('DELETE FROM contracts WHERE id = ?', [$contractId]);
            if (class_exists('SystemOutbox')) {
                SystemOutbox::safeEnqueuePluginHook('contract.deleted', [
                    'contract_id' => $contractId,
                    'customer_id' => (int) $contract['customer_id'],
                    'actor_user_id' => (int) $adminId,
                    'deleted' => true,
                    'history_purged' => (bool) $purgeDependencies,
                ], 'contract', $contractId);
            }
            self::commit();
            if (class_exists('SystemOutbox')) {
                try {
                    SystemOutbox::processPending(20);
                } catch (Throwable $outboxError) {
                    ErrorHandler::log('contract_delete_outbox', $outboxError, 500);
                }
            }
            return ['deleted' => true, 'history_purged' => (bool) $purgeDependencies, 'purged_rows' => $purgedRows];
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }

    public static function cancel($id, $reason, $adminId, $correctContractPayments = false)
    {
        self::ensureSchema();
        $contractId = (int) $id;
        $reason = trim((string) $reason);
        if ($reason === '') {
            throw new InvalidArgumentException('علت لغو قرارداد الزامی است.');
        }

        $ownsTransaction = !self::db()->inTransaction();
        if ($ownsTransaction) {
            self::begin();
        }
        try {
            $contract = self::fetch('SELECT * FROM contracts WHERE id = ? FOR UPDATE', [$contractId]);
            if (!$contract) {
                throw new InvalidArgumentException('قرارداد پیدا نشد.');
            }
            if (($contract['status'] ?? '') === 'cancelled') {
                if ($ownsTransaction) {
                    self::commit();
                }
                return ['corrected_payments' => 0, 'already_cancelled' => true];
            }
            if (in_array(($contract['status'] ?? ''), ['completed', 'closed'], true)) {
                throw new InvalidArgumentException('قرارداد تسویه‌شده از مسیر لغو عادی قابل لغو نیست.');
            }

            $correctedPayments = 0;
            if ($correctContractPayments) {
                $correctedPayments = Payment::correctForContract(
                    $contractId,
                    'اصلاحیه مالی هنگام لغو قرارداد ' . ($contract['contract_number'] ?? '') . ': ' . $reason,
                    $adminId
                );
            }
            // Cancellation is a lifecycle operation, not a financial erasure.
            // Paid installments and successful payments remain as immutable history;
            // only open installments leave the collection pipeline below. An explicit
            // correction request is still supported for operators who have separately
            // approved that accounting action.

            $installments = self::fetchAll(
                "SELECT id FROM installments
                 WHERE contract_id = ? AND status NOT IN ('paid', 'cancelled')
                 FOR UPDATE",
                [$contractId]
            );
            $summary = self::cancellationSummary($contractId);
            $oldStatus = $contract['status'];
            $cancelledInstallmentIds = array_map('intval', array_column($installments, 'id'));
            $cancellationMetadata = json_encode([
                'previous_status' => $oldStatus,
                'cancelled_installment_ids' => $cancelledInstallmentIds,
                'financial_summary_before_cancellation' => $summary,
                'corrected_payment_count' => $correctedPayments,
            ], JSON_UNESCAPED_UNICODE);
            $updatedRows = self::execute(
                'UPDATE contracts SET status = ?, cancelled_at = NOW(), cancelled_by = ?, cancellation_reason = ?, previous_status = ?, cancellation_metadata_json = ?, updated_at = NOW() WHERE id = ?',
                ['cancelled', (int) $adminId, $reason, $oldStatus, $cancellationMetadata, $contractId]
            );
            if ($updatedRows < 1) {
                $fresh = self::fetch('SELECT status FROM contracts WHERE id = ? LIMIT 1', [$contractId]);
                if (!$fresh || ($fresh['status'] ?? '') !== 'cancelled') {
                    throw new RuntimeException('وضعیت لغو قرارداد در پایگاه داده تغییر نکرد.');
                }
            }
            if ($cancelledInstallmentIds) {
                self::execute(
                    "UPDATE installments
                     SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = ?, cancellation_reason = ?, updated_at = NOW()
                     WHERE contract_id = ? AND status NOT IN ('paid', 'cancelled')",
                    [(int) $adminId, $reason, $contractId]
                );
            }

            ContractDocument::log(
                $contractId,
                'cancel_contract',
                ['status' => $oldStatus, 'installment_ids' => $cancelledInstallmentIds],
                ['status' => 'cancelled', 'cancelled_installment_ids' => $cancelledInstallmentIds],
                $reason,
                $adminId
            );
            AuditLog::record('contract', 'cancelled', 'contract', $contractId, [
                'actor_user_id' => $adminId,
                'customer_id' => $contract['customer_id'],
                'contract_id' => $contractId,
                'description' => 'لغو قرارداد و اقساط فعال',
                'old_values' => ['status' => $oldStatus],
                'new_values' => [
                    'status' => 'cancelled',
                    'cancelled_installment_ids' => $cancelledInstallmentIds,
                    'cancellation_reason' => $reason,
                ],
            ]);
            if (class_exists('SystemOutbox')) {
                SystemOutbox::safeEnqueuePluginHook('contract.cancelled', [
                    'contract_id' => $contractId,
                    'customer_id' => (int) $contract['customer_id'],
                    'actor_user_id' => (int) $adminId,
                ], 'contract', $contractId);
                SystemOutbox::safeEnqueueNotification(
                    (int) $contract['customer_id'],
                    'قرارداد لغو شد',
                    'قرارداد شماره ' . ($contract['contract_number'] ?? '') . ' لغو شد. برای اطلاعات بیشتر با مجموعه تماس بگیرید.',
                    'contract',
                    url('contracts/show/' . $contractId),
                    'contract',
                    $contractId
                );
            }
            if ($ownsTransaction) {
                self::commit();
            }
        } catch (Throwable $e) {
            if ($ownsTransaction) {
                self::rollBack();
            }
            throw $e;
        }

        if ($ownsTransaction && class_exists('SystemOutbox')) {
            try {
                SystemOutbox::processPending(20);
            } catch (Throwable $outboxError) {
                ErrorHandler::log('contract_cancel_outbox', $outboxError, 500);
            }
        }
        return ['corrected_payments' => $correctedPayments ?? 0];
    }

    public static function syncCompletionStatuses($contractId = null)
    {
        if ($contractId !== null && (int) $contractId > 0) {
            $contractId = (int) $contractId;
            $contract = self::fetch('SELECT status FROM contracts WHERE id = ? LIMIT 1', [$contractId]);
            if (!$contract || ($contract['status'] ?? '') === 'cancelled') {
                return;
            }
            $stats = self::fetch(
                "SELECT COUNT(*) AS total_installments,
                        SUM(CASE WHEN status NOT IN ('paid', 'cancelled') OR GREATEST(COALESCE(remaining_amount, base_amount - paid_amount), 0) > 0 THEN 1 ELSE 0 END) AS open_installments
                 FROM installments WHERE contract_id = ?",
                [$contractId]
            ) ?: [];
            $total = (int) ($stats['total_installments'] ?? 0);
            $open = (int) ($stats['open_installments'] ?? 0);
            $oldStatus = (string) ($contract['status'] ?? '');
            $newStatus = $oldStatus;
            if ($total > 0 && $open === 0) {
                $newStatus = 'completed';
                self::execute("UPDATE contracts SET status = 'completed', updated_at = NOW() WHERE id = ? AND status != 'cancelled'", [$contractId]);
            } elseif ($open > 0 && in_array(($contract['status'] ?? ''), ['completed', 'closed'], true)) {
                $newStatus = 'active';
                self::execute("UPDATE contracts SET status = 'active', updated_at = NOW() WHERE id = ? AND status != 'cancelled'", [$contractId]);
            }
            if ($newStatus !== $oldStatus && class_exists('SystemOutbox')) {
                SystemOutbox::safeEnqueuePluginHook('contract.' . $newStatus, [
                    'contract_id' => $contractId,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                ], 'contract', $contractId);
            }
            return;
        }

        self::execute(
            "UPDATE contracts c
             SET status = 'completed', updated_at = NOW()
             WHERE c.status IN ('active', 'referred', 'processing', 'pending', 'closed')
             AND EXISTS (SELECT 1 FROM installments i1 WHERE i1.contract_id = c.id)
             AND NOT EXISTS (
                SELECT 1 FROM installments i2
                WHERE i2.contract_id = c.id
                  AND (i2.status NOT IN ('paid', 'cancelled') OR GREATEST(COALESCE(i2.remaining_amount, i2.base_amount - i2.paid_amount), 0) > 0)
             )"
        );
        self::execute(
            "UPDATE contracts c
             SET status = 'active', updated_at = NOW()
             WHERE c.status IN ('completed', 'closed')
             AND EXISTS (
                SELECT 1 FROM installments i
                WHERE i.contract_id = c.id
                  AND (i.status NOT IN ('paid', 'cancelled') OR GREATEST(COALESCE(i.remaining_amount, i.base_amount - i.paid_amount), 0) > 0)
             )"
        );
    }

    /**
     * Reconcile only contracts changed by a bounded maintenance job. This is
     * deliberately separate from the global repair path so a shared host does
     * not scan every contract after a small batch of installment fixes.
     */
    public static function syncCompletionStatusesForContracts(array $contractIds)
    {
        $contractIds = array_values(array_unique(array_filter(array_map('intval', $contractIds))));
        if (!$contractIds) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($contractIds), '?'));
        self::execute(
            "UPDATE contracts c
             SET status = 'completed', updated_at = NOW()
             WHERE c.id IN ({$placeholders})
             AND c.status IN ('active', 'referred', 'processing', 'pending', 'closed')
             AND EXISTS (SELECT 1 FROM installments i1 WHERE i1.contract_id = c.id)
             AND NOT EXISTS (
                SELECT 1 FROM installments i2
                WHERE i2.contract_id = c.id
                  AND (i2.status NOT IN ('paid', 'cancelled') OR GREATEST(COALESCE(i2.remaining_amount, i2.base_amount - i2.paid_amount), 0) > 0)
             )",
            $contractIds
        );
        self::execute(
            "UPDATE contracts c
             SET status = 'active', updated_at = NOW()
             WHERE c.id IN ({$placeholders})
             AND c.status IN ('completed', 'closed')
             AND EXISTS (
                SELECT 1 FROM installments i
                WHERE i.contract_id = c.id
                  AND (i.status NOT IN ('paid', 'cancelled') OR GREATEST(COALESCE(i.remaining_amount, i.base_amount - i.paid_amount), 0) > 0)
             )",
            $contractIds
        );
    }

    public static function generateInstallments($contractId, array $data)
    {
        $financedAmount = self::financedAmount($data);
        $amount = FinanceHelper::installmentAmount(
            $financedAmount,
            (int) to_english_digits($data['months']),
            MoneyMath::rateLabel(MoneyMath::rateUnits($data['monthly_interest_rate'] ?? 0)),
            $data['interest_type'] === 'compound' ? 'compound' : 'simple'
        );
        $months = max(1, (int) to_english_digits($data['months']));
        $firstDue = $data['first_due_date'];
        for ($i = 1; $i <= $months; $i++) {
            $dueDate = FinanceHelper::addMonths($firstDue, $i - 1);
            self::execute(
                'INSERT INTO installments (contract_id, installment_number, due_date, base_amount, paid_amount, remaining_amount, status, is_custom, created_at)
                 VALUES (?, ?, ?, ?, 0, ?, ?, 0, NOW())',
                [$contractId, $i, $dueDate, $amount, $amount, $amount <= 0 ? 'paid' : ($dueDate < date('Y-m-d') ? 'overdue' : 'pending')]
            );
        }
    }

    protected static function syncInstallmentSchedule($contractId, array $data)
    {
        $amendmentId = (int) (self::$approvedScheduleSyncAmendmentId ?? 0);
        if ($amendmentId <= 0 || !Model::db()->inTransaction()) {
            throw new LogicException('همگام‌سازی برنامه اقساط فقط در تراکنش اصلاحیهٔ تأییدشده مجاز است.');
        }
        $contractId = (int) $contractId;
        $amendment = self::fetch('SELECT id, contract_id, status, requested_by, approved_by, amendment_number, reason, effective_on, proposed_snapshot_json FROM contract_amendments WHERE id = ? FOR UPDATE', [$amendmentId]);
        if (!$amendment || (int) $amendment['contract_id'] !== $contractId) {
            throw new LogicException('نسخه مجاز برای همگام‌سازی برنامه اقساط پیدا نشد.');
        }
        $proposed = json_decode((string) $amendment['proposed_snapshot_json'], true);
        $schedule = $proposed['future_schedule'] ?? null;
        $effectiveOn = (string) ($proposed['effective_on'] ?? $amendment['effective_on'] ?? '');
        $terms = $proposed['terms'] ?? [];
        if (!is_array($schedule) || !is_array($terms) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveOn)) {
            throw new LogicException('Snapshot اصلاحیهٔ تأییدشده معتبر نیست.');
        }
        $snapshot = ContractAmendmentService::snapshot($contractId);
        $current = ContractAmendmentService::candidateSchedule($snapshot['schedule'], $effectiveOn);
        $currentById = [];
        foreach ($current as $row) $currentById[(int) $row['id']] = $row;
        $proposedById = [];
        $hasCustomAddition = in_array(1, array_column($schedule, 'is_custom'), true);
        foreach ($schedule as $line) {
            $installmentId = (int) ($line['installment_id'] ?? 0);
            $dueDate = (string) ($line['due_date'] ?? '');
            $baseAmount = normalize_money($line['base_amount'] ?? 0);
            if ($baseAmount <= 0 || $dueDate < $effectiveOn || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
                throw new LogicException('ردیف برنامه پیشنهادی اصلاحیه معتبر نیست.');
            }
            if ($installmentId > 0) {
                if (!isset($currentById[$installmentId]) || isset($proposedById[$installmentId])) throw new LogicException('ارجاع قسط در Snapshot اصلاحیه معتبر نیست.');
                $row = $currentById[$installmentId];
                $changed = $dueDate !== (string) $row['due_date'] || $baseAmount !== normalize_money($row['base_amount'] ?? 0);
                if (!empty($row['has_history']) && $changed) throw new InvalidArgumentException('قسط دارای سابقه مالی در فاصله درخواست تا اعمال تغییر کرده است؛ نسخه جدید درخواست لازم است.');
                $proposedById[$installmentId] = ['line' => $line, 'row' => $row];
            } else {
                $proposedById['new:' . count($proposedById)] = ['line' => $line, 'row' => null];
            }
        }
        foreach ($currentById as $id => $row) {
            if (!isset($proposedById[$id]) && !empty($row['has_history'])) {
                throw new InvalidArgumentException('قسط دارای سابقه مالی باید در برنامه اصلاحیه حفظ شود.');
            }
        }
        foreach ($currentById as $id => $row) {
            if (isset($proposedById[$id])) continue;
            $reason = 'جایگزین‌شده در اصلاحیه قرارداد ' . (int) $amendment['amendment_number'] . ': ' . trim((string) $amendment['reason']);
            self::execute("UPDATE installments SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = ?, cancellation_reason = ?, updated_at = NOW() WHERE id = ? AND contract_id = ? AND COALESCE(is_custom, 0) = 0 AND status != 'cancelled'", [(int) ($amendment['approved_by'] ?: $amendment['requested_by']), $reason, (int) $id, $contractId]);
            if (SchemaGuard::tableExists('installment_voids')) {
                $alreadyVoided = self::fetch('SELECT installment_id FROM installment_voids WHERE installment_id = ? LIMIT 1', [(int) $id]);
                if (!$alreadyVoided) {
                    self::execute('INSERT INTO installment_voids (installment_id, contract_id, previous_amount, previous_due_date, void_reason, voided_by, request_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())', [(int) $id, $contractId, normalize_money($row['base_amount'] ?? 0), (string) $row['due_date'], $reason, (int) ($amendment['approved_by'] ?: $amendment['requested_by']), 'AMN-' . (int) $amendment['id'] . '-' . (int) $id]);
                }
            }
        }
        $nextNumber = (int) (self::fetch('SELECT COALESCE(MAX(installment_number), 0) AS n FROM installments WHERE contract_id = ?', [$contractId])['n'] ?? 0);
        foreach ($proposedById as $entry) {
            $line = $entry['line'];
            $row = $entry['row'];
            $dueDate = (string) $line['due_date'];
            $baseAmount = normalize_money($line['base_amount']);
            $status = FinanceHelper::status($baseAmount, 0, $dueDate);
            if ($row) {
                if ($dueDate === (string) $row['due_date'] && $baseAmount === normalize_money($row['base_amount'])) {
                    continue;
                }
                self::execute('UPDATE installments SET due_date = ?, base_amount = ?, remaining_amount = ?, status = ?, updated_at = NOW() WHERE id = ? AND contract_id = ? AND COALESCE(is_custom, 0) = 0', [$dueDate, $baseAmount, $baseAmount, $status, (int) $row['id'], $contractId]);
            } else {
                $nextNumber++;
                self::execute(
                    'INSERT INTO installments (contract_id, installment_number, due_date, base_amount, paid_amount, remaining_amount, status, is_custom, early_reward_enabled, created_reason, created_at) VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, ?, NOW())',
                    [$contractId, $nextNumber, $dueDate, $baseAmount, $baseAmount, $status, (int) ($line['is_custom'] ?? 0),
                        $line['early_reward_enabled'] ?? null, 'اصلاحیه قرارداد ' . (int) $amendment['amendment_number']]
                );
            }
        }
        if ($hasCustomAddition) {
            return;
        }
        $activeRegularCount = (int) (self::fetch("SELECT COUNT(*) AS total FROM installments WHERE contract_id = ? AND COALESCE(is_custom, 0) = 0 AND status != 'cancelled'", [$contractId])['total'] ?? 0);
        if ($activeRegularCount !== (int) ($terms['months'] ?? -1)) {
            throw new InvalidArgumentException('تعداد اقساط فعال پس از اعمال با مدت پیشنهادی قرارداد برابر نیست؛ برنامه را بازبینی کنید.');
        }
    }

    /** Apply only an approved amendment's stored values; callers cannot provide arbitrary schedule payloads. */
    public static function applyApprovedAmendmentSchedule(int $amendmentId, ?int $directActorId = null): void
    {
        if (!Model::db()->inTransaction()) throw new LogicException('اعمال اصلاحیه باید در تراکنش مالک انجام شود.');
        $amendment = self::fetch('SELECT * FROM contract_amendments WHERE id = ? FOR UPDATE', [$amendmentId]);
        $changes = json_decode((string) ($amendment['requested_changes_json'] ?? ''), true);
        $registration = $changes['registration'] ?? '';
        $direct = $directActorId !== null && ($amendment['status'] ?? '') === 'draft'
            && (int) $amendment['requested_by'] === $directActorId && in_array($registration, ['admin_amendment', 'admin_installment_edit'], true)
            && self::fetch("SELECT id FROM users WHERE id = ? AND role = 'admin' AND status = 'active' AND archived_at IS NULL", [$directActorId]);
        if (!$direct && (!$amendment || ($amendment['status'] ?? '') !== 'approved' || empty($amendment['approved_by']) || empty($amendment['approved_at']))) {
            throw new InvalidArgumentException('اصلاحیهٔ تأییدشده برای اعمال پیدا نشد.');
        }
        if ((string) ($amendment['effective_on'] ?? '') > date('Y-m-d')) {
            throw new InvalidArgumentException('تاریخ اثرگذاری اصلاحیه هنوز نرسیده است.');
        }
        if (!ContractAmendmentService::baseStillCurrent($amendment)) throw new InvalidArgumentException('نسخه پایه تغییر کرده است؛ اصلاحیه باید دوباره بررسی شود.');
        $proposal = json_decode((string) $amendment['proposed_snapshot_json'], true);
        $terms = $proposal['terms'] ?? null;
        if (!is_array($terms)) throw new InvalidArgumentException('شرایط Snapshot اصلاحیه معتبر نیست.');
        self::validateFinancialData($terms);
        $contractId = (int) $amendment['contract_id'];
        $hasMerchantGuaranteeSchema = SchemaGuard::tableExists('merchant_contract_links')
            && SchemaGuard::tableExists('merchant_cheque_guarantees');
        if ($hasMerchantGuaranteeSchema) {
            MerchantChequeGuaranteeRepository::lockForContractScheduleEdit($contractId);
            MerchantChequeGuaranteeRepository::assertScheduleDateChangeAllowed($contractId, (string) $terms['first_due_date']);
        }
        if ($direct && $registration === 'admin_installment_edit') {
            $line = $proposal['future_schedule'][0];
            self::execute(
                'UPDATE installments SET due_date = ?, base_amount = ?, remaining_amount = ?, status = ?,
                 custom_title = ?, custom_description = ?, internal_note = ?, updated_at = NOW() WHERE id = ? AND contract_id = ?',
                [$line['due_date'], $line['base_amount'], $line['base_amount'], FinanceHelper::status($line['base_amount'], 0, $line['due_date']),
                    $line['custom_title'], $line['custom_description'], $line['internal_note'], $line['installment_id'], $contractId]
            );
            if ($hasMerchantGuaranteeSchema) {
                MerchantChequeGuaranteeRepository::assertCurrentScheduleMatchesConfirmedGuarantee($contractId);
            }
            return;
        }
        self::execute('UPDATE contracts SET principal_amount = ?, down_payment_amount = ?, monthly_interest_rate = ?, interest_type = ?, months = ?, start_date = ?, first_due_date = ?, updated_at = NOW() WHERE id = ?', [
            normalize_money($terms['principal_amount']), normalize_money($terms['down_payment_amount']),
            MoneyMath::rateLabel(MoneyMath::rateUnits($terms['monthly_interest_rate'])), $terms['interest_type'] === 'compound' ? 'compound' : 'simple',
            (int) $terms['months'], (string) $terms['start_date'], (string) $terms['first_due_date'], $contractId,
        ]);
        self::$approvedScheduleSyncAmendmentId = $amendmentId;
        try {
            self::syncInstallmentSchedule($contractId, $proposal);
        } finally {
            self::$approvedScheduleSyncAmendmentId = null;
        }
        if ($hasMerchantGuaranteeSchema) {
            MerchantChequeGuaranteeRepository::assertCurrentScheduleMatchesConfirmedGuarantee($contractId);
        }
    }

    private static function financialTermsChanged(array $current, array $data): bool
    {
        $comparisons = [
            normalize_money($current['principal_amount'] ?? 0) !== normalize_money($data['principal_amount'] ?? $current['principal_amount'] ?? 0),
            normalize_money($current['down_payment_amount'] ?? 0) !== normalize_money($data['down_payment_amount'] ?? $current['down_payment_amount'] ?? 0),
            MoneyMath::rateUnits($current['monthly_interest_rate'] ?? 0) !== MoneyMath::rateUnits($data['monthly_interest_rate'] ?? $current['monthly_interest_rate'] ?? 0),
            (string) ($current['interest_type'] ?? 'simple') !== ((string) ($data['interest_type'] ?? $current['interest_type'] ?? 'simple') === 'compound' ? 'compound' : 'simple'),
            (int) ($current['months'] ?? 0) !== (int) to_english_digits($data['months'] ?? $current['months'] ?? 0),
            (string) ($current['start_date'] ?? '') !== (string) ($data['start_date'] ?? $current['start_date'] ?? ''),
            (string) ($current['first_due_date'] ?? '') !== (string) ($data['first_due_date'] ?? $current['first_due_date'] ?? ''),
            (int) ($current['customer_id'] ?? 0) !== (int) ($data['customer_id'] ?? $current['customer_id'] ?? 0),
        ];
        return in_array(true, $comparisons, true);
    }

    private static function contractDetailChanges(int $contractId, array $old, array $guarantorIds, array $items, array $guarantee, array $guarantorPeople): array
    {
        $changes = [];
        $normalizeItems = static function (array $rows): array {
            $result = [];
            foreach ($rows as $row) {
                $model = trim((string) ($row['product_model'] ?? ''));
                if ($model === '') continue;
                $result[] = [
                    'product_model' => $model,
                    'imei_1' => trim(to_english_digits($row['imei_1'] ?? '')),
                    'imei_2' => trim(to_english_digits($row['imei_2'] ?? '')),
                    'description' => trim((string) ($row['description'] ?? '')),
                ];
            }
            usort($result, static function ($a, $b) { return strcmp(json_encode($a), json_encode($b)); });
            return $result;
        };
        if ($normalizeItems($old['items'] ?? []) !== $normalizeItems($items)) {
            $changes[] = 'items';
        }

        $oldGuarantees = [];
        foreach (($old['guarantees'] ?? []) as $row) {
            $oldGuarantees[] = [
                'guarantee_type' => trim((string) ($row['guarantee_type'] ?? '')),
                'guarantee_count' => max(1, (int) ($row['guarantee_count'] ?? 1)),
                'guarantee_amount' => normalize_money($row['guarantee_amount'] ?? 0),
                'guarantee_serial' => trim(to_english_digits($row['guarantee_serial'] ?? '')),
                'guarantee_description' => trim((string) ($row['guarantee_description'] ?? '')),
            ];
        }
        $type = trim((string) ($guarantee['guarantee_type'] ?? ''));
        $newGuarantees = [];
        if ($type !== '') {
            $description = trim((string) ($guarantee['guarantee_description'] ?? ''));
            $other = trim((string) ($guarantee['guarantee_type_other'] ?? ''));
            if ($type === 'سایر' && $other !== '') $description = 'نوع ضمانت: ' . $other . ($description !== '' ? "\n" . $description : '');
            $newGuarantees[] = [
                'guarantee_type' => $type,
                'guarantee_count' => max(1, (int) to_english_digits($guarantee['guarantee_count'] ?? 1)),
                'guarantee_amount' => normalize_money($guarantee['guarantee_amount'] ?? 0),
                'guarantee_serial' => trim(to_english_digits($guarantee['guarantee_serial'] ?? '')),
                'guarantee_description' => $description,
            ];
        }
        if ($oldGuarantees !== $newGuarantees) {
            $changes[] = 'guarantee';
        }

        $normalizePeople = static function (array $rows): array {
            $result = [];
            foreach ($rows as $row) {
                $name = trim((string) ($row['full_name'] ?? ''));
                if ($name === '') continue;
                $result[] = [
                    'full_name' => $name,
                    'father_name' => trim((string) ($row['father_name'] ?? '')),
                    'national_id' => trim(to_english_digits($row['national_id'] ?? '')),
                    'mobile' => trim(to_english_digits($row['mobile'] ?? '')),
                    'address' => trim((string) ($row['address'] ?? '')),
                    'relationship' => trim((string) ($row['relationship'] ?? '')),
                    'description' => trim((string) ($row['description'] ?? '')),
                ];
            }
            usort($result, static function ($a, $b) { return strcmp(json_encode($a), json_encode($b)); });
            return $result;
        };
        if ($normalizePeople($old['guarantor_people'] ?? []) !== $normalizePeople($guarantorPeople)) {
            $changes[] = 'people';
        }

        $oldGuarantors = array_map('intval', array_column(self::fetchAll('SELECT guarantor_id FROM contract_guarantors WHERE contract_id = ? ORDER BY guarantor_id', [$contractId]), 'guarantor_id'));
        $newGuarantors = array_values(array_unique(array_filter(array_map('intval', $guarantorIds))));
        sort($oldGuarantors);
        sort($newGuarantors);
        if ($oldGuarantors !== $newGuarantors) {
            $changes[] = 'links';
        }
        return $changes;
    }

    public static function financedAmount(array $data)
    {
        return max(0, normalize_money($data['principal_amount'] ?? 0) - normalize_money($data['down_payment_amount'] ?? 0));
    }

    public static function validateFinancialData(array $data)
    {
        $principalRaw = to_english_digits((string) ($data['principal_amount'] ?? ''));
        $downPaymentRaw = to_english_digits((string) ($data['down_payment_amount'] ?? ''));
        $principal = normalize_money($data['principal_amount'] ?? 0);
        $downPayment = normalize_money($data['down_payment_amount'] ?? 0);
        $months = (int) to_english_digits($data['months'] ?? 0);
        if (strpos($principalRaw, '-') !== false || strpos($downPaymentRaw, '-') !== false) {
            throw new InvalidArgumentException('مبلغ قرارداد و پیش‌پرداخت نمی‌تواند منفی باشد.');
        }
        if ($principal <= 0) {
            throw new InvalidArgumentException('مبلغ اصل قرارداد معتبر نیست.');
        }
        if ($downPayment < 0) {
            throw new InvalidArgumentException('مبلغ پیش‌پرداخت نمی‌تواند منفی باشد.');
        }
        if ($downPayment > $principal) {
            throw new InvalidArgumentException('مبلغ پیش‌پرداخت نمی‌تواند بیشتر از مبلغ اصل قرارداد باشد.');
        }
        if ($months <= 0) {
            throw new InvalidArgumentException('تعداد اقساط معتبر نیست.');
        }
    }

    protected static function maxSerial($prefix = null)
    {
        if ($prefix !== null) {
            $row = self::fetch('SELECT MAX(serial) AS max_serial FROM contracts WHERE prefix = ?', [$prefix]);
            return (int) ($row['max_serial'] ?? 0);
        }
        $row = self::fetch('SELECT MAX(serial) AS max_serial FROM contracts');
        return (int) ($row['max_serial'] ?? 0);
    }

    protected static function uniqueNumber($format, $prefix, &$serial)
    {
        do {
            $number = self::formatContractNumber($format, $prefix, $serial);
            $exists = self::fetch('SELECT id FROM contracts WHERE contract_number = ?', [$number]);
            if ($exists) {
                $serial++;
            }
        } while ($exists);
        return $number;
    }

    protected static function formatContractNumber($format, $prefix, $serial)
    {
        $format = trim((string) $format);
        if ($format === '') {
            $format = '{PREFIX}-{SERIAL:6}';
        }
        if (preg_match('/^0+$/', $format)) {
            return str_pad((string) $serial, strlen($format), '0', STR_PAD_LEFT);
        }
        $number = preg_replace_callback('/\{SERIAL(?::(\d+))?\}/i', function ($matches) use ($serial) {
            $width = isset($matches[1]) ? max(1, (int) $matches[1]) : 0;
            return $width ? str_pad((string) $serial, $width, '0', STR_PAD_LEFT) : (string) $serial;
        }, $format);
        $number = str_replace(['{PREFIX}', '{prefix}'], $prefix, $number);
        if ($number === $format && preg_match('/^(.*?)(\d+)$/', $format, $matches)) {
            return $matches[1] . str_pad((string) $serial, strlen($matches[2]), '0', STR_PAD_LEFT);
        }
        if ($number === $format && strpos($format, '{') === false) {
            return $format . str_pad((string) $serial, 6, '0', STR_PAD_LEFT);
        }
        return $number;
    }

    protected static function syncGuarantors($contractId, array $guarantorIds, $customerId = null)
    {
        self::execute('DELETE FROM contract_guarantors WHERE contract_id = ?', [(int) $contractId]);
        $guarantorIds = array_unique(array_filter(array_map('intval', $guarantorIds)));
        foreach ($guarantorIds as $guarantorId) {
            if ($customerId && (int) $guarantorId === (int) $customerId) {
                continue;
            }
            $guarantor = self::fetch(
                "SELECT id FROM users WHERE id = ? AND role = 'customer' AND status = 'active' AND archived_at IS NULL LIMIT 1",
                [(int) $guarantorId]
            );
            if (!$guarantor) {
                throw new InvalidArgumentException('ضامن انتخاب‌شده معتبر نیست.');
            }
            self::execute('INSERT INTO contract_guarantors (contract_id, guarantor_id) VALUES (?, ?)', [(int) $contractId, $guarantorId]);
        }
    }
}
