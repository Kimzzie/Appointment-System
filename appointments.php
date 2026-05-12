<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$csrf_token = generate_csrf_token();
$pid = $_SESSION['patient_id'];
$flash = get_flash();

process_appointment_statuses($conn, $pid);

// ✅ Filter flash messages: Only show appointment-related messages on this page
$show_flash = false;
if ($flash) {
    $appointment_keywords = ['appointment', 'booked', 'updated', 'deleted', 'cancelled', 'cancel'];
    $message_lower = strtolower($flash['message']);
    
    // Show flash only if message contains appointment-related keywords
    foreach ($appointment_keywords as $keyword) {
        if (str_contains($message_lower, $keyword)) {
            $show_flash = true;
            break;
        }
    }
}

// Fetch ALL appointments for this user
$sql = "SELECT * FROM appointments WHERE patient_id = ? ORDER BY appointment_date DESC, appointment_time DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $pid);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Appointments - Dental-Clinic Appointment System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Utility to hide sections */
        .hidden-section { display: none !important; }
    </style>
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
                <a href="appointments.php" class="nav-link active">Appointments</a>
                <a href="schedule.php" class="nav-link">Schedule</a>
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="logout.php?csrf_token=<?php echo escape($csrf_token); ?>" class="nav-link" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
            </div>
        </nav>
    </header>

    <main class="page-main">
        <div class="appointments-container">
        <div class="appointments-header">
            <h1>Your Appointment Records</h1>
            <p>View your past and upcoming appointment history at our Dental Clinic Appointment System</p>
        </div>

        <!-- ✅ FIXED: Only show appointment-related flash messages -->
        <?php if ($show_flash && $flash): ?>
            <div style="padding: 12px; background: <?php echo $flash['type']=='success'?'#dcfce7':'#fee2e2'; ?>; color: <?php echo $flash['type']=='success'?'#166534':'#991b1b'; ?>; margin-bottom: 15px; border-radius: 5px; text-align: center;">
                <?php echo escape($flash['message']); ?>
            </div>
        <?php endif; ?>

        <!-- Tab Buttons -->
        <div class="appointments-controls">
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="showCurrent()">Current Appointments</button>
                <button class="tab-btn" onclick="showPast()">Past Appointments</button>
            </div>
            <a href="book_appointment.php" class="btn btn-primary">+ Book New Appointment</a>
        </div>

        <!-- ==========================================
             CURRENT APPOINTMENTS LIST
             (Shows Pending & Confirmed)
             ========================================== -->
        <div id="current-list">
            <?php 
            $all_apt = $result->fetch_all(MYSQLI_ASSOC);
            
            $has_current = false;
            foreach($all_apt as $apt): 
                if ($apt['status'] == 'pending' || $apt['status'] == 'confirmed'): 
                    $has_current = true;
            ?>
                <div class="appointment-item">
                    <div class="appointment-item-date">
                        <span class="day"><?php echo date('d', strtotime($apt['appointment_date'])); ?></span>
                        <span class="month"><?php echo date('M', strtotime($apt['appointment_date'])); ?></span>
                    </div>
                    <div class="appointment-item-details">
                        <h3><?php echo escape($apt['service']); ?></h3>
                        <div class="appointment-meta">
                            <div class="appointment-meta-item"><span>🕐</span><span><?php echo date('g:i A', strtotime($apt['appointment_time'])); ?></span></div>
                            <span class="status-label <?php echo $apt['status']=='completed'?'done':($apt['status']=='cancelled'?'cancelled':'upcoming'); ?>"><?php echo ucfirst($apt['status']); ?></span>
                        </div>
                    </div>
                    <div class="appointment-actions">
                        <?php if ($apt['status'] === 'pending'): ?>
                            <a href="edit_appointment.php?id=<?php echo $apt['appointment_id']; ?>" class="btn btn-primary btn-small">✏️ Edit</a>
                            <a href="cancel_appointment.php?id=<?php echo $apt['appointment_id']; ?>&csrf_token=<?php echo escape($csrf_token); ?>" class="btn btn-danger btn-small" onclick="return confirm('Cancel this pending appointment?');">Cancel</a>
                        <?php elseif ($apt['status'] === 'confirmed'): ?>
                            <a href="cancel_appointment.php?id=<?php echo $apt['appointment_id']; ?>&csrf_token=<?php echo escape($csrf_token); ?>" class="btn btn-danger btn-small" onclick="return confirm('Cancel this confirmed appointment?');">Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php 
                endif; 
            endforeach; 
            
            if (!$has_current): 
            ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
                    <p style="font-size: 1.25rem; color: var(--text-muted);">✅ No current appointments.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ==========================================
             PAST APPOINTMENTS LIST
             (Shows Completed & Cancelled)
             ========================================== -->
        <div id="past-list" class="hidden-section">
            <?php 
            $has_past = false;
            foreach($all_apt as $apt): 
                if ($apt['status'] == 'completed' || $apt['status'] == 'cancelled'): 
                    $has_past = true;
            ?>
                <div class="appointment-item" style="opacity: 0.8;">
                    <div class="appointment-item-date">
                        <span class="day"><?php echo date('d', strtotime($apt['appointment_date'])); ?></span>
                        <span class="month"><?php echo date('M', strtotime($apt['appointment_date'])); ?></span>
                    </div>
                    <div class="appointment-item-details">
                        <h3><?php echo escape($apt['service']); ?></h3>
                        <div class="appointment-meta">
                            <div class="appointment-meta-item"><span>🕐</span><span><?php echo date('g:i A', strtotime($apt['appointment_time'])); ?></span></div>
                            <span class="status-label <?php echo $apt['status']=='completed'?'done':($apt['status']=='cancelled'?'cancelled':'upcoming'); ?>"><?php echo ucfirst($apt['status']); ?></span>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <a href="delete_appointment.php?id=<?php echo $apt['appointment_id']; ?>&csrf_token=<?php echo escape($csrf_token); ?>" class="btn btn-danger btn-small" onclick="return confirm('Delete this record permanently?');">️ Delete</a>
                    </div>
                </div>
            <?php 
                endif; 
            endforeach; 
            
            if (!$has_past): 
            ?>
                <div style="text-align: center; padding: 3rem; background: white; border-radius: var(--radius-lg); box-shadow: var(--shadow-md);">
                    <p style="font-size: 1.25rem; color: var(--text-muted);">📂 No past appointments recorded.</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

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
            if (navToggle && navMenu) {
                navToggle.addEventListener('click', function() {
                    const expanded = navMenu.classList.toggle('open');
                    navToggle.classList.toggle('open', expanded);
                    navToggle.setAttribute('aria-expanded', expanded);
                });
            }
        });

        function showCurrent() {
            document.getElementById('current-list').classList.remove('hidden-section');
            document.getElementById('past-list').classList.add('hidden-section');
            const buttons = document.querySelectorAll('.tab-btn');
            buttons[0].classList.add('active');
            buttons[1].classList.remove('active');
        }

        function showPast() {
            document.getElementById('current-list').classList.add('hidden-section');
            document.getElementById('past-list').classList.remove('hidden-section');
            const buttons = document.querySelectorAll('.tab-btn');
            buttons[0].classList.remove('active');
            buttons[1].classList.add('active');
        }
    </script>
</body>
</html>