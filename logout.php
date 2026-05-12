<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

init_session();

if (!validate_csrf_token($_GET['csrf_token'] ?? '')) {
    header('Location: index.php');
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['patient_id'])) {
    header('Location: index.php');
    exit;
}

// Clear all session variables
$_SESSION = array();

// Delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy the session
session_destroy();

// Redirect without restarting session
header('Location: index.php');
exit;
