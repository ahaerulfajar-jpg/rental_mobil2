-- =========================================================
-- CV. SIMPATI TRANS — Sistem Artikel
-- Tabel kategori artikel + artikel (blog)
-- =========================================================

CREATE TABLE IF NOT EXISTS `rental_article_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `rental_articles` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `author` varchar(100) NOT NULL DEFAULT 'Tim CV. Simpati Trans',
  `status` enum('draf','terbit') NOT NULL DEFAULT 'draf',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `views` int(10) unsigned NOT NULL DEFAULT 0,
  `meta_title` varchar(200) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_article_status` (`status`,`published_at`),
  KEY `idx_article_category` (`category_id`),
  KEY `idx_article_featured` (`is_featured`),
  CONSTRAINT `fk_rental_article_category` FOREIGN KEY (`category_id`) REFERENCES `rental_article_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rental_article_categories` (`name`, `slug`, `description`, `sort_order`, `status`) VALUES
('Rental Mobil', 'rental-mobil', 'Informasi sewa mobil, armada, dan layanan rental di Makassar.', 1, 'aktif'),
('Lepas Kunci', 'lepas-kunci', 'Panduan sewa mobil lepas kunci, syarat, dan tips berkendara sendiri.', 2, 'aktif'),
('Paket Wisata', 'paket-wisata', 'Destinasi wisata Sulawesi Selatan dan paket tour pilihan.', 3, 'aktif'),
('Tips Perjalanan', 'tips-perjalanan', 'Tips praktis agar perjalanan aman, nyaman, dan hemat.', 4, 'aktif'),
('Promo', 'promo', 'Promo dan penawaran terbaru dari CV. Simpati Trans.', 5, 'aktif')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`), `sort_order` = VALUES(`sort_order`);
