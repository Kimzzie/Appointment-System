<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$csrf_token = generate_csrf_token();
$pid = $_SESSION['patient_id'];
if (!isset($_GET['id'])) { header('Location: appointments.php'); exit; }

$id = (int)$_GET['id'];
$stmt = $conn->prepare('SELECT * FROM appointments WHERE appointment_id = ? AND patient_id = ?');
$stmt->bind_param('ii', $id, $pid);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) { die('Record not found or access denied.'); }
$row = $res->fetch_assoc();

if ($row['status'] !== 'pending') {
    flash('Only pending appointments can be edited. Confirmed appointments must be cancelled instead.', 'error');
    header('Location: appointments.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Appointment - Dental-Clinic Appointment System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="logo"><div class="logo-icon"></div><div class="logo-text"><span class="logo-title">Dental-Clinic</span><span class="logo-subtitle">APPOINTMENT SYSTEM</span></div></div>
            <button class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">
                <span class="hamburger"></span>
            </button>
            <div class="nav-menu"><a href="appointments.php" class="nav-link">Back to Appointments</a></div>
        </nav>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header"><div class="auth-icon"></div><h2>Edit Appointment</h2><p>Update your appointment details below</p></div>
            <div class="auth-body">
                <form method="POST" action="update_appointment.php">
                    <input type="hidden" name="csrf_token" value="<?php echo escape($csrf_token); ?>">
                    <input type="hidden" name="id" value="<?php echo $row['appointment_id']; ?>">
                    <div class="form-group">
                        <label>Dental Service</label>
                        <select name="service" class="form-control" required>
                            <option value="">-- Select a Service --</option>
                            <?php 
                            $services = ['General Cleaning','Dental Check-up','Teeth Whitening','Tooth Extraction','Orthodontics','Dental Fillings'];
                            foreach($services as $s): echo "<option value='$s' ".($row['service']==$s?'selected':'').">$s</option>"; endforeach;
                            ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group"><label>Appointment Date</label><input type="date" name="appointment_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" value="<?php echo escape($row['appointment_date']); ?>" required></div>
                        <div class="form-group"><label>Appointment Time</label>
                        <select name="appointment_time" class="form-control" required><option value="">-- Select Time --</option>
                        <?php  // Valid time slots
                        $times = ['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00'];
                        foreach ($times as $t): // Keep the selected time selected
                            $selected = ($row['appointment_time'] == $t) ? 'selected' : '';
                            ?>
                            <option value="<?php echo $t; ?>" <?php echo $selected; ?>>
                                <?php echo date('g:i A', strtotime($t)); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Update Appointment →</button>
                    <div class="auth-footer"><p>Changed your mind? <a href="appointments.php">Cancel and go back</a></p></div>
                </form>
            </div>
        </div>
    </div>
    <footer class="footer"><div class="footer-content"><div class="footer-info">Dental Clinic Appointment System | 📞 0953-359-0785 | ✉️ dentalclinic@gmail.com</div><div class="footer-copyright">© 2026 Dental Clinic Appointment System. All rights reserved.</div></div></footer>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navToggle = document.querySelector('.nav-toggle');
            const navMenu = document.querySelector('.nav-menu');
            if (!navToggle || !navMenu) return;
            navToggle.addEventListener('click', function() {
                const expanded = navMenu.classList.toggle('open');
                navToggle.classList.toggle('open', expanded);
                navToggle.setAttribute('aria-expanded', expanded);
            });

            const dateInput = document.querySelector('input[name="appointment_date"]');
            const timeSelect = document.querySelector('select[name="appointment_time"]');

            function getTodayString() {
                const today = new Date();
                const year = today.getFullYear();
                const month = String(today.getMonth() + 1).padStart(2, '0');
                const day = String(today.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            }

            function updateTimeOptions() {
                if (!dateInput || !timeSelect) return;
                const selectedDate = dateInput.value;
                const todayString = getTodayString();
                const isToday = selectedDate === todayString;
                const now = new Date();
                const currentMinutes = now.getHours() * 60 + now.getMinutes();

                timeSelect.querySelectorAll('option').forEach(option => {
                    if (!option.value) return;
                    const [hour, minute] = option.value.split(':').map(Number);
                    const slotMinutes = hour * 60 + minute;
                    option.disabled = isToday && slotMinutes <= currentMinutes;
                });

                if (timeSelect.selectedOptions.length && timeSelect.selectedOptions[0].disabled) {
                    timeSelect.value = '';
                }
            }

            if (dateInput && timeSelect) {
                dateInput.addEventListener('change', updateTimeOptions);
                updateTimeOptions();
            }
        });
    </script>
</body>
</html>