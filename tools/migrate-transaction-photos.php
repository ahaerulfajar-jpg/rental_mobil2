<?php
/**
 * Migrasi foto bukti transaksi rental (serah terima / pengembalian / kerusakan).
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-transaction-photos.php
 */

require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rental_transaction_photos (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        transaction_id BIGINT UNSIGNED NOT NULL,
        phase ENUM('serah_terima','pengembalian','kerusakan') NOT NULL DEFAULT 'pengembalian',
        file_path VARCHAR(255) NOT NULL,
        original_name VARCHAR(255) DEFAULT NULL,
        caption VARCHAR(255) DEFAULT NULL,
        uploaded_by BIGINT UNSIGNED DEFAULT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_photo_transaction (transaction_id),
        KEY idx_photo_phase (phase),
        CONSTRAINT fk_photo_transaction FOREIGN KEY (transaction_id) REFERENCES rental_transactions (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_photo_admin FOREIGN KEY (uploaded_by) REFERENCES rental_admin_users (id) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "OK: tabel rental_transaction_photos siap.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL membuat rental_transaction_photos: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "\nSelesai. Foto bukti transaksi siap.\n";
