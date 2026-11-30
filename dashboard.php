<?php
// =====================================================
// SECURE VERSION - User Dashboard & History Ledger Manager
// FIXES: Proper Authentication, XSS Prevention, CSRF, Cancellation & Deletion Workflow
// KEMASKINI: Paparan Profil Pengguna & Integrasi Nombor Telefon Dinamik
// CURRENCY UPDATE: Room type shown in CAPITAL LETTERS.
// =====================================================
require_once 'config.php';

// Pastikan pengguna sudah log masuk
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'];
$user_id = $_SESSION['user_id'];
$message = '';
$message_type = '';

// Ambil maklumat profil terkini pengguna (Termasuk no_tel) dari pangkalan data
try {
    $user_stmt = $pdo->prepare("SELECT username, email, no_tel FROM users WHERE id = ?");
    $user_stmt->execute([$user_id]);
    $profile = $user_stmt->fetch();
} catch (PDOException $e) {
    error_log("Profile fetch error: " . $e->getMessage());
    $profile = [];
}

// ACTION 1: HANDLE STANDARD CANCELLATION WORKFLOW WITH 3-DAY RESTRICTION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_cancel_booking'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Security validation signature verification failed.";
        $message_type = 'error';
    } else {
        $id = filter_var($_POST['cancel_booking_id'] ?? '', FILTER_VALIDATE_INT);
        $confirm_cancel_tick = isset($_POST['confirm_cancel_tick']);

        if ($id && $confirm_cancel_tick) {
            try {
                // Ambil data untuk menyemak tarikh check_in
                $stmt = $pdo->prepare("SELECT check_in FROM bookings WHERE id = ? AND user_id = ? AND status != 'cancelled'");
                $stmt->execute([$id, $user_id]);
                $booking = $stmt->fetch();

                if ($booking) {
                    $check_in_time = strtotime($booking['check_in']);
                    $current_time = strtotime(date('Y-m-d'));
                    $days_diff = ($check_in_time - $current_time) / (60 * 60 * 24);

                    // POLICY ENFORCEMENT: Menghalang pembatalan dalam tempoh 3 hari sebelum check-in
                    if ($days_diff < 3) {
                        $message = "Cancellation rejected. Bookings cannot be cancelled within 3 days of check-in, and refunds are not applicable.";
                        $message_type = 'error';
                    } else {
                        $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
                        $stmt->execute([$id, $user_id]);
                        $message = "Cancel booking success. Refund processed according to conditions.";
                        $message_type = 'success';
                    }
                } else {
                    $message = "Booking records unavailable or already marked as cancelled.";
                    $message_type = 'error';
                }
            } catch (PDOException $e) {
                error_log("Cancellation exception handler: " . $e->getMessage());
                $message = "Database error handling cancellation requests.";
                $message_type = 'error';
            }
        } else {
            $message = "You must select the confirmation checkbox to execute the cancellation process.";
            $message_type = 'error';
        }
    }
}

// ACTION 2: HANDLE COMPLETED HISTORICAL CHECKOUT DELETION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_delete_history'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Security token signature validation failure.";
        $message_type = 'error';
    } else {
        $booking_id = filter_var($_POST['delete_booking_id'] ?? '', FILTER_VALIDATE_INT);
        $confirm_tick = isset($_POST['confirm_permanent_tick']);

        if ($booking_id && $confirm_tick) {
            try {
                // PERLINDUNGAN KESELAMATAN: Pastikan rekod milik pengguna DAN tarikh checkout benar-benar di masa lalu
                $stmt = $pdo->prepare("SELECT check_out FROM bookings WHERE id = ? AND user_id = ?");
                $stmt->execute([$booking_id, $user_id]);
                $booking = $stmt->fetch();

                if ($booking && strtotime($booking['check_out']) < strtotime(date('Y-m-d'))) {
                    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ? AND user_id = ?");
                    $stmt->execute([$booking_id, $user_id]);
                    $message = "Historical reservation log cleared permanently from database ledger.";
                    $message_type = 'success';
                } else {
                    $message = "Purge denied. Only finalized historical logs (past checkout date) can be deleted.";
                    $message_type = 'error';
                }
            } catch (PDOException $e) {
                error_log("History deletion log error: " . $e->getMessage());
                $message = "Error handling request to drop records permanently.";
                $message_type = 'error';
            }
        } else {
            $message = "You must select the confirmation authorization checkbox to execute a permanent purge.";
            $message_type = 'error';
        }
    }
}

