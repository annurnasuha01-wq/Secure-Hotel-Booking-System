<?php
// =====================================================
// SECURE VERSION - Room Management Workspace (Strict Admin CRUD)
// FEATURES: Role-Based Access Control, Toggle Availability, Image Upload, CSRF & XSS Protections
// UPDATED: Automated real-time checking of current booking availability status.
// CURRENCY UPDATE: Prices now displayed in MYR (Malaysian Ringgit). Room type shown in CAPITAL LETTERS.
// =====================================================
require_once 'config.php';

// SEKATAN AKSES KETAT: Pastikan pengguna sudah log masuk DAN mempunyai peranan Admin (is_admin == true)
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    // Jika bukan admin atau belum log masuk, sekat akses dan hantar ke dashboard biasa atau halaman login
    header("Location: dashboard.php"); 
    exit();
}

$message = '';
$message_type = '';
$edit_room = null;

// Tentukan direktori muat naik gambar
$upload_dir = 'assets/images/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// ACTION 1: HANDLE TOGGLE AVAILABILITY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_availability'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Security token validation failed.";
        $message_type = 'error';
    } else {
        $id = filter_var($_POST['room_id'], FILTER_VALIDATE_INT);
        $status = filter_var($_POST['current_status'], FILTER_VALIDATE_INT);
        $new_status = $status ? 0 : 1;

        if ($id !== false) {
            try {
                $stmt = $pdo->prepare("UPDATE rooms SET is_available = ? WHERE id = ?");
                $stmt->execute([$new_status, $id]);
                $message = "Room availability status updated successfully.";
                $message_type = 'success';
            } catch (PDOException $e) {
                error_log("Toggle availability error: " . $e->getMessage());
                $message = "Failed to update room availability status.";
                $message_type = 'error';
            }
        }
    }
}

// ACTION 2: HANDLE DELETE ROOM
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Security token validation failed.";
        $message_type = 'error';
    } else {
        $delete_id = filter_var($_POST['delete_id'], FILTER_VALIDATE_INT);
        if ($delete_id) {
            try {
                // Ambil info gambar lama untuk dipadamkan dari server
                $img_stmt = $pdo->prepare("SELECT image_url FROM rooms WHERE id = ?");
                $img_stmt->execute([$delete_id]);
                $old_img = $img_stmt->fetchColumn();
                if ($old_img && file_exists($old_img)) {
                    unlink($old_img);
                }

                $stmt = $pdo->prepare("DELETE FROM rooms WHERE id = ?");
                $stmt->execute([$delete_id]);
                $message = "Room successfully purged from database records.";
                $message_type = 'success';
            } catch (PDOException $e) {
                error_log("Delete room error: " . $e->getMessage());
                $message = "Failed to delete room. It might be linked to existing bookings.";
                $message_type = 'error';
            }
        }
    }
}

// ACTION 3: HANDLE CREATE / UPDATE ROOM (WITH IMAGE UPLOAD)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['create_room']) || isset($_POST['update_room']))) {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Security token validation failed.";
        $message_type = 'error';
    } else {
        $room_number = sanitize($_POST['room_number'] ?? '');
        $room_type = sanitize($_POST['room_type'] ?? '');
        $price = filter_var($_POST['price'] ?? '', FILTER_VALIDATE_FLOAT);
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $room_id = filter_var($_POST['room_id'] ?? '', FILTER_VALIDATE_INT);
        
        if (empty($room_number) || empty($room_type) || $price === false) {
            $message = "All text inputs and numerical prices are strictly required.";
            $message_type = 'error';
        } else {
            try {
                $image_path = null;

                // Proses Muat Naik Gambar Sekiranya Ada Fail Dipilih
                if (isset($_FILES['room_image']) && $_FILES['room_image']['error'] === UPLOAD_ERR_OK) {
                    $file_tmp = $_FILES['room_image']['tmp_name'];
                    $file_name = $_FILES['room_image']['name'];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                    
                    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
                    
                    if (in_array($file_ext, $allowed_extensions)) {
                        // Janakan nama unik untuk mengelakkan penindihan fail
                        $new_file_name = 'room_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $file_ext;
                        $target_file = $upload_dir . $new_file_name;
                        
                        if (move_uploaded_file($file_tmp, $target_file)) {
                            $image_path = $target_file;
                            
                            // Jika proses edit/update, padam gambar lama
                            if ($room_id) {
                                $old_img_stmt = $pdo->prepare("SELECT image_url FROM rooms WHERE id = ?");
                                $old_img_stmt->execute([$room_id]);
                                $old_path = $old_img_stmt->fetchColumn();
                                if ($old_path && file_exists($old_path)) {
                                    unlink($old_path);
                                }
                            }
                        }
                    } else {
                        $message = "Invalid image file type. Only JPG, PNG, and WEBP allowed.";
                        $message_type = 'error';
                    }
                }

                if ($message_type !== 'error') {
                    if (isset($_POST['update_room']) && $room_id) {
                        // KEMAS KINI BILIK
                        if ($image_path) {
                            $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type = ?, price = ?, is_available = ?, image_url = ? WHERE id = ?");
                            $stmt->execute([$room_number, $room_type, $price, $is_available, $image_path, $room_id]);
                        } else {
                            $stmt = $pdo->prepare("UPDATE rooms SET room_number = ?, room_type = ?, price = ?, is_available = ? WHERE id = ?");
                            $stmt->execute([$room_number, $room_type, $price, $is_available, $room_id]);
                        }
                        $message = "Room parameters updated successfully.";
                        $message_type = 'success';
                    } else {
                        // TAMBAH BILIK BARU
                        $stmt = $pdo->prepare("INSERT INTO rooms (room_number, room_type, price, is_available, image_url) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$room_number, $room_type, $price, $is_available, $image_path]);
                        $message = "New room registered to luxury catalogue ledger.";
                        $message_type = 'success';
                    }
                }
            } catch (PDOException $e) {
                error_log("DB Room Operation Error: " . $e->getMessage());
                $message = "Database operational failure. Check for duplicate room numbers.";
                $message_type = 'error';
            }
        }
    }
}

