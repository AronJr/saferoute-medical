-- SafeRoute Medical Database Schema
-- C2C Medical Equipment Marketplace
-- ITECA3-12 Project

CREATE DATABASE IF NOT EXISTS saferoute_medical CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE saferoute_medical;

-- ─── ROLES ────────────────────────────────────────────────────────────────────
CREATE TABLE roles (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30) NOT NULL UNIQUE
);

INSERT INTO roles (name) VALUES ('admin'), ('individual_seller'), ('business_seller'), ('buyer');

-- ─── USERS ────────────────────────────────────────────────────────────────────
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role_id TINYINT UNSIGNED NOT NULL DEFAULT 4,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    phone VARCHAR(20),
    province VARCHAR(60),
    city VARCHAR(60),
    avatar VARCHAR(255),
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id)
);

-- ─── BUSINESS PROFILES ────────────────────────────────────────────────────────
CREATE TABLE business_profiles (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    business_name VARCHAR(150) NOT NULL,
    registration_number VARCHAR(60),
    vat_number VARCHAR(40),
    description TEXT,
    website VARCHAR(255),
    verification_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    verified_at DATETIME,
    verified_by INT UNSIGNED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ─── CATEGORIES ───────────────────────────────────────────────────────────────
CREATE TABLE categories (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    slug VARCHAR(80) NOT NULL UNIQUE,
    icon VARCHAR(60),
    is_consumable TINYINT(1) NOT NULL DEFAULT 0
);

INSERT INTO categories (name, slug, icon, is_consumable) VALUES
('Diagnostic Equipment',     'diagnostic-equipment',     'bi-heart-pulse',      0),
('Surgical Instruments',     'surgical-instruments',     'bi-scissors',         0),
('Mobility & Rehabilitation','mobility-rehabilitation',  'bi-person-wheelchair',0),
('Hospital Beds & Furniture','hospital-beds-furniture',  'bi-hospital',         0),
('Consumables & Supplies',   'consumables-supplies',     'bi-droplet',          1),
('Imaging Equipment',        'imaging-equipment',        'bi-camera',           0),
('Laboratory Equipment',     'laboratory-equipment',     'bi-flask',            0),
('PPE & Safety',             'ppe-safety',               'bi-shield-check',     1);

-- ─── LISTINGS ─────────────────────────────────────────────────────────────────
CREATE TABLE listings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    seller_id INT UNSIGNED NOT NULL,
    category_id TINYINT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    condition_type ENUM('new','like_new','good','fair') NOT NULL DEFAULT 'good',
    price DECIMAL(10,2) NOT NULL,
    negotiable TINYINT(1) NOT NULL DEFAULT 0,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    province VARCHAR(60),
    city VARCHAR(60),
    expiration_date DATE,
    status ENUM('active','sold','expired','removed') NOT NULL DEFAULT 'active',
    views INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- ─── LISTING IMAGES ───────────────────────────────────────────────────────────
CREATE TABLE listing_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    filename VARCHAR(255) NOT NULL,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
);

-- ─── ORDERS ───────────────────────────────────────────────────────────────────
CREATE TABLE orders (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED NOT NULL,
    buyer_id INT UNSIGNED NOT NULL,
    seller_id INT UNSIGNED NOT NULL,
    agreed_price DECIMAL(10,2) NOT NULL,
    quantity INT UNSIGNED NOT NULL DEFAULT 1,
    status ENUM('pending','confirmed','completed','cancelled','disputed') NOT NULL DEFAULT 'pending',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id),
    FOREIGN KEY (buyer_id) REFERENCES users(id),
    FOREIGN KEY (seller_id) REFERENCES users(id)
);

-- ─── REVIEWS ──────────────────────────────────────────────────────────────────
CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id INT UNSIGNED NOT NULL UNIQUE,
    reviewer_id INT UNSIGNED NOT NULL,
    reviewed_user_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id),
    FOREIGN KEY (reviewer_id) REFERENCES users(id),
    FOREIGN KEY (reviewed_user_id) REFERENCES users(id)
);

-- ─── MESSAGES ─────────────────────────────────────────────────────────────────
CREATE TABLE messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    listing_id INT UNSIGNED,
    sender_id INT UNSIGNED NOT NULL,
    recipient_id INT UNSIGNED NOT NULL,
    body TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ─── REPORTS ──────────────────────────────────────────────────────────────────
CREATE TABLE reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reporter_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED,
    reported_user_id INT UNSIGNED,
    reason VARCHAR(100) NOT NULL,
    details TEXT,
    status ENUM('open','resolved','dismissed') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reporter_id) REFERENCES users(id),
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE SET NULL,
    FOREIGN KEY (reported_user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ─── WISHLIST ─────────────────────────────────────────────────────────────────
CREATE TABLE wishlist (
    user_id INT UNSIGNED NOT NULL,
    listing_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, listing_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (listing_id) REFERENCES listings(id) ON DELETE CASCADE
);

-- ─── AUTO-EXPIRE LISTINGS EVENT ───────────────────────────────────────────────
CREATE EVENT IF NOT EXISTS expire_old_listings
ON SCHEDULE EVERY 1 HOUR
DO
    UPDATE listings
    SET status = 'expired'
    WHERE expiration_date IS NOT NULL
      AND expiration_date < CURDATE()
      AND status = 'active';

-- ─── ADMIN SEED USER ──────────────────────────────────────────────────────────
-- Password: Admin@1234
INSERT INTO users (role_id, email, password_hash, first_name, last_name, province, city)
VALUES (
    1,
    'admin@saferoute.co.za',
    '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'SafeRoute',
    'Admin',
    'Gauteng',
    'Johannesburg'
);
