<?php
// =====================================================
// SECURE VERSION - Booking Management (CRUD)
// FIXES: Prepared Statements, Input Validation, CSRF, Double Booking Prevention
// CURRENCY UPDATE: Prices converted to MYR - SINGLE 220, DOUBLE 400, SUITE 860, PRESIDENTIAL 3500.
// Room type is displayed in CAPITAL LETTERS.
// =====================================================
require_once 'config.php';

// Proper authentication check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = '';
$message_type = '';
$user_id = $_SESSION['user_id'];
$booking_success_redirect = false; // Penanda untuk cetusan modal kejayaan

// HANDLE CREATE/UPDATE
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // SECURITY FIX: Validate CSRF tokens upon booking submission
    if (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = "Security validation signature token missing or invalid.";
        $message_type = 'error';
    } else {
        $room_id = filter_var($_POST['room_id'] ?? '', FILTER_VALIDATE_INT);
        $check_in = sanitize($_POST['check_in'] ?? '');
        $check_out = sanitize($_POST['check_out'] ?? '');
        $edit_id = filter_var($_POST['edit_id'] ?? '', FILTER_VALIDATE_INT);

        $errors = [];

        if (!$room_id) {
            $errors[] = "Please select a valid room from our luxury catalogue collection below.";
        }

        if (!validateDate($check_in)) {
            $errors[] = "Invalid check-in date layout selection.";
        }

        if (!validateDate($check_out)) {
            $errors[] = "Invalid check-out date layout selection.";
        }

        if (validateDate($check_in) && validateDate($check_out)) {
            if (strtotime($check_out) <= strtotime($check_in)) {
                $errors[] = "Check-out date must be scheduled after your designated check-in date.";
            }

            if (strtotime($check_in) < strtotime('today')) {
                $errors[] = "Check-in date cannot be assigned in the past.";
            }
        }

        if (empty($errors)) {
            try {
                if ($edit_id) {
                    $stmt = $pdo->prepare(
                        "UPDATE bookings SET room_id = ?, check_in = ?, check_out = ?
                         WHERE id = ? AND user_id = ?"
                    );
                    $stmt->execute([$room_id, $check_in, $check_out, $edit_id, $user_id]);
                    $message = "Booking updated successfully.";
                    $message_type = 'success';
                } else {
                    // SECURITY FIX: Double booking protection checking active dates
                    $stmt = $pdo->prepare(
                        "SELECT id FROM bookings
                         WHERE room_id = ? 
                         AND status != 'cancelled'
                         AND ((check_in BETWEEN ? AND ?) OR (check_out BETWEEN ? AND ?)
                         OR (check_in <= ? AND check_out >= ?))"
                    );
                    $stmt->execute([
                        $room_id,
                        $check_in, $check_out,
                        $check_in, $check_out,
                        $check_in, $check_out
                    ]);

                    if ($stmt->rowCount() > 0) {
                        $message = "This specific suite/room is already reserved for those active dates.";
                        $message_type = 'error';
                    } else {
                        $stmt = $pdo->prepare(
                            "INSERT INTO bookings (user_id, room_id, check_in, check_out, status)
                             VALUES (?, ?, ?, ?, 'confirmed')"
                        );
                        
                        if ($stmt->execute([$user_id, $room_id, $check_in, $check_out])) {
                            $message = "Booking created successfully.";
                            $message_type = 'success';
                            // Mengaktifkan modal kejayaan & proses auto-redirect
                            $booking_success_redirect = true;
                        }
                    }
                }
            } catch (PDOException $e) {
                error_log("Booking error: " . $e->getMessage());
                $message = "An unexpected exception database error occurred.";
                $message_type = 'error';
            }
        } else {
            $message = implode("<br>", $errors);
            $message_type = 'error';
        }
    }
}

// GET BOOKING FOR EDITING
$edit_booking = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);

    if ($id) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM bookings WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);
            $edit_booking = $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Get booking error: " . $e->getMessage());
        }
    }
}

// Fetch ALL available catalog rooms
try {
    $stmt = $pdo->query("SELECT * FROM rooms WHERE is_available = 1 ORDER BY room_number");
    $rooms = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Fetch rooms error: " . $e->getMessage());
    $rooms = [];
}

