<?php

declare(strict_types=1);
require_once __DIR__ . '/artifact-paths.php';

require_once dirname(__DIR__) . '/app/helpers/RetiredCoreFiles.php';

$root = dirname(__DIR__);
$versionInfo = require $root . '/config/version.php';
$version = (string) ($versionInfo['application'] ?? '0.0.0');
if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
    throw new RuntimeException('Stable release packaging requires a stable semantic Core version. Current: ' . $version);
}
if (!class_exists('ZipArchive')) {
    throw new RuntimeException('PHP ZipArchive extension is required.');
}

$accountingRoot = $root . '/plugins/PromaAccounting';
$accountingManifest = json_decode((string) file_get_contents($accountingRoot . '/plugin.json'), true, 512, JSON_THROW_ON_ERROR);
$accountingVersion = (string) ($accountingManifest['version'] ?? '0.0.0');
if (!preg_match('/^\d+\.\d+\.\d+$/', $accountingVersion)) {
    throw new RuntimeException('Stable release packaging requires a stable Proma Accounting version. Current: ' . $accountingVersion);
}

$localQaBuild = in_array('--local-qa', $argv, true);
$localStaticOnlyBuild = in_array('--local-static-only', $argv, true);
$packageOnlyBuild = in_array('--package-only', $argv, true);
if ($localStaticOnlyBuild) {
    $localQaBuild = true;
}
echo $localQaBuild
    ? ($localStaticOnlyBuild
        ? "[GATE] Running local PHP lint and static/unit checks only. Database/HTTP integration and production availability are not certified by this build.\n"
        : "[GATE] Running local release QA. Production infrastructure is not certified by this build.\n")
    : "[GATE] Running strict production release gate before packaging.\n";
if (!$packageOnlyBuild) {
    $gateCommand = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . '/tools/release-gate.php');
    if ($localQaBuild) {
        $gateCommand .= ' --local';
    }
    if ($localStaticOnlyBuild) {
        $gateCommand .= ' --static-only';
    }
    passthru($gateCommand, $gateCode);
    if ($gateCode !== 0) {
        throw new RuntimeException('Release gate failed. No stable archive was produced.');
    }
} else {
    echo "[GATE] Package-only rebuild: release gate has already passed for this source revision.\n";
}

$releaseRoot = coreArtifactDirectory($root, $version);
$distCore = $releaseRoot . '/install';
$distUpdates = $releaseRoot . '/update';
$distPlugins = $root . '/bild/plugins/PromaAccounting/v' . $accountingVersion;
foreach ([$distCore, $distUpdates, $distPlugins] as $directory) {
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create release directory: ' . $directory);
    }
}

$corePath = $distCore . '/PromaPay-v' . $version . '.zip';
$updatePath = $distUpdates . '/PromaPay-Update-v' . $version . '.zip';
$updateManifestPath = $distUpdates . '/PromaPay-Update-v' . $version . '-manifest.json';
foreach ([$corePath, $updatePath, $updateManifestPath] as $existingArtifact) {
    if (file_exists($existingArtifact)) {
        throw new RuntimeException('A release artifact for this Core version already exists and is immutable: ' . $existingArtifact . '. Bump the Core version before packaging.');
    }
}

$normalize = static function (string $path): string {
    return trim(str_replace('\\', '/', $path), '/');
};
$relative = static function (string $path) use ($root, $normalize): string {
    return $normalize(substr($path, strlen($root)));
};
$openZip = static function (string $path): ZipArchive {
    if (file_exists($path)) {
        throw new RuntimeException('Release archive already exists and cannot be replaced: ' . $path);
    }
    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Cannot create release archive: ' . $path);
    }
    return $zip;
};
$hashList = static function (array $files): array {
    $items = [];
    foreach ($files as $archivePath => $sourcePath) {
        $items[] = [
            'path' => $archivePath,
            'size' => filesize($sourcePath),
            'sha256' => hash_file('sha256', $sourcePath),
        ];
    }
    return $items;
};
$walk = static function (string $directory, callable $accept, string $prefix = '', ?callable $pruneDirectory = null) use ($normalize): array {
    $files = [];
    $directoryIterator = new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS);
    if ($pruneDirectory !== null) {
        $directoryIterator = new RecursiveCallbackFilterIterator(
            $directoryIterator,
            static function (SplFileInfo $item) use ($directory, $prefix, $normalize, $pruneDirectory): bool {
                if (!$item->isDir()) {
                    return true;
                }
                $relativePath = $normalize(substr($item->getPathname(), strlen($directory)));
                return !$pruneDirectory($normalize($prefix . '/' . $relativePath));
            }
        );
    }
    $iterator = new RecursiveIteratorIterator($directoryIterator);
    foreach ($iterator as $item) {
        if (!$item->isFile() || $item->isLink()) {
            continue;
        }
        $relativePath = $normalize(substr($item->getPathname(), strlen($directory)));
        if ($accept($relativePath, $item->getPathname())) {
            $files[$normalize($prefix . '/' . $relativePath)] = $item->getPathname();
        }
    }
    ksort($files, SORT_STRING);
    return $files;
};

