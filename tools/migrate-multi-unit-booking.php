<?php
/**
 * Migrasi multi-unit booking.
 *
 * Satu pemesanan/kwitansi kini boleh memuat lebih dari satu unit kendaraan.
 *
 * Menambahkan:
 * - tabel penghubung rental_booking_units
 * - kolom vehicle_unit_id pada rental_transactions
 * - UNIQUE(booking_id, vehicle_unit_id) pada rental_transactions
 *   (menggantikan UNIQUE(booking_id))
 * - backfill data unit lama dari rental_bookings
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-multi-unit-booking.php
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

function migration_constraint_exists(PDO $pdo, string $table, string $constraint): bool
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.table_constraints WHERE table_schema = DATABASE() AND table_name = ? AND constraint_name = ?');
    $stmt->execute([$table, $constraint]);
    return (int)$stmt->fetchColumn() > 0;
}

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rental_booking_units (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        booking_id BIGINT UNSIGNED NOT NULL,
        vehicle_id BIGINT UNSIGNED NOT NULL,
        vehicle_unit_id BIGINT UNSIGNED NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_booking_unit (booking_id, vehicle_unit_id),
        KEY idx_booking_units_booking (booking_id),
        KEY idx_booking_units_unit (vehicle_unit_id),
        KEY idx_booking_units_vehicle (vehicle_id),
        CONSTRAINT fk_booking_units_booking FOREIGN KEY (booking_id) REFERENCES rental_bookings (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_booking_units_vehicle FOREIGN KEY (vehicle_id) REFERENCES rental_vehicles (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_booking_units_unit FOREIGN KEY (vehicle_unit_id) REFERENCES rental_vehicle_units (id) ON DELETE RESTRICT ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "OK: tabel rental_booking_units siap.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "GAGAL membuat rental_booking_units: " . $e->getMessage() . "\n");
    exit(1);
}

if (!migration_column_exists($pdo, 'rental_transactions', 'vehicle_unit_id')) {
    $pdo->exec('ALTER TABLE `rental_transactions` ADD COLUMN `vehicle_unit_id` BIGINT UNSIGNED NULL AFTER `booking_id`');
    echo "OK: rental_transactions.vehicle_unit_id ditambahkan.\n";
} else {
    echo "SKIP: rental_transactions.vehicle_unit_id sudah ada.\n";
}

if (!migration_index_exists($pdo, 'rental_transactions', 'idx_transaction_unit')) {
    $pdo->exec('ALTER TABLE `rental_transactions` ADD KEY `idx_transaction_unit` (`vehicle_unit_id`)');
    echo "OK: index rental_transactions.vehicle_unit_id ditambahkan.\n";
}

if (!migration_constraint_exists($pdo, 'rental_transactions', 'fk_transaction_unit')) {
    try {
        $pdo->exec('ALTER TABLE `rental_transactions` ADD CONSTRAINT `fk_transaction_unit` FOREIGN KEY (`vehicle_unit_id`) REFERENCES `rental_vehicle_units` (`id`) ON DELETE SET NULL ON UPDATE CASCADE');
        echo "OK: foreign key transaksi -> unit ditambahkan.\n";
    } catch (Throwable $e) {
        echo "SKIP: foreign key transaksi -> unit tidak ditambahkan (" . $e->getMessage() . ").\n";
    }
}

// Composite unique harus dibuat sebelum unique lama dihapus supaya foreign key
// booking_id tetap memiliki index pendukung.
if (!migration_index_exists($pdo, 'rental_transactions', 'uniq_transaction_booking_unit')) {
    $pdo->exec('ALTER TABLE `rental_transactions` ADD UNIQUE KEY `uniq_transaction_booking_unit` (`booking_id`, `vehicle_unit_id`)');
    echo "OK: unique (booking_id, vehicle_unit_id) ditambahkan.\n";
} else {
    echo "SKIP: unique (booking_id, vehicle_unit_id) sudah ada.\n";
}

if (!migration_index_exists($pdo, 'rental_transactions', 'idx_transaction_booking')) {
    $pdo->exec('ALTER TABLE `rental_transactions` ADD KEY `idx_transaction_booking` (`booking_id`)');
    echo "OK: index transaksi.booking_id ditambahkan.\n";
}

if (migration_index_exists($pdo, 'rental_transactions', 'booking_id')) {
    $pdo->exec('ALTER TABLE `rental_transactions` DROP INDEX `booking_id`');
    echo "OK: unique lama rental_transactions.booking_id dihapus.\n";
}

$backfillUnits = $pdo->exec("INSERT IGNORE INTO rental_booking_units (booking_id, vehicle_id, vehicle_unit_id)
    SELECT b.id, b.vehicle_id, b.vehicle_unit_id
    FROM rental_bookings b
    WHERE b.vehicle_unit_id IS NOT NULL AND b.vehicle_id IS NOT NULL");
echo "OK: backfill unit booking: " . (int)$backfillUnits . " baris.\n";

$backfillTransactions = $pdo->exec("UPDATE rental_transactions t
    JOIN rental_bookings b ON b.id = t.booking_id
    SET t.vehicle_unit_id = b.vehicle_unit_id
    WHERE t.vehicle_unit_id IS NULL AND b.vehicle_unit_id IS NOT NULL");
echo "OK: backfill unit transaksi: " . (int)$backfillTransactions . " baris.\n";

echo "\nSelesai. Skema multi-unit booking siap.\n";
