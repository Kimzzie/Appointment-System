<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$month_name = date('F Y', strtotime($selected_date));
$day_of_week = date('w', strtotime($selected_date)); // 0 = Sunday, 1-6 = Mon-Sat
$is_sunday = ($day_of_week == 0);

// Get current month/year for comparison
$current_year = date('Y');
$current_month = date('m');
$selected_year = date('Y', strtotime($selected_date));
$selected_month = date('m', strtotime($selected_date));

// Check if we can go back (only if selected month is after current month)
$can_go_back = ($selected_year > $current_year) || 
               ($selected_year == $current_year && $selected_month > $current_month);

// Fetch booked times for selected date (only if not Sunday)
$booked = [];
if (!$is_sunday) {
    $book_sql = "SELECT appointment_time FROM appointments WHERE appointment_date = ? AND status != 'cancelled'";
    $stmt = $conn->prepare($book_sql);
    $stmt->bind_param('s', $selected_date);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $booked[] = date('H:i', strtotime($row['appointment_time']));
    }
}

$hours = ['08:00','09:00','10:00','11:00','13:00','14:00','15:00','16:00'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Schedule - Dental-Clinic Appointment System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        /* Style for disabled button */
        .calendar-nav button:disabled {
            opacity: 0.3;
            cursor: not-allowed;
            pointer-events: none;
        }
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
                <a href="appointments.php" class="nav-link">Appointments</a>
                <a href="schedule.php" class="nav-link active">Schedule</a>
                <a href="dashboard.php" class="nav-link">Dashboard</a>
                <a href="logout.php" class="nav-link" onclick="return confirm('Are you sure you want to log out?');">Logout</a>            </div>
        </nav>
    </header>

    <div class="schedule-container">
        <div class="schedule-header">
            <h1>📅 Clinic Schedule</h1>
            <p>Check available time slots and book your appointment</p>
        </div>

        <div class="schedule-content">
            <!-- Calendar Card -->
            <div class="calendar-card">
                <div class="calendar-header">
                    <h3><?php echo $month_name; ?></h3>
                    <div class="calendar-nav">
                        <!-- Back Button - Disabled if current month or earlier -->
                        <?php if ($can_go_back): ?>
                            <button onclick="window.location.href='?date=<?php echo date('Y-m-d', strtotime($selected_date.' -1 month')); ?>'">‹</button>
                        <?php else: ?>
                            <button disabled title="Cannot view past months">‹</button>
                        <?php endif; ?>
                        
                        <!-- Forward Button - Always enabled -->
                        <button onclick="window.location.href='?date=<?php echo date('Y-m-d', strtotime($selected_date.' +1 month')); ?>'">›</button>
                    </div>
                </div>
                <div class="calendar-grid">
                    <div class="calendar-day-header">SUN</div><div class="calendar-day-header">MON</div><div class="calendar-day-header">TUE</div>
                    <div class="calendar-day-header">WED</div><div class="calendar-day-header">THU</div><div class="calendar-day-header">FRI</div><div class="calendar-day-header">SAT</div>
                    <?php
                    $first_day = date('w', strtotime(date('Y-m-01', strtotime($selected_date))));
                    $days_in_month = date('t', strtotime($selected_date));
                    $today = date('Y-m-d');
                    for ($i=0; $i<$first_day; $i++) echo '<div class="calendar-day empty"></div>';
                    for ($d=1; $d<=$days_in_month; $d++) {
                        $dt = date('Y-m', strtotime($selected_date)).'-'.str_pad($d,2,'0',STR_PAD_LEFT);
                        $cls = ['calendar-day'];
                        if ($dt==$today) $cls[]='today';
                        if ($dt==$selected_date) $cls[]='selected';
                        // Check if this day is Sunday
                        $check_day = date('w', strtotime($dt));
                        if ($check_day == 0) $cls[]='sunday';
                        // Disable past dates
                        if ($dt < $today) $cls[]='disabled';
                        echo '<a href="?date='.$dt.'" class="'.implode(' ',$cls).'">'.$d.'</a>';
                    }
                    ?>
                </div>
                <div class="calendar-legend">
                    <div class="legend-item"><div class="legend-dot today"></div> Today</div>
                    <div class="legend-item"><div class="legend-dot selected"></div> Selected</div>
                    <div class="legend-item"><div class="legend-dot sunday"></div> Closed (Sunday)</div>
                </div>
            </div>

            <!-- Sidebar Info -->
            <div class="sidebar-info">
                <div class="info-card">
                    <h4>👨‍️ Dentist Status</h4>
                    <div class="dentist-info">
                        <div class="dentist-avatar">👨‍⚕️</div>
                        <div class="dentist-details"><h5>Dr. Santos</h5><p>General Dentist</p></div>
                    </div>
                    <?php if ($is_sunday): ?>
                        <span class="status-badge unavailable"><span class="status-dot"></span> NOT AVAILABLE</span>
                        <div class="info-row">
                            <span class="info-label">📅 Today is Sunday</span>
                            <span class="info-value closed">Clinic Closed</span>
                        </div>
                    <?php else: ?>
                        <span class="status-badge available"><span class="status-dot"></span> AVAILABLE</span>
                        <div class="info-row"><span class="info-label">🕐 Clinic hours:</span><span class="info-value">8:00 AM - 5:00 PM</span></div>
                        <div class="info-row">
                            <span class="info-label">📅 Open slots today:</span>
                            <span class="info-value"><?php echo 8 - count($booked); ?> slots</span>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="info-card">
                    <h4>🕐 Clinic Hours</h4>
                    <div class="info-row"><span class="info-label">Mon - Fri</span><span class="info-value">8AM - 5PM</span></div>
                    <div class="info-row"><span class="info-label">Saturday</span><span class="info-value">8AM - 5PM</span></div>
                    <div class="info-row"><span class="info-label">Sunday</span><span class="info-value closed">Closed</span></div>
                </div>
            </div>
        </div>

        <!-- Time Slots Section -->
        <div class="time-slots-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
                <h4>Available Slots — <?php echo date('F d, Y', strtotime($selected_date)); ?></h4>
                <?php if (!$is_sunday): ?>
                    <a href="book_appointment.php?date=<?php echo $selected_date; ?>" class="btn btn-primary">📅 Book Now</a>
                <?php endif; ?>
            </div>
            
            <?php if ($is_sunday): ?>
                <div style="text-align: center; padding: 3rem; background: var(--color-lightest); border-radius: var(--radius-lg);">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">🏥</div>
                    <h3 style="color: var(--color-dark); margin-bottom: 0.5rem;">Clinic Closed</h3>
                    <p style="color: var(--text-muted); margin-bottom: 1rem;">We are closed on Sundays</p>
                    <p style="font-size: 0.9rem; color: var(--text-muted);">Please select another day to book your appointment</p>
                </div>
            <?php else: ?>
                <?php foreach ($hours as $h): 
                    $is_taken = in_array($h, $booked);
                ?>
                <div class="time-slot">
                    <div class="time-slot-info">
                        <strong><?php echo date('g:i A', strtotime($h)); ?></strong>
                        <span class="time-slot-status <?php echo $is_taken?'taken':'open'; ?>">
                            <span class="slot-dot"></span> 
                            <?php echo $is_taken ? 'Time is Booked' : 'Open'; ?>
                        </span>
                    </div>
                    <span style="color:var(--text-muted); font-size:0.875rem;">
                        <?php echo $is_taken ? 'Time is Booked' : 'Available for booking'; ?>
                    </span>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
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
        });
    </script>
</body>
</html>