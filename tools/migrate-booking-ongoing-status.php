<?php
/**
 * Migrasi status booking "berlangsung".
 *
 * Menambahkan:
 * - nilai "berlangsung" pada ENUM rental_bookings.status
 * - sinkronisasi booking lama yang sudah punya unit berjalan
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-booking-ongoing-status.php
 */

require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

try {
    $column = $pdo->query("SHOW COLUMNS FROM `rental_bookings` LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
    $type = strtolower((string)($column['Type'] ?? $column['type'] ?? ''));

    if ($type === '') {
        throw new RuntimeException('Kolom rental_bookings.status tidak ditemukan.');
    }

    if (strpos($type, "'berlangsung'") === false) {
        $pdo->exec("ALTER TABLE `rental_bookings` MODIFY `status` ENUM('menunggu_konfirmasi','dikonfirmasi','berlangsung','ditolak','dibatalkan','selesai') NOT NULL DEFAULT 'menunggu_konfirmasi'");
        echo "OK: status 'berlangsung' ditambahkan ke rental_bookings.status.\n";
    } else {
        echo "SKIP: status 'berlangsung' sudah tersedia.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL mengubah status booking: ' . $e->getMessage() . "\n");
    exit(1);
}

try {
    $updated = $pdo->exec("UPDATE rental_bookings b
        JOIN rental_transactions t ON t.booking_id = b.id
        SET b.status = 'berlangsung'
        WHERE t.status = 'berlangsung'
          AND b.status IN ('menunggu_konfirmasi','dikonfirmasi')");
    echo 'OK: booking berjalan disinkronkan: ' . (int)$updated . " baris.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL menyinkronkan booking berjalan: ' . $e->getMessage() . "\n");
    exit(1);
}

try {
    $completed = $pdo->exec("UPDATE rental_bookings b
        SET b.status = 'selesai'
        WHERE b.status = 'berlangsung'
          AND EXISTS (SELECT 1 FROM rental_booking_units bu WHERE bu.booking_id = b.id)
          AND NOT EXISTS (
              SELECT 1 FROM rental_booking_units bu
              WHERE bu.booking_id = b.id
                AND NOT EXISTS (
                    SELECT 1 FROM rental_transactions t
                    WHERE t.booking_id = b.id
                      AND t.vehicle_unit_id = bu.vehicle_unit_id
                      AND t.status IN ('selesai','dikembalikan')
                )
          )");
    echo 'OK: booking yang seluruh unitnya sudah kembali diselesaikan: ' . (int)$completed . " baris.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL menyelesaikan booking lama: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "\nSelesai. Status booking berlangsung siap.\n";
