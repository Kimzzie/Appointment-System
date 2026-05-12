<?php
require_once 'config/database.php';
require_once 'includes/functions.php';
require_login();

date_default_timezone_set('Asia/Manila');
$csrf_token = generate_csrf_token();
$selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
$month_name = date('F Y', strtotime($selected_date));
$day_of_week = date('w', strtotime($selected_date)); // 0 = Sunday, 1-6 = Mon-Sat
$is_sunday = ($day_of_week == 0);

// Get current date and time for comparison
$current_year = date('Y');
$current_month = date('m');
$current_day = date('d');
$current_hour = (int)date('H');
$current_minute = (int)date('i');
$today = date('Y-m-d');
$today_datetime = strtotime($today);
$selected_datetime = strtotime($selected_date);

// ✅ ADDED: Extract year and month from selected date
$selected_year = date('Y', strtotime($selected_date));
$selected_month = date('m', strtotime($selected_date));

// Check if selected date is in the past
$is_past_date = ($selected_datetime < $today_datetime);

// Check if we can go back (only if selected month is after current month)
$can_go_back = ($selected_year > $current_year) || 
               ($selected_year == $current_year && $selected_month > $current_month);
// Fetch booked times for selected date (only if not Sunday and not past date)
$booked = [];
if (!$is_sunday && !$is_past_date) {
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
$available_slots = 0;
foreach ($hours as $h) {
    $slot_datetime = strtotime($selected_date . ' ' . $h);
    $is_past_slot = ($selected_date === $today && $slot_datetime <= time());
    if (!in_array($h, $booked) && !$is_past_slot) {
        $available_slots++;
    }
}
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
        /* Style for disabled/past dates in calendar */
        .calendar-day.disabled {
            opacity: 0.4;
            cursor: not-allowed;
            background: #fee2e2 !important;
            color: #991b1b;
        }
        .calendar-day.disabled:hover {
            background: #fee2e2 !important;
        }
        .time-slot.closed {
            opacity: 0.45;
            background: #fef2f2;
        }
        .time-slot-status.closed {
            color: #b91c1c;
        }
        .time-slot-status.closed .slot-dot {
            background: #b91c1c;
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
                <a href="logout.php?csrf_token=<?php echo escape($csrf_token); ?>" class="nav-link" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
            </div>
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
                        // Only allow click on non-disabled dates
                        $is_disabled = ($dt < $today) ? 'style="pointer-events:none;"' : '';
                        echo '<a href="?date='.$dt.'" class="'.implode(' ',$cls).'" '.$is_disabled.'>'.$d.'</a>';
                    }
                    ?>
                </div>
                <div class="calendar-legend">
                    <div class="legend-item"><div class="legend-dot today"></div> Today</div>
                    <div class="legend-item"><div class="legend-dot selected"></div> Selected</div>
                    <div class="legend-item"><div class="legend-dot sunday"></div> Closed (Sunday)</div>
                    <div class="legend-item"><div class="legend-dot" style="background:#fee2e2;"></div> Past Dates (Unavailable)</div>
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
                    <?php if ($is_past_date): ?>
                        <span class="status-badge unavailable"><span class="status-dot"></span> UNAVAILABLE</span>
                        <div class="info-row">
                            <span class="info-label">📅 Selected Date:</span>
                            <span class="info-value closed">Past Date</span>
                        </div>
                    <?php elseif ($is_sunday): ?>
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
                            <span class="info-value"><?php echo $available_slots; ?> slots</span>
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
                <?php if (!$is_sunday && !$is_past_date && $available_slots > 0): ?>
                    <a href="book_appointment.php?date=<?php echo $selected_date; ?>" class="btn btn-primary">📅 Book Now</a>
                <?php endif; ?>
            </div>
            
            <?php if ($is_past_date): ?>
                <!-- PAST DATE MESSAGE -->
                <div style="text-align: center; padding: 3rem; background: #fee2e2; border-radius: var(--radius-lg); border: 2px solid #ef4444;">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">⛔</div>
                    <h3 style="color: #991b1b; margin-bottom: 0.5rem;">Past Date Not Available</h3>
                    <p style="color: #7f1d1d; margin-bottom: 1rem;">You cannot view or book appointments for past dates</p>
                    <p style="font-size: 0.9rem; color: #991b1d;">Please select today or a future date from the calendar</p>
                </div>
            <?php elseif ($is_sunday): ?>
                <!-- SUNDAY CLOSED MESSAGE -->
                <div style="text-align: center; padding: 3rem; background: var(--color-lightest); border-radius: var(--radius-lg);">
                    <div style="font-size: 3rem; margin-bottom: 1rem;">🏥</div>
                    <h3 style="color: var(--color-dark); margin-bottom: 0.5rem;">Clinic Closed</h3>
                    <p style="color: var(--text-muted); margin-bottom: 1rem;">We are closed on Sundays</p>
                    <p style="font-size: 0.9rem; color: var(--text-muted);">Please select another day to book your appointment</p>
                </div>
            <?php else: ?>
                <!-- TIME SLOTS LIST -->
                <?php foreach ($hours as $h): 
                    $is_taken = in_array($h, $booked);
                    
                    // ✅ REAL-TIME CHECK: For today, mark past times as unavailable
                    $slot_datetime = strtotime($selected_date . ' ' . $h);
                    $is_past_time = ($selected_date === $today && $slot_datetime <= time());

                    $slot_status = 'open';
                    $slot_status_text = 'Open';
                    if ($is_past_time) {
                        $slot_status = 'closed';
                        $slot_status_text = 'Time has already passed';
                    } elseif ($is_taken) {
                        $slot_status = 'taken';
                        $slot_status_text = 'Booked';
                    }

                ?>

                <div class="time-slot <?php echo $slot_status; ?>" style="<?php echo ($is_past_time || $is_taken) ? 'opacity:0.5;' : ''; ?>">
                    <div class="time-slot-info">
                        <strong><?php echo date('g:i A', strtotime($h)); ?></strong>
                        <span class="time-slot-status <?php echo $slot_status; ?>">
                            <span class="slot-dot"></span> 
                            <?php echo $slot_status_text; ?>
                        </span>
                    </div>
                    <span style="color:var(--text-muted); font-size:0.875rem;">
                        <?php 
                        if ($is_past_time) {
                            echo 'Time has already passed';
                        } elseif ($is_taken) {
                            echo 'Time is Booked';
                        } else {
                            echo 'Available for booking';
                        }
                        ?>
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