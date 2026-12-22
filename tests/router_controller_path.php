<?php

require dirname(__DIR__) . '/app/core/Router.php';
require dirname(__DIR__) . '/app/core/Controller.php';

$router = new Router();
$resolve = new ReflectionMethod(Router::class, 'coreTarget');
$alias = new ReflectionMethod(Router::class, 'resolveSafeActionAlias');

foreach (require dirname(__DIR__) . '/app/core/routes.php' as $class => $actions) {
    $slug = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', substr($class, 0, -10)));
    foreach ($actions as $action) {
        $target = $resolve->invoke($router, $slug, $action);
        if ($target === null || $target[0] !== $class || $target[2] !== $action) {
            throw new RuntimeException("Registered route {$slug}/{$action} did not resolve.");
        }
        require_once $target[1];
        $method = new ReflectionMethod($class, $action);
        if (!$method->isPublic() || $method->isStatic() || $method->getDeclaringClass()->name !== $class) {
            throw new RuntimeException("Invalid handler for {$slug}/{$action}.");
        }
    }
}

if ($alias->invoke($router, 'users/retire/42') !== 'users/delete/42'
    || ($resolve->invoke($router, 'cron', 'calendar-reminders')[2] ?? null) !== 'calendarreminders'
    || ($resolve->invoke($router, 'contracts', 'search-customers')[2] ?? null) !== 'searchCustomers') {
    throw new RuntimeException('A legacy route spelling did not resolve.');
}

foreach ([
    ['../auth', 'login'],
    ['..\\..\\core\\Auth', 'login'],
    ['plugin/sign-connect', 'index'],
    ['auth', 'lo!gin'],
    ['auth', 'render'],
    ['auth', 'onlyPost'],
    ['health', 'respond'],
    ['auth', 'unregistered'],
] as [$slug, $action]) {
    if ($resolve->invoke($router, $slug, $action) !== null) {
        throw new RuntimeException("Unregistered route {$slug}/{$action} resolved.");
    }
}

echo "Controller route allowlist regression passed.\n";
