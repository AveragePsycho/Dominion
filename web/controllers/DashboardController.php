<?php
// The member's home page.
class DashboardController
{
    public function index()
    {
        require_login();

        // Fresh name/email from the DB.
        $userModel = new User();
        $user = $userModel->findById(Auth::id());

        $permissions = Auth::permissions();
        $title = "Dashboard";
        require '../views/dashboard.php';
    }
}
