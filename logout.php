<?php
// =====================================================
// SECURE VERSION - Logout (with confirmation step)
// FIXES / BEHAVIOUR:
// 1. Visiting logout.php no longer logs the user out immediately.
//    Instead it shows a styled "Are you sure you want to logout?" prompt.
// 2. The actual logout only happens when the user explicitly submits the
//    "Yes" form (POST + CSRF token) — protects against CSRF-triggered
//    logout (an attacker embedding <img src="logout.php"> can no longer
//    log the user out, since GET requests never perform the logout).
// 3. Clicking "No" simply returns the user to where they came from,
//    without touching the session.
// 4. On confirmed logout: clears $_SESSION, expires the session cookie,
//    and destroys the session server-side.
// =====================================================
require_once 'config.php';

$return_to = 'dashboard.php';
if (!empty($_SERVER['HTTP_REFERER'])) {
    $ref = parse_url($_SERVER['HTTP_REFERER']);
    // Only trust the referrer if it points to this same host (not logout.php itself).
    if (!isset($ref['host']) || $ref['host'] === ($_SERVER['HTTP_HOST'] ?? $ref['host'])) {
        $path = basename($ref['path'] ?? '');
        if ($path !== '' && $path !== 'logout.php') {
            $return_to = $path;
        }
    }
}

$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        // Invalid/missing token: fall through and just show the prompt again.
        $message = "Invalid security token. Please try again.";
        $message_type = 'error';
    } elseif ($_POST['action'] === 'yes') {
        // SECURITY: Wipe all session variables
        $_SESSION = [];

        // Invalidate the session cookie on the client
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destroy the session server-side
        session_destroy();

        header("Location: index.php");
        exit();
    } elseif ($_POST['action'] === 'no') {
        header("Location: " . $return_to);
        exit();
    }
}

$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logout - Hotel Booking System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-image: url('websec1.jpg'); background-size: cover; background-position: center; background-attachment: fixed; margin: 0; padding: 40px 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; }
        .page-wrapper { width: 100%; max-width: 420px; display: flex; flex-direction: column; align-items: center; position: relative; }
        .container { background-color: rgba(30, 41, 59, 0.50); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px; padding: 40px; width: 100%; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4); color: #ffffff; box-sizing: border-box; text-align: center; }
        .icon-circle { width: 72px; height: 72px; margin: 0 auto 20px; border-radius: 50%; background-color: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); display: flex; align-items: center; justify-content: center; }
        .icon-circle i { font-size: 1.8rem; color: #f87171; font-family: "Font Awesome 6 Free"; font-weight: 900; font-style: normal; }
        .icon-circle i::before { content: "\f2f5"; }
        .container h1 { margin-top: 0; margin-bottom: 10px; color: #ffffff; font-size: 1.5rem; }
        .container p.subtext { color: #cbd5e1; margin-top: 0; margin-bottom: 30px; font-size: 0.95rem; }
        .version-badge { position: fixed; left: 20px; bottom: 20px; z-index: 999; background-color: #d1fae5; color: #065f46; font-weight: 600; padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2); }
        .btn-row { display: flex; gap: 14px; }
        .btn-row form { flex: 1; margin: 0; }
        .btn { width: 100%; padding: 12px 0; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; font-size: 0.95rem; transition: transform 0.15s ease, opacity 0.15s ease; }
        .btn:hover { opacity: 0.9; transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }
        .btn-yes { background-color: #ef4444; color: #ffffff; }
        .btn-no { background-color: rgba(255, 255, 255, 0.12); color: #ffffff; border: 1px solid rgba(255, 255, 255, 0.2); }
        .message { padding: 12px; border-radius: 6px; margin-bottom: 20px; text-align: center; font-size: 0.9rem; }
        .message.error { background-color: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <div class="container">
            <div class="icon-circle"><i></i></div>
            <h1>Log Out</h1>
            <p class="subtext">Are you sure you want to logout?</p>
            <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>
            <div class="btn-row">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="no">
                    <button type="submit" class="btn btn-no">Go Back</button>
                </form>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                    <input type="hidden" name="action" value="yes">
                    <button type="submit" class="btn btn-yes">Yes, Exit</button>
                </form>
            </div>
        </div>
        <p class="version-badge">SECURE VERSION</p>
    </div>
</body>
</html>