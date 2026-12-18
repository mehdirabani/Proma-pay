<?php

declare(strict_types=1);

use Proma\Plugins\Treasury\TreasuryService as Treasury;

$dsn = (string) getenv('PROMA_TEST_DB_DSN');
if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=\d+;dbname=proma_qa_treasury_[a-f0-9]{10};charset=utf8mb4\z/', $dsn)
    || getenv('PROMA_TEST_ALLOW_DESTRUCTIVE') !== '1') {
    fwrite(STDERR, "Use a fresh loopback proma_qa_treasury_<10-hex> database; see the plugin README.\n");
    exit(2);
}
$pdo = new PDO($dsn, getenv('PROMA_TEST_DB_USER') ?: 'root', (string) getenv('PROMA_TEST_DB_PASSWORD'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
$root = dirname(__DIR__);
require $root . '/bootstrap.php';
(new ReflectionProperty(Model::class, 'pdo'))->setValue(null, $pdo);
require $root . '/plugins/PromaTreasury/src/TreasuryForecast.php';
require $root . '/plugins/PromaTreasury/src/TreasuryService.php';

$assert = static function (bool $valid, string $message): void {
    if (!$valid) {
        throw new RuntimeException($message);
    }
};
$reject = static function (callable $action): void {
    try {
        $action();
        throw new RuntimeException('Invalid treasury mutation accepted');
    } catch (InvalidArgumentException $expected) {
    }
};
$key = static fn (): string => bin2hex(random_bytes(16));
$today = date('Y-m-d');
$yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
$future = (new DateTimeImmutable($today))->modify('+3 days')->format('Y-m-d');

$schema = file_get_contents($root . '/plugins/PromaTreasury/migrations/2026_12_18_treasury.sql');
foreach (explode(';', $schema) as $statement) {
    if (trim($statement) !== '') {
        $pdo->exec($statement);
    }
}
$assert(!Model::fetch('SELECT id FROM plugin_treasury_accounts LIMIT 1'), 'Use a fresh schema');
Treasury::account(['title' => 'صندوق آزمایشی', 'kind' => 'cash', 'date' => $yesterday, 'amount' => '200000000'], 1);
$cash = (string) Model::lastInsertId();
Treasury::account(['title' => 'بانک آزمایشی', 'kind' => 'bank', 'date' => $yesterday, 'amount' => '0'], 1);
$bank = (string) Model::lastInsertId();

$transfer = ['from' => $cash, 'to' => $bank, 'amount' => '7000', 'date' => $today, 'title' => 'انتقال آزمایشی', 'request_key' => $key()];
Treasury::movement($transfer, 1);
$transferId = (string) Model::fetch('SELECT id FROM plugin_treasury_movements WHERE request_key = ?', [$transfer['request_key']])['id'];
Treasury::movement($transfer, 1);
$reject(static fn () => Treasury::movement(array_replace($transfer, ['amount' => '8']), 1));
$balances = Treasury::dashboard($today, 0, null);
$assert($balances['opening'] === 200_000_000 && count($balances['movements']) === 1, 'Transfer neutrality and idempotency');
$accounts = array_column($balances['accounts'], 'balance', 'id');
$assert((int) $accounts[$cash] === 199_993_000 && (int) $accounts[$bank] === 7000, 'Both transfer legs');

Treasury::plan(['title' => 'تعهد آزمایشی', 'kind' => 'obligation', 'amount' => '5000', 'date' => $future, 'request_key' => $key()], 1);
$planId = (string) Model::lastInsertId();
$payout = ['from' => $cash, 'amount' => '2000', 'date' => $today, 'title' => 'بخشی از تعهد', 'plan_id' => $planId, 'request_key' => $key()];
Treasury::movement($payout, 1);
$assert(Treasury::dashboard($today, 0, null)['plans'][0]['remaining'] === 3000, 'Partial settlement');
$reject(static fn () => Treasury::movement(array_replace($payout, ['request_key' => $key(), 'amount' => '3001']), 1));
Treasury::reverse(['id' => $transferId, 'date' => $today, 'title' => 'معکوس انتقال', 'request_key' => $key()], 1);
$reject(static fn () => Treasury::reverse(['id' => $transferId, 'date' => $today, 'title' => 'معکوس تکراری', 'request_key' => $key()], 1));

Model::execute("INSERT INTO users (role, username, full_name, password_hash, status, created_at) VALUES ('customer', ?, ?, ?, 'active', NOW())",
    ['qa-treasury-' . $key(), 'مشتری آزمایشی', password_hash($key(), PASSWORD_DEFAULT)]);
$customer = (int) Model::lastInsertId();
Model::execute("INSERT INTO contracts (customer_id, contract_number, prefix, serial, principal_amount, interest_type, months, start_date, first_due_date, status, created_at)
    VALUES (?, ?, 'TR', ?, 100000, 'simple', 2, ?, ?, 'active', NOW())", [$customer, $key(), random_int(10000, 999999), $today, $future]);
$contract = (int) Model::lastInsertId();
Model::execute("INSERT INTO payment_groups (group_number, contract_id, customer_id, requested_amount, allocated_amount, status, created_at, completed_at)
    VALUES (?, ?, ?, 5000, 5000, 'completed', NOW(), NOW())", [$key(), $contract, $customer]);
$group = (int) Model::lastInsertId();
$members = [];
foreach ([2000, 3000] as $i => $amount) {
    Model::execute("INSERT INTO installments (contract_id, installment_number, due_date, base_amount, paid_amount, remaining_amount, status, created_at)
        VALUES (?, ?, ?, 50000, ?, ?, 'partial', NOW())", [$contract, $i + 1, $future, $amount, 50000 - $amount]);
    $installment = (int) Model::lastInsertId();
    Model::execute("INSERT INTO payments (installment_id, contract_id, user_id, amount, method, status, payment_date, principal_applied,
          normal_penalty_applied, legal_penalty_applied, reward_applied, payment_type, is_corrected, paid_at, created_at, payment_group_id)
        VALUES (?, ?, ?, ?, 'manual', 'paid', ?, ?, 0, 0, 0, 'installment', 0, NOW(), NOW(), ?)",
        [$installment, $contract, $customer, $amount, $today, $amount, $group]);
    $members[] = (string) Model::lastInsertId();
}

Treasury::plan(['title' => 'وصول منتظر تسویه', 'kind' => 'receipt', 'amount' => '5000', 'date' => $future, 'request_key' => $key()], 1);
$receiptPlan = (string) Model::lastInsertId();
$deposit = ['to' => $bank, 'amount' => '5000', 'date' => $today, 'title' => 'تسویهٔ بانکی آزمایشی',
    'payment_id' => $members[0], 'plan_id' => $receiptPlan, 'request_key' => $key()];
Treasury::movement($deposit, 1);
$reject(static fn () => Treasury::movement(array_replace($deposit, ['request_key' => $key(), 'payment_id' => $members[1], 'plan_id' => '']), 1));
$data = Treasury::dashboard($today, 0, null);
$assert($data['opening'] === 200_003_000 && $data['schedule']['scheduled'][$future] === 95000, 'Grouped collection and canonical remaining principal');
$assert(count($data['plans']) === 1 && (string) $data['plans'][0]['id'] === $planId, 'Settled core receipt leaves the open forecast');
Treasury::snapshot(['request_key' => $key(), 'reserve' => '0'], 1);
$assert((bool) Treasury::dashboard($today, 0, null)['variance'], 'Stored comparison baseline');
Model::execute("UPDATE payments SET status = 'corrected', is_corrected = 1 WHERE id = ?", [$members[1]]);
$data = Treasury::dashboard($today, 0, null);
$review = array_values(array_filter($data['movements'], static fn (array $row): bool => !empty($row['source_review'])));
$assert(count($review) === 1 && $data['opening'] === 200_003_000, 'Core correction flagged while booked cash remains auditable');

echo "PROMA_TREASURY_MARIADB_OK\n";
