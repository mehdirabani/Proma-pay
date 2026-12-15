<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/scripts/release-compatibility.php';
if (!ReleaseCompatibility::isOmittedDocumentation('INSTALL.md')
    || !ReleaseCompatibility::isOmittedDocumentation('requirements.txt')
    || !ReleaseCompatibility::isOmittedDocumentation('slider/index.html')
    || ReleaseCompatibility::isOmittedDocumentation('app/views/contracts/print.php')) {
    throw new RuntimeException('Documentation cleanup must preserve the application runtime.');
}
$paths = require $root . '/config/relocated-core-files.php';
$files = [];
foreach ($paths as $old => $new) {
    $files[$new] = $root . '/' . $new;
}
$files = ReleaseCompatibility::withLegacyEntryPoints($root, $files);
foreach ($paths as $old => $new) {
    $content = file_get_contents($files[$old]);
    token_get_all($content, TOKEN_PARSE);
    $relative = '/' . str_repeat('../', substr_count($old, '/')) . $new;
    if (!str_contains($content, var_export($relative, true)) || strlen($content) > 400) {
        throw new RuntimeException('Invalid compatibility entry point: ' . $old);
    }
    if ($files[$new] !== $root . '/' . $new) {
        throw new RuntimeException('Compatibility packaging overwrote application source.');
    }
}
echo "RELEASE_LAYOUT_COMPATIBILITY_OK\n";
