<?php

declare(strict_types=1);

use Proma\Plugins\Collateral\CollateralService;

$dsn = (string) getenv('PROMA_TEST_DB_DSN');
if (getenv('PROMA_TEST_ALLOW_DESTRUCTIVE') !== '1'
    || !preg_match('/\Amysql:host=127\.0\.0\.1;port=[0-9]+;dbname=proma_qa_collateral_[a-f0-9]{10};charset=utf8mb4\z/', $dsn)) {
    fwrite(STDERR, "A fresh loopback proma_qa_collateral_<hex> database is required.\n");
    exit(2);
}

$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$_SERVER['REQUEST_METHOD'] = 'GET';
require dirname(__DIR__) . '/bootstrap.php';

$pdo = new PDO($dsn, getenv('PROMA_TEST_DB_USER'), getenv('PROMA_TEST_DB_PASSWORD'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
(new ReflectionProperty(Model::class, 'pdo'))->setValue(null, $pdo);

$expect = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$reject = static function (callable $call, string $message): void {
    try {
        $call();
    } catch (InvalidArgumentException $expected) {
        return;
    }
    throw new RuntimeException($message);
};

$suffix = bin2hex(random_bytes(5));
$admin = User::create(['role' => 'admin', 'username' => 'collateral_admin_' . $suffix,
    'full_name' => 'مدیر آزمایشی', 'mobile' => '0900' . random_int(1000000, 9999999), 'password' => 'Fixture!' . $suffix, 'status' => 'active']);
$customerMobile = '0901' . random_int(1000000, 9999999);
$customer = User::create(['role' => 'customer', 'username' => 'collateral_customer_' . $suffix,
    'full_name' => 'مشتری آزمایشی', 'mobile' => $customerMobile, 'password' => substr($customerMobile, -4), 'status' => 'active']);
$manager = PluginManager::instance();
$manager->discover();
$manager->install('proma-collateral', $admin);
$manager->activate('proma-collateral', $admin);
$expect(PluginManager::isActive('proma-collateral'), 'Plugin manager installed migrations and activated the plugin');
$expect(Auth::login('collateral_admin_' . $suffix, 'Fixture!' . $suffix), 'Administrator signs in');

Model::execute("INSERT INTO contracts (customer_id, contract_number, prefix, serial, principal_amount, interest_type,
    months, start_date, first_due_date, status, created_at) VALUES (?, ?, ?, 1, 1000000, 'flat', 1, CURDATE(), CURDATE(), 'active', NOW())",
    [$customer, 'QA-' . $suffix, 'QA-' . $suffix]);
$contractId = (string) Model::lastInsertId();
$input = [
    'request_key' => bin2hex(random_bytes(16)), 'contract_id' => $contractId, 'kind' => 'cheque',
    'label' => 'چک فرضی <b>آزمون</b>', 'initial_toman' => '۹۹۹۹۹۹۹۹۹۹۹۹۹۹۹',
    'valued_on' => '۱۴۰۴/۰۱/۰۱', 'due_on' => '۱۴۰۴/۰۲/۰۱',
];
$id = CollateralService::create($input, $admin);
$expect(CollateralService::create($input, $admin) === $id, 'Retry returns the original item');
$reject(static fn() => CollateralService::create(array_replace($input, ['label' => 'تغییر']), $admin), 'Mismatched retry must fail');
$row = CollateralService::detail($id, 1);
$expect((string) $row['initial_toman'] === '999999999999999' && count($row['events']) === 1, 'Amount is exact, with one creation event');
$expect((string) CollateralService::listItems('incomplete', 1)[0]['id'] === $id, 'Pending collateral appears in the incomplete queue');
$expect((string) CollateralService::listItems('due', 1)[0]['id'] === $id, 'Past due collateral appears in the due queue');

$operation = static function (string $name, string $location = '') use ($id): array {
    return ['operation' => $name, 'request_key' => bin2hex(random_bytes(16)),
        'last_event_id' => (string) CollateralService::detail($id, 1)['last_event_id'],
        'reference' => 'QA-RECEIPT-01', 'location' => $location];
};
$beforeRegistration = $operation('sayad_confirmed');
$reject(static fn() => CollateralService::update($id, $beforeRegistration, $admin), 'Cannot confirm before registration');
$reject(static fn() => CollateralService::update($id, $operation('moved', 'قفسهٔ آزمون'), $admin), 'Cannot move unreceived item');
$received = $operation('received', 'قفسهٔ نمونه ۱');
$stale = $operation('sayad_registered');
CollateralService::update($id, $received, $admin);
CollateralService::update($id, $received, $admin);
$reject(static fn() => CollateralService::update($id, $stale, $admin), 'Reject a stale write after another operation');
CollateralService::update($id, $operation('sayad_registered'), $admin);
CollateralService::update($id, $operation('sayad_confirmed'), $admin);
CollateralService::update($id, $operation('moved', 'قفسهٔ نمونه ۲'), $admin);
$row = CollateralService::detail($id, 1);
$expect(count($row['events']) === 5 && $row['sayad_status'] === 'confirmed', 'Five events include separate registration and confirmation');
$expect($row['events'][0]['previous_location'] === 'قفسهٔ نمونه ۱' && $row['storage_location'] === 'قفسهٔ نمونه ۲', 'Transfer has old and new locations');
$expect(!array_filter(CollateralService::listItems('incomplete', 1), static fn(array $item) => (string) $item['id'] === $id), 'Completed collateral leaves the incomplete queue');
$expect(CollateralService::sourceRows('legacy', 1) === [] && CollateralService::sourceRows('merchant', 1) === [], 'Existing source registers are queried independently');

$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = $input + ['_csrf' => 'invalid'];
try {
    $manager->dispatchRoute('plugin/collateral/create');
    $expect(false, 'Invalid CSRF unexpectedly accepted');
} catch (HttpException $error) {
    $expect($error->status() === 419, 'Invalid CSRF rejected through core router');
}
$_SERVER['REQUEST_METHOD'] = 'GET';
$_POST = [];
$_SESSION['role'] = 'operator';
try {
    $manager->dispatchRoute('plugin/collateral/view/' . $id);
    $expect(false, 'Operator unexpectedly allowed to view custody notes');
} catch (HttpException $error) {
    $expect($error->status() === 403, 'Operator cannot read custody notes');
}

$manager->deactivate('proma-collateral', $admin);
$expect(!PluginManager::isActive('proma-collateral') &&
    (int) Model::fetch('SELECT COUNT(*) AS count FROM plugin_collateral_events WHERE item_id = ?', [$id])['count'] === 5,
    'Deactivation preserves custody history');
$manager->activate('proma-collateral', $admin);

echo "PROMA_COLLATERAL_INTEGRATION_OK\n";