// MOCK SEEDER FALLBACK DATA IF TABLES EMPTY
if (empty($rooms)) {
    $room_types = ['single', 'double', 'suite', 'presidential'];
    $images_map = [
        'single' => ['s1.jpg', 's2.jpg', 's3.jpg'],
        'double' => ['d1.jpg', 'd2.jpg', 'd3.jpg'],
        'suite' => ['su1.jpg', 'su2.jpg', 'su3.jpg'],
        'presidential' => ['p1.jpg', 'p2.jpg', 'p3.jpg', 'p4.jpg']
    ];
    // CURRENCY UPDATE: Prices now in MYR (Malaysian Ringgit)
    $prices = ['single' => 220.00, 'double' => 400.00, 'suite' => 860.00, 'presidential' => 3500.00];
    $facilities_list = [
        'single' => ['🚿 Premium Shower', '🛏️ 1 Single Bed', '☕ Coffee Machine', '📶 High Speed Wi-Fi'],
        'double' => ['🌊 Sea View Lounge', '🛏️ 1 King Bed or 2 Twins', '🚿 Double Shower Set', '🧸 Playground Access'],
        'suite' => ['🌊 Panoramic Sea View', '🛏️ 1 Super King Bed', '🧸 Private Playground', '🚿 Jacuzzi & Rain Shower'],
        'presidential' => ['🌊 Private Ocean Balcony', '🛏️ 2 Grand King Beds', '🧸 Indoor Kids Playground', '🚿 Luxury Spa Bath & Jet Shower']
    ];

    for ($i = 1; $i <= 50; $i++) {
        $type = $room_types[($i - 1) % 4];
        $img_arr = $images_map[$type];
        $selected_img = $img_arr[($i - 1) % count($img_arr)];
        
        $rooms[] = [
            'id' => $i,
            'room_number' => str_pad($i, 3, '0', STR_PAD_LEFT),
            'room_type' => $type,
            'price' => $prices[$type],
            'image_url' => $selected_img,
            'facilities' => implode(', ', $facilities_list[$type]),
            'is_available' => 1
        ];
    }
}

