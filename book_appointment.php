<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$pid = $_SESSION['patient_id'];
$error = '';
$pre_date = isset($_GET['date']) ? $_GET['date'] : '';

// Get today's date for the min attribute
$today = date('Y-m-d');

process_appointment_statuses($conn, $pid);

// ✅ CHECK: Does the user already have a pending or confirmed appointment?
$check_active = $conn->prepare("SELECT * FROM appointments WHERE patient_id = ? AND status IN ('pending', 'confirmed') AND appointment_date >= CURDATE()");
$check_active->bind_param('i', $pid);
$check_active->execute();

if ($check_active->get_result()->num_rows > 0) {
    flash("You already have an active appointment. Please wait until it is completed or cancel it before booking a new one.", "error");
    header("Location: appointments.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service = trim($_POST['service']);
    $date = $_POST['appointment_date'];
    $time = $_POST['appointment_time'];

    if (empty($service) || empty($date) || empty($time)) {
        $error = 'All fields are required.';
    } else {
        // Additional validation: prevent past dates
        if ($date < $today) {
            $error = 'You cannot book appointments for past dates.';
        } else {
            // ✅ FIXED: Exclude cancelled appointments from availability check
            $check = $conn->prepare('SELECT appointment_id FROM appointments WHERE appointment_date = ? AND appointment_time = ? AND status != "cancelled"');
            $check->bind_param('ss', $date, $time);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'This time slot is already booked.';
            } else {
                $sql = "INSERT INTO appointments (patient_id, service, appointment_date, appointment_time, status) VALUES (?, ?, ?, ?, 'pending')";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param('isss', $pid, $service, $date, $time);
                if ($stmt->execute()) {
                    flash('Appointment booked successfully!');
                    header('Location: dashboard.php'); exit;
                } else {
                    $error = 'Booking failed.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Book Appointment - Dental-Clinic Appointment System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="logo"><div class="logo-icon">🦷</div><div class="logo-text"><span class="logo-title">Dental-Clinic</span><span class="logo-subtitle">APPOINTMENT SYSTEM</span></div></div>
            <button class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">
                <span class="hamburger"></span>
            </button>
            <div class="nav-menu">
                <a href="schedule.php" class="nav-link">Back to Schedule</a>
            </div>
        </nav>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header"><div class="auth-icon">🦷</div><h2>Book an Appointment</h2><p>Fill in your appointment details below</p></div>
            <div class="auth-body">
                <?php if ($error): ?><div style="color:var(--danger); text-align:center; margin-bottom:15px;"><?php echo escape($error); ?></div><?php endif; ?>
                <form method="POST" action="">
                    <div class="form-group">
                        <label>Dental Service</label>
                        <select name="service" class="form-control" required>
                            <option value="">-- Select a Service --</option>
                            <option value="General Cleaning">General Cleaning</option>
                            <option value="Dental Check-up">Dental Check-up</option>
                            <option value="Teeth Whitening">Teeth Whitening</option>
                            <option value="Tooth Extraction">Tooth Extraction</option>
                            <option value="Orthodontics">Orthodontics</option>
                            <option value="Dental Fillings">Dental Fillings</option>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Appointment Date</label>
                            <input type="date" id="appointment_date" name="appointment_date" class="form-control" 
                                   value="<?php echo escape($pre_date); ?>" 
                                   min="<?php echo $today; ?>" 
                                   required>
                        </div>
                        <div class="form-group">
                            <label>Appointment Time</label>
                            <select name="appointment_time" class="form-control" required>
                                <option value="">-- Select Time --</option>
                                <option value="08:00">8:00 AM</option>
                                <option value="09:00">9:00 AM</option>
                                <option value="10:00">10:00 AM</option>
                                <option value="11:00">11:00 AM</option>
                                <option value="13:00">1:00 PM</option>
                                <option value="14:00">2:00 PM</option>
                                <option value="15:00">3:00 PM</option>
                                <option value="16:00">4:00 PM</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Confirm Booking →</button>
                    <div class="auth-footer"><p>Want to see the schedule first? <a href="schedule.php">View clinic schedule</a></p></div>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer"><div class="footer-content"><div class="footer-info">Dental Clinic Appointment System | 📞 0953-359-0785 | ✉️ dentalclinic@gmail.com</div><div class="footer-copyright">© 2026 Dental Clinic Appointment System. All rights reserved.</div></div></footer>

    <script>
        document.getElementById('appointment_date').addEventListener('change', function() {
            var selectedDate = new Date(this.value);
            var today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (selectedDate < today) {
                alert("You cannot book appointments for past dates. Please select today or a future date.");
                this.value = "";
                return;
            }
            
            if (selectedDate.getDay() === 0) {
                alert("Our clinic is closed on Sundays! Please select a weekday or Saturday.");
                this.value = "";
            }
        });
    </script>
</body>
</html>