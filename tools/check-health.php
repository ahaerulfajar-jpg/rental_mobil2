<?php
/**
 * Pemeriksaan kesehatan aplikasi CV. Simpati Trans.
 *
 * Jalankan dari CLI:
 *   C:\xampp\php\php.exe tools\check-health.php
 *   C:\xampp\php\php.exe tools\check-health.php --lint
 *
 * Keluar dengan kode 1 bila ada pemeriksaan berstatus FAIL, sehingga bisa
 * dipakai pada skrip deploy/CI sederhana.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan dari CLI.');
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

$runLint = in_array('--lint', $argv, true);
$root = dirname(__DIR__);

$fails = 0;
$warns = 0;

function check_label(string $status): string
{
    return str_pad($status, 4, ' ', STR_PAD_RIGHT);
}

function check_line(string $status, string $message): void
{
    echo '[' . check_label($status) . '] ' . $message . PHP_EOL;
}

function check_ok(string $message): void
{
    check_line('OK', $message);
}

function check_warn(string $message): void
{
    global $warns;
    $warns++;
    check_line('WARN', $message);
}

function check_fail(string $message): void
{
    global $fails;
    $fails++;
    check_line('FAIL', $message);
}

function check_section(string $title): void
{
    echo PHP_EOL . '== ' . $title . ' ==' . PHP_EOL;
}

/* ---------- 1. Lingkungan ---------- */
check_section('Lingkungan');
if (PHP_VERSION_ID >= 80000) {
    check_ok('PHP ' . PHP_VERSION);
} else {
    check_fail('PHP ' . PHP_VERSION . ' terlalu lama; minimal PHP 8.0.');
}

foreach (['pdo_mysql', 'json', 'mbstring', 'openssl', 'fileinfo'] as $ext) {
    if (extension_loaded($ext)) {
        check_ok('Ekstensi ' . $ext . ' tersedia');
    } else {
        check_warn('Ekstensi ' . $ext . ' tidak tersedia');
    }
}

if (is_file($root . '/config/local.php')) {
    check_ok('config/local.php ditemukan');
} else {
    check_warn('config/local.php belum ada; memakai nilai default XAMPP');
}

if (defined('APP_KEY') && APP_KEY !== 'simpati-trans-fallback-key') {
    check_ok('APP_KEY sudah dikonfigurasi');
} else {
    check_warn('APP_KEY masih memakai fallback; isi nilai acak di config/local.php');
}

/* ---------- 2. Folder tulis ---------- */
check_section('Folder yang perlu bisa ditulis');
foreach ([
    'storage/logs',
    'storage/backups',
    'storage/image-originals',
    'assets/uploads',
] as $dir) {
    $path = $root . '/' . $dir;
    if (!is_dir($path)) {
        check_fail($dir . ' tidak ada');
    } elseif (!is_writable($path)) {
        check_fail($dir . ' tidak bisa ditulis');
    } else {
        check_ok($dir . ' bisa ditulis');
    }
}

/* ---------- 3. Proteksi folder internal ---------- */
check_section('Proteksi folder internal');
foreach ([
    '.htaccess',
    'storage/.htaccess',
    'config/.htaccess',
    'includes/.htaccess',
    'tools/.htaccess',
    'docs/.htaccess',
] as $file) {
    if (is_file($root . '/' . $file)) {
        check_ok($file . ' ada');
    } else {
        check_fail($file . ' tidak ada');
    }
}

/* ---------- 4. Database ---------- */
check_section('Database');
$requiredTables = [
    'rental_admin_users',
    'rental_activity_logs',
    'rental_analytics_events',
    'rental_articles',
    'rental_article_categories',
    'rental_bookings',
    'rental_booking_units',
    'rental_booking_unit_requirements',
    'rental_categories',
    'rental_customers',
    'rental_expenses',
    'rental_faqs',
    'rental_inquiries',
    'rental_maintenance',
    'rental_payments',
    'rental_quotations',
    'rental_quotation_items',
    'rental_rate_limits',
    'rental_settings',
    'rental_testimonials',
    'rental_testimonial_photos',
    'rental_transactions',
    'rental_transaction_photos',
    'rental_vehicle_units',
    'rental_vehicles',
];

try {
    $pdo = getDB();
    check_ok('Koneksi database berhasil (' . DB_NAME . ')');

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_values(array_diff($requiredTables, $tables));
    if ($missing) {
        check_fail('Tabel belum tersedia: ' . implode(', ', $missing));
    } else {
        check_ok(count($requiredTables) . ' tabel inti tersedia');
    }

    $admins = (int)$pdo->query('SELECT COUNT(*) FROM rental_admin_users')->fetchColumn();
    $activeAdmins = (int)$pdo->query("SELECT COUNT(*) FROM rental_admin_users WHERE status = 'aktif'")->fetchColumn();
    if ($activeAdmins > 0) {
        check_ok('Akun admin aktif: ' . $activeAdmins . ' dari ' . $admins);
    } else {
        check_warn('Belum ada admin aktif; buka admin/setup.php untuk membuat akun pertama');
    }

    $vehicles = (int)$pdo->query('SELECT COUNT(*) FROM rental_vehicles')->fetchColumn();
    check_ok('Armada terdaftar: ' . $vehicles . ' unit/model');

    // Data kedaluwarsa rate limit dibersihkan berkala oleh aplikasi.
    $expired = (int)$pdo->query('SELECT COUNT(*) FROM rental_rate_limits WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)')->fetchColumn();
    if ($expired > 0) {
        check_warn('Ada ' . $expired . ' baris rate limit kedaluwarsa; akan dibersihkan otomatis');
    } else {
        check_ok('Tabel rate limit tidak menumpuk data lama');
    }
} catch (Throwable $e) {
    check_fail('Database tidak dapat diperiksa: ' . $e->getMessage());
}

