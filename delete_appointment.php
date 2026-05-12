<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$pid = $_SESSION['patient_id'];

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if (!validate_csrf_token($_GET['csrf_token'] ?? '')) {
        flash('Invalid request.', 'error');
        header('Location: appointments.php');
        exit;
    }
    $stmt = $conn->prepare('SELECT status FROM appointments WHERE appointment_id = ? AND patient_id = ?');
    $stmt->bind_param('ii', $id, $pid);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row['status'] === 'completed' || $row['status'] === 'cancelled') {
            $stmt = $conn->prepare('DELETE FROM appointments WHERE appointment_id = ? AND patient_id = ?');
            $stmt->bind_param('ii', $id, $pid);
            $stmt->execute();
            flash('Appointment record deleted successfully.');
        } else {
            flash('Only completed or cancelled appointments can be deleted from history.', 'error');
        }
    }
}
header('Location: appointments.php');
exit;
?>