<?php
/**
 * Migrasi sistem SEO CV. Simpati Trans (idempoten).
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-seo.php
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();
$done = [];

/* Kolom baru pada artikel. */
$columns = [];
foreach ($pdo->query('SHOW COLUMNS FROM rental_articles') as $row) {
    $columns[$row['Field']] = true;
}
if (!isset($columns['focus_keyword'])) {
    $pdo->exec('ALTER TABLE rental_articles ADD COLUMN focus_keyword VARCHAR(120) DEFAULT NULL AFTER meta_description');
    $done[] = 'rental_articles.focus_keyword';
}
if (!isset($columns['noindex'])) {
    $pdo->exec('ALTER TABLE rental_articles ADD COLUMN noindex TINYINT(1) NOT NULL DEFAULT 0 AFTER focus_keyword');
    $done[] = 'rental_articles.noindex';
}

/* Tabel override halaman statis. */
$pdo->exec('CREATE TABLE IF NOT EXISTS rental_seo_pages (
    page_key varchar(64) NOT NULL,
    meta_title varchar(200) DEFAULT NULL,
    meta_description varchar(255) DEFAULT NULL,
    canonical varchar(500) DEFAULT NULL,
    og_image varchar(255) DEFAULT NULL,
    noindex tinyint(1) NOT NULL DEFAULT 0,
    updated_at timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (page_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
$done[] = 'rental_seo_pages';

/* Pengaturan global. */
$settings = [
    'seo_gsc_verification' => '',
    'seo_bing_verification' => '',
    'seo_default_og_image' => 'assets/ikon makassar lanscape.jpg',
    'seo_canonical_domain' => '',
];
$stmt = $pdo->prepare('INSERT INTO rental_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_key=setting_key');
foreach ($settings as $key => $value) {
    $stmt->execute([$key, $value]);
}
$done[] = 'rental_settings (4 kunci SEO)';

echo "Migrasi SEO selesai.\n";
echo $done ? ('- ' . implode("\n- ", $done) . "\n") : "- Tidak ada perubahan skema (sudah terbaru).\n";