$csrf_token = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings - Secure Version</title>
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

        /* CONTAINER PATTERNS STYLES RESET */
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
            margin-bottom: 40px !important;
        }

        form, .crud-form, .form-container, main, section, fieldset, .crud-section {
            background: transparent !important; background-color: transparent !important; border: none !important; box-shadow: none !important; padding: 0 !important; margin: 0 !important; width: 100% !important; max-width: 100% !important;
        }

        .container h1 { font-size: 2rem !important; margin-top: 0 !important; margin-bottom: 10px !important; color: #ffffff !important; font-weight: 700 !important; }
        .container p.subtitle { color: #94a3b8 !important; margin-bottom: 35px !important; }

        .crud-section h2 { font-size: 1.4rem !important; color: #ffffff !important; border-bottom: 1px solid rgba(255, 255, 255, 0.15) !important; padding-bottom: 10px !important; margin-bottom: 25px !important; margin-top: 30px !important; font-weight: 600 !important; }

        .form-row { display: flex; gap: 20px; margin-bottom: 25px; flex-wrap: wrap; }
        .form-group { display: flex; flex-direction: column; flex: 1; min-width: 200px; }

        .step-heading, .form-group label, form label { font-size: 0.85rem !important; color: #cbd5e1 !important; margin-bottom: 10px !important; font-weight: 600 !important; text-transform: uppercase !important; letter-spacing: 0.5px !important; display: block !important; }

        .form-group input, .form-group select { background: rgba(15, 23, 42, 0.6) !important; border: 1px solid rgba(255, 255, 255, 0.15) !important; padding: 12px 16px !important; color: #ffffff !important; border-radius: 8px !important; font-size: 0.95rem !important; outline: none !important; }
        .form-group input:focus, .form-group select:focus { border-color: #38bdf8 !important; }

        .center-btn-container { display: flex; justify-content: center; align-items: center; gap: 15px; margin-top: 30px; width: 100%; }

        .btn {
            background-color: #0284c7 !important; color: #ffffff !important; border: none !important; padding: 14px 40px !important; font-size: 1rem !important; font-weight: 600 !important; border-radius: 8px !important; cursor: pointer !important; transition: all 0.2s ease !important; text-decoration: none !important; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3) !important;
        }
        .btn:hover { background-color: #0369a1 !important; transform: translateY(-1px) !important; }
        .btn-secondary { background-color: rgba(255, 255, 255, 0.1) !important; color: #e2e8f0 !important; box-shadow: none !important; }

        .hotel-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 25px; margin-bottom: 30px; max-height: 500px; overflow-y: auto; border: 1px solid rgba(255, 255, 255, 0.08) !important; border-radius: 12px !important; padding: 20px !important; background: rgba(15, 23, 42, 0.4) !important;
        }
        .hotel-grid::-webkit-scrollbar { width: 6px; }
        .hotel-grid::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.2); border-radius: 10px; }

        .room-card { background: rgba(15, 23, 42, 0.6) !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; border-radius: 12px !important; overflow: hidden; display: flex; flex-direction: column; }
        .room-img-container { width: 100%; height: 190px; overflow: hidden; position: relative; background: #0f172a; }
        .room-img-container img { width: 100%; height: 100%; object-fit: cover; }
        .room-badge { position: absolute; top: 12px; right: 12px; background: rgba(15, 23, 42, 0.8); padding: 4px 10px; border-radius: 6px; font-size: 0.75rem; color: #38bdf8; }

        .room-details { padding: 18px; display: flex; flex-direction: column; flex-grow: 1; }
        .room-title-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
        .room-title { font-size: 1.1rem; font-weight: 700; color: #ffffff !important; }
        .room-price { color: #34d399 !important; font-weight: 700; font-size: 1.1rem; }
        .room-facilities { font-size: 0.85rem; color: #94a3b8 !important; margin-bottom: 18px; line-height: 1.5; }

        .room-select-option { display: flex; align-items: center; gap: 10px; background: rgba(255, 255, 255, 0.05) !important; padding: 10px !important; border-radius: 6px !important; color: #ffffff !important; }
        .room-card.selected-active { border-color: #38bdf8 !important; box-shadow: 0 0 15px rgba(56, 189, 248, 0.2) !important; }

        .message.success { background-color: rgba(16, 185, 129, 0.15) !important; border: 1px solid #10b981 !important; color: #34d399 !important; }
        .message.error { background-color: rgba(239, 68, 68, 0.15) !important; border: 1px solid #ef4444 !important; color: #f87171 !important; }

        .version-badge { position: fixed; left: 20px; bottom: 20px; z-index: 999; background-color: #d1fae5 !important; color: #065f46 !important; font-weight: 600; padding: 6px 14px; border-radius: 30px; }

        /* MODAL BOX CUSTOM STYLES (CONFIRMATION & SUCCESS) */
        .custom-modal {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.6); backdrop-filter: blur(8px); -webkit-backdrop-filter: blur(8px);
            z-index: 2000; justify-content: center; align-items: center; padding: 20px; box-sizing: border-box;
        }
        .modal-content {
            background: #1e293b !important; border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px; padding: 30px; max-width: 450px; width: 100%;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); color: #ffffff; text-align: center;
        }
        .modal-title { font-size: 1.35rem; font-weight: 700; margin-bottom: 15px; font-family: 'Plus Jakarta Sans', sans-serif; }
        .modal-text { color: #94a3b8; font-size: 0.95rem; margin-bottom: 25px; line-height: 1.5; }
        
        .auth-container {
            background: rgba(255, 255, 255, 0.05); padding: 12px 15px; border-radius: 8px;
            margin-bottom: 25px; display: flex; align-items: center; gap: 10px; text-align: left;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .auth-container input[type="checkbox"] { transform: scale(1.2); cursor: pointer; }
        .auth-container label { font-size: 0.85rem !important; color: #e2e8f0 !important; cursor: pointer; margin: 0 !important; text-transform: none !important; letter-spacing: 0px !important; }
        
        .modal-buttons { display: flex; gap: 12px; justify-content: center; }
        .btn-confirm { background-color: #10b981 !important; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important; }
        .btn-confirm:disabled { background-color: #475569 !important; opacity: 0.6; cursor: not-allowed; box-shadow: none !important; }
        
        .modal-success-content { border-color: #10b981; }
        .success-icon-box {
            width: 60px; height: 60px; background: rgba(16, 185, 129, 0.15); border: 2px solid #10b981;
            border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;
            color: #34d399; font-size: 1.8rem; font-weight: bold;
        }
    </style>
</head>
<body>

    <nav class="main-nav">
        <div class="nav-logo">Hotel Booking System</div>
        <div class="nav-links">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="bookings.php" class="nav-link active">Booking Now</a>
            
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
        <h1>Hotel Reservation Center</h1>
        <p class="subtitle">Securely select rooms, modify schedules, and manage premium properties instantly.</p>

        <?php if ($message): ?>
            <div class="message <?php echo htmlspecialchars($message_type, ENT_QUOTES, 'UTF-8'); ?>"><?php echo $message; /* $message only ever contains fixed server-defined strings joined by implode(), never raw user input, so it is safe to render its <br> tags */ ?></div>
        <?php endif; ?>

        <div class="crud-section">
            <h2><?php echo $edit_booking ? 'Modify Your Reservation' : 'Select & Register a Room'; ?></h2>
            
            <form method="POST" action="" class="crud-form" id="bookingForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="edit_id" value="<?php echo $edit_booking['id'] ?? ''; ?>">

                <span class="step-heading">Step 1: Choose Your Desired Dates First</span>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Check In Date</label>
                        <input type="date" name="check_in" id="check_in" required
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($edit_booking['check_in'] ?? ''); ?>"
                               onchange="fetchAvailableRooms()">
                    </div>
                    <div class="form-group">
                        <label>Check Out Date</label>
                        <input type="date" name="check_out" id="check_out" required
                               min="<?php echo date('Y-m-d'); ?>"
                               value="<?php echo htmlspecialchars($edit_booking['check_out'] ?? ''); ?>"
                               onchange="fetchAvailableRooms()">
                    </div>
                </div>

                <span class="step-heading">Step 2: Select an Available Room</span>
                
                <div class="hotel-grid" id="hotelGrid">
                    <?php foreach ($rooms as $room): 
                        $roomTypeLower = strtolower($room['room_type']);
                        $imgFile = $room['image_url'] ?? (($roomTypeLower == 'single') ? 's1.jpg' : (($roomTypeLower == 'double') ? 'd1.jpg' : (($roomTypeLower == 'suite') ? 'su1.jpg' : 'p1.jpg')));
                        $facilitiesText = $room['facilities'] ?? '🌊 Panoramic Sea View, 🚿 Luxury Shower Access, 🛏️ Premium Bed Setup, 🧸 Playground Access Included.';
                        $isSelected = ($edit_booking['room_id'] ?? '') == $room['id'];
                    ?>
                        <div class="room-card <?php echo $isSelected ? 'selected-active' : ''; ?>" id="card_<?php echo $room['id']; ?>" data-room-id="<?php echo $room['id']; ?>">
                            <div class="room-img-container">
                                <img src="<?php echo htmlspecialchars($imgFile); ?>" alt="Room Image Mockup">
                                <span class="room-badge">Room <?php echo htmlspecialchars($room['room_number']); ?></span>
                            </div>
                            <div class="room-details">
                                <div class="room-title-row">
                                    <span class="room-title"><?php echo htmlspecialchars(strtoupper($room['room_type'])); ?></span>
                                    <span class="room-price">MYR <?php echo number_format($room['price'], 2); ?><small style="font-size:0.7rem; color:#94a3b8;">/night</small></span>
                                </div>
                                <div class="room-facilities">
                                    <?php echo htmlspecialchars($facilitiesText); ?>
                                </div>
                                <label class="room-select-option">
                                    <input type="radio" name="room_id" value="<?php echo $room['id']; ?>" required 
                                           <?php echo $isSelected ? 'checked' : ''; ?>
                                           onclick="highlightCard(<?php echo $room['id']; ?>)">
                                    <span>Select Room No. <?php echo htmlspecialchars($room['room_number']); ?></span>
                                </label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="center-btn-container">
                    <button type="submit" class="btn">
                        <?php echo $edit_booking ? 'Update Reservation Details' : 'Booking Now'; ?>
                    </button>
                    <?php if ($edit_booking): ?>
                        <a href="bookings.php" class="btn btn-secondary">Cancel Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div id="confirmModal" class="custom-modal">
        <div class="modal-content">
            <div class="modal-title">Confirm Your Booking</div>
            <p class="modal-text">Are you sure you want to book this room for the selected dates? Please review your selection before authorization.</p>
            
            <div class="auth-container">
                <input type="checkbox" id="authPaymentCheckbox" onchange="togglePayButton()">
                <label for="authPaymentCheckbox">I confirm booking and authorize payment</label>
            </div>
            
            <div class="modal-buttons">
                <button type="button" class="btn btn-secondary" onclick="closeConfirmModal()" style="padding: 10px 24px !important; font-size: 0.9rem !important;">Cancel</button>
                <button type="button" id="confirmPayBtn" class="btn btn-confirm" disabled onclick="submitTargetForm()" style="padding: 10px 24px !important; font-size: 0.9rem !important;">Confirm and Pay</button>
            </div>
        </div>
    </div>

    <div id="successModal" class="custom-modal">
        <div class="modal-content modal-success-content">
            <div class="success-icon-box">✓</div>
            <div class="modal-title" style="color: #34d399;">Booking Successful!</div>
            <p class="modal-text">Your luxury reservation has been securely saved in our database.<br><br><span style="color: #38bdf8; font-weight: 600;">Redirecting to Dashboard...</span></p>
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

        function highlightCard(selectedId) {
            document.querySelectorAll('.room-card').forEach(card => {
                card.classList.remove('selected-active');
            });
            const activeCard = document.getElementById('card_' + selectedId);
            if (activeCard) {
                activeCard.classList.add('selected-active');
            }
        }

        function fetchAvailableRooms() {
            const checkIn = document.getElementById('check_in').value;
            const checkOut = document.getElementById('check_out').value;

            if (!checkIn || !checkOut || new Date(checkOut) <= new Date(checkIn)) {
                return;
            }

            fetch(`check_availability.php?check_in=${checkIn}&check_out=${checkOut}`)
                .then(response => response.json())
                .then(bookedRoomIds => {
                    if (bookedRoomIds.error) {
                        console.error(bookedRoomIds.error);
                        return;
                    }

                    document.querySelectorAll('.room-card').forEach(card => {
                        const roomId = parseInt(card.getAttribute('data-room-id'));

                        if (bookedRoomIds.includes(roomId)) {
                            card.style.display = 'none';
                            const radioBtn = card.querySelector('input[type="radio"]');
                            if (radioBtn && radioBtn.checked) {
                                radioBtn.checked = false;
                                card.classList.remove('selected-active');
                            }
                        } else {
                            card.style.display = 'flex';
                        }
                    });
                })
                .catch(error => console.error('Error fetching room availability:', error));
        }

        // CONTROL LOGIC FOR NEW WORKFLOW
        function openConfirmModal() {
            document.getElementById('confirmModal').style.display = 'flex';
        }

        function closeConfirmModal() {
            document.getElementById('confirmModal').style.display = 'none';
            document.getElementById('authPaymentCheckbox').checked = false;
            document.getElementById('confirmPayBtn').disabled = true;
        }

        function togglePayButton() {
            const checkbox = document.getElementById('authPaymentCheckbox');
            const payBtn = document.getElementById('confirmPayBtn');
            payBtn.disabled = !checkbox.checked;
        }

        function submitTargetForm() {
            document.getElementById('confirmModal').style.display = 'none';
            document.getElementById('bookingForm').submit();
        }

        function showSuccessAndRedirect() {
            const successModal = document.getElementById('successModal');
            if (successModal) {
                successModal.style.display = 'flex';
                setTimeout(function() {
                    window.location.href = 'dashboard.php';
                }, 3000);
            }
        }

        document.addEventListener("DOMContentLoaded", function() {
            fetchAvailableRooms();

            // 1. Intercept Form Submission for Creating New Booking
            const bookingForm = document.getElementById('bookingForm');
            bookingForm.addEventListener('submit', function(e) {
                const submitBtn = bookingForm.querySelector('button[type="submit"]');
                // Hanya pintas jika operasi ialah tempahan baru (bukan ubah suai / edit)
                if (submitBtn && submitBtn.innerText.trim() === "Booking Now") {
                    e.preventDefault();
                    openConfirmModal();
                }
            });

            // 2. Trigger Success Alert & Auto-Redirect if Session/DB transaction succeeded
            <?php if ($booking_success_redirect === true): ?>
                showSuccessAndRedirect();
            <?php endif; ?>
        });
    </script>
</body>
</html>