$pluginArchiveName = 'PromaAccounting';
$pluginVersion = $accountingVersion;
$pluginFiles = $walk($accountingRoot, static function (string $relativePath): bool {
    return !preg_match('/\.(?:zip|log|tmp)$/i', basename($relativePath));
}, $pluginArchiveName);
$pluginPath = $distPlugins . '/' . $pluginArchiveName . '-v' . $pluginVersion . '.zip';
$legacyPluginPath = $distPlugins . '/' . $pluginArchiveName . '/' . basename($pluginPath);
if (file_exists($legacyPluginPath)) {
    throw new RuntimeException('An immutable Proma Accounting archive for this version already exists: ' . $legacyPluginPath . '. Bump the plugin version before packaging.');
}
$reusePluginArchive = false;
if (file_exists($pluginPath)) {
    if (!is_file($pluginPath)) {
        throw new RuntimeException('Existing plugin release path is not a file: ' . $pluginPath);
    }
    $existingPlugin = new ZipArchive();
    if ($existingPlugin->open($pluginPath) !== true) {
        throw new RuntimeException('Existing plugin release archive cannot be read: ' . $pluginPath);
    }
    try {
        $inventoryPath = $pluginArchiveName . '/build-manifest.json';
        $inventoryRaw = $existingPlugin->getFromName($inventoryPath);
        $inventory = is_string($inventoryRaw) ? json_decode($inventoryRaw, true) : null;
        if (!is_array($inventory) || (string) ($inventory['version'] ?? '') !== $pluginVersion) {
            throw new RuntimeException('Existing plugin release inventory is invalid; bump the plugin version.');
        }
        $expectedFiles = [];
        foreach ($pluginFiles as $archivePath => $sourcePath) {
            $expectedFiles[$archivePath] = strtolower(hash_file('sha256', $sourcePath));
        }
        $listedFiles = [];
        foreach (($inventory['files'] ?? []) as $item) {
            if (!is_array($item) || !isset($item['path'], $item['sha256']) || isset($listedFiles[$item['path']])) {
                throw new RuntimeException('Existing plugin release inventory is incomplete; bump the plugin version.');
            }
            $listedFiles[$item['path']] = strtolower((string) $item['sha256']);
        }
        ksort($listedFiles, SORT_STRING);
        if ($listedFiles !== $expectedFiles || $existingPlugin->numFiles !== count($expectedFiles) + 1) {
            throw new RuntimeException('Plugin source differs from an immutable release of the same version; bump the plugin version.');
        }
        foreach ($expectedFiles as $archivePath => $expectedHash) {
            $content = $existingPlugin->getFromName($archivePath);
            if (!is_string($content) || !hash_equals($expectedHash, hash('sha256', $content))) {
                throw new RuntimeException('Existing plugin archive content differs from its source or manifest; bump the plugin version.');
            }
        }
        $reusePluginArchive = true;
    } finally {
        $existingPlugin->close();
    }
}

$coreExcluded = static function (string $relativePath) use ($normalize): bool {
    $path = strtolower($normalize($relativePath));
    if ($path === '') {
        return false;
    }
    // Browser QA artifacts are never runtime assets. Keep an accidental
    // root-level screenshot/PDF out of both the installer and the delta.
    if (preg_match('#^(?:booklet|contact-modal)-v[\w.-]*\.(?:png|pdf)$#i', $path)) {
        return true;
    }
    if (in_array($path, ['.env', 'config/database.php', 'config/deployment-release.php', 'installed.lock', '1.xlsx'], true)
        || preg_match('#(?:^|/)\.env(?:\.[^/]*)?$#i', $path)) {
        return true;
    }
    foreach ([
        '.git/', '.github/', '.agents/', '.appsec-forge/', '.codex/', '.playwright-cli/', '.project-graph/', 'skill/', 'skills/', 'laravel/',
        'backups/', '2- themes/', 'bild/', 'dist/', 'storage/', '.tmp/', 'tmp/', 'output/', 'plugins/', 'plugin-packages/', 'node_modules/',
        'docs/', 'electron/', 'html/', 'scripts/', 'tests/', 'tools/',
    ] as $prefix) {
        if (strpos($path, $prefix) === 0) {
            return true;
        }
    }
    return (bool) preg_match('/\.(?:zip|log|bak|sql\.gz|sqlite|db|tmp)$/i', basename($path));
};

