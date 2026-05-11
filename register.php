<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$errorMessages = [];
$first_name = '';
$last_name = '';
$email = '';
$contact = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $contact = trim($_POST['contact_number'] ?? '');

    // --- Name Validation ---
    if ($first_name === '') {
        $errorMessages[] = 'First name is required.';
    } elseif (!preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ\'\-\s]{2,50}$/u', $first_name)) {
        $errorMessages[] = 'First name must be 2–50 letters, spaces, hyphens, or apostrophes.';
    }

    if ($last_name === '') {
        $errorMessages[] = 'Last name is required.';
    } elseif (!preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ\'\-\s]{2,50}$/u', $last_name)) {
        $errorMessages[] = 'Last name must be 2–50 letters, spaces, hyphens, or apostrophes.';
    }

    // --- Contact Number Validation (Philippine format) ---
    if ($contact === '') {
        $errorMessages[] = 'Contact number is required.';
    } elseif (!preg_match('/^(?:\+63|0)\s?[9]\d{9}$/', $contact)) {
        $errorMessages[] = 'Enter a valid Philippine mobile number (e.g. +63 9123456789 or 09123456789).';
    }

    // --- Email Validation ---
    if ($email === '') {
        $errorMessages[] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMessages[] = 'Enter a valid email address.';
    }

    // --- Password Validation ---
    if ($password === '') {
        $errorMessages[] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errorMessages[] = 'Password must be at least 8 characters long.';
    } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errorMessages[] = 'Password must include uppercase, lowercase, and a number.';
    }

    // --- Confirm Password ---
    if ($confirm === '') {
        $errorMessages[] = 'Please confirm your password.';
    } elseif ($password !== $confirm) {
        $errorMessages[] = 'Passwords do not match.';
    }

    // --- Database Check ---
    if (empty($errorMessages)) {
        $check = $conn->prepare('SELECT patient_id FROM patients WHERE email = ?');
        $check->bind_param('s', $email);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $errorMessages[] = 'Email already registered.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare('INSERT INTO patients (first_name, last_name, email, password, contact_number) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('sssss', $first_name, $last_name, $email, $hashed, $contact);

            if ($stmt->execute()) {
                flash('Registration successful! Please login.');
                header('Location: login.php');
                exit;
            } else {
                $errorMessages[] = 'Registration failed. Please try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - Dental-Clinic Appointment System</title>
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
                <a href="index.php" class="nav-link">Home</a>
                <a href="login.php" class="nav-link">Login</a>
                <a href="register.php" class="nav-link active btn-primary">Book Now</a>
            </div>
        </nav>
    </header>

    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-icon">🦷</div>
                <h2>Create Your Account</h2>
                <p>Register to start booking appointments online</p>
            </div>
            <div class="auth-body">
                <?php if ($errorMessages): ?>
                    <div style="color:var(--danger); text-align:left; margin-bottom:15px; padding:15px; background:#fee2e2; border-radius:5px; border-left:4px solid var(--danger);">
                        <ul style="margin:0; padding-left:20px;">
                            <?php foreach ($errorMessages as $message): ?>
                                <li style="margin:5px 0;"><?php echo escape($message); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label>First Name</label>
                            <input type="text" name="first_name" class="form-control" placeholder="Juan" value="<?php echo escape($first_name); ?>" autocomplete="given-name" required>
                        </div>
                        <div class="form-group">
                            <label>Last Name</label>
                            <input type="text" name="last_name" class="form-control" placeholder="Dela Cruz" value="<?php echo escape($last_name); ?>" autocomplete="family-name" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Contact Number</label>
                        <input type="tel" name="contact_number" class="form-control" placeholder="+63 9123456789" inputmode="tel" pattern="^(?:\+63|0)\s?[9]\d{9}$" title="Enter a valid Philippine mobile number" value="<?php echo escape($contact); ?>" maxlength="13" required>
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="juan.delacruz@example.com" value="<?php echo escape($email); ?>" autocomplete="email" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Password</label>
                            <input type="password" name="password" class="form-control" placeholder="At least 8 characters" minlength="8" autocomplete="new-password" required>
                        </div>
                        <div class="form-group">
                            <label>Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" placeholder="Repeat password" minlength="8" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block">Create Account →</button>
                    <div class="auth-footer">Already have an account? <a href="login.php">Sign in here</a></div>
                </form>
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-info">
                Dental Clinic Appointment System | 📞 0953-359-0785 | ✉️ dentalclinic@gmail.com
            </div>
            <div class="footer-copyright">
                © 2026 Dental Clinic Appointment System. All rights reserved.
            </div>
        </div>
    </footer>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        const contactInput = form.querySelector('input[name="contact_number"]');
        const confirmInput = form.querySelector('input[name="confirm_password"]');
        const passwordInput = form.querySelector('input[name="password"]');
        const emailInput = form.querySelector('input[name="email"]');
      
        // --- Contact number live validation ---
        contactInput.addEventListener('input', function() {
          const pattern = /^(?:\+63|0)\s?[9]\d{9}$/;
          if (!pattern.test(contactInput.value.trim())) {
            contactInput.setCustomValidity('Enter a valid Philippine mobile number (e.g. +63 9123456789 or 09123456789)');
          } else {
            contactInput.setCustomValidity('');
          }
        });
        // --- Password strength check ---
        passwordInput.addEventListener('input', function() {
          const value = passwordInput.value;
          const strong = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
          if (!strong.test(value)) {
            passwordInput.setCustomValidity('Password must be at least 8 characters and include uppercase, lowercase, and a number.');
          } else {
            passwordInput.setCustomValidity('');
          }
        });
    
        // --- Confirm password match ---
        confirmInput.addEventListener('input', function() {
          if (confirmInput.value !== passwordInput.value) {
            confirmInput.setCustomValidity('Passwords do not match.');
          } else {
            confirmInput.setCustomValidity('');
          }
        });
    
        // --- Prevent submission if invalid ---
        form.addEventListener('submit', function(e) {
          if (!form.checkValidity()) {
            e.preventDefault();
            form.reportValidity();
          }
        });
    });
    </script>
</body>
</html>