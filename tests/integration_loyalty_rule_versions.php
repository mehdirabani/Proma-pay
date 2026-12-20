<?php

declare(strict_types=1);

$dsn = (string) getenv('PROMA_LOYALTY_TEST_DSN');
if (!preg_match('/\Amysql:host=127\.0\.0\.1;port=\d+;dbname=proma_qa_loyalty_(?:versions|tiers);charset=utf8mb4\z/', $dsn)) {
    fwrite(STDERR, "A fresh local proma_qa_loyalty_versions or proma_qa_loyalty_tiers database is required.\n");
    exit(2);
}

$root = dirname(__DIR__);
require $root . '/app/core/Model.php';
require $root . '/app/helpers/functions.php';
require $root . '/app/helpers/ScriptUpdateService.php';
require $root . '/app/models/CustomerLoyalty.php';
require $root . '/app/models/Customer360Service.php';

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
Model::execute("INSERT INTO users (id, role) VALUES (41, 'customer'), (42, 'customer')");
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
Model::execute(
    "INSERT INTO customer_point_ledger
        (customer_id, activity_key, activity_title, points, source_type, idempotency_key, created_at)
     VALUES (42, 'legacy', 'Synthetic legacy balance', 150, 'manual', 'legacy:42', NOW())"
);
$tierMigration = file_get_contents($root . '/database/migrations/2026_12_20_loyalty_tier_history.sql');
$apply->invoke(null, $tierMigration);
$apply->invoke(null, $tierMigration);
$tierHistory = static fn (int $customerId) => Model::fetchAll(
    'SELECT * FROM customer_loyalty_tier_history WHERE customer_id = ? ORDER BY id',
    [$customerId]
);
$baseline = $tierHistory(42);
$bronzeId = (int) Model::fetch("SELECT id FROM customer_loyalty_tiers WHERE slug = 'bronze'")['id'];
$assert(count($baseline) === 1 && $baseline[0]['event_type'] === 'baseline' && (int) $baseline[0]['to_tier_id'] === $bronzeId, 'Migration should record one known baseline for an existing customer with a tier.');
$assert($tierHistory(41) === [] && CustomerLoyalty::totalPoints(42) === 150, 'Migration must keep balances and avoid inventing earlier transitions.');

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

CustomerLoyalty::updateRule($ruleId, 100, true, 77);
$assert(CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 54), 'Award should reach the first tier.');
CustomerLoyalty::reconcileCustomer(41);
$assert(!CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 54), 'Repeating an event must not add another transition.');
$assert(count($tierHistory(41)) === 1, 'Reconciliation and event retries must leave one first-tier transition.');
CustomerLoyalty::reversePayment(54, 79, 'Synthetic tier regression');
CustomerLoyalty::reversePayment(54, 79, 'Repeated correction');
$assert(CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 55), 'A later award should restore the tier.');
$transitions = $tierHistory(41);
$assert(
    count($transitions) === 3
    && $transitions[0]['from_tier_id'] === null && (int) $transitions[0]['to_tier_id'] === $bronzeId
    && (int) $transitions[1]['from_tier_id'] === $bronzeId && $transitions[1]['to_tier_id'] === null
    && $transitions[2]['from_tier_id'] === null && (int) $transitions[2]['to_tier_id'] === $bronzeId,
    'Promotion, demotion, and restoration must retain their own transitions.'
);
$assert(count(CustomerLoyalty::medalsForUsers([41])[41]) === 1, 'Returning to a tier must preserve one original medal.');
$assert((int) CustomerLoyalty::summariesForUsers([41])[41]['tier']['id'] === $bronzeId, 'The summary and history must select the same tier.');

$assert(!CustomerLoyalty::toggleTier($bronzeId), 'The tier should turn off.');
$assert(count($tierHistory(41)) === 4 && $tierHistory(41)[3]['to_tier_id'] === null, 'Disabling a tier must record the changed customer level.');
$assert(CustomerLoyalty::toggleTier($bronzeId), 'The tier should turn on again.');
$assert(count($tierHistory(41)) === 5 && count(CustomerLoyalty::medalsForUsers([41])[41]) === 1, 'Re-enabling a tier must preserve history without awarding the medal twice.');
$timeline = Customer360Service::timeline(41);
$assert(count($timeline) === 5 && $timeline[0]['route'] === 'customers/tab/41/loyalty', 'The existing customer timeline must show only this customer’s transitions.');

$lock->beginTransaction();
$lock->query('SELECT id FROM users WHERE id = 41 FOR UPDATE')->closeCursor();
try {
    CustomerLoyalty::awardSystemActivity(41, 'payment_completed', 'payment', 56);
    throw new RuntimeException('An award did not respect the customer lock.');
} catch (PDOException $e) {
    $assert((int) ($e->errorInfo[1] ?? 0) === 1205, 'The second writer must wait for the customer lock.');
    $assert(!$pdo->inTransaction() && $entry('system:payment_completed:payment:56') === null, 'A failed concurrent award must leave no partial ledger entry.');
} finally {
    $lock->rollBack();
}
echo "INTEGRATION_LOYALTY_TIER_HISTORY_OK\n";
