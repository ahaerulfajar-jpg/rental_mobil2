<?php
/**
 * Backup database CV. Simpati Trans.
 *
 * Jalankan: php tools/backup-db.php
 *
 * Hasil: storage/backups/simpati_trans-YYYYmmdd-HHMMSS.sql
 * Restore (contoh):
 *   mysql -u user -p simpati_trans < storage/backups/file.sql
 *
 * Bila mysqldump tidak ada di PATH, set MYSQLDUMP_BIN di config/local.php.
 *
 * Backup lama otomatis dihapus, menyisakan 14 file terbaru.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip backup hanya dapat dijalankan dari CLI.');
}

$backupDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups';
if (!is_dir($backupDir) && !@mkdir($backupDir, 0775, true)) {
    fwrite(STDERR, "Gagal membuat folder backup: {$backupDir}\n");
    exit(1);
}

/* Cari mysqldump: konfigurasi -> PATH -> lokasi umum (XAMPP/VPS). */
$candidates = [];
if (defined('MYSQLDUMP_BIN') && MYSQLDUMP_BIN !== '') {
    $candidates[] = MYSQLDUMP_BIN;
}
$candidates[] = 'mysqldump';
$candidates[] = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
$candidates[] = '/usr/bin/mysqldump';
$candidates[] = '/usr/local/bin/mysqldump';

$dump = null;
foreach ($candidates as $candidate) {
    if (strpos($candidate, '/') !== false || strpos($candidate, '\\') !== false) {
        if (is_file($candidate) && is_executable($candidate)) {
            $dump = $candidate;
        }
    } else {
        $dump = $candidate;
    }
    if ($dump !== null) {
        break;
    }
}
if ($dump === null) {
    fwrite(STDERR, "mysqldump tidak ditemukan. Pasang MySQL client atau set MYSQLDUMP_BIN di config/local.php.\n");
    exit(1);
}

$filename = 'simpati_trans-' . date('Ymd-His') . '.sql';
$target = $backupDir . DIRECTORY_SEPARATOR . $filename;

/* Kredensial lewat file sementara agar tidak tampil di daftar proses. */
$optionFile = tempnam(sys_get_temp_dir(), 'simpati-db-');
$optionContent = "[client]\n"
    . 'host=' . DB_HOST . "\n"
    . 'port=' . DB_PORT . "\n"
    . 'user=' . DB_USER . "\n"
    . 'password=' . DB_PASS . "\n"
    . "default-character-set=utf8mb4\n";
if (@file_put_contents($optionFile, $optionContent) === false) {
    fwrite(STDERR, "Gagal menulis konfigurasi sementara.\n");
    exit(1);
}

$command = escapeshellarg($dump)
    . ' --defaults-extra-file=' . escapeshellarg($optionFile)
    . ' --single-transaction --quick --routines --triggers --no-tablespaces'
    . ' ' . escapeshellarg(DB_NAME)
    . ' > ' . escapeshellarg($target);

$output = [];
$exitCode = 0;
exec($command . ' 2>&1', $output, $exitCode);

@unlink($optionFile);

if ($exitCode !== 0 || !is_file($target) || filesize($target) === 0) {
    @unlink($target);
    fwrite(STDERR, "Backup gagal (kode {$exitCode}).\n" . implode("\n", $output) . "\n");
    exit(1);
}

/* Simpan maksimal 14 backup terbaru. */
$files = glob($backupDir . DIRECTORY_SEPARATOR . 'simpati_trans-*.sql') ?: [];
usort($files, static function ($a, $b) {
    return filemtime($b) <=> filemtime($a);
});
foreach (array_slice($files, 14) as $old) {
    @unlink($old);
}

$size = filesize($target);
echo "OK: backup dibuat\n";
echo "File : {$target}\n";
echo "Ukuran: " . number_format($size / 1024, 1, ',', '.') . " KB\n";
echo "Restore: mysql -u " . DB_USER . ' -p ' . DB_NAME . ' < ' . escapeshellarg($target) . "\n";
