<?php
/**
 * Migrasi 1x: membuat tabel rate limit untuk endpoint publik.
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-rate-limits.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

$sql = "CREATE TABLE IF NOT EXISTS rental_rate_limits (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    bucket VARCHAR(64) NOT NULL,
    identifier_hash CHAR(64) NOT NULL,
    hits INT UNSIGNED NOT NULL DEFAULT 0,
    window_start DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uniq_rate_limit (bucket, identifier_hash),
    KEY idx_rate_limit_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

$pdo->exec($sql);

$exists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables
    WHERE table_schema = DATABASE() AND table_name = 'rental_rate_limits'")->fetchColumn();

echo $exists
    ? "OK: tabel rental_rate_limits tersedia.\n"
    : "GAGAL: tabel rental_rate_limits tidak ditemukan.\n";
