<?php
/**
 * Koneksi database CV. Simpati Trans.
 *
 * Kredensial diambil dari config/local.php agar kode tidak bergantung
 * pada satu lingkungan. Jika file tersebut belum ada, nilai default
 * XAMPP dipakai supaya aplikasi tetap dapat dijalankan.
 */

require_once __DIR__ . '/../includes/logger.php';

$__local_config = __DIR__ . '/local.php';
if (is_file($__local_config)) {
    require_once $__local_config;
}
unset($__local_config);

$__db_defaults = [
    'DB_HOST'    => 'localhost',
    'DB_PORT'    => '3306',
    'DB_NAME'    => 'simpati_trans',
    'DB_USER'    => 'root',
    'DB_PASS'    => '',
    'DB_CHARSET' => 'utf8mb4',
];
foreach ($__db_defaults as $__key => $__value) {
    if (!defined($__key)) {
        define($__key, $__value);
    }
}
unset($__db_defaults, $__key, $__value);

if (!function_exists('app_database_unavailable')) {
    /**
     * Tampilkan halaman 503 yang ramah dan catat detail teknis ke log.
     * Tidak pernah membocorkan pesan koneksi ke pengunjung.
     */
    function app_database_unavailable(Throwable $error): void
    {
        app_log('Koneksi database gagal: ' . $error->getMessage(), [
            'host' => defined('DB_HOST') ? DB_HOST : '',
            'database' => defined('DB_NAME') ? DB_NAME : '',
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
        ]);

        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, 'Koneksi database gagal. Periksa config/local.php dan pastikan MySQL berjalan.' . PHP_EOL);
            exit(1);
        }

        require_once __DIR__ . '/../includes/error-page.php';

        if (!headers_sent()) {
            http_response_code(503);
            header('Retry-After: 60');
        }

        if (app_wants_json()) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
                header('Cache-Control: no-store, max-age=0');
            }
            echo json_encode([
                'ok' => false,
                'message' => 'Layanan sedang tidak tersedia. Silakan coba beberapa saat lagi.',
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } else {
            app_render_error_page(
                503,
                'Layanan Sedang Tidak Tersedia',
                'Kami sedang melakukan pemeliharaan singkat. Silakan muat ulang halaman ini beberapa saat lagi.'
            );
        }

        exit;
    }
}

if (!function_exists('getDB')) {
    function getDB()
    {
        static $pdo = null;
        if ($pdo === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 5,
            ];
            try {
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                app_database_unavailable($e);
            }
        }
        return $pdo;
    }
}
