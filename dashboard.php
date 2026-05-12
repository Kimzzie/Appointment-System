<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$csrf_token = generate_csrf_token();
$pid = $_SESSION['patient_id'];
$fname = escape($_SESSION['first_name']);
$lname = escape($_SESSION['last_name']);
$email = escape($_SESSION['email']);

// ✅ Get flash message for display
$flash = get_flash();

// Auto-update appointment statuses
process_appointment_statuses($conn, $pid);

// ✅ FIXED: Upcoming appointment - EXCLUDE completed and cancelled
$up_sql = "SELECT * FROM appointments 
           WHERE patient_id = ? 
           AND status IN ('pending', 'confirmed')
           ORDER BY appointment_date ASC, appointment_time ASC 
           LIMIT 1";
$stmt = $conn->prepare($up_sql);
$stmt->bind_param('i', $pid);
$stmt->execute();
$upcoming = $stmt->get_result()->fetch_assoc();

// Recent records (shows all including completed)
$rec_sql = "SELECT * FROM appointments WHERE patient_id = ? ORDER BY appointment_date DESC, appointment_time DESC LIMIT 5";
$stmt = $conn->prepare($rec_sql);
$stmt->bind_param('i', $pid);
$stmt->execute();
$records = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Dental-Clinic Appointment System</title>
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
                <a href="index.php" class="nav-link">Home</a>
                <a href="appointments.php" class="nav-link">Appointments</a>
                <a href="schedule.php" class="nav-link">Schedule</a>
                <a href="dashboard.php" class="nav-link active">Dashboard</a>
                <a href="logout.php?csrf_token=<?php echo escape($csrf_token); ?>" class="nav-link" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
            </div>
        </nav>
    </header>

    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="profile-card">
                <div class="profile-avatar">👤</div>
                <div class="profile-name"><?php echo $fname . ' ' . $lname; ?></div>
                <div class="profile-email"><?php echo $email; ?></div>
            </div>
            <ul class="nav-sidebar">
                <li><a href="dashboard.php" class="active">🏠 Dashboard</a></li>
                <li><a href="book_appointment.php">📅 Book Appointment</a></li>
                <li><a href="appointments.php">📋 My Appointments</a></li>
                <li><a href="schedule.php">📆 View Schedule</a></li>
                <li><a href="logout.php?csrf_token=<?php echo escape($csrf_token); ?>" class="danger">🚪 Logout</a></li>
            </ul>
        </aside>

        <main class="main-content">
            <!-- ✅ FIXED: Flash Message Display -->
            <?php if ($flash): ?>
                <div style="padding: 12px; background: <?php echo $flash['type']=='success'?'#dcfce7':'#fee2e2'; ?>; color: <?php echo $flash['type']=='success'?'#166534':'#991b1b'; ?>; margin-bottom: 15px; border-radius: 5px; text-align: center; box-shadow: var(--shadow-sm);">
                    <?php echo escape($flash['message']); ?>
                </div>
            <?php endif; ?>

            <div class="appointment-card">
                <div class="appointment-header">📌 Upcoming Appointment</div>
                <?php if ($upcoming): ?>
                <div class="appointment-details">
                    <div class="appointment-date">
                        <span class="appointment-date-day"><?php echo date('d', strtotime($upcoming['appointment_date'])); ?></span>
                        <span class="appointment-date-month"><?php echo date('M', strtotime($upcoming['appointment_date'])); ?></span>
                    </div>
                    <div class="appointment-info">
                        <h3><?php echo escape($upcoming['service']); ?></h3>
                        <p><?php echo date('F d, Y', strtotime($upcoming['appointment_date'])) . ' at ' . date('g:i A', strtotime($upcoming['appointment_time'])); ?></p>
                    </div>
                    <div class="appointment-actions"><a href="appointments.php" class="btn btn-primary btn-small">Manage</a></div>
                </div>
                <?php else: ?>
                <p style="color:var(--text-muted);">No upcoming appointments.</p>
                <a href="book_appointment.php" class="btn btn-primary mt-1">📅 Book Now</a>
                <?php endif; ?>
            </div>

            <div class="records-section">
                <div class="records-header"><h3>📄 Appointment Records</h3><a href="appointments.php" class="btn btn-primary btn-small">View All</a></div>
                <div class="table-container">
                    <table class="data-table">
                        <thead><tr><th>#</th><th>SERVICE</th><th>DATE</th><th>TIME</th><th>STATUS</th></tr></thead>
                        <tbody>
                            <?php while($r = $records->fetch_assoc()): ?>
                            <tr>
                                <td>APT-<?php echo str_pad($r['appointment_id'], 3, '0', STR_PAD_LEFT); ?></td>
                                <td><?php echo escape($r['service']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($r['appointment_date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($r['appointment_time'])); ?></td>
                                <td>
                                    <span class="status-badge" style="background:<?php 
                                        echo $r['status']=='completed'?'rgba(16,185,129,0.1)':($r['status']=='cancelled'?'rgba(239,68,68,0.1)':'rgba(98,142,203,0.1)'); 
                                    ?>; color:<?php 
                                        echo $r['status']=='completed'?'#10B981':($r['status']=='cancelled'?'#EF4444':'#628ECB'); 
                                    ?>;"><?php echo ucfirst($r['status']); ?></span>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-info">Dental Clinic Appointment System | 📞 0953-359-0785 | ✉️ dentalclinic@gmail.com</div>
            <div class="footer-copyright">© 2026 Dental Clinic Appointment System. All rights reserved.</div>
        </div>
    </footer>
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
        });
    </script>
</body>
</html> 