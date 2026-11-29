<?php
// The member's home page.
class DashboardController
{
    public function index()
    {
        require_login();

        // Read the latest name and email from the database for this page.
        $userModel = new User();
        $user = $userModel->findById(Auth::id());

        $permissions = Auth::permissions();
        $title = "Dashboard";
        require '../views/dashboard.php';
    }
}
