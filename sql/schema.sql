CREATE DATABASE IF NOT EXISTS rustic_coffee_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rustic_coffee_db;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS order_services_log;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS staff_profiles;
DROP TABLE IF EXISTS tables_cafe;
DROP TABLE IF EXISTS customer_profiles;
DROP TABLE IF EXISTS gallery;
DROP TABLE IF EXISTS menus;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS cafe_profiles;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NULL,
    phone VARCHAR(20) UNIQUE NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('customer','staff','admin','owner') NOT NULL DEFAULT 'customer',
    status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE customer_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    address TEXT NULL,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_customer_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE staff_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL UNIQUE,
    employee_code VARCHAR(30) UNIQUE NULL,
    position VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_staff_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE menus (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(170) NOT NULL UNIQUE,
    description TEXT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(255) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    is_featured TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_menus_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

CREATE TABLE tables_cafe (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_number VARCHAR(20) NOT NULL UNIQUE,
    capacity INT NOT NULL DEFAULT 2,
    status ENUM('available','occupied','reserved') NOT NULL DEFAULT 'available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE cafe_profiles (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cafe_name VARCHAR(150) NOT NULL,
    tagline VARCHAR(255) NULL,
    biography TEXT NULL,
    address TEXT NULL,
    phone VARCHAR(20) NULL,
    email VARCHAR(100) NULL,
    instagram VARCHAR(100) NULL,
    whatsapp VARCHAR(20) NULL,
    open_time TIME NULL,
    close_time TIME NULL,
    maps_link VARCHAR(255) NULL,
    logo_url VARCHAR(255) NULL,
    banner_url VARCHAR(255) NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_cafe_profiles_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE gallery (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NULL,
    image_url VARCHAR(255) NOT NULL,
    description TEXT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_gallery_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    customer_id BIGINT UNSIGNED NOT NULL,
    handled_by BIGINT UNSIGNED NULL,
    table_id BIGINT UNSIGNED NULL,
    order_type ENUM('dine_in','takeaway','delivery') NOT NULL DEFAULT 'takeaway',
    status ENUM('draft','pending','confirmed','processing','ready','completed','cancelled') NOT NULL DEFAULT 'draft',
    payment_status ENUM('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    tax DECIMAL(12,2) NOT NULL DEFAULT 0,
    service_fee DECIMAL(12,2) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    total_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    customer_notes TEXT NULL,
    staff_notes TEXT NULL,
    delivery_address TEXT NULL,
    ordered_at DATETIME NULL,
    completed_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE RESTRICT,
    CONSTRAINT fk_orders_handled_by FOREIGN KEY (handled_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_table FOREIGN KEY (table_id) REFERENCES tables_cafe(id) ON DELETE SET NULL
);

CREATE TABLE order_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    menu_id BIGINT UNSIGNED NOT NULL,
    menu_name VARCHAR(150) NOT NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 1,
    subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_menu FOREIGN KEY (menu_id) REFERENCES menus(id) ON DELETE RESTRICT
);

CREATE TABLE payments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    payment_method ENUM('cash','transfer','qris','ewallet') NOT NULL,
    payment_status ENUM('pending','paid','failed','expired') NOT NULL DEFAULT 'pending',
    amount DECIMAL(12,2) NOT NULL DEFAULT 0,
    proof_image_url VARCHAR(255) NULL,
    transaction_reference VARCHAR(100) NULL,
    created_by BIGINT UNSIGNED NULL,
    verified_by BIGINT UNSIGNED NULL,
    paid_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_payments_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_payments_verified_by FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE order_services_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT UNSIGNED NOT NULL,
    staff_id BIGINT UNSIGNED NOT NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_order_log_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_log_staff FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE RESTRICT
);

INSERT INTO tables_cafe (table_number, capacity, status) VALUES
('A1', 2, 'available'),
('A2', 2, 'available'),
('B1', 4, 'available'),
('B2', 4, 'reserved');

INSERT INTO cafe_profiles (cafe_name, tagline, biography, address, phone, email, instagram, whatsapp, open_time, close_time, maps_link, banner_url) VALUES
('Rustic Coffee', 'Nuansa desa jejepangan di Dukupuntang', 'Rustic Coffee menghadirkan suasana hangat dengan kayu, batu taman, lentera, dan sentuhan desa Jepang. Cocok untuk santai, kerja, atau quality time.', 'Dukupuntang, Cirebon', '081234567890', 'rustic@example.com', '@rusticcoffee', '081234567890', '10:00:00', '22:00:00', 'https://maps.google.com', 'assets/img/place.jpg');

INSERT INTO categories (name, slug, description) VALUES
('Promo & Combo', 'promo-combo', 'Paket promo dan combo hemat'),
('Coffee', 'coffee', 'Menu kopi signature'),
('Non Coffee', 'non-coffee', 'Minuman non kopi'),
('Snack', 'snack', 'Camilan favorit'),
('Dessert', 'dessert', 'Dessert dan penutup');

INSERT INTO menus (category_id, name, slug, description, price, stock, image_url, is_available, is_featured) VALUES
(1, 'Paket Sakura Bertiga', 'paket-sakura-bertiga', '3 minuman pilihan ala hanami untuk sharing.', 47000, 40, 'assets/img/drink.jpg', 1, 1),
(1, 'Matcha Senja Combo', 'matcha-senja-combo', '2 minuman dan 1 snack premium.', 84000, 25, 'assets/img/food.jpg', 1, 0),
(2, 'OG Aren Kyoto', 'og-aren-kyoto', 'Kopi gula aren creamy dengan sentuhan rumah teh.', 27000, 100, 'assets/img/drink.jpg', 1, 1),
(2, 'Caramel Macchiato Fuji', 'caramel-macchiato-fuji', 'Caramel macchiato lembut dan wangi.', 28000, 100, 'assets/img/drink.jpg', 1, 0),
(2, 'Latte Shibori', 'latte-shibori', 'Latte halus untuk santai sore.', 26000, 80, 'assets/img/drink.jpg', 1, 0),
(3, 'Matcha Yuzu Cloud', 'matcha-yuzu-cloud', 'Perpaduan matcha dan citrus segar.', 25000, 70, 'assets/img/drink.jpg', 1, 1),
(3, 'Hojicha Milk Village', 'hojicha-milk-village', 'Milk tea roasted style ala desa Jepang.', 24000, 70, 'assets/img/drink.jpg', 1, 0),
(4, 'Chicken Katsu Bites', 'chicken-katsu-bites', 'Katsu renyah dengan saus wijen.', 32000, 50, 'assets/img/food.jpg', 1, 0),
(4, 'Takoyaki Rustic', 'takoyaki-rustic', 'Takoyaki lembut dengan topping spesial.', 22000, 70, 'assets/img/food.jpg', 1, 0),
(5, 'Mochi Coffee Cream', 'mochi-coffee-cream', 'Mochi lembut dengan krim kopi.', 23000, 40, 'assets/img/food.jpg', 1, 0);

INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES
('Admin Rustic', 'admin@rustic.local', '081100000001', '$2y$12$qAAnmKht39oKe2UFlftDzuw43imkoVhjnyjhxw/GoyUyExAepeCjy', 'admin', 'active'),
('Staff Rustic', 'staff@rustic.local', '081100000002', '$2y$12$1KrojjCMzU07UhIabHlAzOl0VS2Go.BYBT2Jdc/Ik7JwPPz8JSZXS', 'staff', 'active'),
('Customer Demo', 'customer@rustic.local', '081100000003', '$2y$12$bnnguvOjVh.oQnJ917gjGuRyzqVVTOtMY.VTHGZfMemlDEWMWEGPq', 'customer', 'active'),
('Walk-in Guest', 'walkin@rustic.local', '081100000099', '$2y$12$6Wi/R57j5WzVgY4N2hPM1OIKw0Rj7I.5v9F3P0v42Q2OmTXz0v0cK', 'customer', 'active');

INSERT INTO staff_profiles (user_id, employee_code, position) VALUES
(2, 'STF-001', 'Kasir');

INSERT INTO customer_profiles (user_id, address, notes) VALUES
(3, 'Cirebon', 'Customer demo bawaan phase 3'),
(4, 'Cafe / walk-in', 'Akun khusus pesanan offline yang dibuat staff.');

INSERT INTO gallery (title, image_url, description, sort_order, is_active, created_by) VALUES
('Signature Drink', 'assets/img/drink.jpg', 'Foto random minuman bernuansa hangat untuk carousel public.', 1, 1, 1),
('Pastry & Snack', 'assets/img/food.jpg', 'Foto random makanan dan dessert untuk promo.', 2, 1, 1),
('View Tempat', 'assets/img/place.jpg', 'Foto random suasana tempat bernuansa desa jejepangan.', 3, 1, 1);

INSERT INTO orders (order_code, customer_id, handled_by, table_id, order_type, status, payment_status, subtotal, tax, service_fee, discount_amount, total_amount, customer_notes, staff_notes, delivery_address, ordered_at) VALUES
('ORD-20260414-0001', 3, 2, NULL, 'delivery', 'pending', 'unpaid', 47000, 0, 5000, 0, 52000, 'Less sugar', 'Menunggu verifikasi', 'Ruko Sumber Cirebon', NOW()),
('ORD-20260414-0002', 3, 2, NULL, 'takeaway', 'processing', 'paid', 50000, 0, 0, 0, 50000, 'Ambil sore', 'Sedang dibuat', NULL, NOW()),
('ORD-20260414-0003', 3, NULL, NULL, 'takeaway', 'draft', 'unpaid', 0, 0, 0, 0, 0, NULL, NULL, NULL, NOW()),
('ORD-20260414-0004', 4, 2, 1, 'dine_in', 'confirmed', 'paid', 54000, 0, 0, 0, 54000, 'Walk-in: Meja A1', 'Pesanan langsung dari kasir', NULL, NOW());

INSERT INTO order_items (order_id, menu_id, menu_name, price, quantity, subtotal, notes) VALUES
(1, 1, 'Paket Sakura Bertiga', 47000, 1, 47000, 'Salah satu minuman tanpa es'),
(2, 4, 'Caramel Macchiato Fuji', 28000, 1, 28000, 'Less sugar'),
(2, 9, 'Takoyaki Rustic', 22000, 1, 22000, NULL),
(4, 3, 'OG Aren Kyoto', 27000, 2, 54000, 'Hot');

INSERT INTO payments (order_id, payment_method, payment_status, amount, proof_image_url, transaction_reference, created_by, verified_by, paid_at) VALUES
(1, 'qris', 'pending', 52000, NULL, NULL, 3, NULL, NULL),
(2, 'cash', 'paid', 50000, NULL, 'CASH-PAID-002', 3, 2, NOW()),
(4, 'cash', 'paid', 54000, NULL, 'WALKIN-CASH-ORD-20260414-0004', 2, 2, NOW());

INSERT INTO order_services_log (order_id, staff_id, action, description) VALUES
(1, 2, 'claim_order', 'Order diterima staff shift sore'),
(2, 2, 'update_status', 'Order masuk ke proses dapur'),
(2, 2, 'verify_payment', 'Pembayaran cash dikonfirmasi lunas'),
(4, 2, 'create_walkin_order', 'Staff membuat order offline untuk meja A1.');

CREATE INDEX idx_users_role ON users(role);
CREATE INDEX idx_orders_customer_id ON orders(customer_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_payments_order_id ON payments(order_id);

CREATE INDEX idx_orders_handled_by ON orders(handled_by);
CREATE INDEX idx_orders_payment_status ON orders(payment_status);
