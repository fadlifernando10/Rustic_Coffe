-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 19 Bulan Mei 2026 pada 08.50
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `rustic_coffee_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `cafe_profiles`
--

CREATE TABLE `cafe_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cafe_name` varchar(150) NOT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `biography` text DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `instagram` varchar(100) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `open_time` time DEFAULT NULL,
  `close_time` time DEFAULT NULL,
  `maps_link` varchar(255) DEFAULT NULL,
  `logo_url` varchar(255) DEFAULT NULL,
  `banner_url` varchar(255) DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `cafe_profiles`
--

INSERT INTO `cafe_profiles` (`id`, `cafe_name`, `tagline`, `biography`, `address`, `phone`, `email`, `instagram`, `whatsapp`, `open_time`, `close_time`, `maps_link`, `logo_url`, `banner_url`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'Rustic Coffee', 'Nuansa desa jejepangan di Dukupuntang', 'Rustic Coffee menghadirkan suasana hangat dengan kayu, batu taman, lentera, dan sentuhan desa Jepang. Cocok untuk santai, kerja, atau quality time.', 'Dukupuntang, Cirebon', '081234567890', 'rustic@example.com', '@rusticcoffee', '081234567890', '10:00:00', '22:00:00', 'https://maps.google.com', NULL, 'assets/img/place.jpg', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Promo & Combo', 'promo-combo', 'Paket promo dan combo hemat', 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 'Coffee', 'coffee', 'Menu kopi signature', 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(3, 'Non Coffee', 'non-coffee', 'Minuman non kopi', 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(4, 'Snack', 'snack', 'Camilan favorit', 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(5, 'Dessert', 'dessert', 'Dessert dan penutup', 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `customer_profiles`
--

CREATE TABLE `customer_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `customer_profiles`
--

