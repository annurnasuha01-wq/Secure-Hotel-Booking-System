# 🏨 Hotel Booking System (Secure Version)

A web-based hotel reservation system built with **PHP**, **MySQL (PDO)** and **vanilla JavaScript**, designed to demonstrate how common web vulnerabilities can be prevented using secure coding practices.

Customers can register, check room availability in real time, and book, modify or cancel reservations. Administrators can manage the room catalogue. Every feature is written with security in mind and maps to the **OWASP Top 10**.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-PDO-4479A1?logo=mysql&logoColor=white)
![Security](https://img.shields.io/badge/Focus-Web%20Security-success)
![Status](https://img.shields.io/badge/Version-Secure-brightgreen)

---

## 📑 Table of Contents

1. [Features](#-features)
2. [Security Features](#-security-features)
3. [Attacks Mitigated](#-attacks-mitigated)
4. [Tech Stack](#-tech-stack)
5. [Project Structure](#-project-structure)
6. [Installation](#-installation)
7. [Database Schema](#-database-schema)
8. [Usage](#-usage)
9. [Business Rules](#-business-rules)
10. [Production Checklist](#-production-checklist)
11. [Screenshots](#-screenshots)
12. [Author](#-author)
13. [License](#-license)

---

## ✨ Features

### 👤 Customer
- Register and log in securely
- Pick check-in / check-out dates and see **which rooms are available instantly** (AJAX, no page reload)
- Browse rooms with image, room number, type and price per night
- Book a room with a confirmation step
- Modify an existing reservation
- Cancel a booking (with a confirmation checkbox and a cancellation policy)
- Delete past booking history permanently
- View profile details and a full booking ledger on the dashboard

### 🛠️ Administrator
- Role-based access to the room management page
- Add, edit and delete rooms
- Upload room images (jpg, jpeg, png, webp)
- Switch a room between **available** and **unavailable**

### 🛏️ Room Types and Pricing

| Room Type    | Price per Night (MYR) |
|--------------|-----------------------|
| Single       | 220                   |
| Double       | 400                   |
| Suite        | 860                   |
| Presidential | 3,500                 |

---

## 🛡️ Security Features

| Area | Implementation | File |
|------|----------------|------|
| **SQL Injection** | PDO prepared statements everywhere, with `ATTR_EMULATE_PREPARES => false` | all files |
| **Password storage** | `password_hash()` and `password_verify()` (bcrypt) | `register.php`, `login.php` |
| **Strong passwords** | Minimum 8 characters with uppercase, lowercase, number and symbol (server and client side) | `register.php` |
| **XSS** | Output encoding with `htmlspecialchars()` at every echo point | all pages |
| **CSRF** | Random 256-bit token per session, checked with `hash_equals()` on every POST | `config.php` |
| **Brute-force protection** | 5 failed logins trigger a 60-second lockout | `config.php`, `login.php` |
| **User enumeration** | Generic error message and constant-time style hash check | `login.php` |
| **Session fixation** | `session_regenerate_id(true)` on login and every 5 minutes, `use_strict_mode` on | `config.php`, `login.php` |
| **Session cookie hardening** | `HttpOnly`, `SameSite=Strict`, cookies only (no session ID in URL) | `config.php` |
| **Broken access control** | Role is read only from the database and checked on every admin request | `index.php`, `rooms.php` |
| **IDOR protection** | Booking queries always include `AND user_id = ?` | `dashboard.php`, `bookings.php` |
| **Safe logout** | Logout needs a POST request with a CSRF token (a GET link cannot log the user out) | `logout.php` |
| **Double booking prevention** | Server-side overlap check before insert or update | `bookings.php` |
| **Error handling** | Errors are logged to a file, never shown to users | `config.php` |
| **Security headers** | CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, Referrer-Policy | `config.php` |
| **Input validation** | Email, date format, date order, integer IDs, price and phone length | `config.php`, `register.php`, `bookings.php` |

---

## 🎯 Attacks Mitigated

| # | Attack | How it is prevented |
|---|--------|---------------------|
| 1 | **SQL Injection** (e.g. `' OR 1=1#`) | Prepared statements treat input only as data, never as SQL code |
| 2 | **Stored XSS** | All stored data is encoded with `htmlspecialchars()` when displayed |
| 3 | **Reflected XSS** | All messages and request values are encoded on output, plus a CSP header |
| 4 | **Broken Access Control** | Server-side session role check on every protected page, no client-controlled role |

---

## 🧰 Tech Stack

- **Backend:** PHP 8.x
- **Database:** MySQL / MariaDB (accessed with PDO)
- **Frontend:** HTML5, CSS3, vanilla JavaScript (Fetch API)
- **Fonts and icons:** Google Fonts (Plus Jakarta Sans), Font Awesome
- **Local server:** XAMPP / WAMP / Laragon (or any Apache + PHP + MySQL stack)

---

## 📂 Project Structure

```
hotel-booking-system/
├── assets/
│   └── style.css
├── logs/
│   └── error.log              # created automatically, must be writable
└── secure/                    # (or your chosen app folder)
    ├── config.php             # DB connection, session, CSRF, validation, login throttle
    ├── index.php              # Landing page and role-based redirect
    ├── register.php           # User registration
    ├── login.php              # User login
    ├── logout.php             # Logout with confirmation (POST + CSRF)
    ├── dashboard.php          # Customer dashboard: profile and booking history
    ├── bookings.php           # Create or modify a reservation
    ├── check_availability.php # AJAX endpoint (JSON) for room availability
    ├── rooms.php              # Admin only: room management
    └── uploads/               # Room images (created on first upload)
```

> `config.php` writes logs to `../logs/error.log`, so keep the `logs/` folder one level above the PHP files.

---

## 🚀 Installation

### Prerequisites
- PHP 8.0 or newer
- MySQL or MariaDB
- Apache (XAMPP, WAMP or Laragon is fine)

### Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/<your-username>/<your-repo-name>.git
   ```

2. **Move the project** into your web server folder, for example `C:/xampp/htdocs/`.

3. **Create the database** named `hotel_reservation_db` and run the SQL in [Database Schema](#-database-schema).

4. **Create the logs folder** and make sure PHP can write to it:
   ```bash
   mkdir logs
   ```

5. **Check the database settings** in `config.php`:
   ```php
   $db_host = 'localhost';
   $db_name = 'hotel_reservation_db';
   $db_user = 'root';
   $db_pass = '';
   ```

6. **Start Apache and MySQL**, then open:
   ```
   http://localhost/hotel-booking-system/secure/
   ```

7. **Create an admin account:** register a normal user, then promote it in the database:
   ```sql
   UPDATE users SET is_admin = 1 WHERE username = 'your_username';
   ```

---

## 🗄️ Database Schema

The project does not ship with an SQL file, so this schema is based on the columns used in the code. Adjust it if your own tables differ.

```sql
CREATE DATABASE IF NOT EXISTS hotel_reservation_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hotel_reservation_db;

CREATE TABLE users (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  username  VARCHAR(50)  NOT NULL UNIQUE,
  email     VARCHAR(100) NOT NULL UNIQUE,
  no_tel    VARCHAR(15)  NOT NULL,
  password  VARCHAR(255) NOT NULL,          -- bcrypt hash
  is_admin  TINYINT(1)   NOT NULL DEFAULT 0
);

CREATE TABLE rooms (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  room_number  VARCHAR(10) NOT NULL UNIQUE,
  room_type    VARCHAR(20) NOT NULL,        -- single, double, suite, presidential
  price        DECIMAL(10,2) NOT NULL,
  image_url    VARCHAR(255) DEFAULT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1
);

CREATE TABLE bookings (
  id        INT AUTO_INCREMENT PRIMARY KEY,
  user_id   INT NOT NULL,
  room_id   INT NOT NULL,
  check_in  DATE NOT NULL,
  check_out DATE NOT NULL,
  status    VARCHAR(20) NOT NULL DEFAULT 'confirmed',  -- confirmed, cancelled
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);
```

---

## 📖 Usage

**As a customer**
1. Register an account, then log in.
2. Go to the booking page, choose your dates, and pick from the available rooms.
3. Confirm the booking, then manage it from your dashboard.

**As an admin**
1. Log in with an admin account. You will be redirected to the room management page.
2. Add rooms, upload images, edit prices, or toggle availability.

---

## 📋 Business Rules

- Check-in cannot be in the past, and check-out must be after check-in.
- A room cannot be booked if its dates overlap with another non-cancelled booking.
- A booking **cannot be cancelled within 3 days of check-in**, and no refund applies.
- Only bookings **past their check-out date** can be permanently deleted from history.
- Both cancelling and deleting need an explicit confirmation tick.

---

## ✅ Production Checklist

This project is built for learning and local use. Before deploying it online, change the following:

- [ ] Set `'cookie_secure' => true` in `config.php` and serve the site over **HTTPS**
- [ ] Do **not** use the MySQL `root` user with an empty password. Create a limited database user
- [ ] Move `logs/` outside the web root (or block it with `.htaccess`)
- [ ] Block PHP execution inside the `uploads/` folder
- [ ] Validate uploaded images by MIME type (for example with `finfo`), not only by file extension
- [ ] Store the login lockout counter in the database or per IP, since a session-based counter can be bypassed by clearing cookies
- [ ] Consider removing `'unsafe-inline'` from the Content Security Policy by moving inline scripts and styles to separate files
- [ ] Keep PHP and MySQL updated

---

## 🖼️ Screenshots

> Add your screenshots to a `screenshots/` folder and update the links below.

| Landing Page | Login | Booking Page |
|:---:|:---:|:---:|
| ![Landing](screenshots/index.png) | ![Login](screenshots/login.png) | ![Booking](screenshots/bookings.png) |

| Dashboard | Admin Rooms |
|:---:|:---:|
| ![Dashboard](screenshots/dashboard.png) | ![Rooms](screenshots/rooms.png) |

---

## 👨‍💻 Author

**Your Name**
Computer Science (Information Security and Assurance)
GitHub: [@your-username](https://github.com/your-username)

---

## 📄 License

This project is licensed under the [MIT License](LICENSE).

> ⚠️ **Disclaimer:** This project is for educational purposes. Always test and review security controls before using any system in a real environment.
