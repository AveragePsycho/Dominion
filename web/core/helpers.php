<?php
// Random bs used elsewhere.

// Escape a value before printing it in HTML.
// No player named <script>...</script>.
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

// no session, no page.
function require_login()
{
    if (!Auth::check()) {
        $_SESSION['error'] = "Please log in first.";
        redirect('login');
    }
}

// No session, no page for staff pages: logged in AND the role has this permission.
function require_permission($permission)
{
    require_login();
    if (!Auth::can($permission)) {
        http_response_code(403);
        echo "<h1>403 Access denied</h1><p>Your role can't open this page.</p>";
        exit;
    }
}
