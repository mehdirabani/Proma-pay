<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/app/helpers/functions.php';
require_once $root . '/app/helpers/MoneyMath.php';
require_once $root . '/app/helpers/FinanceHelper.php';

$assert = static function ($condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$assert(MoneyMath::amount('۱٬۲۳۴٬۵۶۷.۵') === 1234568, 'Persian money normalization must use exact integer Tomans.');
$assert(money_toman('۱٬۰۰۰٬۰۰۰') === '۱,۰۰۰,۰۰۰ تومان', 'Money must display Persian digits with three-digit groups.');
$assert(money_grouped('9007199254740993') === '۹,۰۰۷,۱۹۹,۲۵۴,۷۴۰,۹۹۳', 'Formatting must preserve amounts above JavaScript integer precision.');
$assert(MoneyMath::rateUnits('2.5%') === 25000, 'Percentage rate must keep four decimal places.');
$assert(MoneyMath::rateLabel(25000) === '2.5', 'Percentage rate label is not canonical.');
$assert(MoneyMath::rateForDays(1000000, 100000, 30) === 100000, 'Thirty-day late penalty is incorrect.');
$assert(MoneyMath::applyMonthlyRate(1000000, 25000) === 1025000, 'Compound monthly rate is incorrect.');
$assert(FinanceHelper::installmentAmount(1000000, 2, '5', 'simple') === 600000, 'Simple installment rounding is incorrect.');
$assert(FinanceHelper::installmentAmount(1000000, 2, '5', 'compound') === 600000, 'Compound installment rounding is incorrect.');
foreach ([12, 13, 122, 123, 480] as $term) {
    // Choose a principal divisible by the term so the expected value is exact.
    $principal = $term * 10000000;
    $preview = FinanceHelper::contractPreview($principal + 1000000, 1000000, $term, '1', 'simple');
    $expected = 10000000 + $term * 100000;
    $assert($preview['installment_amount'] === $expected, "Incorrect payment at {$term} months.");
    $assert($preview['total_payable'] === $expected * $term, "Incorrect total at {$term} months.");
}
$assert(FinanceHelper::installmentAmount(13000000, 13, '5', 'compound') === 1400000, 'Compound installment at 13 months is incorrect.');
$previous = PHP_INT_MAX;
foreach ([1 => 10800000, 12 => 1400000, 13 => 1300000, 24 => 1000000, 480 => 900000] as $term => $expected) {
    $preview = FinanceHelper::contractPreview(11000000, 1000000, $term, '8', 'compound');
    $payment = $preview['installment_amount'];
    $assert($payment === $expected && $payment <= $previous, "Incorrect reducing-balance payment for {$term} months.");
    $assert($preview['total_payable'] === $payment * $term, "Incorrect scheduled total for {$term} months.");
    $balance = $lowerPaymentBalance = 10000000;
    for ($month = 0; $month < $term; $month++) {
        $balance = max(0, MoneyMath::applyMonthlyRate($balance, 80000) - $payment);
        $lowerPaymentBalance = max(0, MoneyMath::applyMonthlyRate($lowerPaymentBalance, 80000) - ($payment - 100000));
    }
    $assert($balance === 0 && $lowerPaymentBalance > 0, 'Payment must be the smallest supported step that covers the balance.');
    $previous = $payment;
}
try {
    FinanceHelper::installmentAmount(9999999999999999, 1, '100', 'compound');
    throw new RuntimeException('An unrepresentable schedule was accepted.');
} catch (InvalidArgumentException $expected) {
    // A calculation outside the supported monetary range must fail explicitly.
}

$settings = [
    'monthly_penalty_rate' => '10',
    'legal_monthly_penalty_rate' => '20',
    'late_penalty_grace_days' => '0',
    'monthly_reward_rate' => '0',
];
$installment = [
    'base_amount' => 1000000,
    'paid_amount' => 0,
    'due_date' => '2026-07-01',
    'status' => 'overdue',
    'contract_status' => 'active',
];
$normal = FinanceHelper::preview($installment, [], $settings, '2026-07-31');
$assert($normal['penalty_mode'] === 'normal' && $normal['penalty'] === 100000, 'Normal late penalty is incorrect.');
$installment['legal_status'] = 'filed';
$installment['legal_started_at'] = '2026-07-01';
$legal = FinanceHelper::preview($installment, [], $settings, '2026-07-31');
$assert($legal['penalty_mode'] === 'legal' && $legal['penalty'] === 200000, 'Legal late penalty is incorrect.');

echo "FINANCIAL_PRECISION_V136_OK\n";
