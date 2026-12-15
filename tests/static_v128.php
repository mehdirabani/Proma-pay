<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/app/helpers/functions.php';
require_once $root . '/app/core/PluginStatus.php';

$assert = static function ($condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

$version = require $root . '/config/version.php';
$assert(version_compare((string) ($version['application'] ?? '0.0.0'), '1.2.8', '>='), 'Application version must be V1.2.8 or newer.');
$assert(PluginStatus::normalize('uninstalled') === PluginStatus::REMOVED, 'Legacy plugin status normalization failed.');
$assert(PluginStatus::canInstall(PluginStatus::UPLOADED, true), 'Uploaded plugin must be installable.');
$assert(!PluginStatus::canInstall(PluginStatus::ACTIVE, true), 'Active plugin must not be installable.');

$requiredFiles = [
    'assets/css/components/forms.css',
    'assets/css/components/contract-print.css',
    'docs/plugins/PLUGIN_UI_DESIGN_SYSTEM.md',
    'scripts/build-release.php',
];
foreach ($requiredFiles as $file) {
    $assert(is_file($root . '/' . $file), 'Required V1.2.8 file missing: ' . $file);
}

$printView = (string) file_get_contents($root . '/app/views/contracts/print.php');
$letterhead = (string) file_get_contents($root . '/app/views/contracts/letterhead.php');
$assert(strpos($printView, "require __DIR__ . '/letterhead.php'") !== false && strpos($letterhead, 'proma-contract-letterhead') !== false, 'Professional contract letterhead is missing.');
$assert(strpos($printView, 'technical_path') === false, 'Contract view unexpectedly contains plugin technical path.');

$pluginView = (string) file_get_contents($root . '/app/views/plugins/index.php');
$assert(strpos($pluginView, 'plugins/rescan') !== false, 'Plugin rescan action is missing.');
$assert(strpos($pluginView, "PluginStatus::canInstall") !== false, 'Plugin install action is not centralized.');

$formsCss = (string) file_get_contents($root . '/assets/css/components/forms.css');
$assert(strpos($formsCss, '--proma-field-height: var(--ui-control-height, 48px)') !== false && strpos($formsCss, '--proma-control-height: var(--proma-field-height)') !== false, 'Shared control height is not defined.');
$assert(strpos($formsCss, 'textarea.proma-form-control') !== false, 'Textarea exception is missing.');

$printCss = (string) file_get_contents($root . '/assets/css/components/contract-print.css');
$assert(strpos($printCss, '--contract-margin-top: 4mm') !== false, 'Current official compact A4 top margin is missing.');
$assert(strpos($printCss, 'var(--contract-margin-top)') !== false, 'Print margins are not profile-driven.');
$assert(strpos($printCss, 'grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr)') !== false, 'Symmetric letterhead grid is missing.');

echo "STATIC_V128_OK\n";
