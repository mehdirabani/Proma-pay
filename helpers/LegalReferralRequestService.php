<?php

/** Operator legal referrals are requests until an administrator approves them. */
final class LegalReferralRequestService
{
    public static function submit(int $contractId, string $reason, string $notes, int $operatorId): array
    {
        if (Auth::role() !== 'operator' || (int) Auth::id() !== $operatorId || Settings::get('legal_operator_referral_enabled', '0') !== '1') {
            throw new InvalidArgumentException('مجوز ثبت درخواست ارجاع حقوقی برای این حساب فعال نیست.');
        }
        $reason = trim($reason);
        $notes = trim($notes);
        if ($contractId <= 0 || $operatorId <= 0 || mb_strlen($reason, 'UTF-8') < 3 || mb_strlen($reason, 'UTF-8') > 190) {
            throw new InvalidArgumentException('قرارداد و دلیل درخواست ارجاع را کامل وارد کنید.');
        }

        Model::begin();
        try {
            $contract = Model::fetch('SELECT id, customer_id, assigned_operator_id, contract_number, status FROM contracts WHERE id = ? FOR UPDATE', [$contractId]);
            if (!$contract || (int) ($contract['assigned_operator_id'] ?? 0) !== $operatorId) {
                throw new InvalidArgumentException('این قرارداد برای شما قابل ارجاع نیست.');
            }
            if (($contract['status'] ?? '') === 'cancelled' || !LegalCase::contractIsEligible($contractId)) {
                throw new InvalidArgumentException('قرارداد در حال حاضر واجد شرایط اقدام حقوقی نیست.');
            }
            $active = Model::fetch("SELECT id FROM legal_cases WHERE contract_id = ? AND status NOT IN ('closed', 'archived') AND archived_at IS NULL LIMIT 1 FOR UPDATE", [$contractId]);
            if ($active) throw new InvalidArgumentException('این قرارداد پرونده حقوقی فعال دارد.');

            $existing = Model::fetch("SELECT id FROM legal_referral_requests WHERE contract_id = ? AND status = 'pending' LIMIT 1 FOR UPDATE", [$contractId]);
            if ($existing) {
                Model::commit();
                return ['id' => (int) $existing['id'], 'already_pending' => true];
            }

            Model::execute(
                "INSERT INTO legal_referral_requests (contract_id, requested_by, reason, notes, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, 'pending', NOW(), NOW())",
                [$contractId, $operatorId, $reason, $notes]
            );
            $requestId = (int) Model::lastInsertId();
            AuditLog::record('legal', 'legal.referral_requested', 'legal_referral_request', $requestId, [
                'actor_user_id' => $operatorId,
                'contract_id' => $contractId,
                'customer_id' => (int) $contract['customer_id'],
                'new_values' => ['status' => 'pending', 'reason' => $reason],
            ]);
            Model::commit();
            return ['id' => $requestId, 'already_pending' => false];
        } catch (Throwable $e) {
            Model::rollBack();
            throw $e;
        }
    }

