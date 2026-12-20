<?php

$dsn = getenv('PROMA_TEST_DB_DSN') ?: '';
if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=\d+;dbname=proma_self_service_(?:test|fresh);charset=utf8mb4\z/', $dsn)) {
    fwrite(STDERR, "An isolated loopback self-service test database is required.\n");
    exit(2);
}

require __DIR__ . '/../app/core/Model.php';
require __DIR__ . '/../app/core/HttpException.php';
require __DIR__ . '/../app/helpers/SchemaGuard.php';
require __DIR__ . '/../app/models/ServiceRequest.php';

$pdo = new PDO($dsn, getenv('PROMA_TEST_DB_USER') ?: 'root', getenv('PROMA_TEST_DB_PASSWORD') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
(new ReflectionProperty(Model::class, 'pdo'))->setValue(null, $pdo);

if (($argv[1] ?? '') === '--submit-worker') {
    echo "READY\n";
    flush();
    echo ServiceRequest::submit((int) $argv[2], $argv[3], 'ثبت هم‌زمان', 'شرح ساختگی') . "\n";
    exit;
}
function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function expectStatus(int $status, callable $operation): void
{
    try {
        $operation();
    } catch (HttpException $error) {
        expect($error->status() === $status, 'Unexpected HTTP status: ' . $error->status());
        return;
    }
    throw new RuntimeException('Expected HTTP status: ' . $status);
}

function fixture(string $role): int
{
    Model::execute(
        "INSERT INTO users (role, full_name, username, status, password_hash, created_at) VALUES (?, ?, ?, 'active', ?, NOW())",
        [$role, 'کاربر ساختگی', 'self-service-test-' . bin2hex(random_bytes(6)), password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)]
    );
    return (int) Model::db()->lastInsertId();
}

expect(ServiceRequest::available(), 'Service request migration is missing.');
$customer = fixture('customer');
$other = fixture('customer');
$admin = fixture('admin');
$key = bin2hex(random_bytes(16));
$reference = ServiceRequest::submit($customer, $key, 'آزمون پشتیبانی', 'شرح ساختگی');
expect(ServiceRequest::submit($customer, $key, 'آزمون پشتیبانی', 'شرح ساختگی') === $reference, 'A retry must return the original reference.');
expectStatus(409, fn () => ServiceRequest::submit($customer, $key, 'موضوع متفاوت', 'شرح ساختگی'));
expectStatus(422, fn () => ServiceRequest::submit($customer, bin2hex(random_bytes(16)), ['untrusted'], 'شرح'));
expectStatus(403, fn () => ServiceRequest::submit($admin, bin2hex(random_bytes(16)), 'موضوع', 'شرح'));
expectStatus(404, fn () => ServiceRequest::detail($reference, $other));
expect(ServiceRequest::listing($other, 0)['rows'] === [], 'Customer list must be scoped.');
expect(count(ServiceRequest::listing($customer, 0)['rows']) === 1, 'Expected one customer request.');

$event = static fn () => (string) ServiceRequest::detail($reference, $customer)['request']['latest_event'];
$initial = $event();
expectStatus(404, fn () => ServiceRequest::transition($reference, $other, false, 'cancelled', $initial, ''));
expectStatus(409, fn () => ServiceRequest::transition($reference, $customer, false, 'under_review', $initial, ''));
ServiceRequest::transition($reference, $admin, true, 'under_review', $initial, '');
expectStatus(409, fn () => ServiceRequest::transition($reference, $admin, true, 'under_review', $initial, ''));
expectStatus(422, fn () => ServiceRequest::transition($reference, $admin, true, 'completed', $event(), ''));
ServiceRequest::transition($reference, $admin, true, 'awaiting_customer', $event(), 'لطفاً توضیح دهید');
ServiceRequest::transition($reference, $customer, false, 'submitted', $event(), 'پاسخ ساختگی');
ServiceRequest::transition($reference, $admin, true, 'under_review', $event(), '');
ServiceRequest::transition($reference, $admin, true, 'completed', $event(), 'حل شد');

$detail = ServiceRequest::detail($reference, $customer);
expect($detail['request']['status'] === 'completed', 'Final status was not recorded.');
expect(count(ServiceRequest::listing($customer, 0, 'completed', $reference)['rows']) === 1, 'The filters should find the matching owned request.');
expect(ServiceRequest::listing($customer, 0, 'submitted', $reference)['rows'] === [], 'The status filter should exclude unrelated statuses.');
expect(ServiceRequest::listing($other, 0, 'completed', $reference)['rows'] === [], 'Filtering by reference must preserve ownership.');
expect(count(ServiceRequest::listing(null, 0, 'completed', $reference)['rows']) === 1, 'An authorized staff query should find the matching request.');
expect(array_column($detail['events'], 'status') === [
    'submitted', 'under_review', 'awaiting_customer', 'submitted', 'under_review', 'completed',
], 'The event history must reflect only successful transitions.');
expectStatus(409, fn () => ServiceRequest::transition($reference, $customer, false, 'cancelled', $event(), ''));

