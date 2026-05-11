<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';

// ✅ Get any existing flash message (e.g., from registration)
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare('SELECT patient_id, first_name, last_name, password FROM patients WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            init_session();
            $_SESSION['patient_id'] = $user['patient_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $email;
            
            // ✅ Set welcome message for dashboard
            flash("Welcome, " . escape($user['first_name']) . "! 👋", "success");
            
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid password.';
        }
    } else {
        $error = 'Email not found.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Dental-Clinic Appointment System</title>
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
                <a href="login.php" class="nav-link active">Login</a>
                <a href="register.php" class="nav-link btn-primary">Book Now</a>
            </div>
        </nav>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header"><div class="auth-icon">🦷</div><h2>Welcome Back!</h2><p>Sign in to manage your appointments</p></div>
            <div class="auth-body">
                
                <!-- ✅ Display flash message (e.g., "Registration successful!") -->
                <?php if ($flash): ?>
                    <div style="padding: 12px; background: <?php echo $flash['type']=='success'?'#dcfce7':'#fee2e2'; ?>; color: <?php echo $flash['type']=='success'?'#166534':'#991b1b'; ?>; margin-bottom: 15px; border-radius: 5px; text-align: center;">
                        <?php echo escape($flash['message']); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Display login errors -->
                <?php if ($error): ?>
                    <div style="color:var(--danger); text-align:center; margin-bottom:15px;"><?php echo escape($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" required></div>
                    <div class="form-group"><label>Password</label><input type="password" name="password" class="form-control" required></div>
                    <button type="submit" class="btn btn-primary btn-block">Sign In →</button>
                    <div class="auth-footer"><a href="forgot_password.php">Forgot password?</a></div>
                    <div class="auth-footer">Don't have an account? <a href="register.php">Register here</a></div>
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
        });
    </script>
</body>
</html>