    public static function approve(int $requestId, int $adminId): int
    {
        if (Auth::role() !== 'admin' || (int) Auth::id() !== $adminId) throw new InvalidArgumentException('فقط مدیر واردشده می‌تواند درخواست ارجاع حقوقی را تأیید کند.');
        Model::begin();
        try {
            $request = Model::fetch("SELECT * FROM legal_referral_requests WHERE id = ? AND status = 'pending' FOR UPDATE", [$requestId]);
            if (!$request) throw new InvalidArgumentException('درخواست در انتظار تأیید پیدا نشد.');
            $contract = Model::fetch('SELECT id, customer_id, assigned_operator_id, contract_number, status FROM contracts WHERE id = ? FOR UPDATE', [(int) $request['contract_id']]);
            if (!$contract || (int) ($contract['assigned_operator_id'] ?? 0) !== (int) $request['requested_by']) {
                throw new InvalidArgumentException('تخصیص قرارداد پس از ثبت درخواست تغییر کرده است؛ درخواست تازه لازم است.');
            }
            if (($contract['status'] ?? '') === 'cancelled' || !LegalCase::contractIsEligible((int) $request['contract_id'])) {
                throw new InvalidArgumentException('قرارداد دیگر واجد شرایط ارجاع حقوقی نیست.');
            }
            $active = Model::fetch("SELECT id FROM legal_cases WHERE contract_id = ? AND status NOT IN ('closed', 'archived') AND archived_at IS NULL LIMIT 1 FOR UPDATE", [(int) $request['contract_id']]);
            if ($active) throw new InvalidArgumentException('برای این قرارداد پرونده حقوقی فعال ایجاد شده است.');

            $caseId = LegalCase::createCase(null, (int) $request['contract_id'], (string) $request['notes'], (string) $request['reason']);
            Model::execute(
                "UPDATE legal_referral_requests SET status = 'approved', legal_case_id = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW() WHERE id = ? AND status = 'pending'",
                [$caseId, $adminId, $requestId]
            );
            AuditLog::record('legal', 'legal.referral_approved', 'legal_referral_request', $requestId, [
                'actor_user_id' => $adminId,
                'contract_id' => (int) $request['contract_id'],
                'customer_id' => (int) $contract['customer_id'],
                'new_values' => ['status' => 'approved', 'legal_case_id' => $caseId],
            ]);
            Model::commit();
            return $caseId;
        } catch (Throwable $e) {
            Model::rollBack();
            throw $e;
        }
    }

    public static function reject(int $requestId, string $reason, int $adminId): void
    {
        if (Auth::role() !== 'admin' || (int) Auth::id() !== $adminId) throw new InvalidArgumentException('فقط مدیر واردشده می‌تواند درخواست ارجاع حقوقی را رد کند.');
        $reason = trim($reason);
        if (mb_strlen($reason, 'UTF-8') < 3 || mb_strlen($reason, 'UTF-8') > 500) {
            throw new InvalidArgumentException('دلیل رد درخواست را کامل وارد کنید.');
        }
        Model::begin();
        try {
            $request = Model::fetch("SELECT * FROM legal_referral_requests WHERE id = ? AND status = 'pending' FOR UPDATE", [$requestId]);
            if (!$request) throw new InvalidArgumentException('درخواست در انتظار بررسی پیدا نشد.');
            Model::execute(
                "UPDATE legal_referral_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ?, updated_at = NOW() WHERE id = ? AND status = 'pending'",
                [$adminId, $reason, $requestId]
            );
            AuditLog::record('legal', 'legal.referral_rejected', 'legal_referral_request', $requestId, [
                'actor_user_id' => $adminId,
                'contract_id' => (int) $request['contract_id'],
                'new_values' => ['status' => 'rejected', 'reason' => $reason],
            ]);
            Model::commit();
        } catch (Throwable $e) {
            Model::rollBack();
            throw $e;
        }
    }

    public static function pending(int $limit = 100): array
    {
        $limit = max(1, min(250, $limit));
        return Model::fetchAll(
            "SELECT r.*, c.contract_number, c.customer_id, customer.full_name AS customer_name,
                    requester.full_name AS requester_name
             FROM legal_referral_requests r
             JOIN contracts c ON c.id = r.contract_id
             JOIN users customer ON customer.id = c.customer_id
             LEFT JOIN users requester ON requester.id = r.requested_by
             WHERE r.status = 'pending'
             ORDER BY r.created_at ASC, r.id ASC
             LIMIT {$limit}"
        );
    }

    public static function pendingCount(): int
    {
        try {
            $row = Model::fetch("SELECT COUNT(*) AS total FROM legal_referral_requests WHERE status = 'pending'") ?: [];
            return (int) ($row['total'] ?? 0);
        } catch (Throwable $e) {
            if (class_exists('ErrorHandler')) ErrorHandler::log('legal_referral_requests.count', $e, 500);
            return 0;
        }
    }
}
