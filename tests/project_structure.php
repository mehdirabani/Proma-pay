<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/app/helpers/functions.php';
require_once $root . '/app/helpers/RetiredCoreFiles.php';
require_once $root . '/app/core/Router.php';
require_once $root . '/app/core/Controller.php';
require_once $root . '/app/core/ErrorHandler.php';
$assert = static function (bool $ok, string $message): void {
    if (!$ok) {
        throw new RuntimeException($message);
    }
};
$assert(is_array(app_config()), 'Application configuration must load from the repository root.');
$assert(app_version() !== '', 'Application version must load from the repository root.');
$resolver = new ReflectionMethod(Router::class, 'coreTarget');
foreach (['auth' => 'login', 'customers' => 'index', 'payments' => 'index'] as $slug => $action) {
    $target = $resolver->invoke(new Router(), $slug, $action);
    $assert(is_array($target) && is_file($target[1]), 'Missing relocated controller: ' . $slug);
}
$assert(is_file($root . '/app/controllers/HealthController.php'), 'Missing health probe controller.');
foreach (RetiredCoreFiles::relocations() as $old => $new) {
    $assert(!is_file($root . '/' . $old), 'Former application path remains: ' . $old);
    $assert(is_file($root . '/' . $new), 'Relocated application file is missing: ' . $new);
    $assert(RetiredCoreFiles::allows($old), 'Old path must support checksum-protected retirement: ' . $old);
    $assert(!RetiredCoreFiles::allows($new), 'The current application path must never be retired: ' . $new);
}
$assert(!RetiredCoreFiles::allows('helpers/custom.php'), 'Custom files must be preserved.');
$assert(!RetiredCoreFiles::allows('helpers/../config/database.php'), 'Traversal must be rejected.');
ob_start();
(new Controller())->render('contracts/letterhead', ['contractNumber' => 'STRUCTURE-TEST'], null);
$html = ob_get_clean();
$assert(is_string($html) && str_contains($html, 'STRUCTURE-TEST'), 'Relocated templates must render.');
echo "PROJECT_STRUCTURE_OK\n";
