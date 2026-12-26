<?php

class ContractDocument extends Model
{
    protected static $schemaReady = false;

    public static function ensureSchema()
    {
        if (self::$schemaReady) {
            return;
        }
        // Contract-document schema is provisioned by installation and migrations, never by a page request.
        self::$schemaReady = true;
    }

    public static function variables()
    {
        return array_keys(self::variableDescriptions());
    }

    public static function variableDescriptions()
    {
        return [
            '{{contract_number}}' => 'شماره قرارداد',
            '{{contract_date}}' => 'تاریخ قرارداد',
            '{{document_title}}' => 'عنوان چاپی قرارداد',
            '{{document_header}}' => 'هدر چاپی قرارداد',
            '{{company_name}}' => 'نام مجموعه',
            '{{company_representative_name}}' => 'نام نماینده مجموعه',
            '{{company_representative_national_id}}' => 'کد ملی نماینده مجموعه',
            '{{company_address}}' => 'آدرس مجموعه',
            '{{company_postal_code}}' => 'کد پستی مجموعه',
            '{{company_phone}}' => 'شماره تماس مجموعه',
            '{{customer_full_name}}' => 'نام و نام خانوادگی مشتری',
            '{{customer_father_name}}' => 'نام پدر مشتری',
            '{{customer_national_id}}' => 'کد ملی مشتری',
            '{{customer_issued_from}}' => 'محل صدور مشتری',
            '{{customer_mobile}}' => 'شماره موبایل مشتری',
            '{{customer_secondary_phone}}' => 'شماره تماس دوم مشتری',
            '{{customer_address}}' => 'آدرس مشتری',
            '{{items_table}}' => 'جدول کالاهای قرارداد',
            '{{installments_guarantees_table}}' => 'جدول اقساط و ضمانت',
            '{{guarantors_section}}' => 'بخش مشخصات ضامن‌ها',
            '{{guarantee_type}}' => 'نوع ضمانت',
            '{{guarantee_count}}' => 'تعداد ضمانت',
            '{{guarantee_amount}}' => 'مبلغ ضمانت',
            '{{guarantee_serial}}' => 'شناسه چک یا سفته',
            '{{guarantee_description}}' => 'توضیحات ضمانت',
            '{{installment_count}}' => 'تعداد اقساط',
            '{{total_contract_amount}}' => 'مبلغ اصل قرارداد',
            '{{down_payment_amount}}' => 'مبلغ پیش‌پرداخت',
            '{{remaining_amount}}' => 'مانده قابل تقسیط',
            '{{monthly_penalty_rate}}' => 'نرخ جریمه عادی ماهانه',
            '{{legal_monthly_penalty_rate}}' => 'نرخ جریمه حقوقی ماهانه',
            '{{late_penalty_grace_days}}' => 'مدت تنفس دیرکرد به روز',
            '{{legal_penalty_clause}}' => 'متن تایید جریمه حقوقی',
            '{{first_due_date}}' => 'تاریخ اولین سررسید',
            '{{last_due_date}}' => 'تاریخ آخرین سررسید',
            '{{signature_section}}' => 'محل امضاها',
        ];
    }

    public static function defaultTemplate()
    {
        return <<<'TEXT'
این قرارداد فیمابین:

موجر: {{company_representative_name}} به شماره ملی {{company_representative_national_id}} به نشانی {{company_address}}، کدپستی {{company_postal_code}} که از این پس "موبایل پروما" نامیده می‌شود.

مستأجر: اینجانب {{customer_full_name}} فرزند {{customer_father_name}} به شماره ملی {{customer_national_id}} صادره از {{customer_issued_from}}، به شماره تماس {{customer_mobile}} و {{customer_secondary_phone}} ساکن {{customer_address}} که از این پس "امانت‌دار" نامیده می‌شود، منعقد گردید.

ماده ۱ - مشخصات کالای امانت

موبایل پروما، کالاهای مشخص‌شده در جدول زیر را در تاریخ تنظیم قرارداد به صورت امانت در اختیار امانت‌دار قرار می‌دهد که از این پس "کالای امانت" نامیده می‌شود:

{{items_table}}

ماده ۲ - شرایط ضمانت و پرداخت اقساط

امانت‌دار تعداد {{guarantee_count}} {{guarantee_type}} نزد موبایل پروما به عنوان ضمانت کالای امانت گرو گذاشته و متعهد می‌شود مطابق جدول زیر اقساط تعیین‌شده را پرداخت نماید:

{{installments_guarantees_table}}

{{guarantors_section}}

ماده ۳ - تعهدات امانت‌دار

- امانت‌دار متعهد است کالای امانت را با رعایت اصول نگهداری، در شرایط سالم و بدون آسیب حفظ کند.
- امانت‌دار موظف است اقساط تعیین‌شده را در موعد مقرر پرداخت نماید.
- در صورت عدم پرداخت اقساط، مشمول جرایم مقرر در ماده ۴ خواهد شد.
- در صورت مفقودی یا سرقت کالای امانت، امانت‌دار موظف است ظرف ۴۸ ساعت مراتب را به موبایل پروما و مراجع قانونی اطلاع دهد و ادامه پرداخت اقساط طبق قرارداد الزامی است.

ماده ۴ - شرایط تأخیر در پرداخت و عواقب آن

- در صورت تأخیر در پرداخت هر قسط، تا پیش از ارجاع یا ثبت پرونده حقوقی، بابت هر ماه دیرکرد، {{monthly_penalty_rate}} درصد از مانده قسط به عنوان جریمه تأخیر عادی محاسبه می‌شود.
- در صورت ورود قرارداد به مرحله حقوقی یا شکایت، از همان تاریخ به بعد بابت هر ماه دیرکرد، {{legal_monthly_penalty_rate}} مرکب درصد از مانده قسط به عنوان جریمه تأخیر حقوقی محاسبه می‌شود.
- تا {{late_penalty_grace_days}} روز پس از سررسید هر قسط، جریمه دیرکرد محاسبه نمی‌شود و پس از پایان این مهلت، جریمه از روز بعد محاسبه خواهد شد.
- {{legal_penalty_clause}}
- در صورت تأخیر بیش از ۲۰ روز، موبایل پروما مجاز است کالای امانت را بازپس گیرد و ضمانت ارائه‌شده را وصول نماید.
- اگر ظرف ۷ روز پس از اخطار رسمی، کالای امانت در شرایط اولیه بازگردانده نشود، موبایل پروما حق شکایت و اعلام سرقت را دارد.
- در صورت نقص یا خسارت به کالای امانت، امانت‌دار موظف به جبران خسارت طبق نظر کارشناس رسمی می‌باشد.
- در صورت بازپس‌گیری کالا، تمامی مبالغ پرداخت‌شده نزد موبایل پروما باقی می‌ماند و امانت‌دار حق اعتراض ندارد.
- در صورت اقامه دعوی توسط موبایل پروما، تمامی هزینه‌های قانونی و دادرسی بر عهده امانت‌دار خواهد بود.

ماده ۵ - تملک کالا پس از پرداخت اقساط

پس از پرداخت کلیه اقساط، امانت‌دار با مراجعه به موبایل پروما می‌تواند کالا را به طور کامل خریداری نموده و مدارک ضمانتی خود را بازپس گیرد. اگر ضمانت از نوع چک باشد، چک وصول خواهد شد و پس از تملک کالا، چک عودت داده نمی‌شود.

ماده ۶ - فسخ قرارداد

در صورت عدم پرداخت قسط توسط مستأجر، با رعایت مهلت ۷ روز پس از اخطار، موجر حق فسخ یک‌جانبه قرارداد را خواهد داشت.

کلیه اختلافات ناشی از اجرا یا تفسیر این قرارداد، در مرحله اول از طریق سازش و مذاکره و در صورت عدم حصول نتیجه، در دادگاه‌های عمومی آشخانه قابل پیگیری خواهد بود.

{{signature_section}}
TEXT;
    }