// Dapatkan senarai semua tempahan pengguna
try {
    $stmt = $pdo->prepare(
        "SELECT b.*, r.room_number, r.room_type, r.price
         FROM bookings b
         JOIN rooms r ON b.room_id = r.id
         WHERE b.user_id = ?
         ORDER BY b.check_in DESC"
    );
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Dashboard query execution log error: " . $e->getMessage());
    $bookings = [];
}

$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Secure Version</title>
    <link rel="stylesheet" href="../assets/style.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            background-image: url('websec2.jpg') !important;
            background-size: cover !important;
            background-position: center !important;
            background-repeat: no-repeat !important;
            background-attachment: fixed !important;
            margin: 0;
            padding: 120px 20px 60px 20px;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            align-items: center;
            min-height: 100vh;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .main-nav {
            position: fixed;
            top: 15px;
            left: 5%;
            width: 90%;
            height: 65px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.75), rgba(30, 41, 59, 0.60)) !important;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            box-sizing: border-box;
            z-index: 1000;
        }

        .nav-logo { font-weight: 700; color: #ffffff !important; font-size: 1.15rem; letter-spacing: 0.5px; }
        .nav-links { display: flex; align-items: center; gap: 15px; }
        .nav-link { color: #cbd5e1 !important; text-decoration: none; font-weight: 500; font-size: 0.95rem; padding: 8px 16px; transition: all 0.25s ease; border-radius: 6px; }
        .nav-link:hover, .nav-link.active { color: #ffffff !important; background-color: rgba(255, 255, 255, 0.12) !important; }

        .logout-symbol-btn {
            background: none !important; border: none !important; color: #f87171 !important; cursor: pointer !important; padding: 6px !important;
            display: flex !important; align-items: center !important; justify-content: center !important; transition: transform 0.2s ease !important;
        }
        .logout-symbol-btn:hover { color: #ef4444 !important; transform: scale(1.1) !important; }
        .logout-symbol-btn svg { width: 22px !important; height: 22px !important; fill: none !important; stroke: #f87171 !important; stroke-width: 2 !important; stroke-linecap: round !important; stroke-linejoin: round !important; }

        .container {
            background: rgba(15, 23, 42, 0.65) !important;
            backdrop-filter: blur(20px) !important;
            -webkit-backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important;
            border-radius: 16px !important;
            padding: 40px !important;
            width: 100% !important;
            max-width: 1100px !important;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5) !important;
            box-sizing: border-box !important;
            color: #ffffff !important;
        }

        form, main, section, table, tbody, tr, td { background: transparent !important; background-color: transparent !important; box-shadow: none !important; }

        .welcome-card h1 { font-size: 2.2rem !important; font-weight: 700 !important; color: #ffffff !important; margin: 0 0 10px 0; }
        .welcome-card p { color: #94a3b8 !important; font-size: 1rem; margin: 0 0 25px 0; }

        /* KEMASKINI: Gaya Kad Profil */
        .profile-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            padding: 20px 25px;
            margin-bottom: 35px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        .profile-item strong { display: block; font-size: 0.78rem; text-transform: uppercase; color: #94a3b8; letter-spacing: 0.5px; margin-bottom: 4px; }
        .profile-item span { font-size: 1.05rem; color: #f1f5f9; font-weight: 500; }

        .ledger-section h2 {
            font-size: 1.4rem !important; color: #ffffff !important; border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important; padding-bottom: 12px !important; margin-bottom: 25px !important; font-weight: 600 !important;
        }

        /* TABLES */
        table { width: 100% !important; border-collapse: collapse !important; background: rgba(15, 23, 42, 0.3) !important; margin-top: 15px !important; border: 1px solid rgba(255, 255, 255, 0.05) !important; }
        th { background-color: rgba(15, 23, 42, 0.5) !important; color: #94a3b8 !important; padding: 14px 18px !important; font-size: 0.85rem !important; text-align: left; text-transform: uppercase; letter-spacing: 0.5px; }
        td { color: #e2e8f0 !important; border-bottom: 1px solid rgba(255, 255, 255, 0.05) !important; padding: 14px 18px !important; font-size: 0.95rem; }

        .btn-sm { padding: 8px 16px !important; font-size: 0.85rem !important; font-weight: 600 !important; border-radius: 6px !important; cursor: pointer; text-decoration: none !important; display: inline-block; border: none; transition: all 0.2s ease; }
        .btn-secondary { background-color: rgba(255, 255, 255, 0.1) !important; color: #e2e8f0 !important; }
        .btn-secondary:hover { background-color: rgba(255, 255, 255, 0.2) !important; }
        .btn-danger { background-color: #ef4444 !important; color: #ffffff !important; }
        .btn-danger:hover { background-color: #dc2626 !important; }
        .btn-danger:disabled { background-color: #475569 !important; opacity: 0.5; cursor: not-allowed; }
        
        /* Butang Pembatalan Warna Jingga/Kuning Amaran */
        .btn-warning { background-color: #f59e0b !important; color: #ffffff !important; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.2) !important; }
        .btn-warning:hover { background-color: #d97706 !important; }
        .btn-warning:disabled { background-color: #475569 !important; opacity: 0.5; cursor: not-allowed; box-shadow: none !important; }

        /* BUTTON IKON TONG SAMPAH MERAH (TRASH) */
        .btn-trash {
            background: none !important; border: none !important; color: #ef4444 !important; cursor: pointer !important; padding: 6px !important;
            display: inline-flex !important; align-items: center !important; justify-content: center !important; transition: transform 0.2s ease, color 0.2s ease !important;
        }
        .btn-trash:hover { color: #f87171 !important; transform: scale(1.15) !important; }
        .btn-trash svg { width: 20px !important; height: 20px !important; fill: none !important; stroke: currentColor !important; stroke-width: 2 !important; stroke-linecap: round !important; stroke-linejoin: round !important; }

        .message.success { background-color: rgba(16, 185, 129, 0.15) !important; border: 1px solid #10b981 !important; color: #34d399 !important; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .message.error { background-color: rgba(239, 68, 68, 0.15) !important; border: 1px solid #ef4444 !important; color: #f87171 !important; padding: 15px; border-radius: 8px; margin-bottom: 20px; }

        .version-badge { position: fixed; left: 20px; bottom: 20px; z-index: 999; background-color: #d1fae5 !important; color: #065f46 !important; font-weight: 600; padding: 6px 14px; border-radius: 30px; }

        /* AESTHETIC ALERT BOX / MODAL OVERLAY STYLES */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.7);
            backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); display: none; justify-content: center; align-items: center; z-index: 2000;
            padding: 20px; box-sizing: border-box;
        }
        .confirm-modal {
            background: #1e293b !important; border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 16px;
            padding: 35px 30px; width: 90%; max-width: 480px; box-shadow: 0 25px 50px -12px rgba(0,0,0,0.6); text-align: center;
        }
        .confirm-modal h3 { margin-top: 0; font-size: 1.35rem; font-weight: 700; margin-bottom: 12px; font-family: 'Plus Jakarta Sans', sans-serif; }
        .confirm-modal p { color: #cbd5e1; font-size: 0.95rem; line-height: 1.5; margin-bottom: 25px; }
        
        /* Rekabentuk Bar Kotak Semak Amaran */
        .modal-checkbox-row {
            display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 25px;
            padding: 14px; border-radius: 8px; border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .modal-checkbox-row.danger-row { background: rgba(239, 68, 68, 0.08); border-color: rgba(239, 68, 68, 0.2); }
        .modal-checkbox-row.warning-row { background: rgba(245, 158, 11, 0.08); border-color: rgba(245, 158, 11, 0.2); }
        
        .modal-checkbox-row input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; transform: scale(1.1); margin: 0; }
        .modal-checkbox-row label { font-size: 0.88rem; font-weight: 600; cursor: pointer; user-select: none; margin: 0; }
        .modal-buttons { display: flex; justify-content: center; gap: 15px; }
    </style>
</head>
<body>

    <nav class="main-nav">
        <div class="nav-logo">Hotel Booking System</div>
        <div class="nav-links">
            <a href="dashboard.php" class="nav-link active">Dashboard</a>
            <a href="bookings.php" class="nav-link">Bookings Now</a>
            
            <a href="#" class="logout-symbol-btn" title="Logout" onclick="return confirmLogout();">
                <svg viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                    <polyline points="16 17 21 12 16 7"></polyline>
                    <line x1="21" y1="12" x2="9" y2="12"></line>
                </svg>
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome-card">
            <h1>Welcome Back, <?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?>!</h1>
            <p>Monitor your active check-in schedules, analyze historic reserves, and customize your profile logs.</p>
        </div>

        <div class="profile-card">
            <div class="profile-item">
                <strong>Username / Account</strong>
                <span><?php echo htmlspecialchars($profile['username'] ?? $username, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="profile-item">
                <strong>Email Address</strong>
                <span><?php echo htmlspecialchars($profile['email'] ?? 'No data linked', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="profile-item">
                <strong>Phone Number (No. Tel)</strong>
                <span style="color: #34d399; font-weight: 600;"><?php echo htmlspecialchars($profile['no_tel'] ?? 'Not updated yet', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <div class="ledger-section">
            <h2>Your Bookings Overview Ledger</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Room No</th>
                        <th>Category Type</th>
                        <th>Phone Number</th>
                        <th>Check-In</th>
                        <th>Check-Out</th>
                        <th>Status</th>
                        <th style="text-align: center;">Actions Workflow</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($bookings) > 0): ?>
                        <?php foreach ($bookings as $booking): 
                            $is_historical = (strtotime($booking['check_out']) < strtotime(date('Y-m-d')));
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($booking['id'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="font-weight: 600; color: #38bdf8;">#<?php echo htmlspecialchars($booking['room_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="font-weight: 600;"><?php echo htmlspecialchars(strtoupper($booking['room_type']), ENT_QUOTES, 'UTF-8'); ?></td>
                                
                                <td><?php echo htmlspecialchars($profile['no_tel'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                
                                <td><?php echo htmlspecialchars($booking['check_in'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($booking['check_out'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <span style="padding: 4px 10px; border-radius: 4px; font-size: 0.8rem; font-weight:600;
                                        <?php echo $booking['status'] == 'confirmed' ? 'background:rgba(52,211,153,0.15); color:#34d399;' : 'background:rgba(239,68,68,0.15); color:#f87171;'; ?>">
                                        <?php echo htmlspecialchars($booking['status'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($is_historical): ?>
                                        <button type="button" class="btn-trash" title="Delete History Permanently" onclick="triggerDeleteModal(<?php echo $booking['id']; ?>)">
                                            <svg viewBox="0 0 24 24">
                                                <polyline points="3 6 5 6 21 6"></polyline>
                                                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                <line x1="10" y1="11" x2="10" y2="17"></line>
                                                <line x1="14" y1="11" x2="14" y2="17"></line>
                                            </svg>
                                        </button>
                                    <?php else: ?>
                                        <div style="display: flex; gap: 10px; justify-content: center; align-items: center;">
                                            <?php if ($booking['status'] !== 'cancelled'): ?>
                                                <button type="button" class="btn-sm btn-danger" onclick="triggerCancelModal(<?php echo $booking['id']; ?>)">Cancel Booking</button>
                                            <?php else: ?>
                                                <span style="color: #94a3b8; font-size: 0.85rem;">Cancelled</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="text-align: center; color: #94a3b8; padding: 30px;">No reservation records currently linked to your security context.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal-overlay" id="cancelModalOverlay">
        <div class="confirm-modal">
            <h3 style="color: #f59e0b;">Are you sure want to cancel this booking?</h3>
            <p>Please note that bookings cannot be cancelled within 3 days of check-in. Review your schedule before confirmation.</p>
            
            <form method="POST" action="" id="cancelBookingForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="cancel_booking_id" id="modalCancelBookingId" value="">
                <input type="hidden" name="action_cancel_booking" value="1">

                <div class="modal-checkbox-row warning-row">
                    <input type="checkbox" id="confirmCancelTick" name="confirm_cancel_tick" onchange="toggleCancelButton()">
                    <label for="confirmCancelTick" style="color: #f59e0b;">I confirm cancellation request details</label>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn-sm btn-secondary" onclick="closeCancelModal()">No, Keep It</button>
                    <button type="submit" id="finalCancelBtn" class="btn-sm btn-warning" disabled>Yes, Cancel Booking</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-overlay" id="deleteModalOverlay">
        <div class="confirm-modal">
            <h3 style="color: #f87171;">Are you sure want to delete it?</h3>
            <p>This action will permanently purge this historical check-out record from the ledger network database systems. This action cannot be reversed.</p>
            
            <form method="POST" action="" id="deleteLogForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="delete_booking_id" id="modalBookingId" value="">
                <input type="hidden" name="action_delete_history" value="1">

                <div class="modal-checkbox-row danger-row">
                    <input type="checkbox" id="confirmPermanentTick" name="confirm_permanent_tick" onchange="toggleDeleteButton()">
                    <label for="confirmPermanentTick" style="color: #f87171;">Confirm delete permanently</label>
                </div>

                <div class="modal-buttons">
                    <button type="button" class="btn-sm btn-secondary" onclick="closeDeleteModal()">No</button>
                    <button type="submit" id="finalDeleteBtn" class="btn-sm btn-danger" disabled>Yes, Delete</button>
                </div>
            </form>
        </div>
    </div>

    <p class="version-badge secure">SECURE VERSION</p>

    <script>
        // Double-confirmation alert box before logging out.
        function confirmLogout() {
            if (confirm("Are you sure you want to logout?")) {
                window.location.href = "logout.php";
            }
            return false;
        }

        // ==========================================
        // KAWALAN MODAL PEMBATALAN (CANCEL BOOKING)
        // ==========================================
        function triggerCancelModal(bookingId) {
            document.getElementById('modalCancelBookingId').value = bookingId;
            document.getElementById('confirmCancelTick').checked = false;
            document.getElementById('finalCancelBtn').disabled = true;
            document.getElementById('cancelModalOverlay').style.display = 'flex';
        }

        function closeCancelModal() {
            document.getElementById('cancelModalOverlay').style.display = 'none';
        }

        function toggleCancelButton() {
            const checkbox = document.getElementById('confirmCancelTick');
            const cancelBtn = document.getElementById('finalCancelBtn');
            cancelBtn.disabled = !checkbox.checked;
        }

        // ==========================================
        // KAWALAN MODAL PEMADAMAN (DELETE HISTORY)
        // ==========================================
        function triggerDeleteModal(bookingId) {
            document.getElementById('modalBookingId').value = bookingId;
            document.getElementById('confirmPermanentTick').checked = false;
            document.getElementById('finalDeleteBtn').disabled = true; 
            document.getElementById('deleteModalOverlay').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModalOverlay').style.display = 'none';
        }

        function toggleDeleteButton() {
            const checkbox = document.getElementById('confirmPermanentTick');
            const deleteBtn = document.getElementById('finalDeleteBtn');
            deleteBtn.disabled = !checkbox.checked; 
        }

        // Penutupan Modal Global melalui Klik Luar
        window.onclick = function(event) {
            const cancelOverlay = document.getElementById('cancelModalOverlay');
            const deleteOverlay = document.getElementById('deleteModalOverlay');
            if (event.target === cancelOverlay) {
                closeCancelModal();
            }
            if (event.target === deleteOverlay) {
                closeDeleteModal();
            }
        }
    </script>
</body>
</html>