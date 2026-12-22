<?php

class Router
{
    public function dispatch()
    {
        $requestStartedAt = microtime(true);
        $route = trim($_GET['route'] ?? '', '/');
        if ($route === '') {
            $route = Auth::check() ? 'dashboard' : 'auth/login';
        }
        $route = $this->resolveSafeActionAlias($route);
        RequestTelemetry::setRoute($route);
        if (preg_match('/\\Aecommerce(?:\\/|\\z)/i', $route)) {
            RequestTelemetry::recordSpan('route.retired', $requestStartedAt, ['route' => $route]);
            ErrorHandler::respond(410, 'این مسیر بازنشسته شده است.');
        }
        if ($route === 'health/live' || $route === 'health/ready') {
            RequestTelemetry::recordSpan('route.health', $requestStartedAt, ['route' => $route]);
            $health = new HealthController();
            $health->respond($route === 'health/live');
            return;
        }
        // The update screen creates a session-bound confirmation code while it
        // renders, and the install action consumes that code before starting the
        // long-running backup and file swap. Keep this one operator session open
        // for those two requests so shared-host session handlers do not need to
        // reopen it after Router has closed it.
        $needsWritableConfirmationSession = $route === 'updates'
            || $route === 'updates/index'
            || strpos($route, 'updates/install/') === 0;
        if (strpos($route, 'auth/') !== 0 && !$needsWritableConfirmationSession) {
            Auth::releaseSessionLock();
        }
        // The financial preview is a tiny core-only JSON calculation. Avoid booting
        // all optional plugins (and their queries) for each keystroke.
        if (class_exists('PluginManager') && $route !== 'contracts/preview') {
            try {
                if (PluginManager::boot()->dispatchRoute($route)) {
                    RequestTelemetry::recordSpan('route.plugin', $requestStartedAt, ['route' => $route]);
                    return;
                }
            } catch (HttpException $e) {
                throw $e;
            } catch (Throwable $e) {
                ErrorHandler::log('plugin_route', $e, 500);
                ErrorHandler::abort(500);
            }
        }
        $parts = array_values(array_filter(explode('/', $route), 'strlen'));
        $controllerPart = $parts[0] ?? 'dashboard';
        $action = $parts[1] ?? 'index';
        $params = array_slice($parts, 2);

        $target = $this->coreTarget($controllerPart, $action);
        if ($target === null) {
            $this->notFound();
            return;
        }
        [$controllerName, $controllerFile, $actionName] = $target;

        if (!is_file($controllerFile)) {
            $this->notFound();
            return;
        }
        require_once $controllerFile;
        if (!class_exists($controllerName)) {
            $this->notFound();
            return;
        }
        $controller = new $controllerName();
        if (!is_callable([$controller, $actionName])) {
            $this->notFound();
            return;
        }
        call_user_func_array([$controller, $actionName], $params);
        RequestTelemetry::recordSpan('route.core', $requestStartedAt, ['controller' => $controllerName, 'action' => $actionName]);
    }

    protected function coreTarget(string $controllerPart, string $action): ?array
    {
        if (!preg_match('/\A[a-zA-Z0-9_-]+\z/', $controllerPart)
            || !preg_match('/\A[a-zA-Z0-9_-]+\z/', $action)) {
            return null;
        }

        $routes = require __DIR__ . '/routes.php';
        $controllerName = str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $controllerPart))) . 'Controller';
        // Keep camel-case and kebab-case spellings of registered actions.
        $action = str_replace('-', '', $action);
        foreach ($routes[$controllerName] ?? [] as $registeredAction) {
            if (strcasecmp($registeredAction, $action) === 0) {
                return [$controllerName, __DIR__ . '/../controllers/' . $controllerName . '.php', $registeredAction];
            }
        }
        return null;
    }

    protected function resolveSafeActionAlias($route)
    {
        $aliases = [
            'users/retire' => 'users/delete',
            'customers/retire' => 'customers/delete',
            'customers/retireMedal' => 'customers/medalDelete',
            'users/retireMedal' => 'users/medalDelete',
            'imports/retire' => 'imports/delete',
            'calendar/retire' => 'calendar/delete',
            'file-manager/retire' => 'file-manager/delete',
            'backup/retireArchive' => 'backup/delete',
            'backup/clearLogs' => 'backup/deleteLogs',
            'updates/retirePackage' => 'updates/delete',
            'install-package/retirePackage' => 'install-package/delete',
            'settings/retireContractTemplate' => 'settings/deleteContractTemplate',
            'contracts/retireLegalLog' => 'contracts/deleteLegalLog',
            'ai/retireLog' => 'ai/delete',
            'legal/retireCase' => 'legal/delete',
            'plugins/retireFromHost' => 'plugins/deleteFromHost',
            'notifications/retire' => 'notifications/delete',
            'plugin/accounting/rules/retire' => 'plugin/accounting/rules/delete',
        ];
        foreach ($aliases as $safeRoute => $legacyRoute) {
            if ($route === $safeRoute || strpos($route, $safeRoute . '/') === 0) {
                return $legacyRoute . substr($route, strlen($safeRoute));
            }
        }
        return $route;
    }

    protected function notFound()
    {
        ErrorHandler::respond(404);
    }
}
