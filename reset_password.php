<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$token = trim($_GET['token'] ?? $_POST['token'] ?? '');
$showForm = true;

if ($token === '') {
    $error = 'Invalid password reset link.';
    $showForm = false;
} else {
    $stmt = $conn->prepare('SELECT patient_id, first_name, reset_expires FROM patients WHERE reset_token = ?');
    $stmt->bind_param('s', $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows !== 1) {
        $error = 'Invalid or expired password reset link.';
        $showForm = false;
    } else {
        $user = $result->fetch_assoc();
        if ($user['reset_expires'] === null || strtotime($user['reset_expires']) < time()) {
            $error = 'This password reset link has expired. Please request a new one.';
            $showForm = false;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $showForm) {
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if ($password === '') {
                $error = 'Password is required.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters long.';
            } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $error = 'Password must include uppercase, lowercase, and a number.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $update = $conn->prepare('UPDATE patients SET password = ?, reset_token = NULL, reset_expires = NULL WHERE patient_id = ?');
                $update->bind_param('si', $hashed, $user['patient_id']);
                if ($update->execute()) {
                    flash('Your password has been reset successfully. You may now log in.');
                    header('Location: login.php');
                    exit;
                }
                $error = 'Unable to reset your password at this time. Please try again later.';
                $update->close();
            }
        }
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password - Dental-Clinic Appointment System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="logo"><div class="logo-icon">🦷</div><div class="logo-text"><span class="logo-title">Dental-Clinic</span><span class="logo-subtitle">APPOINTMENT SYSTEM</span></div></div>
            <button class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false"><span class="hamburger"></span></button>
            <div class="nav-menu">
                <a href="index.php" class="nav-link">Home</a>
                <a href="login.php" class="nav-link">Login</a>
                <a href="register.php" class="nav-link btn-primary">Book Now</a>
            </div>
        </nav>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header"><div class="auth-icon">🔓</div><h2>Reset Your Password</h2><p>Choose a new password for your account.</p></div>
            <div class="auth-body">
                <?php if ($error): ?>
                    <div style="color:var(--danger); text-align:center; margin-bottom:15px;"><?php echo escape($error); ?></div>
                <?php endif; ?>

                <?php if ($showForm): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="token" value="<?php echo escape($token); ?>">
                        <div class="form-group"><label>New Password</label><input type="password" name="password" class="form-control" required></div>
                        <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" class="form-control" required></div>
                        <button type="submit" class="btn btn-primary btn-block">Reset Password</button>
                        <div class="auth-footer">Return to <a href="login.php">Login</a></div>
                    </form>
                <?php else: ?>
                    <div class="auth-footer">Go back to <a href="forgot_password.php">Forgot Password</a> or <a href="login.php">Login</a>.</div>
                <?php endif; ?>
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
        });
    </script>
</body>
</html>