/* ---------- 5. Aset CSS/JS ---------- */
check_section('Aset CSS/JS yang dipanggil asset_url()');
$phpFiles = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    if (preg_match('~/(storage|vendor|assets/uploads)/~', $path)) {
        continue;
    }
    $phpFiles[] = $path;
}

$assets = [];
foreach ($phpFiles as $file) {
    $source = (string)file_get_contents($file);
    if (preg_match_all("/asset_url\\(\\s*'([^']+)'\\s*\\)/", $source, $matches)) {
        foreach ($matches[1] as $asset) {
            $assets[$asset] = true;
        }
    }
}
if (!$assets) {
    check_warn('Tidak ada pemanggilan asset_url() yang terdeteksi');
} else {
    $missingAssets = [];
    foreach (array_keys($assets) as $asset) {
        if (!is_file($root . '/' . ltrim($asset, '/'))) {
            $missingAssets[] = $asset;
        }
    }
    if ($missingAssets) {
        check_fail('Aset tidak ditemukan: ' . implode(', ', $missingAssets));
    } else {
        check_ok(count($assets) . ' aset CSS/JS ditemukan');
    }
}

/* ---------- 6. Encoding file ---------- */
check_section('Encoding file PHP/JS/CSS');
$textFiles = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }
    if (!in_array(strtolower($file->getExtension()), ['php', 'js', 'css'], true)) {
        continue;
    }
    $path = str_replace('\\', '/', $file->getPathname());
    if (preg_match('~/(storage|vendor|assets/uploads)/~', $path)) {
        continue;
    }
    $textFiles[] = $path;
}

$bomFiles = [];
$mojibakeFiles = [];
foreach ($textFiles as $file) {
    $source = (string)file_get_contents($file);
    $label = str_replace(str_replace('\\', '/', $root) . '/', '', $file);
    if (strncmp($source, "\xEF\xBB\xBF", 3) === 0) {
        $bomFiles[] = $label;
    }
    // Penanda mojibake umum: a-sirkumfleks, A-sirkumfleks, A-tilde,
    // dan karakter pengganti U+FFFD (byte EF BF BD).
    if (preg_match('/\xC3\xA2|\xC3\x82|\xC3\x83|\xEF\xBF\xBD/', $source)) {
        $mojibakeFiles[] = $label;
    }
}
if ($bomFiles) {
    check_warn('BOM UTF-8 ditemukan: ' . implode(', ', $bomFiles));
} else {
    check_ok('Tidak ada BOM UTF-8');
}
if ($mojibakeFiles) {
    check_warn('Teks mojibake ditemukan: ' . implode(', ', $mojibakeFiles));
} else {
    check_ok('Tidak ada teks mojibake');
}

/* ---------- 7. Log ---------- */
check_section('Log');
$logDir = $root . '/storage/logs';
$logFiles = glob($logDir . '/*.log') ?: [];
if (!$logFiles) {
    check_ok('Belum ada file log');
} else {
    $total = 0;
    foreach ($logFiles as $log) {
        $total += (int)filesize($log);
    }
    check_ok(count($logFiles) . ' file log, total ' . number_format($total / 1024, 1, ',', '.') . ' KB');
    $phpLog = $logDir . '/php-error.log';
    if (is_file($phpLog) && filesize($phpLog) > 0) {
        check_warn('php-error.log berisi data; periksa bila ada error baru');
    }
}

/* ---------- 8. Lint opsional ---------- */
if ($runLint) {
    check_section('PHP lint');
    $failed = 0;
    foreach ($phpFiles as $file) {
        $output = [];
        $code = 0;
        exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file) . ' 2>&1', $output, $code);
        if ($code !== 0) {
            $failed++;
            check_fail('Sintaks bermasalah: ' . str_replace($root . '/', '', $file));
            echo '       ' . implode(PHP_EOL . '       ', $output) . PHP_EOL;
        }
    }
    if ($failed === 0) {
        check_ok(count($phpFiles) . ' file PHP lolos lint');
    }
}

/* ---------- Ringkasan ---------- */
echo PHP_EOL . '----------------------------------------' . PHP_EOL;
echo 'FAIL: ' . $fails . ' | WARN: ' . $warns . PHP_EOL;

if ($fails > 0) {
    echo 'Status: PERLU DIPERBAIKI' . PHP_EOL;
    exit(1);
}

echo 'Status: SEHAT' . PHP_EOL;
exit(0);
