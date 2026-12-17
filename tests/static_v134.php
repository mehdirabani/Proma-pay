<?php

$root = dirname(__DIR__);
$version = require $root . '/config/version.php';
if (version_compare((string) ($version['application'] ?? '0'), '1.3.4', '<')) {
    throw new RuntimeException('Core version is below 1.3.4.');
}
foreach ([
    'app/core/PaymentGatewayProviderInterface.php',
    'app/core/PaymentGatewayRegistry.php',
    'app/helpers/ZibalGatewayProvider.php',
    'plugins/PromaZarinpal/plugin.json',
    'docs/debug/PROMA_ZARINPAL_PLUGIN_AUDIT.md',
] as $file) {
    if (!is_file($root . '/' . $file)) {
        throw new RuntimeException('Missing V1.3.4 file: ' . $file);
    }
}
$controller = file_get_contents($root . '/app/controllers/PaymentsController.php');
$view = file_get_contents($root . '/app/views/installments/index.php');
$groups = file_get_contents($root . '/app/helpers/PaymentGroupService.php');
$pluginSettings = file_get_contents($root . '/plugins/PromaZarinpal/src/Services/ZarinpalSettingsService.php');
$pluginManifest = file_get_contents($root . '/plugins/PromaZarinpal/plugin.json');
$build = file_get_contents($root . '/scripts/build-release.php');
if (strpos($controller, 'PaymentGatewayRegistry::boot()') === false || strpos($controller, "new Zarinpal") !== false) {
    throw new RuntimeException('Payment controller bypasses gateway registry.');
}
if (strpos($view, "payments/gateway") === false || strpos($view, 'proma-gateway-card') === false) {
    throw new RuntimeException('Customer gateway selection UI is incomplete.');
}
if (strpos($groups, "\$group['method']") === false || strpos($groups, 'allocationTrackId') === false) {
    throw new RuntimeException('Generic group allocation is incomplete.');
}
if (strpos($pluginSettings, "'sandbox_financial_effects' => '0'") === false
    || strpos($pluginManifest, 'plugin/zarinpal/sandbox/create') === false) {
    throw new RuntimeException('Sandbox safety controls are incomplete.');
}
if (strpos($build, "'plugins/'") === false
    || strpos($build, "'optional_plugins_included' => false") === false
    || strpos($build, "\$pluginArchiveName = 'PromaAccounting'") === false) {
    throw new RuntimeException('Optional plugin isolation in release packaging is missing.');
}

echo "STATIC_V134_OK\n";
