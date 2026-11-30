<?php
// =====================================================
// SECURE VERSION - User Registration
// 1. Menggunakan CSRF Token.
// 2. Membersihkan input pengguna (Sanitization).
// 3. Menyemak format input (Validation).
// 4. Menggunakan Prepared Statement.
// 5. Password disimpan dalam bentuk Hash.
// =====================================================
require_once 'config.php';
 
$message = '';
$message_type = '';
// Semak sama ada borang Register dihantar
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Semak sama ada CSRF Token adalah sah.
    // Jika token tidak sah, permintaan akan ditolak.
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Invalid security token. Please try again.";
        $message_type = 'error';
    } else {
        // Bersihkan input pengguna bagi membantu
        // mengurangkan risiko XSS.
        $username = sanitize($_POST['username'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $no_tel = sanitize($_POST['no_tel'] ?? '');
        // Password tidak menggunakan sanitize()
        // kerana password akan di-hash.
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        // Simpan semua mesej ralat di dalam array.
        $errors = [];
        // Regex: Min 8, Upper, Lower, Number, Symbol
        $password_pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/';
        
        // Semak panjang username
        if (strlen($username) < 3 || strlen($username) > 50) $errors[] = "Username 3-50 chars.";
        // Semak format email
        if (!validateEmail($email)) $errors[] = "Invalid email.";
        // Semak panjang nombor telefon
        if (strlen($no_tel) < 10 || strlen($no_tel) > 15) $errors[] = "Nombor telefon tidak sah (10-15 digit)."; // Validasi No Tel
        // Semak kekuatan password
        if (!preg_match($password_pattern, $password)) $errors[] = "Password must be 8+ chars, incl. upper, lower, number, and symbol.";
        // Semak password dan confirm password adalah sama
        if ($password !== $confirm_password) $errors[] = "Passwords do not match.";
 
        if (empty($errors)) {
            try {
                // Menggunakan Prepared Statement.
                // Semak sama ada username atau email
                // telah digunakan oleh pengguna lain.
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                // Hantar username dan email sebagai parameter.
                // Membantu mengurangkan risiko SQL Injection.
                $stmt->execute([$username, $email]);
                if ($stmt->rowCount() > 0) {
                // Jika data dijumpai
                    $message = "Username/Email taken.";
                    $message_type = 'error';
                } else {
                    // Tukarkan password kepada Hash
                    // sebelum disimpan ke dalam database.
                    // Password asal tidak disimpan.
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    // Simpan maklumat pengguna ke database
                    // menggunakan Prepared Statement.
                    $stmt = $pdo->prepare("INSERT INTO users (username, email, no_tel, password) VALUES (?, ?, ?, ?)");                   
                    // Hantar data sebagai parameter.      
                    $stmt->execute([$username, $email, $no_tel, $hashed_password]);
                    $message = "Registration successful!";
                    $message_type = 'success';
 
                    // Selepas 2 saat,
                    // pergi ke halaman Login.
                    header("Refresh: 2; URL=login.php");
                }
            } catch (PDOException $e) {
                // Jangan paparkan error database
                // kepada pengguna.
                // (Lebih baik jika disimpan dalam error_log()).
                $message = "Database error.";
                $message_type = 'error';
            }
        } else {
            // Gabungkan semua mesej ralat
            // menjadi satu mesej.
            $message = implode("<br>", array_map('sanitize', $errors));
            $message_type = 'error';
        }
    }
}
// Jana CSRF Token baharu
// untuk dimasukkan ke dalam borang Register.
$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Hotel Booking System</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        body { background-image: url('websec1.jpg'); background-size: cover; background-position: center; background-attachment: fixed; margin: 0; padding: 40px 20px; display: flex; justify-content: center; align-items: center; min-height: 100vh; font-family: 'Plus Jakarta Sans', sans-serif; }
        .page-wrapper { width: 100%; max-width: 480px; display: flex; flex-direction: column; align-items: center; position: relative; }
        .container { background-color: rgba(30, 41, 59, 0.50); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px; padding: 40px; width: 100%; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4); color: #ffffff; }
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
        .strength-row { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
        .lampu { width: 12px; height: 12px; border-radius: 50%; background-color: #475569; transition: 0.3s; }
        .lampu.low { background-color: #ef4444; }
        .lampu.medium { background-color: #eab308; }
        .lampu.strong { background-color: #22c55e; }
        .btn-container { display: flex; justify-content: center; margin-top: 25px; }
        .btn { padding: 12px 40px; background-color: #010202; color: #ffffff; border: none; border-radius: 8px; cursor: pointer; font-weight: 600; }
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
            <h1>Register</h1>
            <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php endif; ?>
            <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="form-group"><label>Username</label><input type="text" name="username" required></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Phone No.</label><input type="tel" name="no_tel" required></div> <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" id="passwordField" required
                           pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}" 
                           title="Must contain at least 8 characters, including uppercase, lowercase, number, and a symbol.">
                    <span class="toggle-password" id="togglePassword" role="button" tabindex="0" aria-label="Show password" aria-pressed="false">
                        <svg id="eyeIconSvg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </span>
                    <small style="display: block; margin-top: 5px; color: #cbd5e1; font-size: 0.75rem;">
                        Min 8 chars, include uppercase, lowercase, number, and a symbol.
                    </small>
                    <div class="strength-row">
                        <div id="lampu" class="lampu"></div>
                        <small id="strengthText">Weak</small>
                    </div>
                </div>
                <div class="form-group"><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
                <div class="btn-container"><button type="submit" class="btn">Register</button></div>
            </form>
            <p class="auth-link">Already have an account? <a href="login.php">Login</a></p>
        </div>
        <p class="version-badge">SECURE VERSION</p>
    </div>
 
    <script>
        // Dapatkan kotak password
        const field = document.getElementById('passwordField');
        // Dapatkan ikon mata
        const toggle = document.getElementById('togglePassword');
        // Dapatkan lampu kekuatan password
        const lampu = document.getElementById('lampu');
        // Dapatkan teks kekuatan password
        const text = document.getElementById('strengthText');
        // Apabila ikon mata ditekan,
        // paparkan atau sembunyikan password.
        // Dua ikon SVG: mata terbuka (show) dan mata bercoret (hide).
        const EYE_ICON = '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7z"></path><circle cx="12" cy="12" r="3"></circle>';
        const EYE_SLASH_ICON = '<path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-7 0-11-7-11-7a21.77 21.77 0 0 1 5.06-6.06"></path><path d="M9.9 4.24A10.94 10.94 0 0 1 12 4c7 0 11 7 11 7a21.77 21.77 0 0 1-3.22 4.36"></path><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line>';
        function setPasswordVisible(visible) {
            field.setAttribute('type', visible ? 'text' : 'password');
            // Tukar ikon SVG terus: eye-slash apabila password DITUNJUKKAN
            // (klik untuk sembunyi), eye apabila password DISEMBUNYIKAN
            // (klik untuk tunjuk) — mengikut spesifikasi yang diminta.
            toggle.innerHTML = '<svg id="eyeIconSvg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' + (visible ? EYE_SLASH_ICON : EYE_ICON) + '</svg>';
            toggle.setAttribute('aria-label', visible ? 'Hide password' : 'Show password');
            toggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
        }

        toggle.addEventListener('click', () => {
            setPasswordVisible(field.getAttribute('type') === 'password');
        });
        // Toggle boleh diakses papan kekunci (Enter / Space).
        toggle.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                setPasswordVisible(field.getAttribute('type') === 'password');
            }
        });
        // Semak kekuatan password
        // setiap kali pengguna menaip.
        field.addEventListener('input', () => {
            const val = field.value;
            const strong = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9]).{8,}$/;
            const med = /^(?=.*[a-zA-Z])(?=.*\d).{6,}$/;
            if (val.length === 0) { lampu.className = 'lampu'; text.innerText = 'Weak'; }
 
            // Password memenuhi semua syarat
            else if (strong.test(val)) { lampu.className = 'lampu strong'; text.innerText = 'Strong'; }
            else if (med.test(val)) { lampu.className = 'lampu medium'; text.innerText = 'Medium'; }
            else { lampu.className = 'lampu low'; text.innerText = 'Low'; }
        });
    </script>
</body>
</html>