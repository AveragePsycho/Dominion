<?php
// Who is logged in, and what their role lets them do.
//
// Logging in means saving user_id, username and role in $_SESSION,
// exactly like the demo's AuthController. Every other method just reads them back.
class Auth
{
    // Roles and permissions: what each role is allowed to do.
    // A page checks a permission with Auth::can('members.edit').
    private static $permissions = [
        'member'    => [],
        'moderator' => ['members.view'],
        'admin'     => ['members.view', 'members.edit', 'members.delete'],
    ];

    public static function login($user)
    {
        // A new session ID on login stops session fixation attacks.
        session_regenerate_id(true);

        $_SESSION['user_id']  = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role']     = $user['role'];
    }

    public static function logout()
    {
        Session::destroy();
    }

    // Saving user_id is what "logged in" means.
    public static function check()
    {
        return isset($_SESSION['user_id']);
    }

    public static function id()
    {
        return $_SESSION['user_id'] ?? null;
    }

    public static function username()
    {
        return $_SESSION['username'] ?? null;
    }

    public static function role()
    {
        return $_SESSION['role'] ?? null;
    }

    // The list of permissions for the logged-in user's role (empty for guests).
    public static function permissions()
    {
        return self::$permissions[self::role()] ?? [];
    }

    public static function can($permission)
    {
        return in_array($permission, self::permissions());
    }
}
