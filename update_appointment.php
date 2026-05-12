<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$pid = $_SESSION['patient_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'] ?? '')) {
        flash('Invalid form submission.', 'error');
        header('Location: appointments.php');
        exit;
    }

    $id = (int)$_POST['id'];
    $service = trim($_POST['service']);
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];

    if (!is_valid_date($date)) {
        flash('Invalid appointment date format.', 'error');
        header('Location: edit_appointment.php?id=' . $id);
        exit;
    }

    if (!is_valid_time($time)) {
        flash('Invalid appointment time format.', 'error');
        header('Location: edit_appointment.php?id=' . $id);
        exit;
    }

    $valid_times = get_valid_time_slots();
    if (!in_array($time, $valid_times, true)) {
        flash('Selected appointment time is not available.', 'error');
        header('Location: edit_appointment.php?id=' . $id);
        exit;
    }

    if (is_past_datetime($date, $time)) {
        flash('Cannot set appointment in the past. Please choose a future date and time.', 'error');
        header('Location: edit_appointment.php?id=' . $id);
        exit;
    }

    if (is_past_date($date)) {
        flash('Cannot set appointment in the past.', 'error');
        header('Location: edit_appointment.php?id=' . $id);
        exit;
    }

    if (is_sunday($date)) {
        flash('Clinic is closed on Sundays. Please choose another day.', 'error');
        header('Location: edit_appointment.php?id=' . $id);
        exit;
    }

    $check = $conn->prepare('SELECT status FROM appointments WHERE appointment_id = ? AND patient_id = ?');
    $check->bind_param('ii', $id, $pid);
    $check->execute();
    $result = $check->get_result();
    
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        if ($row['status'] === 'pending') {
            $sql = "UPDATE appointments SET service = ?, appointment_date = ?, appointment_time = ? WHERE appointment_id = ? AND patient_id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('ssssi', $service, $date, $time, $id, $pid);
            $stmt->execute();
        } else {
            flash('Only pending appointments can be updated. Confirmed appointments must be cancelled instead.', 'error');
        }
    }
    header('Location: appointments.php');
    exit;
} else {
    header('Location: appointments.php');
    exit;
}
?>