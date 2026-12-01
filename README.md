# 🏨 Hotel Booking System (Secure Version)

A web-based hotel reservation system built with **PHP** and **MySQL**, designed with security as the main focus. The project shows how common web attacks can be prevented using secure coding practices.

> Final Year Project | Cybersecurity-focused web development

![Home page](screenshots/index.png)

---

## 📌 About the Project

This system lets users register, log in, check room availability, book hotel rooms and manage their bookings. Admins have a separate area to manage the room catalogue.

The main goal is to build a **secure version** of a hotel booking system and protect it against four common web vulnerabilities (listed below).

---

## ✨ Features

**For users**

- Register and log in with a secure account
- Pick check-in and check-out dates, then see which rooms are free (live check with AJAX)
- Choose from four room categories: Single, Double, Suite and Presidential
- Edit an existing booking
- Personal dashboard with profile details and a full booking history
- Cancel a booking (not allowed within 3 days of check-in)
- Delete old booking history (only after the check-out date has passed)
- Log out with a confirmation step

**For admins**

- Admin-only room management page
- Add, edit and delete rooms (room number, category, price in MYR per night)
- Upload a room image (JPG, PNG or WEBP)
- Turn a room on or off (active / available)
- See live room status (vacant or booked) in one inventory table

**Other highlights**

- Password strength indicator and show / hide password button
- Modern, responsive glass-style user interface

---

## 🖼️ Screenshots

### Login and Registration

| Login                                | Register                                   |
| ------------------------------------ | ------------------------------------------ |
| ![Login page](screenshots/login.png) | ![Register page](screenshots/register.png) |

### User Pages

**Booking page**: choose dates first, then select an available room.

![Booking page](screenshots/booking.png)

**User dashboard**: profile details and booking history with cancel option.

![User dashboard](screenshots/dashboard.png)

### Admin Page

**Room management**: add, edit, delete and monitor rooms.

![Room management](screenshots/room-management.png)

---

## 🛡️ Security Features

The system defends against four attacks:

| #   | Attack                    | How It Is Prevented                                                                                                                                                        |
| --- | ------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 1   | **SQL Injection**         | PDO prepared statements with bound parameters, emulated prepares turned off, generic login error messages, login lockout after repeated failed attempts                    |
| 2   | **Stored XSS**            | Output encoding with `htmlspecialchars()` on every page where data is displayed, plus a Content Security Policy header                                                     |
| 3   | **Reflected XSS**         | All messages and user-related output are escaped before display, input is trimmed and validated                                                                            |
| 4   | **Broken Access Control** | Role (`is_admin`) is stored in the server session and checked on every request; admin pages cannot be opened by normal users, and users can only change their own bookings |

### Additional protections

- **Password hashing**: passwords are stored with `password_hash()` and checked with `password_verify()`
- **Strong password policy**: minimum 8 characters with uppercase, lowercase, number and symbol
- **CSRF protection**: random token on every form (login, register, logout, booking, room management)
- **Secure sessions**: `HttpOnly` cookies, `SameSite=Strict`, strict mode, cookies only (no session ID in URL)
- **Session fixation protection**: session ID is regenerated on login and every 5 minutes
- **Brute-force throttling**: 5 failed logins lock the login for 60 seconds
- **User enumeration protection**: same error message for wrong username or wrong password, and the password check always runs to keep response time similar
- **Double booking protection**: the system checks date overlaps before saving a booking
- **Booking date validation**: dates must be valid, check-out must be after check-in, and check-in cannot be in the past
- **Safe image upload**: only JPG, PNG and WEBP are accepted, and files are renamed with a random unique name
- **Safe error handling**: errors are written to a log file and never shown to the user
- **Security HTTP headers**: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Content-Security-Policy`
- **Safe logout**: logout needs a POST request with a CSRF token, so a malicious link cannot log a user out

---

## 🧰 Tech Stack

| Area          | Technology                              |
| ------------- | --------------------------------------- |
| Backend       | PHP (PDO)                               |
| Database      | MySQL                                   |
| Frontend      | HTML, CSS, JavaScript                   |
| Data exchange | AJAX with JSON                          |
| Local server  | XAMPP / WAMP / any Apache + MySQL setup |

---

## 📂 Main Files

| File                     | Purpose                                                                                    |
| ------------------------ | ------------------------------------------------------------------------------------------ |
| `config.php`             | Database connection, secure session setup, CSRF functions, validation and login throttling |
| `index.php`              | Landing page and role-based redirect                                                       |
| `register.php`           | User registration with validation and password hashing                                     |
| `login.php`              | Secure login                                                                               |
| `logout.php`             | Logout with confirmation                                                                   |
| `dashboard.php`          | User profile, booking history, cancel and delete-history actions                           |
| `bookings.php`           | Create and edit bookings, with room selection and double booking check                     |
| `rooms.php`              | Admin-only room management (add, edit, delete, image upload, availability)                 |
| `database.sql`           | Database structure and sample data (import this first)                                     |
| `check_availability.php` | JSON endpoint that returns the rooms already booked for the chosen dates                   |

---

## 🚀 How to Run Locally

1. **Install** XAMPP (or any Apache + PHP + MySQL stack).
2. **Copy** the project folder into `htdocs`.
3. **Import** `database.sql` in phpMyAdmin (Import → choose file → Go). It creates the database `hotel_reservation_db`, the tables `users`, `rooms` and `bookings`, and some sample rooms.
   Demo admin login: `admin` / `Admin@12345` (change this password after the first login).
4. **Create** a `logs` folder (one level above the project files) so errors can be saved to `logs/error.log`.
5. **Check** the database settings in `config.php`.
6. **Open** `http://localhost/<your-folder>/index.php` in your browser.

---

## 🔮 Future Improvements

Before going live (production), I plan to:

- Turn on `cookie_secure` and use HTTPS
- Use a dedicated MySQL user with limited rights instead of `root`
- Move database credentials into environment variables
- Check the real file content (MIME type) of uploaded images, not only the file extension
- Store login attempts in the database (per IP / account) instead of only in the session
- Remove `unsafe-inline` from the Content Security Policy

---

## 🎯 What I Learned

- Writing secure PHP using prepared statements and output encoding
- Understanding and preventing SQLi, XSS (stored and reflected) and broken access control
- Managing sessions, CSRF tokens and password storage safely
- Building business rules such as double booking checks and cancellation policy
- Applying defense in depth (more than one layer of protection)

---

## 👨‍💻 Author

Developed by **Annur Nasuha** as a Final Year Project.

## GitHub: [@annurnasuha01-wq](https://github.com/annurnasuha01-wq)

© 2026 Annur Nasuha. All rights reserved.
This repository is shared to show the project. Please contact the author before reusing the code.
