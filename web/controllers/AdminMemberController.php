<?php
// Staff managing other members. Which staff can do what comes from Auth::can():
//   moderators can view the list; admins can also edit and delete.
class AdminMemberController
{
    public function index()
    {
        require_permission('members.view');
        $userModel = new User();
        $members = $userModel->all();
        $title = "Members";
        require '../views/admin/members/index.php';
    }

    public function edit()
    {
        require_permission('members.edit');
        $userModel = new User();
        $member = $userModel->findById($_GET['id'] ?? 0);
        if (!$member) {
            $_SESSION['error'] = "That member doesn't exist.";
            redirect('admin/members');
        }
        $title = "Edit member";
        require '../views/admin/members/edit.php';
    }

    public function update()
    {
        require_permission('members.edit');
        $id          = $_POST['id'] ?? 0;
        $username    = trim($_POST['username'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $displayName = trim($_POST['display_name'] ?? '');
        $role        = $_POST['role'] ?? 'member';

        $userModel = new User();
        $member = $userModel->findById($id);
        if (!$member) {
            $_SESSION['error'] = "That member doesn't exist.";
            redirect('admin/members');
        }

        $sameName  = $userModel->findByUsername($username);
        $sameEmail = $userModel->findByEmail($email);

        $error = '';
        if (strlen($username) < 3 || strlen($username) > 20) {
            $error = "Username must be 3 to 20 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Enter a valid email address.";
        } elseif ($sameName && $sameName['user_id'] != $id) {
            $error = "That username is taken.";
        } elseif ($sameEmail && $sameEmail['user_id'] != $id) {
            $error = "An account with that email already exists.";
        } elseif (!in_array($role, ['member', 'moderator', 'admin'])) {
            $error = "Choose a valid role.";
        }

        if ($error !== '') {
            $_SESSION['error'] = $error;
            redirect("admin/members/edit&id=$id");
        }

        $userModel->updateProfile($id, $username, $email, $displayName);

        // Admins can't change their own role here, so the site always keeps an admin.
        if ($id != Auth::id()) {
            $userModel->updateRole($id, $role);
        }

        // A changed role takes effect the next time that member logs in,
        // because the role is saved in their session at login.
        $_SESSION['success'] = "Member $username updated.";
        redirect('admin/members');
    }

    public function destroy()
    {
        require_permission('members.delete');
        $id = $_POST['id'] ?? 0;

        if ($id == Auth::id()) {
            $_SESSION['error'] = "Use \"My account\" to delete your own account.";
            redirect('admin/members');
        }

        $userModel = new User();
        $userModel->delete($id);
        $_SESSION['success'] = "Member deleted.";
        redirect('admin/members');
    }
}
