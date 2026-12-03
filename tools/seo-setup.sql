-- =========================================================
-- CV. SIMPATI TRANS — Sistem SEO
-- Migration: kolom artikel, tabel override halaman, pengaturan global
-- =========================================================

ALTER TABLE `rental_articles`
  ADD COLUMN `focus_keyword` VARCHAR(120) DEFAULT NULL AFTER `meta_description`,
  ADD COLUMN `noindex` TINYINT(1) NOT NULL DEFAULT 0 AFTER `focus_keyword`;

CREATE TABLE IF NOT EXISTS `rental_seo_pages` (
  `page_key` varchar(64) NOT NULL,
  `meta_title` varchar(200) DEFAULT NULL,
  `meta_description` varchar(255) DEFAULT NULL,
  `canonical` varchar(500) DEFAULT NULL,
  `og_image` varchar(255) DEFAULT NULL,
  `noindex` tinyint(1) NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`page_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `rental_settings` (`setting_key`, `setting_value`) VALUES
  ('seo_gsc_verification', ''),
  ('seo_bing_verification', ''),
  ('seo_default_og_image', 'assets/ikon makassar lanscape.jpg'),
  ('seo_canonical_domain', '')
ON DUPLICATE KEY UPDATE `setting_key` = `setting_key`;
