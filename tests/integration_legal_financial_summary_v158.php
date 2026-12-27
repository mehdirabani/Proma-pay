<?php

declare(strict_types=1);

$dsn = trim((string) getenv('PROMA_TEST_DB_DSN'));
if ($dsn === '') {
    fwrite(STDERR, "PROMA_TEST_DB_DSN is required for this destructive integration test.\n");
    exit(2);
}
$_SERVER['HTTP_HOST'] = 'qa.local'; $_SERVER['SCRIPT_NAME'] = '/index.php'; $_SERVER['REQUEST_METHOD'] = 'CLI'; $_SERVER['REMOTE_ADDR'] = '198.51.100.158';
require dirname(__DIR__) . '/bootstrap.php';
$pdo = new PDO($dsn, getenv('PROMA_TEST_DB_USER') ?: 'root', getenv('PROMA_TEST_DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
$property = new ReflectionProperty(Model::class, 'pdo');  $property->setValue(null, $pdo);
$migrationSql = preg_replace('/^--.*$/m', '', (string) file_get_contents(dirname(__DIR__) . '/database/migrations/2026_08_01_legal_cost_approval_v157.sql'));
foreach (preg_split('/;\s*(?:\r?\n|$)/', $migrationSql) as $statement) if (trim($statement) !== '') $pdo->exec($statement);
$assert = static function ($condition, string $message): void { if (!$condition) throw new RuntimeException($message); };
$suffix = substr(hash('sha256', (string) hrtime(true)), 0, 8);
$digits = substr(preg_replace('/[^0-9]/', '8', hash('sha256', $suffix)), 0, 10);
$adminId = User::create(['role' => 'admin', 'username' => 'qa-legal-finance-' . $suffix, 'full_name' => 'مدیر مالی حقوقی', 'national_id' => $digits, 'mobile' => '0912' . substr($digits, 0, 7), 'email' => 'qa-legal-finance-' . $suffix . '@example.test', 'password' => 'Admin#158Pass', 'status' => 'active']);
$approverDigits = substr(preg_replace('/[^0-9]/', '7', hash('sha256', 'approver-' . $suffix)), 0, 10);
$approverId = User::create(['role' => 'admin', 'username' => 'qa-legal-approver-' . $suffix, 'full_name' => 'مدیر تأیید هزینه حقوقی', 'national_id' => $approverDigits, 'mobile' => '0911' . substr($approverDigits, 0, 7), 'email' => 'qa-legal-approver-' . $suffix . '@example.test', 'password' => 'Approve#158Pass', 'status' => 'active']);
$customerMobile = '0935' . substr($digits, 0, 7);
$customerId = User::create(['role' => 'customer', 'username' => substr(strrev($digits), 0, 10), 'full_name' => 'مشتری مالی حقوقی', 'national_id' => substr(strrev($digits), 0, 10), 'mobile' => $customerMobile, 'email' => 'qa-legal-finance-c-' . $suffix . '@example.test', 'password' => substr($customerMobile, -4), 'status' => 'active']);
$contractId = Contract::createWithInstallments(['customer_id' => $customerId, 'principal_amount' => 1000000, 'down_payment_amount' => 0, 'monthly_interest_rate' => 0, 'interest_type' => 'simple', 'months' => 1, 'start_date' => '2026-01-01', 'first_due_date' => '2026-02-01', 'created_by' => $adminId]);
Model::execute("INSERT INTO legal_cases (customer_id, contract_id, status, stage, created_at, updated_at, legal_referred_at) VALUES (?, ?, 'active', 'legal', NOW(), NOW(), NOW())", [$customerId, $contractId]);
$legalCaseId = (int) Model::lastInsertId();
$logId = 800000000 + random_int(1, 999999);
LegalCaseCostService::syncFromLegalLog($logId, ['contract_id' => $contractId, 'legal_case_id' => $legalCaseId, 'cost_amount' => 75000, 'cost_type' => 'هزینه دادرسی', 'action_date' => '2026-03-01', 'description' => 'QA V158'], 'هزینه تست مالی V158', $adminId);
$pending = ContractLegalCostSummaryService::forContract($contractId);
$assert(normalize_money($pending['total_legal_costs'] ?? 0) === 75000, 'Registered legal cost is absent from the legal cost total.');
$assert(normalize_money($pending['pending_approval_legal_costs'] ?? 0) === 75000, 'Pending legal cost is not presented separately.');
$assert(normalize_money($pending['outstanding_chargeable_legal_costs'] ?? 0) === 0, 'Pending legal cost incorrectly became payable.');
$before = ContractFinancialSummaryService::summarize($contractId);
$assert(normalize_money($before['legal_costs_total'] ?? 0) === 0, 'Pending legal cost incorrectly entered current payable.');
$beforePayable = normalize_money($before['final_collectable_amount'] ?? 0);
$cost = Model::fetch('SELECT * FROM legal_case_costs WHERE source_legal_log_id = ?', [$logId]);
$_SESSION['user_id'] = $adminId;
$_SESSION['role'] = 'admin';
try {
    LegalCaseCostService::approve((int) $cost['id'], $adminId);
    throw new RuntimeException('Creator self-approval succeeded despite a second active admin.');
} catch (InvalidArgumentException $expected) {
    $assert(!LegalCaseCostService::canSelfApprove($adminId), 'The UI exposes self-approval with multiple active admins.');
}
$_SESSION['user_id'] = $approverId;
$_SESSION['role'] = 'admin';
LegalCaseCostService::approve((int) $cost['id'], $approverId);
$approved = ContractLegalCostSummaryService::forContract($contractId);
$assert(normalize_money($approved['pending_approval_legal_costs'] ?? 0) === 0, 'Approved legal cost remains in pending total.');
$assert(normalize_money($approved['outstanding_chargeable_legal_costs'] ?? 0) === 75000, 'Approved legal cost is absent from payable cost total.');
$after = ContractFinancialSummaryService::summarize($contractId);
$assert(normalize_money($after['legal_costs_total'] ?? 0) === 75000, 'Canonical financial summary does not include approved legal cost.');
$assert(normalize_money($after['final_collectable_amount'] ?? 0) === $beforePayable + 75000, 'Current payable does not reconcile with the approved legal cost.');
$ledger = Model::fetch("SELECT COUNT(*) AS total FROM financial_ledger_events WHERE contract_id = ? AND source_type = 'legal_cost'", [$contractId]);
$assert((int) ($ledger['total'] ?? 0) === 1, 'Approved referred legal cost was not posted to the financial ledger.');
try {
    LegalCaseCostService::reverse((int) $cost['id'], 'Stale rejection', $approverId, 'pending_approval');
    throw new RuntimeException('Stale rejection reversed an approved charge.');
} catch (InvalidArgumentException $expected) {
    $assert(Model::fetch('SELECT approval_status FROM legal_case_costs WHERE id = ?', [(int) $cost['id']])['approval_status'] === 'approved', 'Stale rejection changed the approved cost.');
}
$rejectedLogId = $logId + 1000000;
$payload = ['contract_id' => $contractId, 'legal_case_id' => $legalCaseId, 'cost_amount' => 13000, 'action_date' => '2026-03-01'];
LegalCaseCostService::syncFromLegalLog($rejectedLogId, $payload, 'Rejected fixture', $adminId);
$rejectedCostId = (int) Model::lastInsertId();
$assert(LegalCaseCostService::reverse($rejectedCostId, 'Rejected fixture reason', $approverId, 'pending_approval') === 'rejected', 'Pending cost was not rejected.');
LegalCaseCostService::syncFromLegalLog($rejectedLogId, $payload, 'Edited log', $adminId);
$rejected = Model::fetch('SELECT approval_status, reversal_reason, reversed_at FROM legal_case_costs WHERE id = ?', [$rejectedCostId]);
$assert($rejected['approval_status'] === 'rejected' && $rejected['reversal_reason'] === 'Rejected fixture reason' && $rejected['reversed_at'] === null, 'Rejected cost lost its decision or was recorded as a reversal.');
$assert(!Model::fetch("SELECT id FROM financial_ledger_events WHERE source_type = 'legal_cost' AND source_id = ?", [$rejectedCostId]), 'Rejected cost posted a ledger event.');
echo "INTEGRATION_LEGAL_FINANCIAL_SUMMARY_V158_OK\n";
