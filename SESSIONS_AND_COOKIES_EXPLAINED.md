# Sessions & Cookies Architecture - Dental Clinic System

## 📚 Table of Contents
1. [Overview](#overview)
2. [Technical Architecture](#technical-architecture)
3. [Session Lifecycle](#session-lifecycle)
4. [Cookie Security Configuration](#cookie-security-configuration)
5. [Server-Side Session Storage](#server-side-session-storage)
6. [Security Mechanisms](#security-mechanisms)
7. [Real-World Flow Examples](#real-world-flow-examples)
8. [Potential Issues & Solutions](#potential-issues--solutions)

---

## Overview

**What are Sessions and Cookies?**

In web applications, **HTTP is stateless** — each request is independent. Without sessions and cookies, the server wouldn't know if request #2 is from the same user as request #1. Sessions and cookies solve this by maintaining user identity across multiple requests.

- **Cookie:** A small file stored on the user's browser that contains a session ID (NOT user data)
- **Session:** Server-side storage containing user data (patient_id, name, email, etc.) linked to a session ID
- **Relationship:** Cookie → Session ID → Stored session data on server

**In our Dental Clinic System:**
- Cookies store only a secure session identifier (`PHPSESSID`)
- All sensitive user data lives on the server
- Session ID acts as a key to retrieve server-stored session data
- Secure flags prevent malicious access to the session cookie

---

## Technical Architecture

### Session Initialization Flow

**File: `config/database.php` (Lines 9-14)**

```php
// ✅ SECURE COOKIE & SESSION SETTINGS
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');

// Start session if not already active
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
```

**What happens here:**

1. **ini_set() calls** configure PHP's session behavior before any session is started
2. **session_start()** is called conditionally to avoid "session already started" errors
3. These settings apply to ALL sessions created in the application

### Session Status Levels

PHP tracks session status with three states:

```
PHP_SESSION_DISABLED (value: 0)
  ↓ (If sessions enabled in php.ini)
PHP_SESSION_NONE (value: 1) ← Session is enabled but not started yet
  ↓ (After session_start() is called)
PHP_SESSION_ACTIVE (value: 2) ← Session is running, $_SESSION is available
```

**Why check `session_status()`?**

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start();  // Only start if not already started
}
```

If `session_start()` is called twice, PHP raises a warning. This check prevents that error when multiple files include each other (e.g., functions.php includes database.php, both calling session_start()).

---

## Session Lifecycle

### Phase 1: User Registration (No Session Yet)

**File: `register.php` (Creates account but doesn't log user in)**

```php
// After validations pass:
$hash = password_hash($password, PASSWORD_BCRYPT);

$insert = $conn->prepare(
    'INSERT INTO patients (first_name, last_name, email, password, contact_number, created_at) 
     VALUES (?, ?, ?, ?, ?, NOW())'
);
$insert->bind_param('sssss', $first_name, $last_name, $email, $hash, $contact);
$insert->execute();

// Registration complete, user redirected to login
// NO SESSION CREATED YET
flash("Registration successful! Please log in.", "success");
header('Location: login.php');
```

**What happens:**
- User data stored in database with hashed password
- No session created yet (user not logged in)
- Flash message stored in `$_SESSION['flash']` for next page load
- User redirected to login page

### Phase 2: User Login (Session Created)

**File: `login.php` (Lines 15-31)**

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    // Find user by email
    $stmt = $conn->prepare('SELECT patient_id, first_name, last_name, password 
                            FROM patients WHERE email = ?');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Verify password (bcrypt comparison)
        if (password_verify($password, $user['password'])) {
            init_session();  // Ensure session is started
            
            // ✅ CREATE SESSION DATA
            $_SESSION['patient_id'] = $user['patient_id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $email;
            
            // Set welcome flash message
            flash("Welcome, " . escape($user['first_name']) . "! 👋", "success");
            
            // Redirect to dashboard
            header('Location: dashboard.php');
            exit;
        }
    }
}
```

**What happens at the database level:**

```
User enters email & password
          ↓
Query database: SELECT * FROM patients WHERE email = ?
          ↓
Found? ↙           ↘ Not found?
Verify password    Show error: "Email not found"
          ↓
Password correct? ↙          ↘ Wrong password?
Create session    Show error: "Invalid password"
Set $_SESSION['patient_id'] = 123
Set $_SESSION['first_name'] = "John"
Set $_SESSION['last_name'] = "Doe"
Set $_SESSION['email'] = "john@example.com"
          ↓
PHP creates secure cookie with session ID
          ↓
Browser receives Set-Cookie header
          ↓
Browser stores session cookie
          ↓
Redirect to dashboard.php
```

### Phase 3: Authenticated User Request (Session Validated)

**File: `dashboard.php` (Top of file)**

```php
<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// ✅ PROTECT THIS PAGE - REQUIRE LOGIN
require_login();

// If code reaches here, user is logged in
$patient_id = $_SESSION['patient_id'];
$first_name = $_SESSION['first_name'];

// Now can safely query appointments
$stmt = $conn->prepare('SELECT * FROM appointments WHERE patient_id = ? ORDER BY appointment_date DESC');
$stmt->bind_param('i', $patient_id);
$stmt->execute();
$result = $stmt->get_result();
?>
```

**Helper function: `require_login()` in `includes/functions.php`**

```php
function require_login() {
    init_session();  // Ensure session started
    
    // Check if session has patient_id (proof of login)
    if (!isset($_SESSION['patient_id'])) {
        // Not logged in, redirect to login page
        header('Location: login.php');
        exit;
    }
    // If we reach here, user is logged in
    // $_SESSION['patient_id'] is available
}
```

**What happens on each authenticated request:**

```
Browser sends request with cookie:
  Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0

          ↓
Web server receives request
          ↓
PHP reads PHPSESSID cookie value
          ↓
PHP looks up session file on server:
  /tmp/sess_a1b2c3d4e5f6g7h8i9j0 or similar
          ↓
Session file contains serialized session data:
  patient_id|i:123;
  first_name|s:4:"John";
  last_name|s:3:"Doe";
  email|s:15:"john@example.com";
          ↓
PHP deserializes and populates $_SESSION superglobal
          ↓
Application code can now access:
  $_SESSION['patient_id'] = 123
  $_SESSION['first_name'] = "John"
  etc.
          ↓
require_login() checks if $_SESSION['patient_id'] exists
          ↓
Yes? Continue   No? Redirect to login.php
```

### Phase 4: User Logout (Session Destroyed)

**File: `logout.php`**

```php
<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

init_session();

// ✅ CSRF PROTECTION - Validate logout request came from our app
if (!validate_csrf_token($_GET['csrf_token'] ?? '')) {
    header('Location: index.php');
    exit;
}

// Check if user is logged in
if (!isset($_SESSION['patient_id'])) {
    header('Location: index.php');
    exit;
}

// ✅ CLEAR ALL SESSION DATA
$_SESSION = array();

// ✅ DESTROY SESSION COOKIE
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,  // Expire in the past
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// ✅ DESTROY SESSION ON SERVER
session_destroy();

// Redirect to home page
header('Location: index.php');
exit;
?>
```

**What happens:**

```
User clicks logout button (from dashboard)
          ↓
Link includes CSRF token for verification
          ↓
logout.php validates CSRF token
          ↓
Check if $_SESSION['patient_id'] exists
          ↓
Clear: $_SESSION = array()
(All session data removed from $_SESSION superglobal)
          ↓
Send Set-Cookie header with expiration in past:
  Set-Cookie: PHPSESSID=; expires=Thu, 01-Jan-1970 00:00:01 GMT;
  (This tells browser to delete the cookie)
          ↓
session_destroy() - Delete session file on server
  /tmp/sess_a1b2c3d4e5f6g7h8i9j0 deleted
          ↓
Browser receives Set-Cookie with past date
          ↓
Browser deletes PHPSESSID cookie from its storage
          ↓
Redirect to index.php (home page)

RESULT:
- Session data removed from server
- Cookie deleted from browser
- Next request from user = no session
- require_login() redirects to login.php
```

---

## Cookie Security Configuration

### Understanding Security Flags

**File: `config/database.php`**

```php
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 0);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_samesite', 'Strict');
```

### Flag 1: `httponly` (httpOnly = 1)

**What it does:**
Prevents JavaScript from accessing the cookie via `document.cookie`

**Visual representation:**

```javascript
// WITHOUT httponly flag - DANGEROUS
document.cookie  // JavaScript can read: "PHPSESSID=a1b2c3d4..."
// Attacker can steal session ID and impersonate user

// WITH httponly flag - SAFE
document.cookie  // JavaScript reads: "" (empty, can't access)
// XSS attack cannot steal session because httponly blocks access
```

**Why this matters:**
- If attacker injects JavaScript (XSS attack) onto page
- Without `httponly`: Malicious script reads session ID → Sends to attacker's server → Attacker hijacks session
- With `httponly`: Script can't read session cookie → Attack fails

**How it works technically:**
```
Server sends response header:
  Set-Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0; HttpOnly

Browser flags this cookie as HttpOnly
  ↓
If JavaScript tries: document.cookie
  The HttpOnly cookie is NOT included in the result

But HTTP requests DO include it:
  GET /dashboard.php HTTP/1.1
  Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
  ↑ HttpOnly cookies ARE automatically included in HTTP requests
```

**In our code: ✅ ENABLED**

### Flag 2: `secure` (secure = 0 for localhost, should be 1 for production)

**What it does:**
Cookie only sent over HTTPS (encrypted connection), never over plain HTTP

**Visual representation:**

```
WITHOUT secure flag:
  HTTP request (unencrypted) ← Cookie sent in plaintext
  https request (encrypted) ← Cookie sent encrypted

  DANGER: If attacker intercepts HTTP traffic, they see:
    Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
    They read the session ID directly from network

WITH secure flag:
  HTTP request (unencrypted) ← Cookie NOT sent
  https request (encrypted) ← Cookie sent encrypted

  SAFE: Cookie only sent over HTTPS
  If attacker intercepts, traffic is encrypted
  They cannot read the session ID
```

**In our code:**
```php
ini_set('session.cookie_secure', 0);  // Set to 0 for development (localhost)
```

Why 0 for localhost? Because XAMPP runs on `http://localhost`, not HTTPS. Setting it to 1 would prevent cookies from working in development.

**For production:** Change to 1 and use HTTPS

### Flag 3: `use_only_cookies` (use_only_cookies = 1)

**What it does:**
Forces sessions to ONLY use cookies (not URL parameters)

**Background:**
In early PHP, sessions could be transmitted via URL parameter:
```
http://example.com/dashboard.php?PHPSESSID=a1b2c3d4e5f6g7h8i9j0
```

**Why this is dangerous:**
- Session ID visible in URL bar
- Can be bookmarked/shared
- Visible in browser history
- Logged in server logs
- Can be leaked in referrer headers

**With `use_only_cookies = 1`:**
- Session transmitted ONLY via cookie
- Session ID hidden from URL
- Not stored in history
- Not leaked in referrer headers
- Much more secure

**In our code: ✅ ENABLED (value = 1)**

### Flag 4: `samesite` (samesite = 'Strict')

**What it does:**
Prevents cookie from being sent with cross-site requests (CSRF protection)

**Background: CSRF Attack Example**

```
Attacker's website contains:
  <img src="https://example.com/delete_appointment.php?id=123">

Victim visits attacker's site while logged into our dental clinic

Browser requests: https://example.com/delete_appointment.php?id=123
Browser automatically includes cookie (because user is logged in)
Request looks like: GET /delete_appointment.php?id=123 HTTP/1.1
                    Cookie: PHPSESSID=...
Our server thinks: "Oh, a logged-in user is deleting appointment"
Appointment deleted! Victim's data is gone!
```

**SameSite Protection:**

```
WITHOUT samesite flag:
  attacker.com makes request to example.com
  Browser includes cookie (cross-site)
  CSRF attack succeeds

WITH samesite = 'Strict':
  attacker.com makes request to example.com
  Browser sees: this is a cross-site request
  Browser checks samesite flag: Strict
  Browser blocks cookie from being sent
  Server receives request WITHOUT PHPSESSID cookie
  User is not considered logged in
  require_login() redirects to login.php
  CSRF attack fails!
```

**Different SameSite Levels:**

| Level | Behavior |
|-------|----------|
| `Strict` | Cookie sent only to exact same site. Clicking a link from attacker.com to example.com doesn't send cookie. |
| `Lax` | Cookie sent for "safe" top-level navigation (links, GET form submissions). Not sent for cross-site POST. |
| `None` | Cookie sent with all cross-site requests (requires `secure=true`). Useful for third-party embeds. |

**In our code: ✅ ENABLED (value = 'Strict')**

---

## Server-Side Session Storage

### Where Sessions are Stored

Sessions are stored as files on the server (not in database):

**Default location on Windows XAMPP:**
```
C:\xampp\tmp\sess_a1b2c3d4e5f6g7h8i9j0
C:\xampp\tmp\sess_b2c3d4e5f6g7h8i9j0k1
C:\xampp\tmp\sess_c3d4e5f6g7h8i9j0k1l2
...
```

**Default location on Linux:**
```
/tmp/sess_a1b2c3d4e5f6g7h8i9j0
/tmp/sess_b2c3d4e5f6g7h8i9j0k1
...
```

### Session File Contents

**File: `/tmp/sess_a1b2c3d4e5f6g7h8i9j0`**

```
patient_id|i:123;first_name|s:4:"John";last_name|s:3:"Doe";email|s:15:"john@example.com";csrf_token|s:64:"a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6a7b8c9d0";
```

**Breaking it down (PHP's serialization format):**

```
patient_id|i:123;           // i: = integer, value: 123
first_name|s:4:"John";      // s: = string, length: 4, value: "John"
last_name|s:3:"Doe";        // s: = string, length: 3, value: "Doe"
email|s:15:"john@example.com";  // s: = string, length: 15, value: "john@example.com"
csrf_token|s:64:"...";      // s: = string, length: 64, value: token hash
```

### How PHP Loads Sessions

```
1. Request arrives with Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0

2. session_start() is called

3. PHP reads PHPSESSID value: a1b2c3d4e5f6g7h8i9j0

4. PHP constructs session file path:
   /tmp/sess_a1b2c3d4e5f6g7h8i9j0

5. PHP reads file contents:
   patient_id|i:123;first_name|s:4:"John";...

6. PHP deserializes (converts from string back to variables):
   $_SESSION['patient_id'] = 123
   $_SESSION['first_name'] = "John"
   $_SESSION['last_name'] = "Doe"
   $_SESSION['email'] = "john@example.com"
   $_SESSION['csrf_token'] = "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6a7b8c9d0"

7. Application code uses $_SESSION variables

8. Before sending response, PHP serializes $_SESSION back to file:
   /tmp/sess_a1b2c3d4e5f6g7h8i9j0
   (Overwrites with any updates)
```

### Why Sessions are Better Than Storing Data in Cookies

**❌ INSECURE: Store user data in cookie**
```php
setcookie('user_id', '123', time() + 3600);
setcookie('first_name', 'John', time() + 3600);

// Attacker can modify their cookie:
// User opens browser console (F12) and runs:
// document.cookie = "user_id=999; first_name=Hacker";
// Now they're "logged in" as user 999!
```

**✅ SECURE: Use sessions**
```php
$_SESSION['patient_id'] = 123;
$_SESSION['first_name'] = 'John';

// Attacker cannot modify their session
// They can only modify the PHPSESSID cookie (which is a random string)
// Even if they change it to a different PHPSESSID value,
// that corresponds to someone else's session on the server
// (And only if they guess the ID correctly, which is virtually impossible)
```

---

## Security Mechanisms

### CSRF Protection (Cross-Site Request Forgery)

**What is CSRF?**

An attack where an attacker tricks a logged-in user into performing unwanted actions.

**CSRF Attack Example:**

```
Scenario: Attacker wants to delete your appointments

Step 1: Attacker creates a webpage:
  <img src="https://dental-clinic.com/delete_appointment.php?id=123">

Step 2: Attacker tricks you to visit their site

Step 3: You're still logged into dental-clinic.com
  Browser has PHPSESSID cookie

Step 4: Browser loads the attacker's image tag
  GET https://dental-clinic.com/delete_appointment.php?id=123 HTTP/1.1
  Cookie: PHPSESSID=your_session_id

Step 5: Our server sees the request:
  "A logged-in user (you) is deleting appointment 123"
  Appointment deleted!

Step 6: You didn't intentionally click anything!
  Attacker hijacked your authentication
```

**CSRF Defense in Our System:**

**File: `includes/functions.php`**

```php
function generate_csrf_token() {
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validate_csrf_token($token) {
    init_session();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
```

**How it works:**

```
1. Every form includes a hidden CSRF token field:
   <input type="hidden" name="csrf_token" value="a1b2c3d4e5f6g7h8i9j0...">
   
   The token is generated server-side and stored in session

2. When form is submitted:
   POST /delete_appointment.php
   csrf_token=a1b2c3d4e5f6g7h8i9j0...  ← Sent in request

3. Server validates:
   if (!validate_csrf_token($_POST['csrf_token'])) {
       die("CSRF token invalid");
   }

4. Why this stops CSRF:
   - Attacker's image tag CANNOT submit a form
   - Attacker creates a form on their site, but doesn't know the CSRF token
   - Without valid CSRF token, request is rejected
   - Attacker would need to GET the form first (which reveals CSRF token),
     then submit it (which requires POST), but SameSite cookie flag prevents it
```

**In our system: Logout requires CSRF token**

```php
// logout.php requires CSRF token in GET parameter
if (!validate_csrf_token($_GET['csrf_token'] ?? '')) {
    header('Location: index.php');
    exit;
}
```

### Flash Messages System

**What are flash messages?**

Temporary messages shown once after an action (success/error alerts).

**File: `includes/functions.php`**

```php
function flash($msg, $type = 'success') {
    init_session();
    $_SESSION['flash'] = ['message' => $msg, 'type' => $type];
}

function get_flash() {
    init_session();
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);  // ← Delete after reading
        return $f;
    }
    return null;
}
```

**How it works:**

```
1. User submits form on login.php
   Login successful
   flash("Welcome, John! 👋", "success");
   header('Location: dashboard.php');

2. Flash stored in $_SESSION['flash']

3. Page redirects to dashboard.php

4. dashboard.php includes login.php code

5. login.php calls: $flash = get_flash();
   This retrieves AND DELETES the flash message from session

6. Flash message displayed to user once

7. User refreshes page
   Flash message is gone (because it was deleted after reading)
   
WHY THIS DESIGN?
- If we stored message in $_SESSION forever, it would show on every page
- By deleting after reading, message appears exactly once
- Perfect for "Registration successful!" type messages
```

**In our system: Used after registration and login**

```php
// login.php - Show welcome message on successful login
if (password_verify($password, $user['password'])) {
    init_session();
    $_SESSION['patient_id'] = $user['patient_id'];
    // ... other session variables
    flash("Welcome, " . escape($user['first_name']) . "! 👋", "success");
    header('Location: dashboard.php');
}

// register.php - Show success message before redirecting to login
flash("Registration successful! Please log in.", "success");
header('Location: login.php');
```

---

## Real-World Flow Examples

### Complete User Journey: Registration → Login → Dashboard → Logout

```
╔══════════════════════════════════════════════════════════════════════════════════════════════════╗
║                        COMPLETE SESSION & COOKIE FLOW                                           ║
╚══════════════════════════════════════════════════════════════════════════════════════════════════╝

STEP 1: User visits index.php (Home Page) - NO SESSION YET
├─ Browser request: GET /index.php HTTP/1.1
├─ Server loads index.php
│  └─ config/database.php runs
│     └─ session_start() is called
│        └─ PHP creates new session
│           └─ PHP generates random session ID: a1b2c3d4e5f6g7h8i9j0
│           └─ PHP creates empty session file: /tmp/sess_a1b2c3d4e5f6g7h8i9j0
│           └─ $_SESSION = [] (empty)
├─ Server response includes:
│  └─ Set-Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0; HttpOnly; SameSite=Strict
├─ Browser receives response
│  └─ Browser stores cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
└─ User sees home page

STEP 2: User clicks "Register" → Navigates to register.php
├─ Browser request: GET /register.php HTTP/1.1
│  └─ Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0 (auto-included by browser)
├─ Server receives request
│  └─ config/database.php runs
│     └─ session_start() loads existing session
│        └─ PHP reads PHPSESSID cookie: a1b2c3d4e5f6g7h8i9j0
│        └─ PHP finds session file: /tmp/sess_a1b2c3d4e5f6g7h8i9j0
│        └─ $_SESSION = [] (still empty)
├─ register.php displays form
└─ User fills form: email, password, name, phone

STEP 3: User submits registration form
├─ Browser POST request: POST /register.php HTTP/1.1
│  ├─ Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
│  └─ Form data: first_name=John, last_name=Doe, email=john@example.com, password=... etc
├─ Server receives request
│  └─ POST data is validated
│  └─ Email doesn't exist yet ✓
│  └─ Password hashed: bcrypt hash of "SecurePassword123"
│  └─ INSERT into patients table:
│     └─ patient_id: 123, email: john@example.com, password: $2y$10$..., name: John Doe, etc.
├─ Registration successful
│  └─ flash("Registration successful! Please log in.", "success");
│     └─ $_SESSION['flash'] = ['message' => '...', 'type' => 'success']
│     └─ Session file updated: /tmp/sess_a1b2c3d4e5f6g7h8i9j0
├─ Redirect: header('Location: login.php');
├─ Server response: HTTP/1.1 302 Found
│  └─ Location: login.php
│  └─ Set-Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0; HttpOnly; SameSite=Strict (same session)
└─ Browser redirected to login.php

STEP 4: User sees login page with success message
├─ Browser GET /login.php HTTP/1.1
│  └─ Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
├─ Server loads login.php
│  └─ $flash = get_flash();
│     └─ Retrieves $_SESSION['flash']
│     └─ unset($_SESSION['flash'])  ← Deletes from session
│     └─ Session file updated
│  └─ Displays "Registration successful!" message
│  └─ Displays login form
└─ User sees form with success alert

STEP 5: User enters email/password and clicks Login
├─ Browser POST /login.php HTTP/1.1
│  ├─ Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
│  └─ Form data: email=john@example.com, password=SecurePassword123
├─ Server receives request
│  └─ Query database:
│     └─ SELECT patient_id, password FROM patients WHERE email = 'john@example.com'
│     └─ Result: patient_id=123, password=$2y$10$...(bcrypt hash)
│  └─ password_verify('SecurePassword123', $2y$10$...) → TRUE ✓
│  └─ init_session() ensures session active
│  └─ CREATE SESSION DATA:
│     $_SESSION['patient_id'] = 123
│     $_SESSION['first_name'] = 'John'
│     $_SESSION['last_name'] = 'Doe'
│     $_SESSION['email'] = 'john@example.com'
│  └─ Session file updated with new data
│  └─ flash("Welcome, John! 👋", "success");
├─ Redirect: header('Location: dashboard.php');
├─ Server response includes same cookie
│  └─ Set-Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0; HttpOnly; SameSite=Strict
└─ Browser redirected to dashboard

STEP 6: User now at authenticated dashboard
├─ Browser GET /dashboard.php HTTP/1.1
│  └─ Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0  ← Same session ID
├─ Server receives request
│  └─ config/database.php runs
│     └─ session_start()
│        └─ PHP reads PHPSESSID: a1b2c3d4e5f6g7h8i9j0
│        └─ PHP reads session file
│        └─ $_SESSION = [
│              'patient_id' => 123,
│              'first_name' => 'John',
│              'last_name' => 'Doe',
│              'email' => 'john@example.com',
│              'csrf_token' => 'a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6...'
│           ]
│  └─ dashboard.php calls require_login()
│     └─ Checks if $_SESSION['patient_id'] is set: YES ✓
│     └─ User is logged in, continue
│  └─ Queries appointments:
│     SELECT * FROM appointments WHERE patient_id = 123
│  └─ Displays user's appointments and "Welcome, John!" message
└─ User sees their dashboard

STEP 7: User navigates to edit/book appointment pages
├─ For each request to dashboard.php, edit_appointment.php, etc.
├─ Browser includes: Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
├─ Server:
│  ├─ session_start() loads $_SESSION with patient_id=123
│  ├─ require_login() verifies user is logged in
│  └─ Queries use $_SESSION['patient_id'] to get user's data
└─ This continues for every page request (same session)

STEP 8: User bookmarks an appointment or performs sensitive action
├─ For POST requests (edit/delete), CSRF token is validated:
│  ├─ Form contains: <input type="hidden" name="csrf_token" value="...">
│  ├─ Token is from $_SESSION['csrf_token']
│  ├─ When form submitted:
│     if (!validate_csrf_token($_POST['csrf_token'])) { die("Invalid"); }
│  └─ If attacker tries to do this from another site, token won't match
└─ Request processed only if CSRF token is valid

STEP 9: User clicks Logout
├─ Browser GET /logout.php?csrf_token=a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6
│  └─ Cookie: PHPSESSID=a1b2c3d4e5f6g7h8i9j0
├─ Server receives request
│  └─ validate_csrf_token() checks token: Valid ✓
│  └─ Check if logged in: YES ($_SESSION['patient_id'] exists) ✓
│  └─ $_SESSION = array();  ← Clear all session data
│  └─ setcookie(session_name(), '', time() - 42000, ...)
│     └─ Sends Set-Cookie header with expiration in past
│  └─ session_destroy();
│     └─ Deletes session file: /tmp/sess_a1b2c3d4e5f6g7h8i9j0
├─ Server response:
│  ├─ Set-Cookie: PHPSESSID=; expires=Thu, 01-Jan-1970 00:00:01 GMT; (delete cookie)
│  └─ Location: /index.php  (redirect)
├─ Browser receives Set-Cookie with past date
│  └─ Browser deletes PHPSESSID cookie from storage
├─ Redirect to home page
└─ User is logged out

STEP 10: User tries to access dashboard again
├─ Browser GET /dashboard.php HTTP/1.1
│  └─ Cookie: (none, was deleted)
├─ Server receives request
│  └─ session_start()
│     └─ No PHPSESSID cookie in request
│     └─ PHP creates NEW session with NEW session ID
│     └─ $_SESSION = [] (empty)
│  └─ dashboard.php calls require_login()
│     └─ Checks if $_SESSION['patient_id'] exists: NO
│     └─ header('Location: login.php');  ← Redirect to login
└─ User sees login page (not authenticated anymore)
```

---

## Potential Issues & Solutions

### Issue 1: Session Cookie Not Being Set

**Symptom:** `setcookie()` called but cookie not appearing

**Common Causes:**

```php
// ❌ WRONG - Content sent before headers
echo "Hello";
session_start();  // Too late! Headers already sent

// ✅ CORRECT - session_start() at top of file
<?php
session_start();  // Must be first line before any output
echo "Hello";

// ❌ WRONG - Whitespace before opening PHP tag
   <?php  // Three spaces before opening tag
session_start();

// ✅ CORRECT
<?php
session_start();
```

**Solution:**
- Ensure `session_start()` is called before ANY output
- No whitespace before `<?php` tag
- Our code correctly includes it in config/database.php first

### Issue 2: Session Variables Lost Between Page Loads

**Symptom:** `$_SESSION['patient_id']` works on one page but is empty on another

**Common Causes:**

```php
// ❌ WRONG - session_start() called too late or forgotten
echo "Welcome!";  // Output sent
session_start();  // Headers already sent, session not properly initialized

// ✅ CORRECT - Functions.php has:
function init_session() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

// ❌ WRONG - Different session names in different files
// File1.php:
session_name('MYSESSION');
session_start();

// File2.php:
session_start();  // Uses default PHPSESSID, not MYSESSION
// Session data not found!

// ✅ CORRECT - Use same session configuration everywhere
// (config/database.php handles this)
```

**Solution:**
- Our code correctly uses `require_once 'config/database.php'` at top of every file
- This ensures consistent session initialization

### Issue 3: Session Doesn't Persist After Server Restart

**Symptom:** User logged in, server restarts, user's session is gone

**Reason:**
Session files stored on server (`/tmp/sess_...`)
When server restarts, session still exists but is not tied to user's memory
User's browser still has cookie with session ID
Server can look up that session from file

**This should NOT happen** if session files aren't deleted

**If it does happen:**
- Session files might be in `/tmp` (Linux) which clears on reboot
- Solution: Configure session storage path in php.ini to persistent location
- Or: Use database-backed sessions for production

```php
// Alternative: Database-backed sessions (for production)
// session.save_handler = db

// For localhost with XAMPP, temporary loss is acceptable
```

### Issue 4: "Headers Already Sent" Error

**Symptom:** Error: "headers already sent at line X"

**Common Cause:**

```php
<!DOCTYPE html>
<html>
<body>
Some HTML output
</body>
</html>
<?php
// WRONG LOCATION - HTML already sent before PHP
session_start();  // Too late, header already sent!
```

**Solution:**

```php
<?php
// PHP code at very beginning of file
session_start();
// ... all PHP logic

?>
<!DOCTYPE html>
<html>
<body>
<!-- HTML output here, after PHP section -->
</body>
</html>
```

**Our code structure:** ✅ Correct

```php
<?php
require_once 'config/database.php';  // PHP code first
require_once 'includes/functions.php';
// ... rest of PHP logic
?>
<!DOCTYPE html>
<html>
<body>
<!-- HTML output -->
</body>
</html>
```

### Issue 5: CSRF Token Mismatch on Form Submission

**Symptom:** Form submission fails with "Invalid CSRF token"

**Common Causes:**

```php
// ❌ WRONG - CSRF token not generated
<?php session_start(); ?>
<form method="POST">
    <!-- CSRF token field missing! -->
    <input type="text" name="email">
    <input type="submit">
</form>

// ✅ CORRECT - CSRF token included
<?php session_start(); ?>
<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="text" name="email">
    <input type="submit">
</form>

// ❌ WRONG - Not validating CSRF
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Process form without CSRF check - INSECURE
    $email = $_POST['email'];
}
?>

// ✅ CORRECT - CSRF validation first
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validate_csrf_token($_POST['csrf_token'])) {
        die("CSRF token invalid");
    }
    $email = $_POST['email'];
}
?>
```

**Solution:**
- Check that CSRF token is included in form: `<input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">`
- Check that validation is performed before processing
- Our code correctly does this in all forms

### Issue 6: Session Data Becomes Corrupted

**Symptom:** `$_SESSION['patient_id']` contains garbage or wrong data

**Cause:**
Multiple processes trying to write session file simultaneously

**Solution:**
```php
// Lock file during write to prevent corruption
// PHP handles this automatically, but if custom handlers used:

// ✅ Use database-backed sessions in production
// ✅ Use shared session storage (Redis, Memcached) in cluster deployments

// For our localhost single-user development:
// Not an issue, sessions are reliable
```

---

## Summary: Security Checklist

Our Dental Clinic system implements:

- ✅ `HttpOnly` flag - Prevents XSS cookie theft
- ✅ `SameSite=Strict` - Prevents CSRF attacks
- ✅ `session.use_only_cookies` - Sessions only via cookies, not URL params
- ✅ `secure=0` (localhost) / should be `1` (production) - HTTPS enforcement
- ✅ CSRF tokens - Protect against cross-site forgery
- ✅ Session validation - Every page checks `$_SESSION['patient_id']`
- ✅ Password hashing - Bcrypt, not plain text
- ✅ SQL injection prevention - Prepared statements
- ✅ XSS prevention - `htmlspecialchars()` on output
- ✅ Flash messages - One-time display with auto-deletion

This architecture provides comprehensive protection for user sessions and data.
