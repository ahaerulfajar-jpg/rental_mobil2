<?php
/**
 * Bersihkan data analitik yang sudah lama.
 *
 * Default: hapus event lebih lama dari 365 hari. Data analitik tidak
 * dibutuhkan untuk operasional harian, tetapi tetap disimpan cukup lama
 * agar perbandingan tahunan masih bisa dilakukan.
 *
 * Jalankan:
 *   C:\xampp\php\php.exe tools\prune-analytics.php
 *   C:\xampp\php\php.exe tools\prune-analytics.php --dry-run
 *   C:\xampp\php\php.exe tools\prune-analytics.php --days=180
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan dari CLI.');
}

$days = 365;
$dryRun = false;
foreach ($argv as $arg) {
    if ($arg === '--dry-run') {
        $dryRun = true;
    } elseif (preg_match('/^--days=(\d+)$/', $arg, $m)) {
        $days = max(1, (int)$m[1]);
    }
}

try {
    $pdo = getDB();

    $count = $pdo->prepare('SELECT COUNT(*) FROM rental_analytics_events WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)');
    $count->execute([$days]);
    $candidate = (int)$count->fetchColumn();

    if ($dryRun) {
        echo "Dry run: {$candidate} event lebih lama dari {$days} hari akan dihapus.\n";
        exit(0);
    }

    $delete = $pdo->prepare('DELETE FROM rental_analytics_events WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)');
    $delete->execute([$days]);
    $deleted = $delete->rowCount();

    echo "OK: {$deleted} event analitik dihapus (retensi {$days} hari).\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
