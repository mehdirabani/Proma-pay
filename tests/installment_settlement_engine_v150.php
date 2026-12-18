<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/app/helpers/functions.php';
require_once $root . '/app/helpers/MoneyMath.php';

// This unit test intentionally avoids a database; integration coverage uses
// the same public services against MariaDB in the release gate.
class Model
{
    public static $payments = [];
    public static function fetchAll($sql, $params = []) { return self::$payments; }
}

require_once $root . '/app/helpers/InstallmentFinancialStateService.php';
require_once $root . '/app/helpers/PaymentAllocationService.php';
require_once $root . '/app/helpers/InstallmentSettlementService.php';

$assert = static function ($condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};
$settings = ['monthly_penalty_rate' => '0', 'legal_monthly_penalty_rate' => '0', 'monthly_reward_rate' => '0', 'late_penalty_grace_days' => '0'];
$rows = [];
foreach ([[1, 1500000], [2, 1500000], [3, 2000000]] as $pair) {
    $rows[] = ['id' => $pair[0], 'contract_id' => 77, 'installment_number' => $pair[0], 'due_date' => '2026-08-01', 'base_amount' => $pair[1], 'paid_amount' => 0, 'remaining_amount' => $pair[1], 'status' => 'pending', 'contract_status' => 'active'];
}
$plan = PaymentAllocationService::plan($rows, 4000000, '2026-07-26', $settings);
$assert($plan['full_settlement_total'] === 5000000, 'Selected settlement total is not exact.');
$assert(array_column($plan['allocations'], 'allocated_amount') === [1500000, 1500000, 1000000], 'Allocation order or partial allocation is not deterministic.');
$assert($plan['allocations'][2]['remaining_after'] === 1000000 && $plan['allocations'][2]['reward_applied'] === 0, 'Partial third installment incorrectly settled or rewarded.');

$overflowRows = [];
foreach ([[21, 1000000], [22, 2000000], [23, 4000000]] as $pair) {
    $overflowRows[] = ['id' => $pair[0], 'contract_id' => 88, 'installment_number' => $pair[0] - 20, 'due_date' => '2026-11-01', 'base_amount' => $pair[1], 'paid_amount' => 0, 'remaining_amount' => $pair[1], 'status' => 'pending', 'contract_status' => 'active'];
}
$overflowPlan = PaymentAllocationService::plan($overflowRows, 4000000, '2026-10-01', $settings);
$assert(array_map(static function ($allocation) { return $allocation['allocated_amount']; }, $overflowPlan['allocations']) === [1000000, 2000000, 1000000], 'Schedule overflow must settle later eligible installments in deterministic order.');
$assert($overflowPlan['received_amount'] === 4000000 && $overflowPlan['unused_amount'] === 0, 'Schedule overflow lost or left received money unapplied.');

$late = ['id' => 11, 'contract_id' => 77, 'installment_number' => 1, 'due_date' => '2026-07-01', 'base_amount' => 1000000, 'paid_amount' => 0, 'remaining_amount' => 1000000, 'status' => 'overdue', 'contract_status' => 'active'];
$latePlan = PaymentAllocationService::plan([$late], 100000, '2026-07-26', ['monthly_penalty_rate' => '3', 'legal_monthly_penalty_rate' => '6', 'monthly_reward_rate' => '1', 'late_penalty_grace_days' => '0']);
$lateAllocation = $latePlan['allocations'][0];
$assert($lateAllocation['normal_penalty_applied'] > 0 && $lateAllocation['principal_applied'] < 100000, 'Penalty was not allocated before principal.');
$assert($lateAllocation['reward_applied'] === 0, 'Partial payment received an early-settlement reward.');

$settled = InstallmentFinancialStateService::state(
    $rows[0],
    [['id' => 1, 'status' => 'paid', 'payment_type' => 'installment', 'payment_date' => '2026-07-26', 'amount' => 1500000, 'principal_applied' => 1500000, 'normal_penalty_applied' => 0, 'legal_penalty_applied' => 0, 'reward_applied' => 0]],
    $settings,
    '2026-07-26'
);
$assert($settled['status'] === 'paid' && !$settled['payment_allowed'] && $settled['final_payable'] === 0, 'Settled installment remains payable.');

$futureRewardSettings = array_merge($settings, ['monthly_reward_rate' => '1']);
$futureLegalInstallment = array_merge($rows[0], ['due_date' => '2026-08-25', 'legal_started_at' => '2026-07-26']);
$futureLegalState = InstallmentFinancialStateService::state($futureLegalInstallment, [], $futureRewardSettings, '2026-07-26');
$assert($futureLegalState['eligible_reward'] === 0 && $futureLegalState['final_payable'] === 1500000, 'A formal legal referral must suppress the early-settlement reward on future installments.');
$futureReviewInstallment = array_merge($futureLegalInstallment, ['legal_started_at' => null]);
$futureReviewState = InstallmentFinancialStateService::state($futureReviewInstallment, [], $futureRewardSettings, '2026-07-26');
$assert($futureReviewState['eligible_reward'] > 0, 'Internal review without a formal referral must retain the configured early-settlement reward.');

$noReward = InstallmentFinancialStateService::state(array_merge($futureReviewInstallment, ['early_reward_enabled' => '0']), [], $futureRewardSettings, '2026-07-26');
$assert($noReward['eligible_reward'] === 0 && $noReward['final_payable'] === 1500000, 'An opted-out installment must retain its full payable principal.');
$withReward = InstallmentFinancialStateService::state(array_merge($futureReviewInstallment, ['early_reward_enabled' => '1']), [], $futureRewardSettings, '2026-07-26');
$assert($withReward['eligible_reward'] === $futureReviewState['eligible_reward'], 'An opted-in installment must qualify at the configured reward rate.');

$stalePartial = $rows[2];
$stalePartial['status'] = 'paid';
$stalePartial['contract_status'] = 'completed';
$stalePartial['paid_amount'] = 2000000;
$stalePartial['remaining_amount'] = 0;
$derivedPartial = InstallmentFinancialStateService::state($stalePartial, [[
    'id' => 2, 'status' => 'paid', 'payment_type' => 'installment', 'payment_date' => '2026-07-26', 'amount' => 1000000,
    'principal_applied' => 1000000, 'normal_penalty_applied' => 0, 'legal_penalty_applied' => 0, 'reward_applied' => 0,
]], $settings, '2026-07-26');
$assert($derivedPartial['status'] === 'partial' && $derivedPartial['payment_allowed'] && $derivedPartial['remaining_principal'] === 1000000, 'A stale paid display field hid a partially paid installment.');
$assert(!InstallmentSettlementService::isSettled(array_merge($stalePartial, $derivedPartial)), 'Settlement guard rejected a partially paid installment from stale display fields.');

echo "INSTALLMENT_SETTLEMENT_ENGINE_V150_OK\n";
