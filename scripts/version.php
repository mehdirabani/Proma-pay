<?php

declare(strict_types=1);

/** Read historical SemVer identifiers; create new numeric releases only. */
final class ReleaseVersion
{
    public static function valid(string $version): bool
    {
        return preg_match('/^(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)\.(?:0|[1-9]\d*)(?:-rc\.(?:0|[1-9]\d*))?$/D', $version) === 1;
    }

    public static function assertBuildRevision(string $root, string $version): void
    {
        if (!self::valid($version)) throw new InvalidArgumentException('Invalid Core release version.');
        $git = 'git -C ' . escapeshellarg($root) . ' ';
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $tagged = trim((string) shell_exec($git . 'rev-parse --verify ' . escapeshellarg('refs/tags/v' . $version . '^{commit}') . ' 2>' . $null));
        if ($tagged === '') return;
        $head = trim((string) shell_exec($git . 'rev-parse HEAD 2>' . $null));
        if ($head !== $tagged) {
            throw new RuntimeException('This version already belongs to another commit. Bump the version before rebuilding.');
        }
    }

    public static function update(string $root, string $next): void
    {
        $info = require $root . '/config/version.php';
        if (!self::valid($next) || !version_compare($next, (string) $info['application'], '>')) {
            throw new InvalidArgumentException('Choose a newer MAJOR.MINOR.PATCH version.');
        }
        $info['application'] = $next;
        $info['display'] = 'V' . $next;
        if (str_contains($next, '-')) throw new InvalidArgumentException('New versions must use MAJOR.MINOR.PATCH without a suffix.');
        // A numeric version does not assert production certification.
        $info['release_channel'] = 'candidate';
        $files = ['config/version.php' => "<?php\n\nreturn " . var_export($info, true) . ";\n"];
        foreach (['package.json', 'manifest.json'] as $name) {
            $source = (string) file_get_contents($root . '/' . $name);
            $value = $name === 'manifest.json' ? 'v' . $next : $next;
            $source = preg_replace_callback('/("version"\s*:\s*)"[^"]*"/', static fn ($m) => $m[1] . json_encode($value), $source, 1, $count);
            if ($count !== 1) throw new RuntimeException('Missing version metadata in ' . $name);
            if ($name === 'package.json') {
                $source = preg_replace_callback('/("output"\s*:\s*)"[^"]*"/', static fn ($m) => $m[1] . json_encode('bild/core/v' . str_replace('.', '-', $next) . '/desktop', JSON_UNESCAPED_SLASHES), $source, 1, $outputCount);
                if ($outputCount !== 1) throw new RuntimeException('Missing desktop output path.');
            }
            json_decode($source, true, 512, JSON_THROW_ON_ERROR);
            $files[$name] = $source;
        }
        $settings = (string) file_get_contents($root . '/config/settings.php');
        $files['config/settings.php'] = preg_replace_callback("/('asset_version'\s*=>\s*)'[^']*'/", static fn ($m) => $m[1] . var_export($next, true), $settings, 1, $count);
        if ($count !== 1) throw new RuntimeException('Missing asset version.');
        $worker = (string) file_get_contents($root . '/service-worker.js');
        $files['service-worker.js'] = preg_replace_callback("/const CACHE_PREFIX = '[^']*';/", static fn () => "const CACHE_PREFIX = 'proma-pay-v" . str_replace('.', '-', $next) . "-';", $worker, 1, $count);
        if ($count !== 1) throw new RuntimeException('Missing service-worker version.');
        foreach ($files as $name => $source) {
            if (file_put_contents($root . '/' . $name, $source) !== strlen($source)) {
                throw new RuntimeException('Cannot write version metadata: ' . $name);
            }
        }
    }
}

if (realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) {
    try {
        if ($argc !== 2) throw new InvalidArgumentException('Usage: php scripts/version.php <new-version>');
        ReleaseVersion::update(dirname(__DIR__), $argv[1]);
        echo 'VERSION_UPDATED ' . $argv[1] . "\n";
    } catch (Throwable $error) {
        fwrite(STDERR, $error->getMessage() . "\n");
        exit(1);
    }
}
