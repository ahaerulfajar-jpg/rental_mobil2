<?php
/**
 * Migrasi 1x: menandai BBM termasuk per model mobil.
 *
 * - Menambah kolom fuel_included pada rental_vehicles.
 * - Mengisi 1 untuk model yang sudah menyebut "BBM" di fasilitas.
 * - Mengisi 1 untuk Innova Zenix Q, Mitsubishi Pajero Sport, Toyota Fortuner.
 * - Menghapus token BBM dari teks fasilitas agar tidak tampil ganda.
 *
 * Aman dijalankan ulang (idempoten).
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-vehicle-fuel-included.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

$columnExists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.columns
    WHERE table_schema = DATABASE()
      AND table_name = 'rental_vehicles'
      AND column_name = 'fuel_included'")->fetchColumn();

if (!$columnExists) {
    $pdo->exec("ALTER TABLE rental_vehicles ADD COLUMN fuel_included TINYINT(1) NOT NULL DEFAULT 0 AFTER facilities");
    echo "OK: kolom fuel_included ditambahkan.\n";
} else {
    echo "INFO: kolom fuel_included sudah ada.\n";
}

$targetNames = ['Innova Zenix Q', 'Mitsubishi Pajero Sport', 'Toyota Fortuner'];
$targets = array_map('strtolower', $targetNames);

$rows = $pdo->query('SELECT id, name, facilities, fuel_included FROM rental_vehicles ORDER BY id')->fetchAll();
$update = $pdo->prepare('UPDATE rental_vehicles SET facilities = ?, fuel_included = ? WHERE id = ?');

$marked = 0;
$changed = 0;

$pdo->beginTransaction();
try {
    foreach ($rows as $row) {
        $tokens = array_values(array_filter(array_map('trim', explode(',', (string)$row['facilities'])), 'strlen'));
        $kept = [];
        $hasFuelToken = false;

        foreach ($tokens as $token) {
            $key = strtolower(preg_replace('/\s+/', ' ', $token));
            if ($key === 'bbm' || $key === 'bbm termasuk') {
                $hasFuelToken = true;
                continue;
            }
            $kept[] = $token;
        }

        $isTarget = in_array(strtolower(trim((string)$row['name'])), $targets, true);
        $flag = ($hasFuelToken || $isTarget) ? 1 : (int)$row['fuel_included'];
        $facilities = $hasFuelToken ? implode(', ', $kept) : (string)$row['facilities'];

        if ($flag !== (int)$row['fuel_included'] || $facilities !== (string)$row['facilities']) {
            $update->execute([$facilities, $flag, $row['id']]);
            $changed++;
        }
        if ($flag === 1) {
            $marked++;
            echo sprintf(
                "  %-2d %-28s BBM Termasuk | fasilitas: %s\n",
                $row['id'],
                $row['name'],
                $facilities !== '' ? $facilities : '-'
            );
        }
    }

    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, "GAGAL: " . $e->getMessage() . "\n");
    exit(1);
}

echo "\nSelesai: {$marked} model ditandai BBM Termasuk, {$changed} baris diperbarui.\n";