INSERT INTO `customer_profiles` (`id`, `user_id`, `address`, `notes`, `created_at`, `updated_at`) VALUES
(1, 3, 'Cirebon', 'Customer demo bawaan phase 3', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 4, 'Cafe / walk-in', 'Akun khusus pesanan offline yang dibuat staff.', '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `gallery`
--

CREATE TABLE `gallery` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(100) DEFAULT NULL,
  `image_url` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `gallery`
--

INSERT INTO `gallery` (`id`, `title`, `image_url`, `description`, `sort_order`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Signature Drink', 'assets/img/drink.jpg', 'Foto random minuman bernuansa hangat untuk carousel public.', 1, 1, 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 'Pastry & Snack', 'assets/img/food.jpg', 'Foto random makanan dan dessert untuk promo.', 2, 1, 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(3, 'View Tempat', 'assets/img/place.jpg', 'Foto random suasana tempat bernuansa desa jejepangan.', 3, 1, 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `menus`
--

CREATE TABLE `menus` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(170) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `menus`
--

INSERT INTO `menus` (`id`, `category_id`, `name`, `slug`, `description`, `price`, `stock`, `image_url`, `is_available`, `is_featured`, `created_at`, `updated_at`) VALUES
(1, 1, 'Paket Sakura Bertiga', 'paket-sakura-bertiga', '3 minuman pilihan ala hanami untuk sharing.', 47000.00, 40, 'assets/img/drink.jpg', 1, 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 1, 'Matcha Senja Combo', 'matcha-senja-combo', '2 minuman dan 1 snack premium.', 84000.00, 25, 'assets/img/food.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(3, 2, 'OG Aren Kyoto', 'og-aren-kyoto', 'Kopi gula aren creamy dengan sentuhan rumah teh.', 27000.00, 100, 'assets/img/drink.jpg', 1, 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(4, 2, 'Caramel Macchiato Fuji', 'caramel-macchiato-fuji', 'Caramel macchiato lembut dan wangi.', 28000.00, 100, 'assets/img/drink.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(5, 2, 'Latte Shibori', 'latte-shibori', 'Latte halus untuk santai sore.', 26000.00, 80, 'assets/img/drink.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(6, 3, 'Matcha Yuzu Cloud', 'matcha-yuzu-cloud', 'Perpaduan matcha dan citrus segar.', 25000.00, 70, 'assets/img/drink.jpg', 1, 1, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(7, 3, 'Hojicha Milk Village', 'hojicha-milk-village', 'Milk tea roasted style ala desa Jepang.', 24000.00, 70, 'assets/img/drink.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(8, 4, 'Chicken Katsu Bites', 'chicken-katsu-bites', 'Katsu renyah dengan saus wijen.', 32000.00, 50, 'assets/img/food.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(9, 4, 'Takoyaki Rustic', 'takoyaki-rustic', 'Takoyaki lembut dengan topping spesial.', 22000.00, 70, 'assets/img/food.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(10, 5, 'Mochi Coffee Cream', 'mochi-coffee-cream', 'Mochi lembut dengan krim kopi.', 23000.00, 40, 'assets/img/food.jpg', 1, 0, '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_code` varchar(30) NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `handled_by` bigint(20) UNSIGNED DEFAULT NULL,
  `table_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_type` enum('dine_in','takeaway','delivery') NOT NULL DEFAULT 'takeaway',
  `status` enum('draft','pending','confirmed','processing','ready','completed','cancelled') NOT NULL DEFAULT 'draft',
  `payment_status` enum('unpaid','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(12,2) NOT NULL DEFAULT 0.00,
  `service_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `customer_notes` text DEFAULT NULL,
  `staff_notes` text DEFAULT NULL,
  `delivery_address` text DEFAULT NULL,
  `ordered_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `customer_id`, `handled_by`, `table_id`, `order_type`, `status`, `payment_status`, `subtotal`, `tax`, `service_fee`, `discount_amount`, `total_amount`, `customer_notes`, `staff_notes`, `delivery_address`, `ordered_at`, `completed_at`, `created_at`, `updated_at`) VALUES
(1, 'ORD-20260414-0001', 3, 2, NULL, 'delivery', 'pending', 'unpaid', 47000.00, 0.00, 5000.00, 0.00, 52000.00, 'Less sugar', 'Menunggu verifikasi', 'Ruko Sumber Cirebon', '2026-05-18 22:40:00', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 'ORD-20260414-0002', 3, 2, NULL, 'takeaway', 'processing', 'paid', 50000.00, 0.00, 0.00, 0.00, 50000.00, 'Ambil sore', 'Sedang dibuat', NULL, '2026-05-18 22:40:00', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(3, 'ORD-20260414-0003', 3, NULL, NULL, 'takeaway', 'pending', '', 67000.00, 0.00, 0.00, 0.00, 67000.00, NULL, NULL, NULL, '2026-05-19 13:35:35', NULL, '2026-05-18 15:40:00', '2026-05-19 06:35:35'),
(4, 'ORD-20260414-0004', 4, 2, 1, 'dine_in', 'confirmed', 'paid', 54000.00, 0.00, 0.00, 0.00, 54000.00, 'Walk-in: Meja A1', 'Pesanan langsung dari kasir', NULL, '2026-05-18 22:40:00', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(5, 'ORD-20260519084251-671', 3, NULL, NULL, 'takeaway', 'pending', '', 22000.00, 0.00, 0.00, 0.00, 22000.00, NULL, NULL, NULL, '2026-05-19 13:43:01', NULL, '2026-05-19 06:42:51', '2026-05-19 06:43:01'),
(6, 'ORD-20260519084421-746', 3, NULL, NULL, 'takeaway', 'pending', '', 22000.00, 0.00, 0.00, 0.00, 22000.00, NULL, NULL, NULL, '2026-05-19 13:44:26', NULL, '2026-05-19 06:44:21', '2026-05-19 06:44:26'),
(7, 'ORD-20260519084531-856', 3, NULL, NULL, 'takeaway', 'pending', '', 22000.00, 0.00, 0.00, 0.00, 22000.00, NULL, NULL, NULL, '2026-05-19 13:45:37', NULL, '2026-05-19 06:45:31', '2026-05-19 06:45:37'),
(8, 'ORD-20260519084936-154', 3, NULL, NULL, 'takeaway', 'pending', '', 23000.00, 0.00, 0.00, 0.00, 23000.00, NULL, NULL, NULL, '2026-05-19 13:49:47', NULL, '2026-05-19 06:49:36', '2026-05-19 06:49:47');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `menu_id` bigint(20) UNSIGNED NOT NULL,
  `menu_name` varchar(150) NOT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_id`, `menu_name`, `price`, `quantity`, `subtotal`, `notes`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Paket Sakura Bertiga', 47000.00, 1, 47000.00, 'Salah satu minuman tanpa es', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 2, 4, 'Caramel Macchiato Fuji', 28000.00, 1, 28000.00, 'Less sugar', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(3, 2, 9, 'Takoyaki Rustic', 22000.00, 1, 22000.00, NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(4, 4, 3, 'OG Aren Kyoto', 27000.00, 2, 54000.00, 'Hot', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(5, 3, 10, 'Mochi Coffee Cream', 23000.00, 1, 23000.00, '', '2026-05-18 15:42:27', '2026-05-18 15:42:27'),
(6, 3, 9, 'Takoyaki Rustic', 22000.00, 2, 44000.00, '', '2026-05-19 04:56:47', '2026-05-19 06:33:59'),
(7, 5, 9, 'Takoyaki Rustic', 22000.00, 1, 22000.00, '', '2026-05-19 06:42:51', '2026-05-19 06:42:51'),
(8, 6, 9, 'Takoyaki Rustic', 22000.00, 1, 22000.00, '', '2026-05-19 06:44:21', '2026-05-19 06:44:21'),
(9, 7, 9, 'Takoyaki Rustic', 22000.00, 1, 22000.00, '', '2026-05-19 06:45:31', '2026-05-19 06:45:31'),
(10, 8, 10, 'Mochi Coffee Cream', 23000.00, 1, 23000.00, '', '2026-05-19 06:49:36', '2026-05-19 06:49:36');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_services_log`
--

CREATE TABLE `order_services_log` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `staff_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `order_services_log`
--

INSERT INTO `order_services_log` (`id`, `order_id`, `staff_id`, `action`, `description`, `created_at`) VALUES
(1, 1, 2, 'claim_order', 'Order diterima staff shift sore', '2026-05-18 15:40:00'),
(2, 2, 2, 'update_status', 'Order masuk ke proses dapur', '2026-05-18 15:40:00'),
(3, 2, 2, 'verify_payment', 'Pembayaran cash dikonfirmasi lunas', '2026-05-18 15:40:00'),
(4, 4, 2, 'create_walkin_order', 'Staff membuat order offline untuk meja A1.', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `payment_method` enum('cash','transfer','qris','ewallet') NOT NULL,
  `payment_status` enum('pending','paid','failed','expired') NOT NULL DEFAULT 'pending',
  `amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `proof_image_url` varchar(255) DEFAULT NULL,
  `transaction_reference` varchar(100) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `verified_by` bigint(20) UNSIGNED DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(20) DEFAULT 'pending',
  `snap_token` text DEFAULT NULL,
  `midtrans_order_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `payment_method`, `payment_status`, `amount`, `proof_image_url`, `transaction_reference`, `created_by`, `verified_by`, `paid_at`, `created_at`, `updated_at`, `status`, `snap_token`, `midtrans_order_id`) VALUES
(1, 1, 'qris', 'pending', 52000.00, NULL, NULL, 3, NULL, NULL, '2026-05-18 15:40:00', '2026-05-19 03:04:37', 'approved', NULL, NULL),
(2, 2, 'cash', 'paid', 50000.00, NULL, 'CASH-PAID-002', 3, 2, '2026-05-18 22:40:00', '2026-05-18 15:40:00', '2026-05-18 15:40:00', 'pending', NULL, NULL),
(3, 4, 'cash', 'paid', 54000.00, NULL, 'WALKIN-CASH-ORD-20260414-0004', 2, 2, '2026-05-18 22:40:00', '2026-05-18 15:40:00', '2026-05-18 15:40:00', 'pending', NULL, NULL),
(4, 3, '', 'pending', 67000.00, NULL, 'ORDER-1779172534-3', NULL, NULL, NULL, '2026-05-19 06:35:35', '2026-05-19 06:35:35', 'pending', '587082f0-7de9-400c-a616-7f770dafc96a', NULL),
(5, 5, '', 'pending', 22000.00, NULL, 'ORDER-1779172980-5', NULL, NULL, NULL, '2026-05-19 06:43:01', '2026-05-19 06:43:01', 'pending', '34232ff4-bfdb-42da-9c6b-cb41abbbbaaa', NULL),
(6, 6, '', 'pending', 22000.00, NULL, 'ORDER-1779173065-6', NULL, NULL, NULL, '2026-05-19 06:44:26', '2026-05-19 06:44:26', 'pending', '7722fce4-18ca-4aed-8cf8-3eebe83b9aa7', NULL),
(7, 7, '', 'pending', 22000.00, NULL, 'ORDER-1779173137-7', NULL, NULL, NULL, '2026-05-19 06:45:37', '2026-05-19 06:45:37', 'pending', 'a2c0f2f0-60d2-4e56-80ba-6a4105edcb6b', NULL),
(8, 8, '', 'pending', 23000.00, NULL, 'ORDER-1779173386-8', NULL, NULL, NULL, '2026-05-19 06:49:47', '2026-05-19 06:49:47', 'pending', '8087a56d-87de-4f4e-a312-f43b81c5051f', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `staff_profiles`
--

CREATE TABLE `staff_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `employee_code` varchar(30) DEFAULT NULL,
  `position` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `staff_profiles`
--

INSERT INTO `staff_profiles` (`id`, `user_id`, `employee_code`, `position`, `created_at`, `updated_at`) VALUES
(1, 2, 'STF-001', 'Kasir', '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tables_cafe`
--

CREATE TABLE `tables_cafe` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `table_number` varchar(20) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 2,
  `status` enum('available','occupied','reserved') NOT NULL DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tables_cafe`
--

INSERT INTO `tables_cafe` (`id`, `table_number`, `capacity`, `status`, `created_at`, `updated_at`) VALUES
(1, 'A1', 2, 'available', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(2, 'A2', 2, 'available', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(3, 'B1', 4, 'available', '2026-05-18 15:40:00', '2026-05-18 15:40:00'),
(4, 'B2', 4, 'reserved', '2026-05-18 15:40:00', '2026-05-18 15:40:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','staff','admin','owner') NOT NULL DEFAULT 'customer',
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `points` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`, `status`, `last_login_at`, `created_at`, `updated_at`, `points`) VALUES
(1, 'Admin Rustic', 'admin@rustic.local', '081100000001', '$2y$12$qAAnmKht39oKe2UFlftDzuw43imkoVhjnyjhxw/GoyUyExAepeCjy', 'admin', 'active', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00', 0),
(2, 'Staff Rustic', 'staff@rustic.local', '081100000002', '$2y$12$1KrojjCMzU07UhIabHlAzOl0VS2Go.BYBT2Jdc/Ik7JwPPz8JSZXS', 'staff', 'active', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00', 0),
(3, 'Customer Demo', 'customer@rustic.local', '081100000003', '$2y$12$bnnguvOjVh.oQnJ917gjGuRyzqVVTOtMY.VTHGZfMemlDEWMWEGPq', 'customer', 'active', NULL, '2026-05-18 15:40:00', '2026-05-19 06:49:47', 1400),
(4, 'Walk-in Guest', 'walkin@rustic.local', '081100000099', '$2y$12$6Wi/R57j5WzVgY4N2hPM1OIKw0Rj7I.5v9F3P0v42Q2OmTXz0v0cK', 'customer', 'active', NULL, '2026-05-18 15:40:00', '2026-05-18 15:40:00', 0);

-- --------------------------------------------------------

--
-- Struktur dari tabel `vouchers`
--

CREATE TABLE `vouchers` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `discount_type` enum('percent','fixed') DEFAULT 'fixed',
  `discount_value` decimal(10,2) DEFAULT 0.00,
  `min_transaction` decimal(10,2) DEFAULT 0.00,
  `expired_at` datetime DEFAULT NULL,
  `usage_limit` int(11) DEFAULT 0,
  `used_count` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `vouchers`
--

INSERT INTO `vouchers` (`id`, `code`, `discount_type`, `discount_value`, `min_transaction`, `expired_at`, `usage_limit`, `used_count`, `status`, `created_at`, `user_id`) VALUES
(1, 'DISKON10', 'percent', 10.00, 50000.00, NULL, 0, 0, 'active', '2026-05-18 15:42:18', NULL);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `cafe_profiles`
--
ALTER TABLE `cafe_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cafe_profiles_updated_by` (`updated_by`);

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indeks untuk tabel `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_gallery_created_by` (`created_by`);

--
-- Indeks untuk tabel `menus`
--
ALTER TABLE `menus`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `fk_menus_category` (`category_id`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `fk_orders_table` (`table_id`),
  ADD KEY `idx_orders_customer_id` (`customer_id`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_orders_handled_by` (`handled_by`),
  ADD KEY `idx_orders_payment_status` (`payment_status`);

--
-- Indeks untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_menu` (`menu_id`);

--
-- Indeks untuk tabel `order_services_log`
--
ALTER TABLE `order_services_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order_log_order` (`order_id`),
  ADD KEY `fk_order_log_staff` (`staff_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_payments_created_by` (`created_by`),
  ADD KEY `fk_payments_verified_by` (`verified_by`),
  ADD KEY `idx_payments_order_id` (`order_id`);

--
-- Indeks untuk tabel `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `employee_code` (`employee_code`);

--
-- Indeks untuk tabel `tables_cafe`
--
ALTER TABLE `tables_cafe`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `table_number` (`table_number`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD KEY `idx_users_role` (`role`);

--
-- Indeks untuk tabel `vouchers`
--
ALTER TABLE `vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `cafe_profiles`
--
ALTER TABLE `cafe_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `customer_profiles`
--
ALTER TABLE `customer_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `menus`
--
ALTER TABLE `menus`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `order_services_log`
--
ALTER TABLE `order_services_log`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `staff_profiles`
--
ALTER TABLE `staff_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `tables_cafe`
--
ALTER TABLE `tables_cafe`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `vouchers`
--
ALTER TABLE `vouchers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `cafe_profiles`
--
ALTER TABLE `cafe_profiles`
  ADD CONSTRAINT `fk_cafe_profiles_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `customer_profiles`
--
ALTER TABLE `customer_profiles`
  ADD CONSTRAINT `fk_customer_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `gallery`
--
ALTER TABLE `gallery`
  ADD CONSTRAINT `fk_gallery_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `menus`
--
ALTER TABLE `menus`
  ADD CONSTRAINT `fk_menus_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `fk_orders_handled_by` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_table` FOREIGN KEY (`table_id`) REFERENCES `tables_cafe` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_menu` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`),
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `order_services_log`
--
ALTER TABLE `order_services_log`
  ADD CONSTRAINT `fk_order_log_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_log_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_payments_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD CONSTRAINT `fk_staff_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
