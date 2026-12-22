<?php

class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function validate($token)
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? null;
        return is_string($sessionToken) && $sessionToken !== ''
            && is_string($token) && $token !== ''
            && hash_equals($sessionToken, $token);
    }

    public static function verify()
    {
        if (!self::validate($_POST['_csrf'] ?? '')) {
            ErrorHandler::abort(419);
        }
    }
}
