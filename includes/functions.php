<?php
function init_session() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

function require_login() {
    init_session();
    if (!isset($_SESSION['patient_id'])) {
        header('Location: login.php');
        exit;
    }
}

function process_appointment_statuses($conn, $patient_id = null) {
    $patient_condition = $patient_id ? ' AND patient_id = ?' : '';

    $auto_confirm_sql = "UPDATE appointments SET status = 'confirmed' WHERE status = 'pending' AND created_at <= NOW() - INTERVAL 1 MINUTE" . $patient_condition;
    $stmt = $conn->prepare($auto_confirm_sql);
    if ($patient_id) {
        $stmt->bind_param('i', $patient_id);
    }
    $stmt->execute();
    $stmt->close();

    $auto_complete_sql = "UPDATE appointments SET status = 'completed' WHERE status = 'confirmed' AND created_at <= NOW() - INTERVAL 2 MINUTE" . $patient_condition;
    $stmt = $conn->prepare($auto_complete_sql);
    if ($patient_id) {
        $stmt->bind_param('i', $patient_id);
    }
    $stmt->execute();
    $stmt->close();
}

function escape($str) {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function get_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $_SERVER['SERVER_PORT'] == 443 ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return $protocol . '://' . $host . $path;
}

function generate_token($length = 16) {
    return bin2hex(random_bytes($length));
}

function create_reset_link($token) {
    return get_base_url() . '/reset_password.php?token=' . urlencode($token);
}

function flash($msg, $type = 'success') {
    init_session();
    $_SESSION['flash'] = ['message' => $msg, 'type' => $type];
}

function get_flash() {
    init_session();
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
?>