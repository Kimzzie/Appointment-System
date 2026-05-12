<?php
session_start();
require_once 'includes/functions.php';
$is_logged_in = isset($_SESSION['patient_id']);
$csrf_token = $is_logged_in ? generate_csrf_token() : '';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dental-Clinic Appointment System - Home</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="logo">
                <div class="logo-icon">🦷</div>
                <div class="logo-text">
                    <span class="logo-title">Dental-Clinic</span>
                    <span class="logo-subtitle">APPOINTMENT SYSTEM</span>
                </div>
            </div>
            <button class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false">
                <span class="hamburger"></span>
            </button>
            <div class="nav-menu">
                <?php if ($is_logged_in): ?>
                    <!-- Logged In Navigation -->
                    <a href="index.php" class="nav-link active">Home</a>
                    <a href="appointments.php" class="nav-link">Appointments</a>
                    <a href="schedule.php" class="nav-link">Schedule</a>
                    <a href="dashboard.php" class="nav-link">Dashboard</a>
                    <a href="logout.php?csrf_token=<?php echo escape($csrf_token); ?>" class="nav-link" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
                <?php else: ?>
                    <!-- Public Navigation -->
                    <a href="index.php" class="nav-link active">Home</a>
                    <a href="login.php" class="nav-link">Login</a>
                    <a href="register.php" class="nav-link btn-primary">Book Now</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <?php
    $flash = get_flash();
    if ($flash):
    ?>
        <div style="padding: 12px; background: <?php echo $flash['type'] == 'success' ? '#dcfce7' : '#fee2e2'; ?>; 
                    color: <?php echo $flash['type'] == 'success' ? '#166534' : '#991b1b'; ?>; 
                    margin: 15px auto; max-width: 1200px; border-radius: 5px; text-align: center; font-weight: 500;">
            <?php echo escape($flash['message']); ?>
        </div>
    <?php endif; ?>

    <section class="hero">
        <div class="hero-badge">✨ YOUR SMILE, OUR PRIORITY</div>
        <h1>Your Healthy Smile Starts Here</h1>
        <p>We offer modern, compassionate dental care. Book your appointment online in minutes – no long calls, no waiting long.</p>
        <?php if ($is_logged_in): ?>
            <a href="book_appointment.php" class="btn btn-white">📅 Book an Appointment</a>
        <?php else: ?>
            <a href="register.php" class="btn btn-white">📅 Book an Appointment</a>
        <?php endif; ?>
    </section>

    <section class="section">
        <div class="section-title">
            <h2>Our Dental Services</h2>
            <p>We provide a wide range of dental treatments for all ages</p>
        </div>
        <div class="services-grid">
            <div class="service-card"><div class="service-icon">🦷</div><h3>General Cleaning</h3><p>Professional teeth cleaning and oral hygiene maintenance for a fresh, healthy smile.</p></div>
            <div class="service-card"><div class="service-icon">🔍</div><h3>Dental Check-up</h3><p>Comprehensive dental examination to detect issues early and keep your teeth healthy.</p></div>
            <div class="service-card"><div class="service-icon">💎</div><h3>Teeth Whitening</h3><p>Brighten your smile with our safe and effective professional whitening treatments.</p></div>
            <div class="service-card"><div class="service-icon">🦷</div><h3>Tooth Extraction</h3><p>Painless extractions performed with care and precision by our experienced dentists.</p></div>
            <div class="service-card"><div class="service-icon">📐</div><h3>Orthodontics</h3><p>Braces and aligners for a straighter, more confident smile at any age.</p></div>
            <div class="service-card"><div class="service-icon">🔧</div><h3>Dental Fillings</h3><p>Tooth-colored fillings that restore function and appearance naturally.</p></div>
        </div>

        <div class="steps-container">
            <div class="section-title">
                <h2>How to Book an Appointment</h2>
                <p>Simple steps to get your dental care scheduled</p>
            </div>
            <div class="steps-grid">
                <div class="step"><div class="step-number">1</div><h4>Create an Account</h4><p>Register with your name, contact info, and basic details.</p></div>
                <div class="step"><div class="step-number">2</div><h4>Choose a Service</h4><p>Select the dental service you need from our list.</p></div>
                <div class="step"><div class="step-number">3</div><h4>Pick a Schedule</h4><p>Choose a date and time slot that works for you.</p></div>
                <div class="step"><div class="step-number">4</div><h4>Confirm & Visit</h4><p>Receive your confirmation and show up on your appointment day!</p></div>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <h2>Ready for Your Next Appointment?</h2>
        <p>Don't wait – book your slot online today and take the first step toward a healthier smile.</p>
        <?php if ($is_logged_in): ?>
            <a href="book_appointment.php" class="btn btn-white">📅 Book Now</a>
        <?php else: ?>
            <a href="register.php" class="btn btn-white">📅 Book Now</a>
        <?php endif; ?>
    </section>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-info">
                <strong>Dental Clinic Appointment System</strong> | 📞 0953-359-0785 | ✉️ dentalclinic@gmail.com
            </div>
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

            const flash = document.querySelector('.flash');
            if (flash) {
                setTimeout(function() {
                    flash.classList.add('flash-hide');
                    setTimeout(function() {
                        flash.remove();
                    }, 400);
                }, 3000);
            }
        });
    </script>
</body>
</html>