<?php
// Small functions used by many files.

// Escape a value before printing it in HTML (the "Escape output" upgrade).
// Without this, a player named <script>...</script> could run code on other people's pages.
function e($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// Send the browser to another page of the site and stop this script.
// redirect('dashboard') goes to index.php?url=dashboard.
function redirect($url)
{
    header("Location: index.php?url=$url");
    exit;
}

// The guard clause from the "Guarding the dashboard" slide, written once:
// no session, no page.
function require_login()
{
    if (!Auth::check()) {
        $_SESSION['error'] = "Please log in first.";
        redirect('login');
    }
}

// The same idea for staff pages: logged in AND the role has this permission.
function require_permission($permission)
{
    require_login();
    if (!Auth::can($permission)) {
        http_response_code(403);
        echo "<h1>403 Access denied</h1><p>Your role can't open this page.</p>";
        exit;
    }
}
