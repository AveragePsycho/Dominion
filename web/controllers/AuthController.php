<?php
// Signup, login, logout. Mostly the demo's AuthController.
class AuthController
{
    // Front page: members get the dashboard, guests get the game list.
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

        // Same message for bad username and bad password, no fishing for usernames.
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

        // First problem found wins.
        $error = '';
        if (strlen($username) < 3 || strlen($username) > 20) {
            $error = "Username must be 3 to 20 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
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

        // Straight in, no second login.
        Auth::login($userModel->findById($id));
        $_SESSION['success'] = "Account created. Welcome to Dominion!";
        redirect('dashboard');
    }

    // POST + CSRF so some random link can't log you out.
    public function logout()
    {
        Auth::logout();
        redirect('login');
    }
}
