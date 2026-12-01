<?php
// Starting and ending the PHP session.
// Only the session ID travels to the browser, in the PHPSESSID cookie.
class Session
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,        // until the browser is closed
                'path'     => '/',      // sent to every page
                'httponly' => true,     // JavaScript immune
                'samesite' => 'Lax',    // not sent with most cross-site requests
            ]);
            session_start();
        }
    }

    // On logout: empty the data, then delete the session on the server.
    public static function destroy()
    {
        $_SESSION = [];
        session_destroy();
    }
}
