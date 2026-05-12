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

    $auto_complete_sql = "UPDATE appointments SET status = 'completed' WHERE status = 'confirmed' AND created_at <= NOW() - INTERVAL 1 MINUTE" . $patient_condition;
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

function is_valid_date(string $date): bool {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && strtotime($date) !== false;
}

function is_valid_time(string $time): bool {
    return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $time) === 1;
}

function get_valid_time_slots(): array {
    return ['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00'];
}

function is_past_datetime(string $date, string $time): bool {
    $datetime_ts = strtotime($date . ' ' . $time);
    return $datetime_ts <= time();
}

function is_past_date(string $date): bool {
    $date_ts = strtotime($date);
    return $date_ts < strtotime(date('Y-m-d'));
}

function is_sunday(string $date): bool {
    return date('w', strtotime($date)) === '0';
}

function generate_csrf_token() {
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    init_session();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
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