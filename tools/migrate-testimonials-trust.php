<?php
/**
 * Migrasi 1x: menambah kolom kepercayaan pada rental_testimonials.
 *
 * Kolom baru:
 * - source       : google / whatsapp / instagram / internal
 * - source_url   : tautan ke ulasan asli
 * - verified     : penanda pelanggan terverifikasi
 * - service_type : Rental / Tour / Antar-jemput bandara
 * - trip_detail  : detail perjalanan, mis. "Toraja 3H2M · Avanza + driver"
 * - trip_date    : tanggal pengalaman nyata
 * - photo        : path relatif foto di assets/uploads/testimonials/
 * - owner_reply  : balasan pemilik
 * - sort_order   : urutan tampil
 *
 * Aman dijalankan ulang (idempoten). Data lama sengaja tidak diubah:
 * sumber tetap "internal" dan verified tetap 0 sampai diisi manual di admin.
 *
 * Jalankan: php tools/migrate-testimonials-trust.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

$columns = [
    'source'       => "VARCHAR(30) NOT NULL DEFAULT 'internal' AFTER rating",
    'source_url'   => "VARCHAR(500) NOT NULL DEFAULT '' AFTER source",
    'verified'     => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER source_url',
    'service_type' => "VARCHAR(60) NOT NULL DEFAULT '' AFTER verified",
    'trip_detail'  => "VARCHAR(150) NOT NULL DEFAULT '' AFTER service_type",
    'trip_date'    => 'DATE DEFAULT NULL AFTER trip_detail',
    'photo'        => "VARCHAR(255) NOT NULL DEFAULT '' AFTER trip_date",
    'owner_reply'  => 'TEXT NULL AFTER photo',
    'sort_order'   => 'INT NOT NULL DEFAULT 0 AFTER owner_reply',
];

$stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'rental_testimonials'
      AND column_name = ?");

$added = 0;
foreach ($columns as $name => $definition) {
    $stmt->execute([$name]);
    if ((int)$stmt->fetchColumn() > 0) {
        echo "INFO: kolom {$name} sudah ada.\n";
        continue;
    }
    $pdo->exec('ALTER TABLE rental_testimonials ADD COLUMN ' . $name . ' ' . $definition);
    echo "OK: kolom {$name} ditambahkan.\n";
    $added++;
}

echo "Selesai. Kolom baru: {$added}.\n";
echo 'Jumlah testimoni aktif: ' . (int)$pdo->query("SELECT COUNT(*) FROM rental_testimonials WHERE status='aktif'")->fetchColumn() . "\n";
