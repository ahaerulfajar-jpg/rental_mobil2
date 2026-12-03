<?php
/**
 * Bersihkan riwayat aktivitas yang lebih lama dari 30 hari.
 *
 * Aturan:
 * - Semua aktivitas (module apa pun) dihapus setelah 30 hari.
 * - Log login/logout (module = auth) disimpan permanen.
 * - Pembersihan otomatis juga berjalan saat admin membuka halaman admin,
 *   maksimal sekali sehari. Skrip ini memaksa pembersihan sekarang.
 *
 * Jalankan:
 *   C:\xampp\php\php.exe tools\prune-activity-logs.php
 *   C:\xampp\php\php.exe tools\prune-activity-logs.php --dry-run
 */

require_once __DIR__ . '/../admin/_init.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan dari CLI.');
}

$retentionDays = 30;
$pdo = admin_db();
$dryRun = in_array('--dry-run', $argv ?? [], true);

try {
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM rental_activity_logs
        WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
          AND (module IS NULL OR module <> ?)');
    $countStmt->execute([$retentionDays, 'auth']);
    $candidate = (int)$countStmt->fetchColumn();
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL menghitung riwayat aktivitas: ' . $e->getMessage() . "\n");
    exit(1);
}

if ($dryRun) {
    echo "Dry run: {$candidate} baris aktivitas non-auth lebih lama dari {$retentionDays} hari akan dihapus.\n";
    echo "Log login/logout (module auth) tidak akan dihapus.\n";
    exit(0);
}

$deleted = admin_prune_activity_logs(true);

$markerStmt = $pdo->prepare('SELECT setting_value FROM rental_settings WHERE setting_key = ? LIMIT 1');
$markerStmt->execute(['activity_last_purge_at']);
$lastPurge = (string)$markerStmt->fetchColumn();

echo "OK: {$deleted} baris riwayat aktivitas dihapus (retensi {$retentionDays} hari, log auth dikecualikan).\n";
echo 'Pembersihan terakhir: ' . ($lastPurge !== '' ? $lastPurge : '-') . "\n";

if ($lastPurge === '') {
    fwrite(STDERR, "PERINGATAN: penanda activity_last_purge_at tidak tersimpan.\n");
    exit(1);
}
