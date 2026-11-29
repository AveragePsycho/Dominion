<?php
// CSRF tokens (the "Add CSRF tokens" upgrade from the MVC Login lecture).
//
// Each session gets one secret random token. Every POST form sends it back in a
// hidden field, and the Router refuses any POST without the right token. Another
// website can make your browser submit a form to us, but it can't read the token,
// so its form is refused.
class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['csrf_token'])) {
            // random_bytes(32) gives 32 unpredictable bytes; bin2hex turns them into
            // 64 letters and digits that are safe to put in a web page.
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
        // hash_equals compares two strings like ===, but always takes the same time,
        // so an attacker can't guess the token one character at a time by timing us.
        return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $sent);
    }
}
