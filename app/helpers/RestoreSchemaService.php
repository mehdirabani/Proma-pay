<?php

/** Replays reviewed, idempotent compatibility migrations after a legacy restore. */
final class RestoreSchemaService
{
    public static function repair(callable $executeSql)
    {
        $names = [
            '2026_07_26_installment_settlement_engine.sql',
            '2026_10_01_group_payment_allocation_scope.sql',
            '2026_10_02_gateway_reconciliation_queue.sql',
            '2026_10_03_contract_guarantee_amount.sql',
            '2026_10_04_customer_360_automation.sql',
            '2026_10_05_contract_sales_attribution.sql',
            '2026_10_06_v4_restored_backup_schema_repair.sql',
            '2026_10_08_customer_loyalty_points.sql',
            '2026_10_08_customer_password_mode.sql',
            '2026_10_26_v704_secure_customer_archiving.sql',
            '2026_10_25_v704_legal_lawyer_settlements.sql',
            '2026_10_27_v704_collection_operations_workspace.sql',
            '2026_10_27_v704_financial_reconciliation_center.sql',
            '2026_10_27_v704_financial_reconciliation_issue_type.sql',
            '2026_11_29_staff_mfa.sql',
            '2026_11_29_legal_referral_requests.sql',
            '2026_12_18_custom_installment_early_reward.sql',
            '2026_12_20_loyalty_rule_versions.sql',
            '2026_12_20_loyalty_tier_benefit_copy.sql',
            '2026_12_20_loyalty_tier_history.sql',
            '2026_12_20_loyalty_tier_grace_and_payment_reward.sql',
        ];
        foreach ($names as $name) {
            $sql = file_get_contents(dirname(__DIR__, 2) . '/database/migrations/' . $name);
            if (!is_string($sql) || trim($sql) === '') throw new RuntimeException('فایل سازگاری بازیابی موجود نیست: ' . $name);
            // Do not trust the imported migration ledger: a backup can say
            // success while its actual columns are incomplete.
            $executeSql($sql);
        }
        SchemaGuard::clearCache();
        SchemaGuard::requireColumns('payment_requests', ['contract_id', 'payment_group_id', 'quote_uuid', 'selection_json', 'response_code', 'error_message', 'updated_at']);
        SchemaGuard::requireColumns('payment_groups', ['allocation_scope']);
        SchemaGuard::requireColumns('system_outbox', ['event_type', 'max_attempts', 'next_attempt_at']);
        SchemaGuard::requireColumns('users', ['customer_password_mode']);
        SchemaGuard::requireColumns('installments', ['early_reward_enabled']);
        SchemaGuard::requireColumns('customer_point_ledger', ['rule_version_id']);
        SchemaGuard::requireColumns('customer_point_rule_versions', ['rule_id', 'points']);
        SchemaGuard::requireColumns('customer_loyalty_tiers', ['benefits', 'grace_days']);
        SchemaGuard::requireColumns('customer_loyalty_tier_history', ['customer_id', 'to_tier_id', 'event_type']);
        SchemaGuard::requireColumns('customer_loyalty_tier_grace', ['customer_id', 'tier_id', 'expires_at']);
    }
}