// SEMAK MOD EDIT BILIK
if (isset($_GET['edit'])) {
    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ?");
        $stmt->execute([$edit_id]);
        $edit_room = $stmt->fetch();
    }
}

// AMBIL SEMUA REKOD BILIK UNTUK DIJADUALKAN BERSAMA STATUS TEMPAHAN AKTIF (BAIK PULIH SQL)
try {
    $today = date('Y-m-d');
    $sql = "SELECT r.*, 
                   b.check_in, 
                   b.check_out,
                   CASE 
                       WHEN b.id IS NOT NULL THEN 1 
                       ELSE 0 
                   END as is_currently_booked
            FROM rooms r
            LEFT JOIN bookings b ON r.id = b.room_id 
                AND b.status != 'cancelled' 
                AND (? BETWEEN b.check_in AND b.check_out)
            ORDER BY r.room_number ASC";
            
    $rooms_stmt = $pdo->prepare($sql);
    $rooms_stmt->execute([$today]);
    $rooms = $rooms_stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch rooms ledger error: " . $e->getMessage());
    $rooms = [];
}

$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Management Workspace - SecurePortal</title>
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
            position: fixed; top: 15px; left: 5%; width: 90%; height: 65px;
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.75), rgba(30, 41, 59, 0.60)) !important;
            backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px;
            display: flex; justify-content: space-between; align-items: center; padding: 0 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5); box-sizing: border-box; z-index: 1000;
        }
        .nav-logo { font-weight: 700; color: #ffffff !important; font-size: 1.15rem; letter-spacing: 0.5px; }
        .nav-links { display: flex; align-items: center; gap: 15px; }
        .nav-link { color: #cbd5e1 !important; text-decoration: none; font-weight: 500; font-size: 0.95rem; padding: 8px 16px; transition: all 0.25s ease; border-radius: 6px; }
        .nav-link:hover, .nav-link.active { color: #ffffff !important; background-color: rgba(255, 255, 255, 0.12) !important; }

        .container {
            background: rgba(15, 23, 42, 0.65) !important; backdrop-filter: blur(20px) !important;
            border: 1px solid rgba(255, 255, 255, 0.12) !important; border-radius: 16px !important;
            padding: 40px !important; width: 100% !important; max-width: 1200px !important;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5) !important; box-sizing: border-box !important; color: #ffffff !important;
            display: grid; grid-template-columns: 1fr 2.2fr; gap: 30px;
        }
        @media (max-width: 900px) { .container { grid-template-columns: 1fr; } }

        .workspace-card h1 { font-size: 1.8rem !important; font-weight: 700 !important; color: #ffffff !important; margin: 0 0 10px 0; }
        .workspace-card p { color: #94a3b8 !important; font-size: 0.95rem; margin: 0 0 25px 0; }

        .form-panel { background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.08); padding: 25px; border-radius: 12px; height: fit-content; }
        .form-group { margin-bottom: 18px; }
        .form-group label { display: block; font-size: 0.85rem; color: #cbd5e1; font-weight: 500; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { width: 100%; padding: 10px 14px; background: rgba(15, 23, 42, 0.5); border: 1px solid rgba(255, 255, 255, 0.15); border-radius: 6px; color: #ffffff; font-size: 0.95rem; box-sizing: border-box; }
        .form-control:focus { outline: none; border-color: #38bdf8; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; margin-top: 10px; }
        .checkbox-group input { transform: scale(1.2); cursor: pointer; }

        .btn-block { width: 100%; padding: 12px; font-weight: 600; border-radius: 6px; cursor: pointer; border: none; text-align: center; }
        .btn-primary { background-color: #0284c7; color: #ffffff; transition: background 0.2s; }
        .btn-primary:hover { background-color: #0369a1; }
        .btn-sm { padding: 6px 12px; font-size: 0.8rem; font-weight: 600; border-radius: 4px; cursor: pointer; text-decoration: none; border: none; display: inline-block; }
        .btn-success { background-color: rgba(16, 185, 129, 0.2); border: 1px solid #10b981; color: #34d399; }
        .btn-success:hover { background: rgba(16, 185, 129, 0.3); }
        .btn-secondary { background-color: rgba(148, 163, 184, 0.2); border: 1px solid #94a3b8; color: #cbd5e1; }
        .btn-secondary:hover { background: rgba(148, 163, 184, 0.3); }
        .btn-danger { background-color: #ef4444; color: #ffffff; }
        .btn-danger:hover { background-color: #dc2626; }
        
        /* Tambahan gaya hiasan untuk live status */
        .badge-live { display: inline-block; padding: 4px 8px; font-size: 0.75rem; font-weight: 700; border-radius: 4px; text-transform: uppercase; }
        .badge-live.occupied { background-color: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #f87171; }
        .badge-live.vacant { background-color: rgba(56, 189, 248, 0.2); border: 1px solid #38bdf8; color: #38bdf8; }
        .date-subtext { display: block; font-size: 0.7rem; color: #94a3b8; margin-top: 3px; }

        .ledger-table-container { background: rgba(15, 23, 42, 0.2); border-radius: 12px; overflow: hidden; border: 1px solid rgba(255, 255, 255, 0.05); padding: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th { background-color: rgba(15, 23, 42, 0.5); color: #94a3b8; padding: 12px; font-size: 0.8rem; text-transform: uppercase; text-align: left; letter-spacing: 0.5px; }
        td { padding: 12px; border-bottom: 1px solid rgba(255, 255, 255, 0.05); font-size: 0.9rem; vertical-align: middle; }
        .room-img-preview { width: 50px; height: 50px; object-fit: cover; border-radius: 6px; border: 1px solid rgba(255, 255, 255, 0.1); }

        .message { padding: 12px 18px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem; font-weight: 500; }
        .message.success { background: rgba(16, 185, 129, 0.15); border: 1px solid #10b981; color: #34d399; }
        .message.error { background: rgba(239, 68, 68, 0.15); border: 1px solid #ef4444; color: #f87171; }
        .version-badge { position: fixed; left: 20px; bottom: 20px; z-index: 999; background-color: #fca5a5; color: #7f1d1d; font-weight: 600; padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; }
    </style>
</head>
<body>

    <nav class="main-nav">
        <div class="nav-logo">Room Management: Admin</div>
        <div class="nav-links">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="rooms.php" class="nav-link active">Manage Rooms</a>
            <a href="#" class="nav-link" style="color: #f87171 !important;" onclick="return confirmLogout();">Logout</a>
        </div>
    </nav>
    <script>
        // Double-confirmation alert box before logging out.
        function confirmLogout() {
            if (confirm("Are you sure you want to logout?")) {
                window.location.href = "logout.php";
            }
            return false;
        }
    </script>

    <div class="container">
        <div class="form-panel">
            <div class="workspace-card">
                <h1><?php echo $edit_room ? 'Modify Room' : 'Add Luxury Room'; ?></h1>
                <p>Register configurations, setup rental pricing, and update room graphics catalog.</p>
            </div>

            <?php if ($message): ?>
                <div class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                <?php if ($edit_room): ?>
                    <input type="hidden" name="room_id" value="<?php echo (int)$edit_room['id']; ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>Room Number</label>
                    <input type="text" name="room_number" class="form-control" placeholder="e.g. A-301" value="<?php echo htmlspecialchars($edit_room['room_number'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Category Type</label>
                    <select name="room_type" class="form-control" required>
                        <option value="single" <?php echo (isset($edit_room['room_type']) && $edit_room['room_type'] === 'single') ? 'selected' : ''; ?>>Single</option>
                        <option value="double" <?php echo (isset($edit_room['room_type']) && $edit_room['room_type'] === 'double') ? 'selected' : ''; ?>>Double Suite</option>
                        <option value="suite" <?php echo (isset($edit_room['room_type']) && $edit_room['room_type'] === 'suite') ? 'selected' : ''; ?>>Suite</option>
                        <option value="presidential" <?php echo (isset($edit_room['room_type']) && $edit_room['room_type'] === 'presidential') ? 'selected' : ''; ?>>Presidential</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Price Rate (MYR / Night)</label>
                    <input type="number" name="price" step="0.01" class="form-control" placeholder="0.00" value="<?php echo htmlspecialchars($edit_room['price'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Room Image Thumbnail</label>
                    <input type="file" name="room_image" class="form-control" accept="image/*">
                    <?php if (!empty($edit_room['image_url'])): ?>
                        <p style="font-size: 0.8rem; color: #a7f3d0; margin-top: 5px;">Current Image: <?php echo htmlspecialchars(basename($edit_room['image_url']), ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endif; ?>
                </div>

                <div class="form-group checkbox-group">
                    <input type="checkbox" id="is_available" name="is_available" value="1" <?php echo (!isset($edit_room) || (isset($edit_room['is_available']) && $edit_room['is_available'] == 1)) ? 'checked' : ''; ?>>
                    <label for="is_available" style="display:inline; cursor:pointer;">Set Room Active & Available</label>
                </div>

                <?php if ($edit_room): ?>
                    <button type="submit" name="update_room" class="btn-block btn-primary">Save Changes</button>
                    <a href="rooms.php" class="btn-block btn-secondary" style="display:block; margin-top:10px; text-decoration:none; box-sizing:border-box;">Cancel Edit</a>
                <?php else: ?>
                    <button type="submit" name="create_room" class="btn-block btn-primary" style="background-color: #10b981;">Deploy New Room</button>
                <?php endif; ?>
            </form>
        </div>

        <div class="ledger-table-container">
            <h2 style="font-size:1.2rem; margin-top:0; margin-bottom:15px; font-weight:600; border-bottom:1px solid rgba(255,255,255,0.1); padding-bottom:10px;">Master System Inventory Ledger</h2>
            <table>
                <thead>
                    <tr>
                        <th>Preview</th>
                        <th>Room No</th>
                        <th>Type</th>
                        <th>Price</th>
                        <th>Live Status</th>
                        <th>System Access</th>
                        <th style="text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($rooms) > 0): ?>
                        <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($room['image_url']) && file_exists($room['image_url'])): ?>
                                        <img src="<?php echo htmlspecialchars($room['image_url'], ENT_QUOTES, 'UTF-8'); ?>" class="room-img-preview" alt="Room">
                                    <?php else: ?>
                                        <div style="width:50px; height:50px; background:rgba(255,255,255,0.05); border-radius:6px; display:flex; align-items:center; justify-content:center; font-size:0.7rem; color:#64748b;">No Img</div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight:600; color:#38bdf8;">#<?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td style="font-weight:600;"><?php echo htmlspecialchars(strtoupper($room['room_type']), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>MYR <?php echo htmlspecialchars(number_format($room['price'], 2), ENT_QUOTES, 'UTF-8'); ?></td>

                                <td>
                                    <?php if ($room['is_currently_booked'] == 1): ?>
                                        <span class="badge-live occupied">Occupied</span>
                                        <span class="date-subtext">Until: <?php echo htmlspecialchars($room['check_out'], ENT_QUOTES, 'UTF-8'); ?></span>
                                    <?php else: ?>
                                        <span class="badge-live vacant">Vacant (Free)</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form method="POST" action="" style="display:inline;">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="room_id" value="<?php echo (int)$room['id']; ?>">
                                        <input type="hidden" name="current_status" value="<?php echo (int)$room['is_available']; ?>">
                                        <button type="submit" name="toggle_availability" class="btn-sm <?php echo $room['is_available'] ? 'btn-success' : 'btn-secondary'; ?>">
                                            <?php echo $room['is_available'] ? 'Enabled' : 'Disabled'; ?>
                                        </button>
                                    </form>
                                </td>

                                <td style="text-align:center;">
                                    <div style="display:flex; gap:8px; justify-content:center;">
                                        <a href="rooms.php?edit=<?php echo (int)$room['id']; ?>" class="btn-sm btn-secondary" style="border:none; background:rgba(255,255,255,0.1); color:#ffffff;">Edit</a>
                                        <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Are you sure you want to permanently delete room #<?php echo htmlspecialchars($room['room_number'], ENT_QUOTES, 'UTF-8'); ?>?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8'); ?>">
                                            <input type="hidden" name="delete_id" value="<?php echo (int)$room['id']; ?>">
                                            <button type="submit" name="delete" class="btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" style="text-align: center; color: #94a3b8; padding: 20px;">No rooms registered inside the catalogue database system.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <p class="version-badge">STRICT ADMIN CONTROL</p>
</body>
</html>