$pruneCoreDirectory = static function (string $relativeDirectory) use ($coreExcluded): bool {
    return $coreExcluded(rtrim($relativeDirectory, '/') . '/__core_walk_probe__');
};
$coreFiles = $walk(
    $root,
    static function (string $relativePath) use ($coreExcluded): bool {
        return !$coreExcluded($relativePath);
    },
    '',
    $pruneCoreDirectory
);
$templateRuntimeFiles = $walk(
    $root . '/html/RTL/assets',
    static function (string $relativePath): bool {
        $path = strtolower(ltrim(str_replace('\\', '/', $relativePath), '/'));
        if ($path === '' || str_ends_with($path, '.map')) {
            return false;
        }
        return true;
    },
    'html/RTL/assets'
);
$coreFiles = array_merge($coreFiles, $templateRuntimeFiles);
ksort($coreFiles, SORT_STRING);
require_once __DIR__ . '/release-compatibility.php';
$coreFiles = ReleaseCompatibility::withLegacyEntryPoints($root, $coreFiles);

// An update is a delta from one known, verified installer archive—not a Git
// diff and not a second full installer. Resolve the exact preceding stable
// core package before building the target archive.
$baselineCorePath = trim((string) getenv('PROMA_UPDATE_BASELINE_ARCHIVE'));
if ($baselineCorePath === '') {
    $candidates = [];
    foreach (array_merge(glob($root . '/bild/archive/core/PromaPay-v*.zip') ?: [], glob($root . '/dist/core/PromaPay-v*.zip') ?: [], glob($distCore . '/PromaPay-v*.zip') ?: []) as $candidate) {
        if (preg_match('/PromaPay-v(\d+\.\d+\.\d+)\.zip$/', $candidate, $matches)
            && version_compare($matches[1], $version, '<')) {
            $candidates[$matches[1]] = $candidate;
        }
    }
    if ($candidates) {
        uksort($candidates, 'version_compare');
        $baselineCorePath = end($candidates);
    }
}
if (!is_file($baselineCorePath)) {
    throw new RuntimeException('A verified preceding PromaPay core archive is required to build a differential update. Set PROMA_UPDATE_BASELINE_ARCHIVE when needed.');
}
$baselineZip = new ZipArchive();
if ($baselineZip->open($baselineCorePath) !== true) {
    throw new RuntimeException('Cannot read the selected update baseline archive: ' . $baselineCorePath);
}
$baselineRaw = $baselineZip->getFromName('release-manifest.json');
$baselineZip->close();
$baselineManifest = is_string($baselineRaw) ? json_decode($baselineRaw, true) : null;
if (!is_array($baselineManifest) || ($baselineManifest['app'] ?? '') !== 'proma-pay' || ($baselineManifest['type'] ?? '') !== 'core-installer') {
    throw new RuntimeException('The selected update baseline does not contain a valid Proma Pay core release manifest.');
}
$baselineVersion = (string) ($baselineManifest['version'] ?? '');
if (!preg_match('/^\d+\.\d+\.\d+$/', $baselineVersion) || !version_compare($baselineVersion, $version, '<')) {
    throw new RuntimeException('The update baseline must be a stable version older than the target release.');
}
$baselineFiles = [];
foreach (($baselineManifest['files'] ?? []) as $file) {
    if (is_array($file) && !empty($file['path']) && !empty($file['sha256'])) {
        $baselineFiles[$normalize((string) $file['path'])] = strtolower((string) $file['sha256']);
    }
}
if (!$baselineFiles) {
    throw new RuntimeException('The selected update baseline has no file checksum inventory.');
}
$retiredFiles = [];
foreach (array_diff(array_keys($baselineFiles), array_keys($coreFiles)) as $removedPath) {
    if (ReleaseCompatibility::isOmittedDocumentation($removedPath)) {
        continue;
    }
    if (!RetiredCoreFiles::allows($removedPath)) {
        throw new RuntimeException('The update baseline contains an unexpected retired Core path: ' . $removedPath);
    }
    $retiredFiles[] = [
        'path' => $removedPath,
        'expected_previous_sha256' => $baselineFiles[$removedPath],
    ];
}
usort($retiredFiles, static fn (array $a, array $b): int => strcmp($a['path'], $b['path']));
$corePath = $distCore . '/PromaPay-v' . $version . '.zip';
$coreZip = $openZip($corePath);
foreach ($coreFiles as $archivePath => $sourcePath) {
    $coreZip->addFile($sourcePath, $archivePath);
}
foreach (['plugins', 'storage/cache', 'storage/logs', 'storage/uploads', 'storage/backups', 'storage/releases', 'storage/updates'] as $emptyDirectory) {
    $coreZip->addEmptyDir($emptyDirectory);
}
$coreZip->addFromString('release-manifest.json', json_encode([
    'app' => 'proma-pay',
    'type' => 'core-installer',
    'version' => $version,
    'plugin_api' => (string) ($versionInfo['plugin_api'] ?? '1.0'),
    'release_gate_status' => $localStaticOnlyBuild ? 'LOCAL_STATIC_UNIT_PASSED_INTEGRATION_BLOCKED' : 'RELEASE_GATE_PASSED',
    'built_at' => gmdate('c'),
    'source_base' => 'Proma Pay V' . $baselineVersion,
    'files' => $hashList($coreFiles),
    'retired_files' => $retiredFiles,
    'excludes_operational_data' => true,
        'optional_plugins_included' => false,
        'production_availability_certified' => !$localQaBuild,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$coreZip->close();

$updateFiles = [];
foreach ($coreFiles as $archivePath => $sourcePath) {
    if ($archivePath === 'database/proma-pay-install.sql') {
        continue;
    }
    $hash = strtolower(hash_file('sha256', $sourcePath));
    if (($baselineFiles[$archivePath] ?? null) !== $hash) {
        $updateFiles[$archivePath] = $sourcePath;
    }
}
ksort($updateFiles, SORT_STRING);

$migrations = array_values(array_filter(array_keys($updateFiles), static fn (string $path): bool => strpos($path, 'database/migrations/') === 0));
$updateManifestFiles = [];
foreach ($updateFiles as $archivePath => $sourcePath) {
    $updateManifestFiles[] = [
        'source' => $archivePath,
        'target' => $archivePath,
        'sha256' => hash_file('sha256', $sourcePath),
        'expected_previous_sha256' => $baselineFiles[$archivePath] ?? null,
    ];
}
$updateManifest = [
    'app' => 'proma-pay',
    'name' => 'بروزرسانی پایدار Proma Pay V' . $version,
    'version' => $version,
    'minimum_version' => $baselineVersion,
    'baseline' => [
        'version' => $baselineVersion,
        'archive' => basename($baselineCorePath),
        'release_manifest_sha256' => hash('sha256', $baselineRaw),
    ],
    'plugin_api' => (string) ($versionInfo['plugin_api'] ?? '1.0'),
    'release_gate_status' => $localStaticOnlyBuild ? 'LOCAL_STATIC_UNIT_PASSED_INTEGRATION_BLOCKED' : 'RELEASE_GATE_PASSED',
    'files' => $updateManifestFiles,
    'retired_files' => $retiredFiles,
    'migrations' => $migrations,
    'preserves' => ['config/database.php', 'plugins/', 'storage/', 'uploads/'],
    'production_availability_certified' => !$localQaBuild,
];
$updateJson = json_encode($updateManifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$updatePath = $distUpdates . '/PromaPay-Update-v' . $version . '.zip';
$updateZip = $openZip($updatePath);
foreach ($updateFiles as $archivePath => $sourcePath) {
    $updateZip->addFile($sourcePath, $archivePath);
}
$updateZip->addFromString('proma-update.json', $updateJson);
$legacyRetirementNote = $baselineVersion === '7.0.3'
    ? "\nبرای نصب‌هایی که از V7.0.3 ارتقا می‌یابند، updater قبلی فیلد فایل‌های بازنشسته را نمی‌شناسد. پس از نصب موفق این بسته، فرمان `php retire-core-files.php --package=proma-update-YYYY-MM-DD-HH-MM-SS-name.zip --confirm=RETIRE-CORE-FILES` را از ریشهٔ سامانه اجرا کنید؛ نام کامل ZIP بارگذاری‌شده در پنل را جایگزین کنید. این دستور فقط پس از تطبیق نسخه و checksum فایل‌های نصب‌شده، بکاپ پایگاه‌داده می‌سازد و فهرست محدود فایل‌های بازنشسته را پاک می‌کند.\n"
    : '';
$updateZip->addFromString('UPDATE_README.md', "# بروزرسانی Proma Pay V{$version}\n\nاین بسته تفاضلی فقط برای ارتقا از نسخه V{$baselineVersion} ساخته شده است. ابتدا نسخهٔ پشتیبان خودکار سامانه را بررسی کنید؛ سپس بسته را از مدیریت بروزرسانی بارگذاری و نصب کنید. فایل‌های بازنشسته پس از Snapshot حذف می‌شوند و در صورت شکست به‌روزرسانی بازمی‌گردند.\n{$legacyRetirementNote}\n- فایل‌های تغییرکرده: " . count($updateFiles) . "\n- فایل‌های بازنشسته: " . count($retiredFiles) . "\n- migrationهای جدید: " . count($migrations) . "\n- داده‌های کاربران، storage، افزونه‌ها و config/database.php در این بسته قرار ندارند.\n");
$updateZip->close();
$updateManifestPath = $distUpdates . '/PromaPay-Update-v' . $version . '-manifest.json';
file_put_contents($updateManifestPath, $updateJson . PHP_EOL);

if (!$reusePluginArchive) {
    $pluginZip = $openZip($pluginPath);
    foreach ($pluginFiles as $archivePath => $sourcePath) {
        $pluginZip->addFile($sourcePath, $archivePath);
    }
    $pluginZip->addFromString($pluginArchiveName . '/build-manifest.json', json_encode([
        'plugin_id' => (string) ($accountingManifest['id'] ?? 'proma-accounting'),
        'version' => $pluginVersion,
        'requires_core' => (string) ($accountingManifest['requires_core'] ?? ''),
        'built_at' => gmdate('c'),
        'files' => $hashList($pluginFiles),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $pluginZip->close();
}

// The plugin archive name is a contract with the update screen. Validate the
// version that was actually written into the archive so an edit made while a
// release is being assembled cannot leave behind a mismatched package.
$builtPluginZip = new ZipArchive();
if ($builtPluginZip->open($pluginPath) !== true) {
    throw new RuntimeException('Cannot verify the generated Proma Accounting archive.');
}
$builtPluginRaw = $builtPluginZip->getFromName($pluginArchiveName . '/plugin.json');
$builtPluginZip->close();
$builtPluginManifest = is_string($builtPluginRaw) ? json_decode($builtPluginRaw, true) : null;
if (!is_array($builtPluginManifest) || (string) ($builtPluginManifest['version'] ?? '') !== $pluginVersion) {
    throw new RuntimeException('Proma Accounting changed during packaging; rerun the release build.');
}

$releaseNotesSource = $root . '/docs/releases/V' . $version . '.md';
$testReportSource = $root . '/docs/qa/V' . str_replace('.', '_', $version) . '_TEST_RESULTS.md';
$uiUxReportSource = $root . '/docs/releases/UI_UX_REDESIGN_REPORT-v' . $version . '.md';
$guarantorReportSource = $root . '/docs/releases/GUARANTOR_FIX_REPORT-v' . $version . '.md';
foreach ([$releaseNotesSource, $testReportSource, $uiUxReportSource, $guarantorReportSource] as $reportSource) {
    if (!is_file($reportSource)) {
        throw new RuntimeException('Release notes and final QA reports must exist before packaging: ' . $reportSource);
    }
}
$releaseNotesPath = $distCore . '/RELEASE_NOTES-v' . $version . '.md';
$testReportPath = $distCore . '/FULL_TEST_REPORT-v' . $version . '.md';
$uiUxReportPath = $distCore . '/UI_UX_REDESIGN_REPORT-v' . $version . '.md';
$guarantorReportPath = $distCore . '/GUARANTOR_FIX_REPORT-v' . $version . '.md';
copy($releaseNotesSource, $releaseNotesPath);
copy($testReportSource, $testReportPath);
copy($uiUxReportSource, $uiUxReportPath);
copy($guarantorReportSource, $guarantorReportPath);

$archives = [$corePath, $updatePath, $pluginPath];
foreach ($archives as $archivePath) {
    if (!is_file($archivePath) || filesize($archivePath) < 100) {
        throw new RuntimeException('Release archive validation failed: ' . $archivePath);
    }
}
$checksumLines = [];
foreach ($archives as $archivePath) {
    $checksumLines[] = hash_file('sha256', $archivePath) . '  ' . basename($archivePath);
}
$checksumPath = $distCore . '/SHA256SUMS.txt';
file_put_contents($checksumPath, implode(PHP_EOL, $checksumLines) . PHP_EOL);

echo json_encode([
    'version' => $version,
    'core' => $corePath,
    'update' => $updatePath,
    'update_manifest' => $updateManifestPath,
    'plugin' => $pluginPath,
    'checksums' => $checksumPath,
    'release_notes' => $releaseNotesPath,
    'test_report' => $testReportPath,
    'ui_ux_report' => $uiUxReportPath,
    'guarantor_report' => $guarantorReportPath,
    'update_files' => count($updateFiles),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL;
