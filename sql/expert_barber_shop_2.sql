-- =====================================================================
--  Expert Barber Shop: Online Booking and Queue Management System
--  BAIS 3331 Course Project, Milestone 1: Database Script
--  Addis Ababa University, School of Commerce, BAIS Section 3
--
--  Engine: MySQL 8 / MariaDB 10.x (InnoDB, utf8mb4)
--  How to run in phpMyAdmin (WAMP): open the Import tab, choose this file
--  and click Go. The script creates the database, 9 tables and sample data.
--  It can be run again at any time: it drops and recreates the tables.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS expert_barber_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE expert_barber_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS appointment_services;
DROP TABLE IF EXISTS queue_entries;
DROP TABLE IF EXISTS blocked_times;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS barbers;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS shop_settings;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. roles: the three kinds of user (role-based access control)
-- ---------------------------------------------------------------------
CREATE TABLE roles (
  role_id      TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_name    VARCHAR(20)      NOT NULL,
  description  VARCHAR(120)     NULL,
  PRIMARY KEY (role_id),
  UNIQUE KEY uq_roles_name (role_name)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. users: every person who logs in (customers, barbers, owner)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  user_id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  role_id            TINYINT UNSIGNED NOT NULL,
  full_name          VARCHAR(100)     NOT NULL,
  phone              VARCHAR(15)      NOT NULL,
  email              VARCHAR(100)     NULL,
  password_hash      VARCHAR(255)     NOT NULL,
  preferred_language ENUM('en','am')  NOT NULL DEFAULT 'en',
  status             ENUM('active','disabled') NOT NULL DEFAULT 'active',
  created_at         TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_login         DATETIME         NULL,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_phone (phone),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id)
    REFERENCES roles (role_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_users_phone CHECK (CHAR_LENGTH(phone) BETWEEN 10 AND 13)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. barbers: profile of each user who has the barber role
--    day_off: 1 = Monday ... 7 = Sunday
-- ---------------------------------------------------------------------
CREATE TABLE barbers (
  barber_id     SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id       INT UNSIGNED      NOT NULL,
  display_name  VARCHAR(60)       NOT NULL,
  day_off       TINYINT UNSIGNED  NOT NULL,
  bio           VARCHAR(255)      NULL,
  photo_path    VARCHAR(255)      NULL,
  is_active     TINYINT(1)        NOT NULL DEFAULT 1,
  PRIMARY KEY (barber_id),
  UNIQUE KEY uq_barbers_user (user_id),
  CONSTRAINT fk_barbers_user FOREIGN KEY (user_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_barbers_dayoff CHECK (day_off BETWEEN 1 AND 7)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. services: price list (bilingual names)
-- ---------------------------------------------------------------------
CREATE TABLE services (
  service_id    SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name_en       VARCHAR(80)       NOT NULL,
  name_am       VARCHAR(80)       NULL,
  description   VARCHAR(255)      NULL,
  price         DECIMAL(8,2)      NOT NULL,
  duration_min  SMALLINT UNSIGNED NOT NULL,
  is_active     TINYINT(1)        NOT NULL DEFAULT 1,
  PRIMARY KEY (service_id),
  UNIQUE KEY uq_services_name (name_en),
  CONSTRAINT chk_services_price CHECK (price >= 0),
  CONSTRAINT chk_services_duration CHECK (duration_min BETWEEN 5 AND 300)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. appointments: one booking by one customer with one barber
-- ---------------------------------------------------------------------
CREATE TABLE appointments (
  appointment_id    INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  booking_code      CHAR(8)           NOT NULL,
  customer_id       INT UNSIGNED      NOT NULL,
  barber_id         SMALLINT UNSIGNED NOT NULL,
  appointment_date  DATE              NOT NULL,
  start_time        TIME              NOT NULL,
  end_time          TIME              NOT NULL,
  status            ENUM('booked','arrived','in_progress','completed','cancelled','no_show')
                    NOT NULL DEFAULT 'booked',
  source            ENUM('website','staff_entry') NOT NULL DEFAULT 'website',
  created_by        INT UNSIGNED      NULL,
  notes             VARCHAR(255)      NULL,
  created_at        TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        TIMESTAMP         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (appointment_id),
  UNIQUE KEY uq_appt_code (booking_code),
  KEY idx_appt_barber_date (barber_id, appointment_date, start_time),
  KEY idx_appt_customer (customer_id),
  KEY idx_appt_status_date (status, appointment_date),
  CONSTRAINT fk_appt_customer FOREIGN KEY (customer_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_appt_barber FOREIGN KEY (barber_id)
    REFERENCES barbers (barber_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_appt_created_by FOREIGN KEY (created_by)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT chk_appt_times CHECK (end_time > start_time)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. appointment_services: services chosen in each appointment
--    (resolves the many-to-many link; stores price and duration at booking)
-- ---------------------------------------------------------------------
CREATE TABLE appointment_services (
  appointment_id      INT UNSIGNED      NOT NULL,
  service_id          SMALLINT UNSIGNED NOT NULL,
  price_at_booking    DECIMAL(8,2)      NOT NULL,
  duration_at_booking SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (appointment_id, service_id),
  KEY idx_apptsvc_service (service_id),
  CONSTRAINT fk_apptsvc_appt FOREIGN KEY (appointment_id)
    REFERENCES appointments (appointment_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_apptsvc_service FOREIGN KEY (service_id)
    REFERENCES services (service_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_apptsvc_price CHECK (price_at_booking >= 0),
  CONSTRAINT chk_apptsvc_duration CHECK (duration_at_booking > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. queue_entries: walk-in customers waiting in line
-- ---------------------------------------------------------------------
CREATE TABLE queue_entries (
  queue_id       INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  customer_id    INT UNSIGNED      NULL,
  walk_in_name   VARCHAR(100)      NOT NULL,
  walk_in_phone  VARCHAR(15)       NULL,
  service_id     SMALLINT UNSIGNED NOT NULL,
  barber_id      SMALLINT UNSIGNED NULL,
  arrival_time   DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status         ENUM('waiting','in_service','done','left') NOT NULL DEFAULT 'waiting',
  registered_by  INT UNSIGNED      NOT NULL,
  PRIMARY KEY (queue_id),
  KEY idx_queue_status (status, arrival_time),
  CONSTRAINT fk_queue_customer FOREIGN KEY (customer_id)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_queue_service FOREIGN KEY (service_id)
    REFERENCES services (service_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_queue_barber FOREIGN KEY (barber_id)
    REFERENCES barbers (barber_id) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_queue_staff FOREIGN KEY (registered_by)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. blocked_times: breaks, holidays and closures
--    barber_id NULL means the whole shop is blocked
-- ---------------------------------------------------------------------
CREATE TABLE blocked_times (
  block_id        INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  barber_id       SMALLINT UNSIGNED NULL,
  start_datetime  DATETIME          NOT NULL,
  end_datetime    DATETIME          NOT NULL,
  reason          VARCHAR(100)      NOT NULL,
  created_by      INT UNSIGNED      NOT NULL,
  PRIMARY KEY (block_id),
  KEY idx_blocked_range (start_datetime, end_datetime),
  CONSTRAINT fk_blocked_barber FOREIGN KEY (barber_id)
    REFERENCES barbers (barber_id) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_blocked_creator FOREIGN KEY (created_by)
    REFERENCES users (user_id) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_blocked_range CHECK (end_datetime > start_datetime)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. shop_settings: editable shop rules (key and value pairs)
-- ---------------------------------------------------------------------
CREATE TABLE shop_settings (
  setting_key    VARCHAR(40)  NOT NULL,
  setting_value  VARCHAR(100) NOT NULL,
  description    VARCHAR(150) NULL,
  updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB;

-- =====================================================================
--  SAMPLE DATA
--  Test accounts (password in brackets):
--    Owner      0980453293  (Owner@123)
--    Barbers    0911000001 / 0911000002 / 0911000003  (Barber@123)
--    Customers  0911234567 / 0922345678 / 0933456789  (Customer@123)
--  The password_hash values were created with PHP-compatible bcrypt
--  ($2y$), so password_verify() accepts the passwords above.
-- =====================================================================

INSERT INTO roles (role_id, role_name, description) VALUES
  (1, 'customer', 'Books appointments and views own bookings'),
  (2, 'barber',   'Sees own schedule and manages the live queue'),
  (3, 'owner',    'Full administration of the shop and system');

INSERT INTO users (user_id, role_id, full_name, phone, email, password_hash, preferred_language) VALUES
  (1, 3, 'Aman Seid Nurhusen', '0980453293', NULL, '$2y$10$dL7zl59Ua/yIHLm8khO7fec8/YXRCb7xWJRm.Lo1Hj11OsiXAwdhe', 'en'),
  (2, 2, 'Barber 1', '0911000001', NULL, '$2y$10$HcqfO4IEcr00EeGRkNQOQuBWJlDqhyTAfSiJTISZXJnp3CCxjA/Nm', 'en'),
  (3, 2, 'Barber 2', '0911000002', NULL, '$2y$10$.QEfDVmDSq6hsJ5NDhGBWen9bw9be9qpyKAye5g5WqnFEghBXM2XC', 'en'),
  (4, 2, 'Barber 3', '0911000003', NULL, '$2y$10$22mFJdfJAoX7dxeP.7n7D.c.yfl7GMcJNWUe2tV82EoiODgr9Y3ei', 'en'),
  (5, 1, 'Dawit Alemu',   '0911234567', 'dawit.alemu@example.com', '$2y$10$sxReLDSZu9ozQQa4qZCJ7eA65RxxhX.raKxRM9CN.OSAOZY./YvJu', 'am'),
  (6, 1, 'Yonas Bekele',  '0922345678', NULL, '$2y$10$B6SJ2kkR6nBUOXOgS2hTSO6APUyC.k.iy3buWdFwimYAyjqDTRwHu', 'en'),
  (7, 1, 'Samuel Girma',  '0933456789', NULL, '$2y$10$v6hiH.v3Wxn9mUAqPxr9LOB4q0Vos3LGlifQZxpMSx1Dg8Iz27g26', 'en');

INSERT INTO barbers (barber_id, user_id, display_name, day_off, bio) VALUES
  (1, 2, 'Barber 1', 1, 'Day off: Monday'),
  (2, 3, 'Barber 2', 2, 'Day off: Tuesday'),
  (3, 4, 'Barber 3', 3, 'Day off: Wednesday');

INSERT INTO services (service_id, name_en, name_am, description, price, duration_min) VALUES
  (1, 'Normal haircut',        'ፀጉር ቁረጣ',               'Standard haircut',                   500.00,  35),
  (2, 'Haircut with hair dye', 'ፀጉር ቁረጣ ከቀለም ጋር',      'Haircut with hair dye',             1000.00, 105),
  (3, 'Scrub',                 'ስክራብ',                  'Face scrub',                         200.00,  20),
  (4, 'Face steam',            'የፊት እንፋሎት',             'Face steam treatment',               150.00,  15),
  (5, 'Skin fade or taper',    'ስኪን ፌይድ ፀጉር ቁረጣ',     'Skin fade or taper haircut',         600.00,  45),
  (6, 'Beard trim and shaping','ጺም ማስተካከል',             'Beard trimming and shaping',         200.00,  20);

INSERT INTO shop_settings (setting_key, setting_value, description) VALUES
  ('shop_name',               'Expert Barber Shop',                 'Name shown on the website'),
  ('shop_address',            'Figa, 1st floor of Feydu building',  'Address shown on the contact page'),
  ('shop_phone',              '0980453293',                         'Contact phone number'),
  ('opening_time',            '08:30',                              'Daily opening time'),
  ('closing_time',            '21:30',                              'Daily closing time'),
  ('slot_minutes',            '15',                                 'Length of the booking time grid'),
  ('advance_booking_days',    '14',                                 'How many days ahead a customer may book'),
  ('cancellation_hours',      '2',                                  'Latest cancellation, in hours before the start'),
  ('grace_period_minutes',    '10',                                 'Minutes a late customer keeps the slot'),
  ('session_timeout_minutes', '30',                                 'Inactivity time before automatic logout');

INSERT INTO appointments
  (appointment_id, booking_code, customer_id, barber_id, appointment_date, start_time, end_time, status, source, created_by) VALUES
  (1, 'EB7K2M9Q', 5, 1, '2026-12-10', '10:00:00', '10:35:00', 'completed', 'website',     NULL),
  (2, 'EB4X8N3P', 6, 2, '2026-12-17', '14:00:00', '14:55:00', 'booked',    'website',     NULL),
  (3, 'EB9D5T6R', 7, 3, '2026-12-17', '16:30:00', '17:15:00', 'booked',    'website',     NULL),
  (4, 'EB2H7W4C', 5, 1, '2026-12-11', '09:00:00', '09:20:00', 'cancelled', 'website',     NULL),
  (5, 'EB6M3J8V', 6, 1, '2026-12-18', '11:00:00', '11:35:00', 'booked',    'staff_entry', 2);

INSERT INTO appointment_services (appointment_id, service_id, price_at_booking, duration_at_booking) VALUES
  (1, 1, 500.00, 35),
  (2, 1, 500.00, 35),
  (2, 6, 200.00, 20),
  (3, 5, 600.00, 45),
  (4, 3, 200.00, 20),
  (5, 1, 500.00, 35);

INSERT INTO queue_entries
  (queue_id, customer_id, walk_in_name, walk_in_phone, service_id, barber_id, arrival_time, status, registered_by) VALUES
  (1, NULL, 'Henok Mulugeta', '0922000111', 1, NULL, '2026-12-11 12:05:00', 'waiting',    3),
  (2, 5,    'Dawit Alemu',    '0911234567', 3, 2,    '2026-12-11 11:50:00', 'in_service', 3);

INSERT INTO blocked_times (block_id, barber_id, start_datetime, end_datetime, reason, created_by) VALUES
  (1, 2,    '2026-12-17 12:30:00', '2026-12-17 13:00:00', 'Lunch break', 1),
  (2, NULL, '2026-12-20 08:30:00', '2026-12-20 10:00:00', 'Staff meeting', 1);
