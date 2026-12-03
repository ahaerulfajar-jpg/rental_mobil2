<?php
/**
 * Migrasi kebutuhan model/unit dari penawaran yang disetujui.
 *
 * Menambahkan:
 * - tabel rental_booking_unit_requirements
 *   (booking_id, vehicle_id, quantity)
 * - backfill untuk booking penawaran lama yang belum punya unit
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-booking-requirements.php
 */

require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rental_booking_unit_requirements (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        booking_id BIGINT UNSIGNED NOT NULL,
        vehicle_id BIGINT UNSIGNED NOT NULL,
        quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_requirement_booking_vehicle (booking_id, vehicle_id),
        KEY idx_requirement_booking (booking_id),
        KEY idx_requirement_vehicle (vehicle_id),
        CONSTRAINT fk_requirement_booking FOREIGN KEY (booking_id) REFERENCES rental_bookings (id) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT fk_requirement_vehicle FOREIGN KEY (vehicle_id) REFERENCES rental_vehicles (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "OK: tabel rental_booking_unit_requirements siap.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL membuat rental_booking_unit_requirements: ' . $e->getMessage() . "\n");
    exit(1);
}

try {
    $inserted = $pdo->exec("INSERT IGNORE INTO rental_booking_unit_requirements (booking_id, vehicle_id, quantity)
        SELECT b.id, qi.vehicle_id, GREATEST(1, ROUND(SUM(qi.quantity)))
        FROM rental_bookings b
        JOIN rental_quotations q ON q.booking_id = b.id
        JOIN rental_quotation_items qi ON qi.quotation_id = q.id
        WHERE qi.vehicle_id IS NOT NULL
          AND b.status IN ('menunggu_konfirmasi','dikonfirmasi','berlangsung')
          AND NOT EXISTS (SELECT 1 FROM rental_booking_units bu WHERE bu.booking_id = b.id)
        GROUP BY b.id, qi.vehicle_id");
    echo 'OK: requirement booking lama diisi: ' . (int)$inserted . " baris.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL mengisi requirement booking lama: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "\nSelesai. Requirement model dari penawaran siap.\n";
