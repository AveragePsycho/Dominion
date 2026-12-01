<?php
// CSRF tokens 
// Each session gets one secret random token. Every POST form sends it back in a
// hidden field, and the Router refuses any POST without said token.
class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['csrf_token'])) {
            // random_bytes(32) gives 32 unpredictable bytes; bin2hex gives
            // 64 letters and digits that are safe.
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // The hidden field to put inside every <form method="post">.
    public static function field()
    {
        return '<input type="hidden" name="csrf_token" value="' . self::token() . '">';
    }

    public static function check()
    {
        $sent = $_POST['csrf_token'] ?? '';
        return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
    }
}
