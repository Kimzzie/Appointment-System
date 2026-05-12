<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$error = '';
$success = '';
$resetLink = '';

$is_localhost = in_array($_SERVER['HTTP_HOST'], ['localhost', '127.0.0.1'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
    } else {
        $stmt = $conn->prepare('SELECT patient_id, first_name FROM patients WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            $token = generate_token(16);
            $expires = date('Y-m-d H:i:s', time() + 3600);

            $update = $conn->prepare('UPDATE patients SET reset_token = ?, reset_expires = ? WHERE patient_id = ?');
            $update->bind_param('ssi', $token, $expires, $user['patient_id']);
            $update->execute();
            $update->close();

            $resetLink = create_reset_link($token);
            
            // Send email
            $to = $email;
            $subject = 'Password Reset - Dental Clinic Appointment System';
            $message = "Hello " . escape($user['first_name']) . ",\n\n";
            $message .= "You requested a password reset for your Dental Clinic account.\n\n";
            $message .= "Click the link below to reset your password:\n";
            $message .= $resetLink . "\n\n";
            $message .= "This link will expire in 1 hour.\n\n";
            $message .= "If you didn't request this, please ignore this email.\n\n";
            $message .= "Best regards,\nDental Clinic Team\n📞 0953-359-0785\n✉️ dentalclinic@gmail.com";
            
            $headers = "From: Dental Clinic <noreply@dentalclinic.com>\r\n";
            $headers .= "Reply-To: dentalclinic@gmail.com\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
            
            if (@mail($to, $subject, $message, $headers)) {
                $success = 'A password reset link has been sent to your email. Please check your inbox.';
            } elseif ($is_localhost) {
                $success = 'Email sending is not configured on localhost. Use the reset link below to continue.';
            } else {
                $error = 'Unable to send reset email. Please try again later.';
                $resetLink = '';
            }
        } else {
            $success = 'If that email is registered, a reset link has been sent. Please check your inbox.';
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password - Dental-Clinic Appointment System</title>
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
            <div class="auth-header"><div class="auth-icon">🔐</div><h2>Forgot Password</h2><p>Enter your email to reset your password.</p></div>
            <div class="auth-body">
                <?php if ($error): ?>
                    <div style="color:var(--danger); text-align:center; margin-bottom:15px;"><?php echo escape($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div style="padding: 15px; background: #e0f2fe; color: #0369a1; margin-bottom: 15px; border-radius: 6px; text-align:center;">
                        <?php echo escape($success); ?>
                    </div>
                <?php endif; ?>

                <?php if ($resetLink): ?>
                    <div style="padding: 15px; background: #f8fafc; color: #0f172a; margin-bottom: 15px; border-radius: 6px; word-break: break-word;">
                        <strong>Reset link:</strong><br>
                        <a href="<?php echo escape($resetLink); ?>"><?php echo escape($resetLink); ?></a>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group"><label>Email Address</label><input type="email" name="email" class="form-control" placeholder="you@example.com" required></div>
                    <button type="submit" class="btn btn-primary btn-block">Send Reset Link</button>
                    <div class="auth-footer">Remembered it? <a href="login.php">Sign in</a></div>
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
