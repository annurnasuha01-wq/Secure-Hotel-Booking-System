-- =====================================================
-- Hotel Booking System (Secure Version)
-- Database setup file for ONLINE HOSTING (MySQL / MariaDB)
--
-- HOW TO USE:
--   FOR ONLINE HOSTING (shared hosting, e.g. InfinityFree):
--   1. Create the database in your hosting control panel first.
--   2. Open phpMyAdmin, CLICK that database on the left, then
--      Import -> choose this file -> Go.
--   3. Put the database name, user and password in config.php on the host.
--   (This file has no CREATE DATABASE / USE lines because shared
--    hosting does not allow them.)
--
-- DEMO ADMIN ACCOUNT (CHANGE THE PASSWORD AFTER FIRST LOGIN):
--   username: admin
--   password: Admin@12345
-- =====================================================

-- Drop old tables (child tables first) so the file can be re-imported safely
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS users;

-- -----------------------------------------------------
-- USERS: accounts for guests and admins
-- Passwords are stored as bcrypt hashes (never plain text)
-- -----------------------------------------------------
CREATE TABLE users (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username    VARCHAR(50)  NOT NULL,
  email       VARCHAR(255) NOT NULL,
  no_tel      VARCHAR(20)  DEFAULT NULL,
  password    VARCHAR(255) NOT NULL,
  is_admin    TINYINT(1)   NOT NULL DEFAULT 0,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- ROOMS: room catalogue managed by the admin
-- room_type values used by the system:
--   single, double, suite, presidential
-- -----------------------------------------------------
CREATE TABLE rooms (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  room_number   VARCHAR(20)  NOT NULL,
  room_type     VARCHAR(20)  NOT NULL,
  price         DECIMAL(10,2) NOT NULL,
  is_available  TINYINT(1)   NOT NULL DEFAULT 1,
  image_url     VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rooms_number (room_number)
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- BOOKINGS: reservations made by users
-- status values used by the system: confirmed, cancelled
-- -----------------------------------------------------
CREATE TABLE bookings (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id     INT UNSIGNED NOT NULL,
  room_id     INT UNSIGNED NOT NULL,
  check_in    DATE         NOT NULL,
  check_out   DATE         NOT NULL,
  status      VARCHAR(20)  NOT NULL DEFAULT 'confirmed',
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_user (user_id),
  KEY idx_bookings_room_dates (room_id, check_in, check_out),
  CONSTRAINT fk_bookings_user
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_room
    FOREIGN KEY (room_id) REFERENCES rooms (id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- SAMPLE DATA
-- -----------------------------------------------------

-- Demo admin (password: Admin@12345) - change it after first login!
INSERT INTO users (username, email, no_tel, password, is_admin) VALUES
('admin', 'admin@example.com', '0123456789',
 '$2y$10$fFkytl2cOd1o.GljeFpD0O6KpUtfxdFA1F9FckqFpYVkJSyzpM31.', 1);

-- Sample rooms (image_url empty = system uses its default room photo)
INSERT INTO rooms (room_number, room_type, price, is_available, image_url) VALUES
('101', 'single',       120.00, 1, NULL),
('202', 'double',       220.00, 1, NULL),
('303', 'suite',        450.00, 1, NULL),
('402', 'single',       220.00, 1, NULL),
('404', 'presidential', 950.00, 1, NULL);
