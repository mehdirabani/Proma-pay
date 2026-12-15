<?php

/** Internal legal records only.  It never represents a draft as a judicial filing or official notice. */
final class LegalDocumentService
{
    public static function createInternal(array $case, $type, $actorId, array $input = [])
    {
        self::assertType($type);
        $uuid = self::uuid($input['request_uuid'] ?? '');
        $caseId = (int) ($case['id'] ?? 0);
        $actorId = (int) $actorId;
        Model::begin();
        try {
            $lockedCase = self::lockWritableCase($caseId, $actorId);
            if ((int) ($case['contract_id'] ?? 0) !== (int) $lockedCase['contract_id']) {
                throw new InvalidArgumentException('قرارداد سند با پرونده جاری یکسان نیست.');
            }
            $existing = Model::fetch('SELECT * FROM legal_documents WHERE request_uuid = ? FOR UPDATE', [$uuid]);
            if ($existing) {
                if ((int) $existing['legal_case_id'] !== $caseId
                    || $existing['document_type'] !== $type
                    || (int) ($existing['created_by'] ?? 0) !== $actorId) {
                    throw new InvalidArgumentException('شناسه درخواست برای سند دیگری استفاده شده است.');
                }
                Model::commit();
                return $existing;
            }

            $case = LegalCase::find($caseId);
            if (!$case) throw new InvalidArgumentException('پرونده حقوقی پیدا نشد.');
            $rawDeadline = trim((string) ($input['deadline_date'] ?? ''));
            $deadline = $rawDeadline === '' ? null : parse_jalali_date($rawDeadline);
            if ($rawDeadline !== '' && !$deadline) {
                throw new InvalidArgumentException('تاریخ مهلت پیشنهادی معتبر نیست.');
            }
            $title = trim((string) ($input['title'] ?? '')) ?: self::defaultTitle($type);
            $content = trim((string) ($input['content'] ?? '')) ?: self::defaultContent($case, $type, $deadline);
            Model::execute(
                'INSERT INTO legal_documents (document_uuid, request_uuid, legal_case_id, contract_id, document_type, title, body, document_status, deadline_date, policy_snapshot_json, debt_snapshot_json, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())',
                [
                    bin2hex(random_bytes(16)), $uuid, $caseId, (int) $case['contract_id'], $type, $title, $content,
                    'internal_draft', $deadline,
                    json_encode(LegalEligibilityService::policyForContract((int) $case['contract_id'])['policy'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    json_encode(LegalEligibilityService::forContract((int) $case['contract_id']), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                    $actorId,
                ]
            );
            $document = self::find((int) Model::lastInsertId());
            if (!$document) throw new RuntimeException('سند داخلی ذخیره نشد.');
            self::audit($case, 'legal_document.internal_created', $actorId, ['document_id' => $document['id'], 'document_type' => $type]);
            Model::commit();
            return $document;
        } catch (Throwable $e) {
            Model::rollBack();
            throw $e;
        }
    }

    /** Requires a human legal confirmation and reference; this is not automatic external filing. */
    public static function confirmExternal($documentId, $actorId, array $input)
    {
        if (empty($input['confirm_external_submission'])) {
            throw new InvalidArgumentException('تایید صریح ثبت واقعی در مرجع بیرونی الزامی است.');
        }
        $reference = trim((string) ($input['external_reference'] ?? ''));
        $authority = trim((string) ($input['external_authority'] ?? ''));
        $submittedAt = parse_jalali_date($input['external_submitted_at'] ?? '') ?: null;
        if ($reference === '' || $authority === '' || !$submittedAt) {
            throw new InvalidArgumentException('مرجع، شماره پیگیری واقعی و تاریخ ثبت بیرونی الزامی است.');
        }
        $actorId = (int) $actorId;
        Model::begin();
        try {
            $document = Model::fetch('SELECT * FROM legal_documents WHERE id = ? FOR UPDATE', [(int) $documentId]);
            if (!$document) throw new InvalidArgumentException('سند حقوقی پیدا نشد.');
            $caseId = (int) ($document['legal_case_id'] ?? 0);
            $lockedCase = self::lockWritableCase($caseId, $actorId);
            if ((int) ($document['contract_id'] ?? 0) !== (int) $lockedCase['contract_id']) {
                throw new InvalidArgumentException('قرارداد سند با پرونده جاری یکسان نیست.');
            }

            if (($document['document_status'] ?? '') === 'external_submission_confirmed') {
                $sameConfirmation = trim((string) ($document['external_reference'] ?? '')) === $reference
                    && trim((string) ($document['external_authority'] ?? '')) === $authority
                    && substr((string) ($document['external_submitted_at'] ?? ''), 0, 10) === $submittedAt;
                if (!$sameConfirmation) {
                    throw new InvalidArgumentException('تایید ثبت بیرونی قبلاً ثبت شده است؛ تغییر مرجع یا شماره پیگیری نیازمند گردش اصلاحی ممیزی‌پذیر است.');
                }
                Model::commit();
                return $document;
            }
            if (($document['document_status'] ?? '') !== 'internal_draft') {
                throw new InvalidArgumentException('وضعیت فعلی سند اجازه تایید ثبت بیرونی را نمی‌دهد.');
            }

            Model::execute(
                "UPDATE legal_documents SET document_status = 'external_submission_confirmed', external_reference = ?, external_authority = ?, external_submitted_at = ?, externally_confirmed_by = ?, externally_confirmed_at = NOW(), updated_at = NOW() WHERE id = ? AND document_status = 'internal_draft'",
                [$reference, $authority, $submittedAt, $actorId, (int) $documentId]
            );
            // A human-confirmed, externally filed document is an auditable
            // canonical referral.  Preserve an earlier referral timestamp.
            Model::execute(
                "UPDATE legal_cases SET status = 'external_submission_confirmed', legal_referred_at = COALESCE(legal_referred_at, CONCAT(?, ' 00:00:00')), updated_at = NOW() WHERE id = ?",
                [$submittedAt, $caseId]
            );
            $case = LegalCase::find($caseId);
            if (!$case) throw new RuntimeException('پرونده حقوقی پس از تایید پیدا نشد.');
            self::audit($case, 'legal_document.external_submission_confirmed', $actorId, [
                'document_id' => $documentId,
                'reference' => $reference,
                'authority' => $authority,
                'legal_referred_at' => $submittedAt,
            ]);
            $document = self::find((int) $documentId);
            if (!$document) throw new RuntimeException('وضعیت تایید سند بازیابی نشد.');
            Model::commit();
            return $document;
        } catch (Throwable $e) {
            Model::rollBack();
            throw $e;
        }
    }

    public static function forCase($caseId)
    {
        return Model::fetchAll('SELECT ld.*, u.full_name AS created_by_name FROM legal_documents ld LEFT JOIN users u ON u.id = ld.created_by WHERE ld.legal_case_id = ? ORDER BY ld.id DESC', [(int) $caseId]);
    }

    public static function find($id)
    {
        return Model::fetch('SELECT * FROM legal_documents WHERE id = ? LIMIT 1', [(int) $id]);
    }

    private static function assertType($type)
    {
        if (!in_array($type, ['contractual_warning', 'petition_draft', 'complaint_draft'], true)) {
            throw new InvalidArgumentException('نوع سند حقوقی معتبر نیست.');
        }
    }

    private static function defaultTitle($type)
    {
        return [
            'contractual_warning' => 'اخطار قراردادی پیش از اقدام حقوقی',
            'petition_draft' => 'پیش‌نویس دادخواست مطالبه وجه',
            'complaint_draft' => 'پیش‌نویس شکواییه / درخواست حقوقی',
        ][$type];
    }

    private static function defaultContent(array $case, $type, $deadline)
    {
        $settings = Settings::allKeyed();
        $templateKey = [
            'contractual_warning' => 'legal_contractual_warning_template',
            'petition_draft' => 'legal_petition_draft_template',
            'complaint_draft' => 'legal_complaint_draft_template',
        ][$type];
        $template = trim((string) ($settings[$templateKey] ?? ''));
        if ($template === '') {
            $template = (string) (Settings::defaults()[$templateKey] ?? '');
        }
        $eligibility = LegalEligibilityService::forContract((int) ($case['contract_id'] ?? 0));
        $tokens = [
            '{{company_name}}' => (string) ($settings['company_name'] ?? $settings['system_name'] ?? 'پروما'),
            '{{customer_name}}' => (string) ($case['customer_name'] ?? ''),
            '{{customer_mobile}}' => (string) ($case['mobile'] ?? ''),
            '{{contract_number}}' => (string) ($case['contract_number'] ?? ''),
            '{{overdue_amount}}' => money_toman($eligibility['overdue_amount'] ?? 0),
            '{{deadline_date}}' => $deadline ? jdate($deadline) : 'تعیین نشده',
            '{{legal_notes}}' => (string) ($case['notes'] ?? ''),
        ];
        return strtr($template, $tokens);
    }

    private static function uuid($value)
    {
        $value = strtolower(trim((string) $value));
        if (!preg_match('/^[a-f0-9]{24,64}$/', $value)) {
            throw new InvalidArgumentException('شناسه یکتای درخواست سند معتبر نیست.');
        }
        return $value;
    }

    private static function lockWritableCase(int $caseId, int $actorId): array
    {
        $case = Model::fetch('SELECT * FROM legal_cases WHERE id = ? FOR UPDATE', [$caseId]);
        $actor = User::find($actorId);
        if (!$case || !$actor || !LegalCase::canMutate($case, $actor)) {
            throw new InvalidArgumentException('دسترسی نوشتن در پرونده حقوقی مجاز نیست.');
        }
        return $case;
    }

    private static function audit(array $case, $action, $actorId, array $newValues)
    {
        AuditLog::record('legal_document', $action, 'legal_case', (int) $case['id'], [
            'actor_user_id' => (int) $actorId, 'contract_id' => (int) $case['contract_id'], 'customer_id' => (int) $case['customer_id'],
            'new_values' => $newValues, 'description' => 'ثبت سند حقوقی داخلی با تفکیک از ثبت رسمی بیرونی.',
        ]);
    }
}