    public static function items($contractId)
    {
        self::ensureSchema();
        return self::fetchAll('SELECT * FROM contract_items WHERE contract_id = ? ORDER BY id', [(int) $contractId]);
    }

    public static function itemsForContracts(array $contractIds)
    {
        return self::groupedByContract('contract_items', $contractIds);
    }

    public static function guarantees($contractId)
    {
        self::ensureSchema();
        return self::fetchAll('SELECT * FROM contract_guarantees WHERE contract_id = ? ORDER BY id', [(int) $contractId]);
    }

    public static function guaranteesForContracts(array $contractIds)
    {
        return self::groupedByContract('contract_guarantees', $contractIds);
    }

    public static function guarantorPeople($contractId)
    {
        self::ensureSchema();
        return self::fetchAll('SELECT * FROM contract_guarantor_people WHERE contract_id = ? ORDER BY id', [(int) $contractId]);
    }

    /**
     * Canonical document guarantors. Existing customer guarantors are attached
     * through contract_guarantors, while the legacy "new guarantor" form
     * creates a contract-bound person. Both render identically in the document.
     */
    public static function guarantorsForDocument($contractId)
    {
        self::ensureSchema();
        $contractId = (int) $contractId;
        $linked = [];
        try {
            $linked = self::fetchAll(
                'SELECT cg.guarantor_id, COALESCE(s.full_name, u.full_name) AS full_name,
                        COALESCE(s.father_name, u.father_name) AS father_name,
                        COALESCE(s.national_id, u.national_id) AS national_id,
                        COALESCE(s.mobile, u.mobile) AS mobile,
                        COALESCE(s.address, u.address) AS address,
                        COALESCE(s.relationship, \'ضامن قرارداد\') AS relationship,
                        COALESCE(s.description, \'\') AS description,
                        CASE WHEN s.id IS NULL THEN \'live_fallback\' ELSE \'linked_snapshot\' END AS source_type
                 FROM contract_guarantors cg
                 JOIN users u ON u.id = cg.guarantor_id
                 LEFT JOIN contract_guarantor_snapshots s
                    ON s.contract_id = cg.contract_id AND s.guarantor_id = cg.guarantor_id
                 WHERE cg.contract_id = ?
                 ORDER BY cg.guarantor_id ASC',
                [$contractId]
            );
        } catch (Throwable $e) {
            if (!self::missingGuarantorSnapshotTable($e)) {
                throw $e;
            }
            $linked = self::fetchAll(
                'SELECT cg.guarantor_id, u.full_name, u.father_name, u.national_id, u.mobile, u.address,
                        \'ضامن قرارداد\' AS relationship, \'\' AS description, \'live_fallback\' AS source_type
                 FROM contract_guarantors cg
                 JOIN users u ON u.id = cg.guarantor_id
                 WHERE cg.contract_id = ?
                 ORDER BY cg.guarantor_id ASC',
                [$contractId]
            );
        }

        $manual = self::guarantorPeople($contractId);
        foreach ($manual as &$person) {
            $person['guarantor_id'] = null;
            $person['source_type'] = 'contract_person';
            // A new guarantor now also has a customer account. Keep the contract
            // snapshot (including relationship/address), but render that person once.
            foreach ($linked as $key => $account) {
                $identity = trim(to_english_digits($person['national_id'] ?? ''));
                if ($identity !== '' && $identity === trim(to_english_digits($account['national_id'] ?? ''))) {
                    $person['guarantor_id'] = (int) $account['guarantor_id'];
                    unset($linked[$key]);
                }
            }
        }
        unset($person);

        return array_merge($linked, $manual);
    }

    /** Captures linked profile data when it first becomes part of a contract. */
    public static function snapshotLinkedGuarantors($contractId, $actorId = null)
    {
        self::ensureSchema();
        try {
            self::execute(
                'INSERT IGNORE INTO contract_guarantor_snapshots
                    (contract_id, guarantor_id, full_name, father_name, national_id, mobile, address, relationship, description, created_by, created_at)
                 SELECT cg.contract_id, u.id, u.full_name, u.father_name, u.national_id, u.mobile, u.address,
                        \'ضامن قرارداد\', NULL, ?, NOW()
                 FROM contract_guarantors cg
                 JOIN users u ON u.id = cg.guarantor_id
                 WHERE cg.contract_id = ?',
                [$actorId ? (int) $actorId : null, (int) $contractId]
            );
        } catch (Throwable $e) {
            if (!self::missingGuarantorSnapshotTable($e)) {
                throw $e;
            }
        }
    }

    public static function guarantorPeopleForContracts(array $contractIds)
    {
        return self::groupedByContract('contract_guarantor_people', $contractIds);
    }

    /**
     * Contract index pages preload edit dialogs. Fetch every relation for the
     * visible page at once instead of issuing one query per contract/dialog.
     */
    protected static function groupedByContract($table, array $contractIds)
    {
        self::ensureSchema();
        $allowed = ['contract_items', 'contract_guarantees', 'contract_guarantor_people'];
        if (!in_array($table, $allowed, true)) {
            throw new InvalidArgumentException('رابط سند قرارداد معتبر نیست.');
        }
        $contractIds = array_values(array_unique(array_filter(array_map('intval', $contractIds))));
        if (!$contractIds) {
            return [];
        }

        $result = array_fill_keys($contractIds, []);
        $placeholders = implode(',', array_fill(0, count($contractIds), '?'));
        $rows = self::fetchAll(
            'SELECT * FROM `' . $table . '` WHERE contract_id IN (' . $placeholders . ') ORDER BY contract_id ASC, id ASC',
            $contractIds
        );
        foreach ($rows as $row) {
            $result[(int) $row['contract_id']][] = $row;
        }
        return $result;
    }

    public static function document($contractId)
    {
        self::ensureSchema();
        try {
            $version = self::fetch(
                'SELECT id AS document_version_id, contract_id, version_number, rendered_title, rendered_header, rendered_body, source, checksum, is_published, is_finalized, generated_by, created_at
                 FROM contract_document_versions
                 WHERE contract_id = ? AND is_published = 1
                 ORDER BY version_number DESC, id DESC LIMIT 1',
                [(int) $contractId]
            );
            if ($version) {
                return $version;
            }
        } catch (Throwable $e) {
            if (!self::missingVersionTable($e)) {
                throw $e;
            }
        }
        return self::fetch('SELECT * FROM generated_contract_documents WHERE contract_id = ?', [(int) $contractId]);
    }

    /**
     * The canonical, immutable-at-read-time representation used by both the
     * on-screen contract preview and the printable document. Keeping this
     * assembly in one place prevents a future view change from reintroducing
     * divergent guarantor, title or fallback-rendering queries.
     *
     * This method deliberately does not regenerate persisted documents. A
     * finalized legal document must only change through its explicit version
     * workflow, never because somebody opened a preview or print route.
     */
    public static function viewModel($contractId)
    {
        $contractId = (int) $contractId;
        $document = self::document($contractId);

        return [
            'document' => $document,
            'title' => trim((string) ($document['rendered_title'] ?? '')) ?: self::renderTitle($contractId),
            'header' => trim((string) ($document['rendered_header'] ?? '')) ?: self::renderHeader($contractId),
            'body' => (string) ($document['rendered_body'] ?? self::render($contractId)),
            'guarantors' => self::guarantorsForDocument($contractId),
        ];
    }

    /** Put the configured representative signature into the seller's print box only. */
    public static function injectSellerSignature($body, array $settings, array $contract)
    {
        $body = (string) $body;
        $signaturePath = trim((string) ($settings['contract_seller_signature_path'] ?? ''));
        if ($signaturePath === '' || strpos($body, 'data-contract-seller-signature') !== false) return $body;

        $sellerName = trim((string) ($settings['company_representative_name'] ?? ''))
            ?: trim((string) ($settings['company_name'] ?? ''))
            ?: 'نماینده مجموعه';
        $imageUrl = asset_url($signaturePath);
        $signatureBox = '<div class="contract-signature-box contract-seller-signature" data-contract-seller-signature>'
            . '<img src="' . e($imageUrl) . '" alt="امضای ' . e($sellerName) . '">'
            . '<span>امضای ' . e($sellerName) . '</span></div>';

        $boxPattern = '~<div\b(?=[^>]*\bclass\s*=\s*(["\'])[^"\']*\bcontract-signature-box\b[^"\']*\1)[^>]*>.*?</div>~isu';
        $bodyWithSeller = preg_replace_callback($boxPattern, static function () use ($signatureBox) { return $signatureBox; }, $body, 1, $replaced);
        if (is_string($bodyWithSeller) && $replaced > 0) return $bodyWithSeller;

        $gridPattern = '~(<(?:section|div)\b(?=[^>]*\bclass\s*=\s*(["\'])[^"\']*\bcontract-signature-grid\b[^"\']*\2)[^>]*>)~i';
        $bodyWithSeller = preg_replace_callback($gridPattern, static function ($match) use ($signatureBox) { return $match[1] . $signatureBox; }, $body, 1, $gridCount);
        if (is_string($bodyWithSeller) && $gridCount > 0) return $bodyWithSeller;
        return $body . '<section class="contract-signature-grid">' . $signatureBox . '</section>';
    }

    public static function versions($contractId)
    {
        self::ensureSchema();
        try {
            return self::fetchAll('SELECT v.*, u.full_name AS generated_by_name FROM contract_document_versions v LEFT JOIN users u ON u.id = v.generated_by WHERE v.contract_id = ? ORDER BY v.version_number DESC, v.id DESC', [(int) $contractId]);
        } catch (Throwable $e) {
            if (!self::missingVersionTable($e)) {
                throw $e;
            }
            return [];
        }
    }

    public static function logs($contractId)
    {
        self::ensureSchema();
        return self::fetchAll(
            "SELECT l.*, u.full_name AS changed_by_name
             FROM contract_change_logs l
             LEFT JOIN users u ON u.id = l.changed_by
             WHERE l.contract_id = ?
             ORDER BY l.id DESC",
            [(int) $contractId]
        );
    }

    public static function saveItems($contractId, array $items)
    {
        self::ensureSchema();
        self::execute('DELETE FROM contract_items WHERE contract_id = ?', [(int) $contractId]);
        foreach ($items as $item) {
            $model = trim((string) ($item['product_model'] ?? ''));
            if ($model === '') {
                continue;
            }
            self::execute(
                'INSERT INTO contract_items (contract_id, product_model, imei_1, imei_2, description, created_at)
                 VALUES (?, ?, ?, ?, ?, NOW())',
                [
                    (int) $contractId,
                    $model,
                    trim(to_english_digits($item['imei_1'] ?? '')) ?: null,
                    trim(to_english_digits($item['imei_2'] ?? '')) ?: null,
                    trim((string) ($item['description'] ?? '')) ?: null,
                ]
            );
        }
    }

    public static function saveGuarantee($contractId, array $data)
    {
        self::ensureSchema();
        self::execute('DELETE FROM contract_guarantees WHERE contract_id = ?', [(int) $contractId]);
        $type = trim((string) ($data['guarantee_type'] ?? ''));
        if ($type === '') {
            return;
        }
        $description = trim((string) ($data['guarantee_description'] ?? ''));
        $other = trim((string) ($data['guarantee_type_other'] ?? ''));
        if ($type === 'سایر' && $other !== '') {
            $description = 'نوع ضمانت: ' . $other . ($description !== '' ? "\n" . $description : '');
        }
        self::execute(
            'INSERT INTO contract_guarantees (contract_id, guarantee_type, guarantee_count, guarantee_amount, guarantee_serial, guarantee_description, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                (int) $contractId,
                $type,
                max(1, (int) to_english_digits($data['guarantee_count'] ?? 1)),
                normalize_money($data['guarantee_amount'] ?? 0),
                trim(to_english_digits($data['guarantee_serial'] ?? '')) ?: null,
                $description ?: null,
            ]
        );
    }

    public static function saveGuarantorPeople($contractId, array $people)
    {
        self::ensureSchema();
        self::execute('DELETE FROM contract_guarantor_people WHERE contract_id = ?', [(int) $contractId]);
        foreach ($people as $person) {
            $name = trim((string) ($person['full_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            self::execute(
                'INSERT INTO contract_guarantor_people
                 (contract_id, full_name, father_name, national_id, mobile, address, relationship, description, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [
                    (int) $contractId,
                    $name,
                    trim((string) ($person['father_name'] ?? '')) ?: null,
                    trim(to_english_digits($person['national_id'] ?? '')) ?: null,
                    trim(to_english_digits($person['mobile'] ?? '')) ?: null,
                    trim((string) ($person['address'] ?? '')) ?: null,
                    trim((string) ($person['relationship'] ?? '')) ?: null,
                    trim((string) ($person['description'] ?? '')) ?: null,
                ]
            );
        }
    }

    public static function generate($contractId, $generatedBy = null)
    {
        self::ensureSchema();
        self::assertEditableContract($contractId);
        $effectiveTemplate = ContractTemplateService::getEffectiveTemplate();
        $templateVersionId = !empty($effectiveTemplate['id']) ? (int) $effectiveTemplate['id'] : null;
        $rendered = self::render((int) $contractId);
        $title = self::renderTitle((int) $contractId);
        $header = self::renderHeader((int) $contractId);
        $existing = self::document((int) $contractId);
        self::execute(
            'INSERT INTO generated_contract_documents (contract_id, template_version_id, template_status, rendered_title, rendered_header, rendered_body, generated_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), NULL)
             ON DUPLICATE KEY UPDATE template_version_id = VALUES(template_version_id), template_status = VALUES(template_status), rendered_title = VALUES(rendered_title), rendered_header = VALUES(rendered_header), rendered_body = VALUES(rendered_body), generated_by = VALUES(generated_by), updated_at = NOW()',
            [(int) $contractId, $templateVersionId, 'current', $title, $header, $rendered, $generatedBy ? (int) $generatedBy : null]
        );
        self::recordVersion((int) $contractId, $title, $header, $rendered, 'generated', $generatedBy, $templateVersionId);
        self::log(
            (int) $contractId,
            $existing ? 'regenerate_document' : 'generate_document',
            $existing ? ['rendered_body' => $existing['rendered_body']] : null,
            ['rendered_title' => $title, 'rendered_header' => $header, 'rendered_body' => $rendered],
            $existing ? 'تولید مجدد متن قرارداد' : 'تولید متن قرارداد',
            $generatedBy
        );
        return $rendered;
    }

    public static function saveRenderedBody($contractId, $body, $userId, $reason, $title = null, $header = null, bool $draftOnly = false)
    {
        self::ensureSchema();
        self::assertEditableContract($contractId, $draftOnly);
        $body = trim((string) $body);
        if ($body === '') {
            throw new InvalidArgumentException('متن قرارداد نمی‌تواند خالی باشد.');
        }
        $body = ContractTemplateRenderer::sanitizeHtml($body);
        $title = trim((string) ($title ?? '')) ?: self::renderTitle((int) $contractId);
        $header = trim((string) ($header ?? '')) ?: self::renderHeader((int) $contractId);
        if ($draftOnly) {
            self::begin();
            try {
                self::fetch('SELECT id FROM contracts WHERE id = ? FOR UPDATE', [(int) $contractId]);
                self::assertEditableContract($contractId, true);
                $version = self::recordVersion((int) $contractId, $title, $header, $body, 'manual', $userId, null, true);
                if ($version === null) {
                    throw new InvalidArgumentException('ذخیره پیش‌نویس به جدول نسخه‌های سند نیاز دارد.');
                }
                self::log((int) $contractId, 'edit_document_draft', null, ['version_id' => $version], $reason ?: 'ویرایش پیش‌نویس قرارداد', $userId);
                self::commit();
                return;
            } catch (Throwable $e) {
                self::rollBack();
                throw $e;
            }
        }
        $existing = self::document((int) $contractId);
        self::execute(
            'INSERT INTO generated_contract_documents (contract_id, rendered_title, rendered_header, rendered_body, generated_by, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, NOW(), NULL)
             ON DUPLICATE KEY UPDATE rendered_title = VALUES(rendered_title), rendered_header = VALUES(rendered_header), rendered_body = VALUES(rendered_body), generated_by = VALUES(generated_by), updated_at = NOW()',
            [(int) $contractId, $title, $header, $body, $userId ? (int) $userId : null]
        );
        self::recordVersion((int) $contractId, $title, $header, $body, 'manual', $userId);
        self::log(
            (int) $contractId,
            'edit_document',
            $existing ? ['rendered_body' => $existing['rendered_body']] : null,
            ['rendered_title' => $title, 'rendered_header' => $header, 'rendered_body' => $body],
            $reason ?: 'ویرایش دستی متن قرارداد',
            $userId
        );
    }

    public static function publishVersion($versionId, $userId = null)
    {
        self::ensureSchema();
        $version = self::fetch('SELECT * FROM contract_document_versions WHERE id = ? LIMIT 1', [(int) $versionId]);
        if (!$version) {
            throw new InvalidArgumentException('نسخه قرارداد پیدا نشد.');
        }
        if (($version['source'] ?? '') === 'amendment_draft') {
            throw new InvalidArgumentException('پیش‌نویس الحاقیه تا ثبت مستند رضایت طرف قرارداد قابل انتشار نیست.');
        }
        self::assertEditableContract((int) $version['contract_id']);
        self::begin();
        try {
            self::execute('UPDATE contract_document_versions SET is_published = 0 WHERE contract_id = ?', [(int) $version['contract_id']]);
            self::execute('UPDATE contract_document_versions SET is_published = 1 WHERE id = ?', [(int) $versionId]);
            self::log((int) $version['contract_id'], 'publish_document_version', null, ['version_id' => (int) $versionId], 'انتشار نسخه قرارداد', $userId);
            self::commit();
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }

    public static function finalizeVersion($versionId, $userId = null)
    {
        self::ensureSchema();
        $version = self::fetch('SELECT * FROM contract_document_versions WHERE id = ? LIMIT 1', [(int) $versionId]);
        if (!$version) {
            throw new InvalidArgumentException('نسخه قرارداد پیدا نشد.');
        }
        if (($version['source'] ?? '') === 'amendment_draft') {
            throw new InvalidArgumentException('پیش‌نویس الحاقیه بدون ثبت رضایت طرف قرارداد قابل نهایی‌سازی نیست.');
        }
        self::assertEditableContract((int) $version['contract_id']);
        self::begin();
        try {
            self::execute('UPDATE contract_document_versions SET is_published = 0 WHERE contract_id = ?', [(int) $version['contract_id']]);
            self::execute('UPDATE contract_document_versions SET is_published = 1, is_finalized = 1 WHERE id = ?', [(int) $versionId]);
            self::log((int) $version['contract_id'], 'finalize_document_version', null, ['version_id' => (int) $versionId], 'نهایی‌سازی نسخه قرارداد', $userId);
            self::commit();
        } catch (Throwable $e) {
            self::rollBack();
            throw $e;
        }
    }

    /** Store an internal amendment addendum without publishing or finalizing it. */
    public static function recordAmendmentDraftVersion(array $data): ?int
    {
        self::ensureSchema();
        if (!Model::db()->inTransaction()) throw new LogicException('پیش‌نویس الحاقیه باید در تراکنش اصلاحیه ثبت شود.');
        if (!SchemaGuard::tableExists('contract_document_versions') || !SchemaGuard::columnsExist('contract_document_versions', ['version_number', 'rendered_title', 'rendered_header', 'rendered_body', 'source', 'checksum', 'is_published', 'is_finalized', 'generated_by', 'created_at'])) return null;
        $direct = !empty($data['direct_registration']);
        $required = ['contract_id', 'amendment_number', 'financial_version_id', 'requested_by', 'generated_by'];
        if (!$direct) $required[] = 'approved_by';
        foreach ($required as $key) {
            if ((int) ($data[$key] ?? 0) <= 0) throw new InvalidArgumentException('اطلاعات نسخه سند اصلاحیه کامل نیست.');
        }
        $contractId = (int) $data['contract_id'];
        $contract = self::fetch('SELECT contract_number FROM contracts WHERE id = ? FOR UPDATE', [$contractId]);
        if (!$contract) throw new InvalidArgumentException('قرارداد نسخه سند اصلاحیه پیدا نشد.');
        $before = is_array($data['before'] ?? null) ? $data['before'] : [];
        $after = is_array($data['after'] ?? null) ? $data['after'] : [];
        $escape = static function ($value): string {
            return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $terms = [
            'principal_amount' => 'اصل قرارداد', 'down_payment_amount' => 'پیش‌پرداخت',
            'monthly_interest_rate' => 'نرخ سود ماهانه', 'interest_type' => 'روش محاسبه سود',
            'months' => 'تعداد اقساط', 'start_date' => 'تاریخ شروع', 'first_due_date' => 'اولین سررسید',
        ];
        $html = '<div dir="rtl"><h2>پیش‌نویس داخلی الحاقیه شماره ' . (int) $data['amendment_number'] . '</h2>'
            . '<p><strong>قرارداد:</strong> ' . $escape($contract['contract_number'] ?? $contractId) . '</p>'
            . '<p><strong>وضعیت حقوقی:</strong> ' . ($direct ? 'تغییر مستقیماً توسط مدیر ثبت شده است.' : 'تأیید داخلی اصلاحیه ثبت شده است.')
            . ' رضایت یا امضای طرف قرارداد در سامانه ثبت نشده است. این متن پیش‌نویس است و به‌تنهایی سند لازم‌الاجرا محسوب نمی‌شود.</p>'
            . '<p><strong>تاریخ اثرگذاری:</strong> ' . $escape($data['effective_on'] ?? '') . '</p>'
            . '<p><strong>علت:</strong> ' . nl2br($escape($data['reason'] ?? ''), false) . '</p>'
            . '<p><strong>' . ($direct ? 'مدیر ثبت‌کننده' : 'درخواست‌کننده') . ':</strong> ' . $escape($data['requested_by_name'] ?? $data['requested_by'])
            . ($direct ? '' : ' &nbsp; <strong>تأییدکننده داخلی:</strong> ' . $escape($data['approved_by_name'] ?? $data['approved_by'])) . '</p>'
            . '<h3>شرایط مالی قبل و بعد</h3><table><thead><tr><th>شرط</th><th>قبل</th><th>بعد</th></tr></thead><tbody>';
        foreach ($terms as $key => $label) {
            $old = $before['terms'][$key] ?? '';
            $new = $after['terms'][$key] ?? '';
            if (in_array($key, ['principal_amount', 'down_payment_amount'], true)) {
                $old = number_format(normalize_money($old));
                $new = number_format(normalize_money($new));
            }
            $html .= '<tr><th>' . $escape($label) . '</th><td>' . $escape($old) . '</td><td>' . $escape($new) . '</td></tr>';
        }
        $html .= '</tbody></table><h3>برنامه اقساط پس از اعمال داخلی</h3><table><thead><tr><th>شماره</th><th>سررسید</th><th>مبلغ</th><th>پرداخت ثبت‌شده</th><th>وضعیت</th></tr></thead><tbody>';
        foreach ((array) ($after['schedule'] ?? []) as $row) {
            if (!is_array($row) || ($row['status'] ?? '') === 'cancelled') continue;
            $html .= '<tr><td>' . $escape($row['installment_number'] ?? '') . '</td><td>' . $escape($row['due_date'] ?? '')
                . '</td><td>' . $escape(number_format(normalize_money($row['base_amount'] ?? 0)))
                . '</td><td>' . $escape(number_format(normalize_money($row['paid_amount'] ?? 0)))
                . '</td><td>' . $escape($row['status'] ?? '') . '</td></tr>';
        }
        $html .= '</tbody></table><p><strong>نسخه مالی مرتبط:</strong> ' . (int) $data['financial_version_id']
            . ' — <strong>شماره اصلاحیه:</strong> ' . (int) $data['amendment_number'] . '</p></div>';
        $title = 'پیش‌نویس داخلی الحاقیه قرارداد ' . (string) ($contract['contract_number'] ?? $contractId);
        $header = 'اصلاحیه ' . (int) $data['amendment_number'] . ' — تأیید طرف قرارداد ثبت نشده';
        $latest = self::fetch('SELECT version_number FROM contract_document_versions WHERE contract_id = ? ORDER BY version_number DESC, id DESC LIMIT 1 FOR UPDATE', [$contractId]);
        $versionNumber = (int) ($latest['version_number'] ?? 0) + 1;
        $checksum = hash('sha256', $title . "\0" . $header . "\0" . $html);
        self::execute(
            'INSERT INTO contract_document_versions (contract_id, template_version_id, version_number, rendered_title, rendered_header, rendered_body, source, checksum, is_published, is_finalized, generated_by, created_at)
             VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 0, 0, ?, NOW())',
            [$contractId, $versionNumber, $title, $header, $html, 'amendment_draft', $checksum, (int) $data['generated_by']]
        );
        return (int) self::lastInsertId();
    }

    protected static function recordVersion($contractId, $title, $header, $body, $source, $userId = null, $templateVersionId = null, bool $draftOnly = false)
    {
        try {
            $checksum = hash('sha256', (string) $title . "\0" . (string) $header . "\0" . (string) $body);
            $latest = self::fetch('SELECT * FROM contract_document_versions WHERE contract_id = ? ORDER BY version_number DESC, id DESC LIMIT 1', [(int) $contractId]);
            if ($latest && (!$draftOnly || (($latest['source'] ?? '') === 'manual' && empty($latest['is_published']) && empty($latest['is_finalized'])))
                && hash_equals((string) $latest['checksum'], $checksum)) {
                return (int) $latest['id'];
            }
            $versionNumber = ((int) ($latest['version_number'] ?? 0)) + 1;
            $finalized = self::fetch('SELECT id FROM contract_document_versions WHERE contract_id = ? AND is_finalized = 1 LIMIT 1', [(int) $contractId]);
            $published = ($draftOnly || $finalized) ? 0 : 1;
            if ($published) {
                self::execute('UPDATE contract_document_versions SET is_published = 0 WHERE contract_id = ?', [(int) $contractId]);
            }
            self::execute(
                'INSERT INTO contract_document_versions (contract_id, template_version_id, version_number, rendered_title, rendered_header, rendered_body, source, checksum, is_published, is_finalized, generated_by, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, NOW())',
                [(int) $contractId, $templateVersionId ? (int) $templateVersionId : null, $versionNumber, $title, $header, $body, trim((string) $source) ?: 'generated', $checksum, $published, $userId ? (int) $userId : null]
            );
            return (int) self::lastInsertId();
        } catch (Throwable $e) {
            if (!self::missingVersionTable($e)) {
                throw $e;
            }
            return null;
        }
    }

    protected static function assertEditableContract($contractId, bool $draftOnly = false)
    {
        $contract = Contract::find((int) $contractId);
        if (!$contract) {
            throw new InvalidArgumentException('قرارداد پیدا نشد.');
        }
        if (($contract['status'] ?? '') === 'cancelled') {
            throw new InvalidArgumentException('قرارداد لغوشده فقط قابل مشاهده و چاپ است و متن آن قابل تغییر نیست.');
        }
        if (!$draftOnly && self::hasUnconsentedAmendment((int) $contractId)) {
            throw new InvalidArgumentException('پس از اعمال داخلی اصلاحیه، تولید، انتشار یا نهایی‌سازی سند تا ثبت مستند رضایت طرف قرارداد متوقف است.');
        }
    }

    public static function hasUnconsentedAmendment(int $contractId): bool
    {
        if (!SchemaGuard::tableExists('contract_amendments')) return false;
        return (bool) self::fetch("SELECT id FROM contract_amendments WHERE contract_id = ? AND status = 'applied' LIMIT 1", [$contractId]);
    }

    protected static function missingVersionTable(Throwable $e)
    {
        return $e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1146;
    }

    protected static function missingGuarantorSnapshotTable(Throwable $e)
    {
        return $e instanceof PDOException && (int) ($e->errorInfo[1] ?? 0) === 1146;
    }

    public static function renderTitle($contractId)
    {
        return self::renderPlainTemplate((int) $contractId, 'contract_document_title', 'قرارداد اجاره به شرط تملیک / امانت‌داری');
    }

    public static function renderHeader($contractId)
    {
        return self::renderPlainTemplate((int) $contractId, 'contract_document_header', "{{company_name}}\nشماره قرارداد: {{contract_number}} | تاریخ: {{contract_date}}\nامانت‌دار: {{customer_full_name}} | کد ملی: {{customer_national_id}}");
    }

    protected static function renderPlainTemplate($contractId, $settingKey, $fallback)
    {
        $contract = Contract::find((int) $contractId);
        if (!$contract) {
            throw new InvalidArgumentException('قرارداد پیدا نشد.');
        }
        $settings = Settings::allKeyed();
        $template = trim((string) ($settings[$settingKey] ?? '')) ?: $fallback;
        return trim(strtr($template, self::plainReplacements($contract, $settings)));
    }

    public static function previewTemplateHtml($template)
    {
        $template = trim((string) $template);
        if ($template === '') {
            $template = self::defaultTemplate();
        }
        return '<div class="contract-document-body">' . ContractTemplateRenderer::render($template, ContractTemplateRenderer::FORMAT_PLAIN) . '</div>';
    }

    public static function render($contractId)
    {
        $contract = Contract::find((int) $contractId);
        if (!$contract) {
            throw new InvalidArgumentException('قرارداد پیدا نشد.');
        }
        $settings = Settings::allKeyed();
        $effectiveTemplate = ContractTemplateService::getEffectiveTemplate();
        $template = (string) ($effectiveTemplate['body_source'] ?? self::defaultTemplate());
        $templateFormat = (string) ($effectiveTemplate['body_format'] ?? ContractTemplateRenderer::FORMAT_PLAIN);
        $items = self::items((int) $contractId);
        $guarantees = self::guarantees((int) $contractId);
        $guarantors = self::guarantorsForDocument((int) $contractId);
        $installments = Installment::all(['contract_id' => (int) $contractId]);
        $firstGuarantee = $guarantees[0] ?? [];
        $lastInstallment = $installments ? end($installments) : null;
        $remaining = max(0, normalize_money($contract['principal_amount'] ?? 0) - normalize_money($contract['down_payment_amount'] ?? 0));
        $legalPenaltyClause = self::legalPenaltyClause($settings);

        $replace = [
            '{{contract_number}}' => e($contract['contract_number']),
            '{{contract_date}}' => e(jdate($contract['start_date'])),
            '{{document_title}}' => e(self::renderTitle((int) $contractId)),
            '{{document_header}}' => nl2br(e(self::renderHeader((int) $contractId)), false),
            '{{company_name}}' => e($settings['company_name'] ?? ''),
            '{{company_representative_name}}' => e($settings['company_representative_name'] ?? ''),
            '{{company_representative_national_id}}' => e(to_persian_digits($settings['company_representative_national_id'] ?? '')),
            '{{company_address}}' => e($settings['company_address'] ?? ''),
            '{{company_postal_code}}' => e(to_persian_digits($settings['company_postal_code'] ?? '')),
            '{{company_phone}}' => e(to_persian_digits($settings['company_phone'] ?? '')),
            '{{customer_full_name}}' => e($contract['customer_name'] ?? ''),
            '{{customer_father_name}}' => e($contract['customer_father_name'] ?? ''),
            '{{customer_national_id}}' => e(to_persian_digits($contract['national_id'] ?? '')),
            '{{customer_issued_from}}' => e($contract['customer_issued_from'] ?? ''),
            '{{customer_mobile}}' => e(to_persian_digits($contract['mobile'] ?? '')),
            '{{customer_secondary_phone}}' => e(to_persian_digits($contract['secondary_phone'] ?? '')),
            '{{customer_address}}' => e($contract['customer_address'] ?? ''),
            '{{items_table}}' => self::itemsTable($items),
            '{{installments_guarantees_table}}' => self::installmentsGuaranteesTable($installments, $firstGuarantee),
            '{{guarantors_section}}' => self::guarantorsSection($guarantors),
            '{{guarantee_type}}' => e($firstGuarantee['guarantee_type'] ?? ''),
            '{{guarantee_count}}' => e(to_persian_digits($firstGuarantee['guarantee_count'] ?? 0)),
            '{{guarantee_amount}}' => e(money_toman($firstGuarantee['guarantee_amount'] ?? 0)),
            '{{guarantee_serial}}' => e(to_persian_digits($firstGuarantee['guarantee_serial'] ?? '')),
            '{{guarantee_description}}' => e($firstGuarantee['guarantee_description'] ?? ''),
            '{{installment_count}}' => e(to_persian_digits(count($installments))),
            '{{total_contract_amount}}' => money_toman($contract['principal_amount']),
            '{{down_payment_amount}}' => money_toman($contract['down_payment_amount'] ?? 0),
            '{{remaining_amount}}' => money_toman($remaining),
            '{{monthly_penalty_rate}}' => e(to_persian_digits($settings['monthly_penalty_rate'] ?? $contract['monthly_interest_rate'] ?? '0')),
            '{{legal_monthly_penalty_rate}}' => e(to_persian_digits($settings['legal_monthly_penalty_rate'] ?? $settings['monthly_penalty_rate'] ?? '0')),
            '{{late_penalty_grace_days}}' => e(to_persian_digits($settings['late_penalty_grace_days'] ?? '0')),
            '{{legal_penalty_clause}}' => e($legalPenaltyClause),
            '{{first_due_date}}' => e(jdate($contract['first_due_date'])),
            '{{last_due_date}}' => e($lastInstallment ? jdate($lastInstallment['due_date']) : ''),
            '{{signature_section}}' => self::signatureSection($guarantors),
        ];
        $html = ContractTemplateRenderer::render($template, $templateFormat, $replace);
        if (!self::templateContainsLegalPenalty($template)) {
            $html .= '<p class="contract-paragraph contract-note">' . e($legalPenaltyClause) . '</p>';
        }
        return '<div class="contract-document-body">' . $html . '</div>';
    }

    protected static function plainReplacements(array $contract, array $settings)
    {
        return [
            '{{contract_number}}' => (string) ($contract['contract_number'] ?? ''),
            '{{contract_date}}' => jdate($contract['start_date'] ?? date('Y-m-d')),
            '{{company_name}}' => (string) ($settings['company_name'] ?? ''),
            '{{company_representative_name}}' => (string) ($settings['company_representative_name'] ?? ''),
            '{{company_representative_national_id}}' => to_persian_digits($settings['company_representative_national_id'] ?? ''),
            '{{company_address}}' => (string) ($settings['company_address'] ?? ''),
            '{{company_postal_code}}' => to_persian_digits($settings['company_postal_code'] ?? ''),
            '{{company_phone}}' => to_persian_digits($settings['company_phone'] ?? ''),
            '{{customer_full_name}}' => (string) ($contract['customer_name'] ?? ''),
            '{{customer_father_name}}' => (string) ($contract['customer_father_name'] ?? ''),
            '{{customer_national_id}}' => to_persian_digits($contract['national_id'] ?? ''),
            '{{customer_issued_from}}' => (string) ($contract['customer_issued_from'] ?? ''),
            '{{customer_mobile}}' => to_persian_digits($contract['mobile'] ?? ''),
            '{{customer_secondary_phone}}' => to_persian_digits($contract['secondary_phone'] ?? ''),
            '{{customer_address}}' => (string) ($contract['customer_address'] ?? ''),
            '{{monthly_penalty_rate}}' => to_persian_digits($settings['monthly_penalty_rate'] ?? '0'),
            '{{legal_monthly_penalty_rate}}' => to_persian_digits($settings['legal_monthly_penalty_rate'] ?? $settings['monthly_penalty_rate'] ?? '0'),
            '{{late_penalty_grace_days}}' => to_persian_digits($settings['late_penalty_grace_days'] ?? '0'),
        ];
    }

    protected static function legalPenaltyClause(array $settings)
    {
        $clause = trim((string) ($settings['contract_legal_penalty_clause'] ?? ''));
        if ($clause === '') {
            $clause = 'اینجانب امانت‌دار اعلام می‌کنم بند جریمه دیرکرد عادی و جریمه دیرکرد مرحله حقوقی را مطالعه کرده و می‌پذیرم. تا پیش از ثبت یا ارجاع پرونده حقوقی، جریمه دیرکرد با نرخ عادی ماهانه محاسبه می‌شود؛ پس از ورود قرارداد به مرحله حقوقی یا شکایت، نرخ حقوقی از تاریخ سررسید هر قسط معوق محاسبه خواهد شد.';
        }
        return strtr($clause, [
            '{{monthly_penalty_rate}}' => to_persian_digits($settings['monthly_penalty_rate'] ?? '0'),
            '{{legal_monthly_penalty_rate}}' => to_persian_digits($settings['legal_monthly_penalty_rate'] ?? $settings['monthly_penalty_rate'] ?? '0'),
            '{{late_penalty_grace_days}}' => to_persian_digits($settings['late_penalty_grace_days'] ?? '0'),
        ]);
    }

    protected static function templateContainsLegalPenalty($template)
    {
        return strpos((string) $template, '{{legal_monthly_penalty_rate}}') !== false
            || strpos((string) $template, '{{legal_penalty_clause}}') !== false;
    }

    protected static function templateToHtml($template)
    {
        return ContractTemplateRenderer::render($template, self::looksLikeHtml($template) ? ContractTemplateRenderer::FORMAT_HTML : ContractTemplateRenderer::FORMAT_PLAIN);
    }

    public static function sanitizeHtml($html)
    {
        return ContractTemplateRenderer::sanitizeHtml($html);
    }

    protected static function sanitizeInlineStyle($style)
    {
        $allowed = [
            'color',
            'background-color',
            'text-align',
            'direction',
            'font-weight',
            'font-style',
            'text-decoration',
        ];
        $safe = [];
        foreach (explode(';', (string) $style) as $rule) {
            if (!preg_match('/^\s*([a-z-]+)\s*:\s*([^;]+)\s*$/i', $rule, $match)) {
                continue;
            }
            $property = strtolower($match[1]);
            $value = trim($match[2]);
            if (!in_array($property, $allowed, true) || preg_match('/url\s*\(|expression\s*\(|javascript:|behavior\s*:/i', $value)) {
                continue;
            }
            if ($property === 'text-align' && !in_array(strtolower($value), ['right', 'left', 'center', 'justify'], true)) {
                continue;
            }
            if ($property === 'direction' && !in_array(strtolower($value), ['rtl', 'ltr'], true)) {
                continue;
            }
            if (in_array($property, ['color', 'background-color'], true) && !preg_match('/^(#[0-9a-f]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*(0|1|0?\.\d+)\s*\)|[a-z]+)$/i', $value)) {
                continue;
            }
            $safe[] = $property . ':' . $value;
        }
        return implode(';', $safe);
    }

    protected static function looksLikeHtml($value)
    {
        $value = (string) $value;
        return (bool) preg_match('/<\s*\/?\s*(p|br|div|span|strong|b|em|i|u|s|ul|ol|li|blockquote|h[1-6]|table|thead|tbody|tfoot|tr|th|td|small|sup|sub|a|pre|code)\b/i', $value);
    }

    protected static function decodeHtmlEntities($value)
    {
        $value = (string) $value;
        for ($i = 0; $i < 2; $i++) {
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decoded === $value) {
                break;
            }
            $value = $decoded;
        }
        return $value;
    }

    public static function log($contractId, $type, $oldValue = null, $newValue = null, $reason = '', $userId = null)
    {
        self::ensureSchema();
        self::execute(
            'INSERT INTO contract_change_logs (contract_id, changed_by, change_type, old_value_json, new_value_json, reason, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [
                (int) $contractId,
                $userId ? (int) $userId : null,
                $type,
                $oldValue === null ? null : json_encode($oldValue, JSON_UNESCAPED_UNICODE),
                $newValue === null ? null : json_encode($newValue, JSON_UNESCAPED_UNICODE),
                trim((string) $reason) ?: null,
            ]
        );
    }

    protected static function itemsTable(array $items)
    {
        if (!$items) {
            return '<div class="contract-empty">کالایی برای این قرارداد ثبت نشده است.</div>';
        }
        $rows = '';
        foreach ($items as $item) {
            $rows .= '<tr><td>' . e($item['product_model']) . '</td><td dir="ltr">' . e(to_persian_digits($item['imei_1'] ?? '')) . '</td><td dir="ltr">' . e(to_persian_digits($item['imei_2'] ?? '')) . '</td></tr>';
        }
        return '<table class="contract-print-table"><thead><tr><th>مدل کالا</th><th>IMEI 1</th><th>IMEI 2</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    protected static function installmentsGuaranteesTable(array $installments, array $guarantee)
    {
        if (!$installments) {
            return '<div class="contract-empty">قسطی برای این قرارداد ثبت نشده است.</div>';
        }
        $defaultSerial = $guarantee['guarantee_serial'] ?? '';
        $rows = '';
        foreach ($installments as $installment) {
            $serial = $installment['guarantee_serial'] ?? $defaultSerial;
            $rows .= '<tr><td dir="ltr">' . e(to_persian_digits($serial)) . '</td><td>' . e(jdate($installment['due_date'])) . '</td><td>' . money_toman($installment['base_amount']) . '</td></tr>';
        }
        return '<table class="contract-print-table"><thead><tr><th>شناسه چک / سفته</th><th>تاریخ پرداخت</th><th>مبلغ پرداخت</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    protected static function guarantorsSection(array $people)
    {
        if (!$people) {
            return '';
        }
        $html = '<section class="contract-guarantors-section"><h3>مشخصات ضامن‌ها</h3>';
        foreach ($people as $person) {
            $html .= '<div class="contract-guarantor-box">'
                . '<strong>' . e($person['full_name']) . '</strong>'
                . '<span>فرزند: ' . e($person['father_name'] ?? '') . '</span>'
                . '<span>کد ملی: ' . e(to_persian_digits($person['national_id'] ?? '')) . '</span>'
                . '<span>تماس: ' . e(to_persian_digits($person['mobile'] ?? '')) . '</span>'
                . '<span>نسبت: ' . e($person['relationship'] ?? '') . '</span>'
                . '<span class="full">آدرس: ' . e($person['address'] ?? '') . '</span>'
                . '</div>';
        }
        return $html . '</section>';
    }

    protected static function signatureSection(array $people)
    {
        // The buyer is named «امانت‌دار» in parts of the legal body, but the
        // signature block must identify the contracting customer explicitly.
        $labels = ['امضای موبایل پروما', 'امضای مشتری'];
        foreach ($people as $index => $person) {
            $labels[] = count($people) === 1 ? 'امضای ضامن' : 'امضای ضامن ' . to_persian_digits($index + 1);
        }
        $html = '<section class="contract-signature-grid">';
        foreach ($labels as $label) {
            $html .= '<div class="contract-signature-box"><span>' . e($label) . '</span></div>';
        }
        return $html . '</section>';
    }
}
