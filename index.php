<?php
// =====================================================
// SECURE VERSION - Main Entry Point
// =====================================================
require_once 'config.php';

// FIXED (Attack #4 - Broken Access Control):
// Routing decisions are made ONLY from the server-side session value
// $_SESSION['is_admin'], which is set exclusively by login.php after
// reading the trusted database column. There is no URL parameter,
// cookie value, hidden form field, or client-supplied input that can
// influence which page a user lands on or what role they are granted.
// A normal user cannot make themselves "become admin" simply by typing
// rooms.php (or any other admin URL) into the address bar — each
// admin-only page (see rooms.php) independently re-checks
// $_SESSION['is_admin'] === true on every single request.
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
        header("Location: rooms.php");
    } else {
        header("Location: dashboard.php");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hotel Booking System - Secure Version</title>
    <link rel="stylesheet" href="../assets/style.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        /* Base Setup & Background */
        body {
            background-image: url('websec1.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            margin: 0;
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif; /* Mengubah Font seluruh halaman */
        }

        /* Container Utama */
        .container {
            background-color: rgba(30, 41, 59, 0.45) !important; /* Abu-abu gelap transparan mewah */
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            padding: 40px;
            max-width: 650px;
            width: 100%;
            position: relative;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            box-sizing: border-box;
        }

        /* 1. Mengubah font tajuk utama */
        .container h1 {
            color: #ffffff;
            font-family: "Copperplate", "Papyrus", fantasy;
            font-weight: 700;
            text-align: center;
            margin-top: 10px;
            letter-spacing: -0.5px;
        }

        /* 2. Reka bentuk butang Login dan Register */
        .auth-links {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 20px 0;
        }

        .btn {
            display: inline-block;
            padding: 10px 24px;
            background-color: #0a0b0c; /* Warna default tombol (Biru) */
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.2s ease, transform 0.1s ease;
            text-align: center;
        }

        .btn:hover {
            background-color: #3d4047; /* Warna saat cursor di atas tombol */
        }

        /* KETIKA TOMBOL DIKLIK (ACTIVE STATE) - BERUBAH MENJADI SOFT GREY */
        .btn:active {
            background-color: #b5b5b5 !important; 
            border-color: #b5b5b5 !important;
            transform: scale(0.98); /* Efek sedikit mengecil saat ditekan */
        }

        .version-badge {
            background-color: #d1fae5 !important;
            color: #065f46 !important;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 30px;
            font-size: 0.75rem;
            display: inline-block;
        }

        /* Label "Secure Version" */
        .features {
            background: rgba(255, 255, 255, 0.85) !important;
            backdrop-filter: blur(4px);
            border-radius: 12px;
            padding: 24px;
            margin: 30px 0;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        /* Tajuk bahagian Security Features */
        .features h2 {
            color: #0f172a !important; 
            font-size: 1.25rem;
            font-weight: 700;
            margin-top: 0;
            margin-bottom: 16px;
            letter-spacing: -0.3px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .features ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        /* Teks List Menjadi Hitam dan Memiliki Spacing yang Rapi */
        .features li {
            color: #1e293b !important; /* Warna hitam elegan (slate-800) */
            font-weight: 500;
            font-size: 0.95rem;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.06);
            transition: transform 0.2s ease;
        }

        .features li:last-child {
            border-bottom: none;
        }

/************************************************
 Memberikan warna hijau pada simbol ✓
 supaya lebih jelas dilihat.
************************************************/
        .features li::first-letter {
            color: #10b981;
            font-weight: 700;
        }

        /* Info Box */
        .info {
            background-color: rgba(14, 165, 233, 0.15) !important;
            color: #e0f2fe !important;
            border: 1px solid rgba(14, 165, 233, 0.3);
            border-radius: 8px;
            padding: 14px 18px;
            font-size: 0.9rem;
            line-height: 1.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <p class="version-badge secure">SECURE VERSION</p>
        <h1>Hotel Booking System</h1>

        <div class="auth-links">
            <a href="login.php" class="btn">Login</a>
            <a href="register.php" class="btn">Register</a>
        </div>

        <div class="features">
<h2>🛡️ Security Features</h2>
<ul>
    <li>✓ Attack 1 — SQL Injection </li>
    <li>✓ Attack 2 — Stored XSS</li>
    <li>✓ Attack 3 — Reflected XSS</li>
    <li>✓ Attack 4 — Broken Access Control</li>
</ul>
        </div>

        <div class="info">
            <strong>INFO:</strong> This version implements security best practices
            to protect against common web vulnerabilities.
        </div>
    </div>
</body>
</html>