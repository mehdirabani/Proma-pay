<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$contract = file_get_contents($root . '/app/models/Contract.php');
$blank = file_get_contents($root . '/app/views/contracts/print-blank.php');
$payments = file_get_contents($root . '/app/views/customers/tabs/payments.php');
$customerPrint = file_get_contents($root . '/app/views/customers/print-payments.php');

$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$assert(strpos($contract, "این قرارداد دارای پرداخت مؤثر است") === false, 'Cancellation still blocks contracts with preserved payment history.');
$assert(strpos($contract, 'Paid installments and successful payments remain as immutable history') !== false, 'Cancellation invariant is not documented at the source.');
$assert(strpos($blank, "assets/css/components/contract-print.css") !== false, 'Emergency blank contract does not use the canonical contract print stylesheet.');
$assert(strpos($blank, 'مدل گوشی') !== false && strpos($blank, 'مدل کالا') !== false && strpos($blank, 'ضامن') !== false, 'Emergency blank contract is missing required manual fields.');
$assert(strpos($payments, 'customers/printPayments/') !== false && strpos($customerPrint, 'contract-print.css') !== false, 'Customer payment tab has no canonical print flow.');

echo "contract_lifecycle_print_regression: PASS\n";
