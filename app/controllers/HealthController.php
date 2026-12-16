<?php

class HealthController
{
    public function respond($liveOnly)
    {
        $ready = true;

        if (!$liveOnly) {
            $ready = $this->databaseReady()
                && $this->migrationReady()
                && $this->queueReady()
                && $this->storageReady()
                && $this->coreReady();
        }

        if (!headers_sent()) {
            http_response_code($ready ? 200 : 503);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('X-Request-Id: ' . ErrorHandler::requestId());
        }

        echo json_encode([
            'ok' => $ready,
            'status' => $ready ? 'ok' : 'unavailable',
            'service' => 'proma-pay',
            'release' => is_file(dirname(__DIR__, 2) . '/config/deployment-release.php')
                ? require dirname(__DIR__, 2) . '/config/deployment-release.php' : null,
            'request_id' => ErrorHandler::requestId(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function databaseReady()
    {
        try {
            return (bool) Model::fetch('SELECT 1 AS ready');
        } catch (Throwable $e) {
            ErrorHandler::log('health_ready_database', $e, 503);
            return false;
        }
    }

    protected function storageReady()
    {
        $storage = dirname(__DIR__, 2) . '/storage';
        return is_dir($storage) && is_readable($storage) && is_writable($storage);
    }

    protected function migrationReady()
    {
        try {
            $row = Model::fetch(
                "SELECT COUNT(*) AS failed
                 FROM system_plugin_migrations
                 WHERE status <> 'success'"
            );
            return (int) ($row['failed'] ?? 0) === 0;
        } catch (Throwable $e) {
            ErrorHandler::log('health_ready_migrations', $e, 503);
            return false;
        }
    }

    protected function queueReady()
    {
        try {
            $row = Model::fetch(
                "SELECT COUNT(*) AS unavailable
                 FROM system_outbox
                 WHERE status = 'processing'
                   AND updated_at IS NOT NULL
                   AND updated_at < DATE_SUB(NOW(), INTERVAL 30 MINUTE)"
            );
            return (int) ($row['unavailable'] ?? 0) === 0;
        } catch (Throwable $e) {
            ErrorHandler::log('health_ready_queue', $e, 503);
            return false;
        }
    }

    protected function coreReady()
    {
        return is_file(dirname(__DIR__, 2) . '/config/version.php')
            && is_file(dirname(__DIR__, 2) . '/app/core/Router.php')
            && is_file(dirname(__DIR__, 2) . '/app/helpers/functions.php');
    }
}