for ($index = 1; $index <= 4; $index++) {
    ServiceRequest::submit($customer, bin2hex(random_bytes(16)), "موضوع ساختگی {$index}", 'شرح');
}
expectStatus(429, fn () => ServiceRequest::submit($customer, bin2hex(random_bytes(16)), 'درخواست بیش از سقف', 'شرح'));
expect(ServiceRequest::submit($customer, $key, 'آزمون پشتیبانی', 'شرح ساختگی') === $reference, 'Rate limiting must permit an existing retry.');
$archiveEvent = $event();
expectStatus(404, fn () => ServiceRequest::transition($reference, $other, false, 'archived', $archiveEvent, null));
expectStatus(409, fn () => ServiceRequest::transition($reference, $customer, false, 'archived', $initial, ''));
ServiceRequest::transition($reference, $customer, false, 'archived', $archiveEvent, null);
expectStatus(404, fn () => ServiceRequest::detail($reference, $customer));
expect(ServiceRequest::listing($customer, 0, 'archived', $reference)['rows'] === [], 'Customer archive must stay private.');
expect(ServiceRequest::listing(null, 0, '', $reference)['rows'] === [], 'Archived request must leave the active queue.');
expect(count(ServiceRequest::listing(null, 0, 'archived', $reference)['rows']) === 1, 'Admin must be able to find the archived request.');
$archived = ServiceRequest::detail($reference, null);
expect(array_column($archived['events'], 'status') === [
    'submitted', 'under_review', 'awaiting_customer', 'submitted', 'under_review', 'completed', 'archived',
], 'Archiving must preserve the prior events and append one event.');
expectStatus(409, fn () => ServiceRequest::transition($reference, $admin, true, 'archived', $archiveEvent, null));
expectStatus(409, fn () => ServiceRequest::submit($customer, $key, 'آزمون پشتیبانی', 'شرح ساختگی'));

$active = ServiceRequest::submit($other, bin2hex(random_bytes(16)), 'تیکت در حال رسیدگی', 'شرح ساختگی');
$activeEvent = (string) ServiceRequest::detail($active, null)['request']['latest_event'];
ServiceRequest::transition($active, $admin, true, 'under_review', $activeEvent, '');
$activeEvent = (string) ServiceRequest::detail($active, null)['request']['latest_event'];
expectStatus(409, fn () => ServiceRequest::transition($active, $other, false, 'archived', $activeEvent, null));
ServiceRequest::transition($active, $admin, true, 'archived', $activeEvent, null);
expect(ServiceRequest::detail($active, null)['request']['status'] === 'archived', 'Admin must be able to archive a request under review.');

$raceCustomer = fixture('customer');
$raceKey = bin2hex(random_bytes(16));
$workerCommand = [PHP_BINARY];
if (!php_ini_loaded_file()) {
    $workerCommand = array_merge($workerCommand, ['-d', 'extension_dir=' . ini_get('extension_dir'), '-d', 'extension=pdo_mysql']);
}
$workerCommand = array_merge($workerCommand, [__FILE__, '--submit-worker', (string) $raceCustomer, $raceKey]);
$workers = [];
try {
    $pdo->beginTransaction();
    Model::fetch('SELECT id FROM users WHERE id = ? FOR UPDATE', [$raceCustomer]);
    for ($index = 0; $index < 2; $index++) {
        $worker = proc_open($workerCommand, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        expect(is_resource($worker), 'Could not start the submission worker.');
        $workers[] = [$worker, $pipes];
        expect(trim((string) fgets($pipes[1])) === 'READY', 'Submission worker did not reach the race.');
    }
    $pdo->commit();
    $references = [];
    foreach ($workers as [$worker, $pipes]) {
        $references[] = trim((string) stream_get_contents($pipes[1]));
        expect(stream_get_contents($pipes[2]) === '', 'Submission worker reported an error.');
    }
    expect(preg_match('/\A[0-9a-f]{24}\z/', $references[0]) === 1 && $references[0] === $references[1], 'Concurrent retries must return the same reference.');
    expect(count(ServiceRequest::listing($raceCustomer, 0)['rows']) === 1, 'Concurrent retries created more than one request.');
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    foreach ($workers as [$worker, $pipes]) {
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($worker);
    }
}
echo "CUSTOMER_SERVICE_REQUESTS_INTEGRATION_OK\n";
