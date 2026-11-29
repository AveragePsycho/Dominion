<?php
// A member managing their own account: the Read, Update and Delete parts of Member CRUD.
// (Create is signing up, in AuthController.)
class AccountController
{
    public function show()
    {
        require_login();
        $userModel = new User();
        $user = $userModel->findById(Auth::id());
        $title = "My account";
        require '../views/account/show.php';
    }

    public function edit()
    {
        require_login();
        $userModel = new User();
        $user = $userModel->findById(Auth::id());
        $title = "Edit profile";
        require '../views/account/edit.php';
    }

    public function update()
    {
        require_login();
        $id          = Auth::id();
        $username    = trim($_POST['username'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $displayName = trim($_POST['display_name'] ?? '');

        $userModel = new User();
        $sameName  = $userModel->findByUsername($username);
        $sameEmail = $userModel->findByEmail($email);

        $error = '';
        if (strlen($username) < 3 || strlen($username) > 20) {
            $error = "Username must be 3 to 20 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email address.";
        } elseif ($sameName && $sameName['user_id'] != $id) {
            // Someone else already has this username (finding yourself is fine).
            $error = "That username is taken.";
        } elseif ($sameEmail && $sameEmail['user_id'] != $id) {
            $error = "An account with that email already exists.";
        }

        if ($error !== '') {
            $_SESSION['error'] = $error;
            redirect('account/edit');
        }

        if ($displayName === '') {
            $displayName = $username;
        }

        $userModel->updateProfile($id, $username, $email, $displayName);

        // The username is also kept in the session, so update it there too.
        $_SESSION['username'] = $username;
        $_SESSION['success'] = "Profile updated.";
        redirect('account');
    }

    public function editPassword()
    {
        require_login();
        $title = "Change password";
        require '../views/account/password.php';
    }

    public function updatePassword()
    {
        require_login();
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        if (strlen($password) < 8) {
            $_SESSION['error'] = "Password must be at least 8 characters.";
            redirect('account/password');
        }
        if ($password !== $confirm) {
            $_SESSION['error'] = "Passwords do not match.";
            redirect('account/password');
        }

        $userModel = new User();
        $userModel->updatePassword(Auth::id(), $password);
        $_SESSION['success'] = "Password changed.";
        redirect('account');
    }

    public function confirmDelete()
    {
        require_login();
        $title = "Delete account";
        require '../views/account/delete.php';
    }

    public function destroy()
    {
        require_login();
        $userModel = new User();
        $userModel->delete(Auth::id());

        Auth::logout();
        redirect('login');
    }
}
