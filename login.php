<?php
// =====================================================
// SECURE VERSION - User Login
// FIXES:
// 1. Prepared Statements ONLY — user input is NEVER concatenated into SQL.
//    (Blocks Attack #1: ' OR 1=1# style SQL Injection)
// 2. password_verify() against a bcrypt hash — no plaintext / naive comparisons.
// 3. Generic error message ("Invalid username or password") — does not reveal
//    whether the username exists (prevents user enumeration).
// 4. CSRF token required on every POST.
// 5. Session ID regenerated on successful login (prevents Session Fixation).
// 6. Session-based lockout after repeated failed attempts (brute-force throttle).
// 7. Role (is_admin) is read ONLY from the trusted database column — never
//    from any value supplied by the client. (Supports Attack #4 prevention:
//    a normal user can never elevate themselves to admin.)
// =====================================================
require_once 'config.php';

// Already logged in? Send to the correct place based on their real DB role.
if (isset($_SESSION['user_id'])) {
    header("Location: " . (($_SESSION['is_admin'] ?? false) === true ? "rooms.php" : "dashboard.php"));
    exit();
}

$message = '';
$message_type = '';

$locked_seconds = isLoginLocked();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($locked_seconds !== false) {
        $message = "Too many failed attempts. Please try again in {$locked_seconds} second(s).";
        $message_type = 'error';
    } elseif (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Invalid security token. Please try again.";
        $message_type = 'error';
    } else {
        // Sanitize is safe here for display purposes; the DB query always uses
        // a bound parameter regardless, so this can never change SQL behaviour.
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $message = "Username and password are required.";
            $message_type = 'error';
        } else {
            try {
                // SECURITY: Prepared statement with bound parameter. The value of
                // $username (even something like  ' OR 1=1#  ) is sent to MySQL
                // strictly as DATA, never as part of the SQL command text, so it
                // cannot alter the query logic.
                $stmt = $pdo->prepare("SELECT id, username, password, is_admin FROM users WHERE username = ? LIMIT 1");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                // Always run password_verify (even on a dummy hash) to keep the
                // response time similar whether or not the username exists —
                // reduces username enumeration via timing.
                $hash_to_check = $user['password'] ?? '$2y$10$invalidinvalidinvaliduinvalidinvalidinvalidinvalidinva';
                $password_ok = password_verify($password, $hash_to_check);

                if ($user && $password_ok) {
                    // SECURITY: Regenerate session ID on privilege change (login)
                    // to prevent Session Fixation attacks.
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = (int)$user['id'];
                    $_SESSION['username'] = $user['username'];
                    // Role comes ONLY from the database — never trust client input for this.
                    $_SESSION['is_admin'] = ((int)$user['is_admin'] === 1);
                    $_SESSION['created'] = time();

                    resetLoginAttempts();

                    header("Location: " . ($_SESSION['is_admin'] ? "rooms.php" : "dashboard.php"));
                    exit();
                } else {
                    recordFailedLogin();
                    // Generic message: never reveal whether it was the username
                    // or the password that was wrong.
                    $message = "Invalid username or password.";
                    $message_type = 'error';
                }
            } catch (PDOException $e) {
                error_log("Login error: " . $e->getMessage());
                $message = "Database error. Please try again later.";
                $message_type = 'error';
            }
        }
    }
}

$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Hotel Booking System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-image: url('websec1.jpg'); background-size: cover; background-position: center; background-attachment: fixed; margin: 0; padding: 40px 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; }
        .page-wrapper { width: 100%; max-width: 420px; display: flex; flex-direction: column; align-items: center; position: relative; }
        .container { background-color: rgba(30, 41, 59, 0.50); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px; padding: 40px; width: 100%; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4); color: #ffffff; box-sizing: border-box; }
        .container h1 { text-align: center; margin-top: 0; margin-bottom: 25px; color: #ffffff; }
        .version-badge { position: fixed; left: 20px; bottom: 20px; z-index: 999; background-color: #d1fae5; color: #065f46; font-weight: 600; padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); }
        .form-group { margin-bottom: 18px; position: relative; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #e2e8f0; }
        .form-group input { width: 100%; padding: 10px; border-radius: 6px; border: 1px solid rgba(255, 255, 255, 0.2); background: rgba(255, 255, 255, 0.1); color: #ffffff; box-sizing: border-box; padding-right: 40px; }
        /* Eye / eye-slash toggle icon: rendered as an inline SVG (not a webfont
           glyph), so it always appears even if the Font Awesome CDN/webfont
           fails to load, is blocked, or hasn't finished loading yet. The SVG
           uses stroke="currentColor" so it inherits the CSS `color` below. */
        .toggle-password {
            position: absolute; right: 12px; top: 40px; cursor: pointer; user-select: none;
            color: #cbd5e1; z-index: 2; line-height: 1;
            display: inline-flex; align-items: center; justify-content: center;
            width: 20px; height: 20px;
        }
        .toggle-password svg { width: 20px; height: 20px; display: block; pointer-events: none; }
        .toggle-password:hover { color: #ffffff; }
        .btn-container { display: flex; justify-content: center; margin-top: 25px; }
        .btn { padding: 12px 40px; background-color: #010202; color: #ffffff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; width: 100%; }
        .auth-link { text-align: center; color: #cbd5e1; margin-top: 20px; }
        .auth-link a { color: #eb1919; text-decoration: none; }
        .message { padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-size: 0.9rem; }
        .message.error { background-color: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; }
        .message.success { background-color: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #a7f3d0; }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="container">
            <h1>Login</h1>
            <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>
            <form method="POST" action="" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required <?php echo $locked_seconds !== false ? 'disabled' : ''; ?>>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" id="passwordField" required <?php echo $locked_seconds !== false ? 'disabled' : ''; ?>>
                    <span class="toggle-password" id="togglePassword" role="button" tabindex="0" aria-label="Show password" aria-pressed="false">
                        <svg id="eyeIconSvg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </span>
                </div>
                <div class="btn-container">
                    <button type="submit" class="btn" <?php echo $locked_seconds !== false ? 'disabled' : ''; ?>>Login</button>
                </div>
            </form>
            <p class="auth-link">Don't have an account? <a href="register.php">Register</a></p>
        </div>
        <p class="version-badge">SECURE VERSION</p>
    </div>

    <script>
        const field = document.getElementById('passwordField');
        const toggle = document.getElementById('togglePassword');

        // Dua ikon SVG: mata terbuka (show) dan mata bercoret (hide).
        const EYE_ICON = '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path><circle cx="12" cy="12" r="3"></circle>';
        const EYE_SLASH_ICON = '<path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-6.06"></path><path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 7 11 7a21.77 21.77 0 0 1-3.22 4.36"></path><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
        function setPasswordVisible(visible) {
            field.setAttribute('type', visible ? 'text' : 'password');
            // Swap the SVG icon itself: eye-slash when the password IS shown
            // (click to hide), eye when the password IS hidden (click to show).
            toggle.innerHTML = '<svg id="eyeIconSvg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (visible ? EYE_SLASH_ICON : EYE_ICON) + '</svg>';
            toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
        }

        toggle.addEventListener('click', () => {
            setPasswordVisible(field.getAttribute('type') === 'password');
        });
        // Keyboard accessible toggle (Enter / Space) since <i> isn't natively focusable-actionable.
        toggle.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setPasswordVisible(field.getAttribute('type') === 'password');
            }
        });
    </script>
</body>
</html>