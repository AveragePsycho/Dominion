<?php
// Signing up, logging in and logging out.
// authenticate() and logout() follow the demo's AuthController almost line for line.
class AuthController
{
    // The site's front page: members go to their dashboard, everyone else to the game list.
    public function home()
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        redirect('games');
    }

    public function showLogin()
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        $title = "Log in";
        require '../views/auth/login.php';
    }

    public function authenticate()
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $userModel = new User();
        $user = $userModel->findByUsername($username);

        if ($user && password_verify($password, $user['password_hash'])) {
            Auth::login($user);
            redirect('dashboard');
        }

        // One message for a wrong username AND a wrong password,
        // so nobody can find out which usernames exist.
        $_SESSION['error'] = "Invalid username or password.";
        redirect('login');
    }

    public function showRegister()
    {
        if (Auth::check()) {
            redirect('dashboard');
        }
        $title = "Create account";
        require '../views/auth/register.php';
    }

    public function register()
    {
        $username    = trim($_POST['username'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $displayName = trim($_POST['display_name'] ?? '');
        $password    = $_POST['password'] ?? '';
        $confirm     = $_POST['password_confirm'] ?? '';

        $userModel = new User();

        // Check the form. The first problem found is shown on the register page.
        $error = '';
        if (strlen($username) < 3 || strlen($username) > 20) {
            $error = "Username must be 3 to 20 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // filter_var is PHP's built-in check that text looks like an email address.
            $error = "Enter a valid email address.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } elseif ($password !== $confirm) {
            $error = "Passwords do not match.";
        } elseif ($userModel->findByUsername($username)) {
            $error = "That username is taken.";
        } elseif ($userModel->findByEmail($email)) {
            $error = "An account with that email already exists.";
        }

        if ($error !== '') {
            $_SESSION['error'] = $error;
            redirect('register');
        }

        if ($displayName === '') {
            $displayName = $username;
        }

        $id = $userModel->create($username, $email, $password, $displayName);

        // Log the new member straight in.
        Auth::login($userModel->findById($id));
        $_SESSION['success'] = "Account created. Welcome to Dominion!";
        redirect('dashboard');
    }

    // Logout is a POST form with a CSRF token (an upgrade from the lecture),
    // so another website can't log you out with a simple link.
    public function logout()
    {
        Auth::logout();
        redirect('login');
    }
}
