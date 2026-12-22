<?php

require dirname(__DIR__, 2) . '/app/core/Csrf.php';
require dirname(__DIR__, 2) . '/app/core/HttpException.php';
require dirname(__DIR__, 2) . '/app/core/ErrorHandler.php';

$_SESSION = [];
$_POST = [];
try {
    Csrf::verify();
    throw new RuntimeException('Verification accepted a request without a session or submitted token.');
} catch (HttpException $error) {
    if ($error->status() !== 419) {
        throw $error;
    }
}

foreach (['', [], 123] as $invalidSessionToken) {
    $_SESSION['_csrf_token'] = $invalidSessionToken;
    if (Csrf::validate('') || Csrf::validate('different')) {
        throw new RuntimeException('An invalid session token passed validation.');
    }
}

$_SESSION = [];
$token = Csrf::token();
if (!Csrf::validate($token) || Csrf::validate('') || Csrf::validate([]) || Csrf::validate($token . 'x')) {
    throw new RuntimeException('Unexpected token validation result.');
}
$_POST['_csrf'] = $token;
Csrf::verify();

echo "CSRF token validation regression passed.\n";
