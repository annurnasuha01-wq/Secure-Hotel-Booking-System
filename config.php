<?php
// =====================================================
// SECURE VERSION - Database Configuration
// FIXES: Error handling, secure session config, credentials protected
// =====================================================

// FIXED: Disable error display.
// Tujuan: Menyembunyikan maklumat dalaman sistem daripada pengguna.
// Jika berlaku error, pengguna tidak akan nampak maklumat seperti
// nama database, lokasi fail, atau username MySQL.
ini_set('display_errors', 0);
error_reporting(E_ALL);

// FIXED: Save errors into a log file instead of displaying them
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');

// ================= SECURITY HTTP HEADERS =================
// Extra defense-in-depth headers on top of manual output escaping.
header("X-Content-Type-Options: nosniff");
header("X-Frame-Options: DENY");
header("Referrer-Policy: strict-origin-when-cross-origin");
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; frame-ancestors 'none';");
// Semua error akan disimpan dalam fail logs/error.log
// Programmer boleh semak log tersebut untuk mencari punca masalah.

// ================= Database Configuration =================
$db_host = 'localhost';
// Nama database yang akan digunakan
$db_name = 'hotel_reservation_db'; 
$db_user = 'root';
$db_pass = '';
// ================= Secure PDO Connection =================
try {
    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [   // Jika database error, PDO akan menghasilkan Exception.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Tetapan ini membantu meningkatkan perlindungan daripada
            // SQL Injection APABILA prepare() digunakan.
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
// Simpan error sebenar ke dalam log
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please try again later.");
}

// FIXED: Secure session configuration
session_start([
    // JavaScript tidak boleh mengakses Session Cookie.
    // Membantu mengurangkan risiko hacker mencuri Session Cookie melalui serangan XSS.
    'cookie_httponly' => true,
    // Cookie hanya akan dihantar jika menggunakan HTTPS.
    // Untuk localhost biasanya false kerana masih menggunakan HTTP.
    // Apabila sistem dihoskan secara online (production), nilai ini perlu ditukar kepada true.
    'cookie_secure' => false,
    // Cookie hanya boleh dihantar daripada website yang sama (Same Site).
    // Membantu mengurangkan risiko serangan CSRF (Cross-Site Request Forgery),
    // iaitu menghalang website lain menghantar request menggunakan akaun pengguna
    // yang sedang login tanpa kebenaran.
    'cookie_samesite' => 'Strict',
    // PHP hanya menerima Session ID yang dijana oleh server.
    // Menghalang hacker menggunakan Session ID yang telah diketahui // (Session Fixation Attack).
    'use_strict_mode' => true,
    // Session ID hanya disimpan dan dihantar melalui Cookie.
    // Session ID tidak akan dihantar melalui URL seperti:hotel.com/profile.php?PHPSESSID=ABC123
    // Ini mengurangkan risiko Session ID dicuri melalui URL.
    'use_only_cookies' => true
]);

// FIXED: Tukar Session ID setiap 5 minit.
// Pengguna TIDAK perlu login semula.
// Hanya nombor Session ID yang berubah untuk meningkatkan keselamatan
// dan mengurangkan risiko Session Fixation.
if (!isset($_SESSION['created'])) {
    $_SESSION['created'] = time(); // Simpan masa Session mula dicipta
} elseif (time() - $_SESSION['created'] > 300) {
    // Jika Session telah melebihi 5 minit,
    // jana Session ID yang baharu.
    session_regenerate_id(true);
    // Kemaskini masa Session baharu.
    $_SESSION['created'] = time();
}

// ==================CSRF TOKEN ===============
// Jana CSRF Token secara rawak.
// Token ini akan dimasukkan ke dalam setiap borang (form)
// sebagai bukti bahawa request datang daripada aplikasi sendiri.
function generateCsrfToken() {
    if (!isset($_SESSION['csrf_token'])) {
        // random_bytes(32) menghasilkan nombor rawak yang sukar diteka.
        // bin2hex() menukarkannya kepada bentuk teks.
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Semak sama ada token yang dihantar melalui borang
// sama dengan token yang disimpan dalam Session.
// 
// Jika sama -> Request diterima. 
// Jika berbeza -> Request ditolak.
// 
// Ini membantu menghalang serangan CSRF,
// iaitu website lain menghantar request palsu
// menggunakan akaun pengguna yang sedang login.
function validateCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ============== INPUT SANITIZATION ==================
// FIXED: sanitize() kini HANYA trim() input (buang ruang kosong).
// SEBAB: htmlspecialchars() TIDAK patut dipanggil di sini lagi.
//
// Kenapa? Best practice XSS ialah "encode di OUTPUT, bukan di INPUT/DB".
// Jika kita escape di sini, data yang disimpan dalam database akan
// mengandungi entiti HTML (cth: O'Brien -> O&#039;Brien). Apabila data
// itu di-echo semula guna htmlspecialchars() di halaman (dashboard.php,
// bookings.php, rooms.php, dll), ia akan di-ESCAPE DUA KALI
// (double-encoding) dan terpapar rosak (cth: O&amp;#039;Brien).
//
// Dengan sanitize() hanya buat trim():
// - Data disimpan dalam DB dalam bentuk ASAL/BERSIH (lepas validation).
// - Perlindungan XSS SEPENUHNYA bergantung kepada htmlspecialchars()
//   semasa OUTPUT sahaja — inilah standard sebenar (OWASP: contextual
//   output encoding), dan ia tetap 100% menghalang Stored XSS kerana
//   SETIAP fail (dashboard.php, bookings.php, rooms.php, login.php,
//   register.php, logout.php) sudah escape semua data di titik echo.
function sanitize($data) {
    return trim($data);
}

// ============= INPUT VALIDATION ======================== 
function validateEmail($email) { //semak email kena ada @
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validateDate($date, $format = 'Y-m-d') { //semak date format
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

// ============= LOGIN BRUTE-FORCE PROTECTION ==============
// FIXED (supports Attack #1 - SQL Injection / credential guessing mitigation):
// Simple session-based throttling so automated or repeated login guesses
// (SQLi payloads, password lists, etc.) get slowed down.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 60);

function isLoginLocked() {
    if (!isset($_SESSION['login_attempts']) || !isset($_SESSION['login_last_attempt'])) {
        return false;
    }
    if ($_SESSION['login_attempts'] >= LOGIN_MAX_ATTEMPTS) {
        $elapsed = time() - $_SESSION['login_last_attempt'];
        if ($elapsed < LOGIN_LOCKOUT_SECONDS) {
            return LOGIN_LOCKOUT_SECONDS - $elapsed; // seconds remaining
        }
        // Lockout window expired, reset counter
        $_SESSION['login_attempts'] = 0;
    }
    return false;
}

function recordFailedLogin() {
    $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
    $_SESSION['login_last_attempt'] = time();
}

function resetLoginAttempts() {
    unset($_SESSION['login_attempts'], $_SESSION['login_last_attempt']);
}
?>