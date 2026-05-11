<?php
// ✅ PREVENT CACHING OF PROTECTED PAGES
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// ✅ SECURE COOKIE & SESSION SETTINGS
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'dental_clinic_db';

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
?>