<?php

declare(strict_types=1);

$dsn = (string) getenv('PROMA_LOYALTY_TEST_DSN');
if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=\d+;dbname=proma_qa_loyalty_versions;charset=utf8mb4\z/', $dsn)) {
    fwrite(STDERR, "A fresh local proma_qa_loyalty_versions database is required.\n");
    exit(2);
}

$root = dirname(__DIR__);
require $root . '/app/core/Model.php';
require $root . '/app/helpers/functions.php';
require $root . '/app/helpers/ScriptUpdateService.php';
require $root . '/app/models/CustomerLoyalty.php';

$user = getenv('PROMA_LOYALTY_TEST_USER') ?: 'root';
$password = (string) getenv('PROMA_LOYALTY_TEST_PASSWORD');
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
$pdo = new PDO($dsn, $user, $password, $options);
if ($pdo->query('SHOW TABLES')->fetchAll()) {
    throw new RuntimeException('Loyalty integration requires an empty database.');
}
(new ReflectionProperty(Model::class, 'pdo'))->setValue(null, $pdo);
$apply = new ReflectionMethod(ScriptUpdateService::class, 'executeSqlBatch');
$assert = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};

$apply->invoke(null, file_get_contents($root . '/database/migrations/2026_10_08_customer_loyalty_points.sql'));
Model::execute("CREATE TABLE users (id BIGINT UNSIGNED PRIMARY KEY, role VARCHAR(20) NOT NULL)");
Model::execute("INSERT INTO users (id, role) VALUES (41, 'customer')");
$ruleId = (int) Model::fetch("SELECT id FROM customer_point_rules WHERE activity_key = 'payment_completed'")['id'];
Model::execute(
    "INSERT INTO customer_point_ledger
        (customer_id, rule_id, activity_key, activity_title, points, source_type, reference_type, reference_id, idempotency_key, created_at)
     VALUES (41, ?, 'payment_completed', 'Synthetic legacy award', 5, 'system', 'payment', 50, 'system:payment_completed:payment:50', NOW())",
    [$ruleId]
);
$migration = file_get_contents($root . '/database/migrations/2026_12_20_loyalty_rule_versions.sql');
$apply->invoke(null, $migration);
$apply->invoke(null, $migration);
$versions = static fn () => Model::fetchAll('SELECT * FROM customer_point_rule_versions WHERE rule_id = ? ORDER BY id', [$ruleId]);
$entry = static fn (string $key) => Model::fetch('SELECT * FROM customer_point_ledger WHERE idempotency_key = ?', [$key]);
$version = $versions()[0];
$assert(count($versions()) === 1 && (int) $version['points'] === 5 && $version['recorded_by'] === null, 'The upgrade must seed the existing rule once.');
$assert(CustomerLoyalty::totalPoints(41) === 5 && $entry('system:payment_completed:payment:50')['rule_version_id'] === null, 'Upgrade must preserve the legacy balance and leave its historical version unknown.');

$assert(CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 51), 'The current rule should award points.');
CustomerLoyalty::updateRule($ruleId, 12, true, 77);
CustomerLoyalty::updateRule($ruleId, 12, true, 77);
$snapshot = $versions()[1];
$assert(count($versions()) === 2 && (int) $snapshot['points'] === 12 && (int) $snapshot['recorded_by'] === 77, 'A change must add one attributable version and a no-op must add none.');
$assert(!CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 51), 'A rule edit must not change the idempotency identity.');
$assert(CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 52), 'A subsequent payment should use the current rule.');
$oldAward = $entry('system:payment_completed:payment:51');
$newAward = $entry('system:payment_completed:payment:52');
$assert((int) $oldAward['points'] === 5 && $oldAward['rule_version_id'] === $version['id'], 'A previous award must still point to its original version.');
$assert((int) $newAward['points'] === 12 && $newAward['rule_version_id'] === $snapshot['id'], 'The new award must record the new version and points.');

$lock = new PDO($dsn, $user, $password, $options);
$lock->beginTransaction();
$lock->query('SELECT id FROM customer_point_rules WHERE id = ' . $ruleId . ' FOR UPDATE')->closeCursor();
$pdo->exec('SET SESSION innodb_lock_wait_timeout = 1');
try {
    CustomerLoyalty::toggleRule($ruleId, 78);
    throw new RuntimeException('A concurrent edit did not respect the rule lock.');
} catch (PDOException $e) {
    $assert((int) ($e->errorInfo[1] ?? 0) === 1205, 'The conflicting operation should fail on the row lock.');
    $assert(!$pdo->inTransaction() && count($versions()) === 2, 'The failed edit must not leave a transaction or version behind.');
} finally {
    $lock->rollBack();
}
$assert(!CustomerLoyalty::toggleRule($ruleId, 78), 'The rule should now be disabled.');
$assert(!CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 53), 'Disabled rules must not award points.');
$disabled = $versions()[2];
$assert((int) $disabled['is_active'] === 0 && (int) $disabled['recorded_by'] === 78, 'Disabling a rule must be recorded.');

CustomerLoyalty::reversePayment(51, 79, 'Synthetic correction');
CustomerLoyalty::reversePayment(51, 79, 'Repeated correction');
$reversal = $entry('reversal:' . $oldAward['id']);
$assert((int) $reversal['points'] === -5 && $reversal['rule_version_id'] === $version['id'], 'A reversal must inherit the original version and occur once.');
$assert(CustomerLoyalty::totalPoints(41) === 17, 'Versioning and retry must not change the expected balance.');

$manualId = CustomerLoyalty::createManualRule(['activity_key' => 'qa', 'title' => 'Synthetic manual', 'points' => 3], 77);
$assert(CustomerLoyalty::awardManualActivity(41, $manualId, 'Synthetic activity', 78), 'The manual rule should award points.');
$manual = Model::fetch(
    'SELECT l.points, v.recorded_by, v.rule_id FROM customer_point_ledger l
     JOIN customer_point_rule_versions v ON v.id = l.rule_version_id WHERE l.rule_id = ?',
    [$manualId]
);
$assert((int) $manual['points'] === 3 && (int) $manual['recorded_by'] === 77 && (int) $manual['rule_id'] === $manualId, 'A manual award must reference the version created by the rule author.');
echo "INTEGRATION_LOYALTY_RULE_VERSIONS_OK\n";
