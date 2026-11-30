<?php
// Memanggil fail config.php
// (Mengandungi sambungan database, session dan fungsi keselamatan)
require_once 'config.php';

// Menetapkan format output sebagai JSON
// supaya data boleh dibaca oleh JavaScript (AJAX)
header('Content-Type: application/json');

// Pastikan pengguna telah login.
// Jika belum login, hentikan proses
// dan hantar mesej ralat.
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}
// Ambil tarikh Check-in dan Check-out
// yang dihantar melalui URL (GET).
// Jika tiada nilai, gunakan string kosong.
$check_in = $_GET['check_in'] ?? '';
$check_out = $_GET['check_out'] ?? '';

// Semak sama ada pengguna telah memilih
// kedua-dua tarikh.
// Jika salah satu kosong,
// pulangkan array kosong.
if (empty($check_in) || empty($check_out)) {
    echo json_encode([]);
    exit();
}

// Semak urutan tarikh.
// Check-out mesti selepas Check-in.
// Jika tidak, paparkan mesej ralat.
if (strtotime($check_out) <= strtotime($check_in)) {
    echo json_encode(['error' => 'Invalid date sequence']);
    exit();
}
try {
    // Menggunakan Prepared Statement.
    // Tanda (?) akan digantikan dengan
    // nilai check-in dan check-out.
    // Ini membantu mengurangkan risiko SQL Injection.
    $stmt = $pdo->prepare(
        "SELECT DISTINCT room_id FROM bookings
         WHERE status != 'cancelled'
         AND ((check_in BETWEEN ? AND ?) 
         OR (check_out BETWEEN ? AND ?)
         OR (check_in <= ? AND check_out >= ?))"
    );
    // Menghantar nilai tarikh
    // sebagai parameter kepada query.
    $stmt->execute([$check_in, $check_out, $check_in, $check_out, $check_in, $check_out]);
    // Ambil semua room_id yang bertindih
    // dengan tarikh yang dipilih.
    // FETCH_COLUMN hanya mengambil nilai
    // daripada lajur room_id.
    $booked_rooms = $stmt->fetchAll(PDO::FETCH_COLUMN);
    // Hantar senarai room_id
    // kepada JavaScript dalam format JSON.
    echo json_encode($booked_rooms);
} catch (PDOException $e) {
        // Simpan maklumat ralat ke dalam log.
    // Pengguna tidak akan melihat
    // maklumat sebenar database.
    error_log("Check availability error: " . $e->getMessage());
     // Paparkan mesej ralat umum sahaja
    echo json_encode(['error' => 'Database error']);
}