<?php

declare(strict_types=1);

/** Read the verified collection behind a treasury reconciliation. */
final class TreasuryPaymentSource
{
    public static function confirmed(int $paymentId): ?array
    {
        $payment = Model::fetch('SELECT id, payment_group_id, amount, status, is_corrected,
                COALESCE(payment_date, DATE(paid_at), DATE(created_at)) AS collected_date,
                EXISTS (SELECT 1 FROM payment_corrections c WHERE c.payment_id = p.id) AS has_correction
            FROM payments p WHERE p.id = ?', [$paymentId]);
        if (!$payment || $payment['status'] !== 'paid' || $payment['is_corrected'] || $payment['has_correction']) {
            return null;
        }

        $groupId = (int) $payment['payment_group_id'];
        if (!$groupId) {
            return ['key' => 'payment:' . $paymentId, 'amount' => normalize_money($payment['amount']), 'date' => $payment['collected_date']];
        }

        $group = Model::fetch("SELECT g.allocated_amount, SUM(p.amount) AS confirmed_amount,
                MAX(COALESCE(p.payment_date, DATE(p.paid_at), DATE(p.created_at))) AS collected_date
            FROM payment_groups g JOIN payments p ON p.payment_group_id = g.id
            WHERE g.id = ? AND g.status = 'completed' AND p.status = 'paid'
              AND COALESCE(p.is_corrected, 0) = 0
              AND NOT EXISTS (SELECT 1 FROM payment_corrections c WHERE c.payment_id = p.id)
            GROUP BY g.id, g.allocated_amount", [$groupId]);
        if (!$group || normalize_money($group['allocated_amount']) !== normalize_money($group['confirmed_amount'])) {
            return null;
        }
        return ['key' => 'group:' . $groupId, 'amount' => normalize_money($group['confirmed_amount']), 'date' => $group['collected_date']];
    }
}
