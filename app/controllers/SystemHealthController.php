<?php

class SystemHealthController extends Controller
{
    public function index()
    {
        Auth::requireRole('admin');
        Auth::releaseSessionLock();

        $this->render('system-health/index', array_merge(
            ['title' => 'سلامت سامانه'],
            $this->collectReport()
        ));
    }

    public function report()
    {
        Auth::requireRole('admin');
        Auth::releaseSessionLock();

        $report = $this->collectReport();
        unset($report['plugins']);
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="proma-health-' . date('Ymd-His') . '.json"');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('X-Request-Id: ' . ErrorHandler::requestId());
        }
        echo json_encode([
            'product' => 'Proma Pay',
            'request_id' => ErrorHandler::requestId(),
            'report' => $report,
            'host_note' => 'A TCP timeout without an HTTP status occurs before PHP. Check firewall, WAF, ModSecurity, CSF/LFD and web-server limits for this timestamp.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }

    protected function collectReport()
    {
        $database = $this->databaseStatus();
        $storageRoot = dirname(__DIR__, 2) . '/storage';
        $plugins = PluginRegistry::tableExists() ? PluginRegistry::all() : [];
        return [
            'checkedAt' => date('Y-m-d H:i:s'),
            'database' => $database,
            'storage' => [
                'ok' => is_dir($storageRoot) && is_readable($storageRoot) && is_writable($storageRoot),
                'readable' => is_readable($storageRoot),
                'writable' => is_writable($storageRoot),
            ],
            'plugins' => array_map(static function ($plugin) {
                return [
                    'id' => (string) ($plugin['plugin_id'] ?? ''),
                    'name' => (string) ($plugin['name'] ?? $plugin['plugin_id'] ?? ''),
                    'version' => (string) ($plugin['version'] ?? '-'),
                    'status' => PluginRegistry::normalizeStatus($plugin['status'] ?? 'discovered'),
                    'last_error' => !empty($plugin['last_error']) ? 'خطای ثبت‌شده؛ جزئیات در لاگ فنی محافظت‌شده است.' : null,
                ];
            }, $plugins),
            'runtime' => [
                'core_version' => app_version_display(),
                'php_version' => PHP_VERSION,
                'sapi' => PHP_SAPI,
                'server' => $this->serverLabel(),
                'memory_limit' => (string) ini_get('memory_limit'),
                'max_execution_time' => (string) ini_get('max_execution_time'),
                'session_handler' => (string) ini_get('session.save_handler'),
                'opcache_enabled' => filter_var((string) ini_get('opcache.enable'), FILTER_VALIDATE_BOOLEAN),
            ],
            'network' => [
                'request_id' => ErrorHandler::requestId(),
                'client_ip' => $this->maskedClientIp(),
                'static_endpoint' => rtrim(app_base_url(), '/') . '/health-static.txt',
                'live_endpoint' => rtrim(app_base_url(), '/') . '/health/live',
                'ready_endpoint' => rtrim(app_base_url(), '/') . '/health/ready',
                'https' => is_https_request(),
            ],
            'queue' => $this->queueStatus(),
            'telemetry' => $this->recentTelemetry(),
        ];
    }

    protected function databaseStatus()
    {
        $startedAt = microtime(true);
        try {
            $row = Model::fetch('SELECT VERSION() AS version');
            return [
                'ok' => true,
                'version' => preg_replace('/[^a-zA-Z0-9.\-]/', '', (string) ($row['version'] ?? 'unknown')),
                'response_ms' => round((microtime(true) - $startedAt) * 1000, 2),
            ];
        } catch (Throwable $e) {
            ErrorHandler::log('system_health_database', $e, 503);
            return ['ok' => false, 'version' => '-', 'response_ms' => round((microtime(true) - $startedAt) * 1000, 2)];
        }
    }

    protected function queueStatus()
    {
        try {
            $row = Model::fetch(
                "SELECT
                    COALESCE(SUM(CASE WHEN status IN ('pending','failed') THEN 1 ELSE 0 END), 0) AS pending,
                    COALESCE(SUM(CASE WHEN status = 'dead' THEN 1 ELSE 0 END), 0) AS dead,
                    MAX(CASE WHEN status = 'processed' THEN processed_at ELSE NULL END) AS last_processed_at,
                    MIN(CASE WHEN status IN ('pending','failed') THEN created_at ELSE NULL END) AS oldest_pending_at
                 FROM system_outbox"
            ) ?: [];
            return [
                'available' => true,
                'pending' => (int) ($row['pending'] ?? 0),
                'dead' => (int) ($row['dead'] ?? 0),
                'last_processed_at' => $row['last_processed_at'] ?? null,
                'oldest_pending_at' => $row['oldest_pending_at'] ?? null,
                'oldest_pending_age_seconds' => !empty($row['oldest_pending_at'])
                    ? max(0, time() - (strtotime((string) $row['oldest_pending_at']) ?: time()))
                    : 0,
            ];
        } catch (Throwable $e) {
            return ['available' => false, 'pending' => 0, 'dead' => 0, 'last_processed_at' => null, 'oldest_pending_at' => null, 'oldest_pending_age_seconds' => 0];
        }
    }

    protected function recentTelemetry()
    {
        $path = dirname(__DIR__, 2) . '/storage/logs/request-' . date('Y-m-d') . '.jsonl';
        if (!is_file($path) || !is_readable($path)) {
            return ['available' => false, 'slow' => [], 'errors' => [], 'external_failures' => 0];
        }

        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return ['available' => false, 'slow' => [], 'errors' => [], 'external_failures' => 0];
        }
        try {
            $size = filesize($path);
            if ($size > 1048576) {
                fseek($handle, -1048576, SEEK_END);
                fgets($handle);
            }
            $contents = stream_get_contents($handle);
        } finally {
            fclose($handle);
        }

        $slow = [];
        $errors = [];
        $externalFailures = 0;
        foreach (array_slice(preg_split('/\R/', trim((string) $contents)) ?: [], -500) as $line) {
            $row = json_decode($line, true);
            if (!is_array($row)) {
                continue;
            }
            $safe = [
                'request_id' => (string) ($row['request_id'] ?? ''),
                'route' => (string) ($row['route'] ?? ''),
                'status' => (int) ($row['status'] ?? 0),
                'duration_ms' => (float) ($row['duration_ms'] ?? 0),
                'timestamp' => (string) ($row['timestamp'] ?? ''),
            ];
            if (in_array($row['severity'] ?? '', ['warning', 'slow', 'critical'], true)) {
                $slow[] = $safe;
            }
            if ($safe['status'] >= 400 || !empty($row['errors'])) {
                $errors[] = $safe;
            }
            foreach (($row['external_calls'] ?? []) as $call) {
                if (empty($call['ok'])) {
                    $externalFailures++;
                }
            }
        }

        return [
            'available' => true,
            'slow' => array_slice($slow, -10),
            'errors' => array_slice($errors, -10),
            'external_failures' => $externalFailures,
        ];
    }

    protected function serverLabel()
    {
        $raw = trim((string) ($_SERVER['SERVER_SOFTWARE'] ?? 'unknown'));
        $first = explode(' ', $raw)[0] ?? 'unknown';
        return substr(preg_replace('/[^a-zA-Z0-9.\-\/]/', '', $first), 0, 80);
    }

    protected function maskedClientIp()
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $ip);
            return $parts[0] . '.' . $parts[1] . '.' . $parts[2] . '.x';
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $ip);
            return implode(':', array_slice($parts, 0, 4)) . '::';
        }
        return 'unknown';
    }
}
