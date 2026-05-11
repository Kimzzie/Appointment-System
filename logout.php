<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

init_session();

// Check if user is logged in
if (!isset($_SESSION['patient_id'])) {
    header('Location: index.php');
    exit;
}

$_SESSION = array();
session_destroy();
session_start();
header('Location: index.php');
exit;
