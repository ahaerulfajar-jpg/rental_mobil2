<?php
/**
 * Migrasi 1x untuk alur penawaran -> persetujuan -> booking -> kwitansi.
 *
 * Menambahkan:
 * - jadwal sewa, lokasi, dan data persetujuan pada rental_quotations
 * - status "cancelled" pada penawaran
 * - relasi unik quotation_id pada rental_bookings
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-quotation-approval.php
 */

require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

function migration_column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}

function migration_index_exists(PDO $pdo, string $table, string $index): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?');
    $stmt->execute([$table, $index]);
    return (int)$stmt->fetchColumn() > 0;
}

function migration_column_nullable(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare('SELECT IS_NULLABLE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
    $stmt->execute([$table, $column]);
    $value = $stmt->fetchColumn();
    return $value === 'YES';
}

$quotationColumns = [
    'start_at' => 'DATETIME NULL AFTER `valid_until`',
    'end_at' => 'DATETIME NULL AFTER `start_at`',
    'pickup_location' => 'VARCHAR(255) NULL AFTER `end_at`',
    'return_location' => 'VARCHAR(255) NULL AFTER `pickup_location`',
    'accepted_at' => 'DATETIME NULL AFTER `status`',
    'accepted_by' => 'BIGINT UNSIGNED NULL AFTER `accepted_at`',
    'booking_id' => 'BIGINT UNSIGNED NULL AFTER `accepted_by`',
];

foreach ($quotationColumns as $column => $definition) {
    if (migration_column_exists($pdo, 'rental_quotations', $column)) {
        echo "SKIP: rental_quotations.{$column} sudah ada.\n";
        continue;
    }
    $pdo->exec('ALTER TABLE `rental_quotations` ADD COLUMN `' . $column . '` ' . $definition);
    echo "OK: rental_quotations.{$column} ditambahkan.\n";
}

$pdo->exec("ALTER TABLE `rental_quotations` MODIFY `status` ENUM('draft','sent','accepted','rejected','expired','cancelled') NOT NULL DEFAULT 'draft'");
echo "OK: status penawaran mendukung 'cancelled'.\n";

if (!migration_index_exists($pdo, 'rental_quotations', 'idx_quotation_booking')) {
    $pdo->exec('ALTER TABLE `rental_quotations` ADD KEY `idx_quotation_booking` (`booking_id`)');
    echo "OK: index rental_quotations.booking_id ditambahkan.\n";
}

if (!migration_column_exists($pdo, 'rental_bookings', 'quotation_id')) {
    $pdo->exec('ALTER TABLE `rental_bookings` ADD COLUMN `quotation_id` BIGINT UNSIGNED NULL AFTER `inquiry_id`');
    echo "OK: rental_bookings.quotation_id ditambahkan.\n";
} else {
    echo "SKIP: rental_bookings.quotation_id sudah ada.\n";
}

if (!migration_index_exists($pdo, 'rental_bookings', 'uniq_booking_quotation')) {
    $pdo->exec('ALTER TABLE `rental_bookings` ADD UNIQUE KEY `uniq_booking_quotation` (`quotation_id`)');
    echo "OK: relasi unik penawaran-booking ditambahkan.\n";
}

// Booking hasil persetujuan dibuat tanpa model kendaraan. Model dan unit
// dipilih belakangan di halaman Pemesanan, jadi vehicle_id harus boleh kosong.
if (!migration_column_nullable($pdo, 'rental_bookings', 'vehicle_id')) {
    $pdo->exec('ALTER TABLE `rental_bookings` MODIFY `vehicle_id` BIGINT UNSIGNED NULL');
    echo "OK: rental_bookings.vehicle_id sekarang boleh kosong.\n";
} else {
    echo "SKIP: rental_bookings.vehicle_id sudah boleh kosong.\n";
}

echo "\nSelesai. Skema alur penawaran siap.\n";
