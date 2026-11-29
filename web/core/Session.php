<?php
// Starting and ending the PHP session.
//
// Only the session ID travels to the browser, in the PHPSESSID cookie.
// Everything in $_SESSION stays on the server ("the cookie is the ticket,
// the session is the coat").
class Session
{
    public static function start()
    {
        if (session_status() === PHP_SESSION_NONE) {
            // Cookie options from the "Cookie options explained" slide.
            session_set_cookie_params([
                'lifetime' => 0,        // until the browser is closed
                'path'     => '/',      // sent to every page of the site
                'httponly' => true,     // JavaScript cannot read it
                'samesite' => 'Lax',    // not sent with most cross-site requests
            ]);
            session_start();
        }
    }

    // Used at logout: empty the data, then delete the session on the server.
    public static function destroy()
    {
        $_SESSION = [];
        session_destroy();
    }
}
