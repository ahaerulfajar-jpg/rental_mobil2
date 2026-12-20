<?php
/**
 * Bootstrap aplikasi CV. Simpati Trans.
 *
 * Tanggung jawab:
 * - memuat konfigurasi lokal (config/local.php)
 * - mendeteksi BASE_URL secara otomatis agar tidak terikat XAMPP
 * - menyiapkan session yang aman dan header keamanan
 * - mencatat error ke storage/logs, bukan ke browser
 */

require_once __DIR__ . '/../includes/logger.php';

$__local_config = __DIR__ . '/local.php';
if (is_file($__local_config)) {
    require_once $__local_config;
}
unset($__local_config);

/* ---------- Zona waktu konsisten di semua server ---------- */
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', 'Asia/Makassar');
}
date_default_timezone_set(APP_TIMEZONE);

/* ---------- Identitas situs (bisa dioverride dari local.php) ---------- */
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'CV. Simpati Trans Makassar');
}
if (!defined('WA_NUMBER')) {
    define('WA_NUMBER', '6281242265207');
}
if (!defined('APP_KEY')) {
    // Fallback lokal; sebaiknya tentukan APP_KEY di config/local.php.
    define('APP_KEY', 'simpati-trans-fallback-key');
}

/* ---------- Base URL portabel ---------- */
if (!function_exists('is_https')) {
    function is_https(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }
        // Hanya percaya header proxy bila memang dikonfigurasi.
        if (defined('TRUST_PROXY') && TRUST_PROXY) {
            $proto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
            if ($proto === 'https') {
                return true;
            }
            if (strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? ''))) === 'on') {
                return true;
            }
        }
        return false;
    }
}

/* ---------- Redirect HTTPS opsional (set FORCE_HTTPS di local.php) ---------- */
if (
    PHP_SAPI !== 'cli'
    && defined('FORCE_HTTPS')
    && FORCE_HTTPS
    && !is_https()
    && !headers_sent()
) {
    $__host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string)($_SERVER['HTTP_HOST'] ?? ''));
    $__host = preg_replace('/:80$/', '', (string)$__host);
    if ($__host !== '') {
        $__uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        header('Location: https://' . $__host . $__uri, true, 301);
        exit;
    }
}
unset($__host, $__uri);

if (!function_exists('app_request_is_same_origin')) {
    /**
     * Tolak POST lintas situs pada endpoint publik.
     * Origin yang tidak dikirim (mis. sebagian klien lama) tetap diizinkan
     * agar tidak memutus alur yang sah.
     */
    function app_request_is_same_origin(): bool
    {
        $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            $originHost = parse_url($origin, PHP_URL_HOST);
            $requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');
            $requestHost = preg_replace('/:\d+$/', '', $requestHost);

            if (!$originHost || strcasecmp((string)$originHost, $requestHost) !== 0) {
                return false;
            }
        }

        $fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($fetchSite === 'cross-site') {
            return false;
        }

        return true;
    }
}

if (!function_exists('app_detect_base_url')) {
    /**
     * Hitung URL path folder aplikasi relatif terhadap document root.
     * Contoh: C:/xampp/htdocs/rental mobil -> /rental mobil/
     */
    function app_detect_base_url(): string
    {
        $docRoot = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : '';
        $appRoot = realpath(dirname(__DIR__));

        if ($docRoot === false || $appRoot === false) {
            return '/';
        }

        $docRoot = rtrim(str_replace('\\', '/', $docRoot), '/');
        $appRoot = rtrim(str_replace('\\', '/', $appRoot), '/');

        if ($docRoot === '' || $appRoot === '') {
            return '/';
        }

        $length = strlen($docRoot);
        if (strncasecmp($appRoot, $docRoot, $length) !== 0) {
            return '/';
        }

        $relative = substr($appRoot, $length);
        $relative = trim(str_replace('\\', '/', $relative), '/');

        return $relative === '' ? '/' : '/' . $relative . '/';
    }
}

if (!defined('BASE_URL')) {
    define('BASE_URL', app_detect_base_url());
}
if (!defined('ADMIN_PATH')) {
    define('ADMIN_PATH', rtrim(BASE_URL, '/') . '/admin/');
}

if (!function_exists('app_clean_public_path')) {
    /**
     * Normalisasi path publik ke URL bersih (tanpa .php).
     * Dipakai agar link lama .php tetap menghasilkan URL kanonis baru.
     */
    function app_clean_public_path($path = '')
    {
        $path = str_replace('\\', '/', trim((string)$path));
        $path = ltrim($path, '/');
        if ($path === '' || $path === 'index.php') {
            return '';
        }

        $parts = explode('?', $path, 2);
        $name = $parts[0];
        $query = isset($parts[1]) ? $parts[1] : '';

        if ($name === 'artikel-detail.php') {
            parse_str($query, $params);
            $slug = trim((string)($params['slug'] ?? ''));
            unset($params['slug']);
            $clean = 'artikel/' . rawurlencode($slug !== '' ? $slug : '');
            $clean = rtrim($clean, '/');
            $remaining = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
            return $remaining !== '' ? $clean . '?' . $remaining : $clean;
        }

        if (substr($name, -4) === '.php') {
            $name = substr($name, 0, -4);
        }

        return $query !== '' ? $name . '?' . $query : $name;
    }
}

if (!function_exists('base_url')) {
    function base_url($path = '')
    {
        $base = str_replace('%20', ' ', BASE_URL);
        $base = rtrim($base, '/');
        $path = app_clean_public_path($path);
        if ($path === '') return $base . '/';
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('admin_url')) {
    function admin_url($path = '')
    {
        $base = str_replace('%20', ' ', ADMIN_PATH);
        $base = rtrim($base, '/');
        if ($path === '') return $base . '/';
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset_url')) {
    /**
     * URL aset statis (CSS/JS/gambar) dengan penanda versi dari waktu ubah file.
     *
     * Contoh hasil: /rental mobil/css/style.css?v=1763000000
     * Tujuan: saat file diubah, browser langsung mengambil versi baru tanpa
     * menunggu cache 7/30 hari. Bila file tidak ditemukan, URL dikembalikan
     * tanpa versi agar tidak mematikan halaman.
     */
    function asset_url($path)
    {
        $relative = ltrim(str_replace('\\', '/', (string)$path), '/');
        if ($relative === '') {
            return base_url();
        }

        $file = dirname(__DIR__) . '/' . $relative;
        $url = base_url($relative);
        if (!is_file($file)) {
            return $url;
        }

        return $url . (strpos($url, '?') === false ? '?' : '&') . 'v=' . filemtime($file);
    }
}

/* ---------- Error handling: log internal, tampilkan pesan ramah ---------- */
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}
ini_set('log_errors', '1');
ini_set('error_log', app_log_dir() . DIRECTORY_SEPARATOR . 'php-error.log');

if (!function_exists('app_handle_fatal_error')) {
    function app_handle_fatal_error(): void
    {
        $error = error_get_last();
        if (!$error || !in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
            return;
        }

        app_log('Fatal error: ' . $error['message'], [
            'file' => $error['file'] ?? '',
            'line' => $error['line'] ?? 0,
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
        ]);

        if (PHP_SAPI === 'cli') {
            return;
        }

        if (!headers_sent()) {
            require_once __DIR__ . '/../includes/error-page.php';
            app_render_error_page(
                500,
                'Terjadi Kesalahan',
                'Maaf, terjadi kendala teknis saat memuat halaman ini. Silakan coba beberapa saat lagi.'
            );
        }
    }
}
register_shutdown_function('app_handle_fatal_error');

/* ---------- Session aman ---------- */
if (session_status() === PHP_SESSION_NONE) {
    $__session_options = [
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($__session_options);
    } else {
        session_set_cookie_params(
            $__session_options['lifetime'],
            $__session_options['path'] . '; samesite=' . $__session_options['samesite'],
            $__session_options['domain'],
            $__session_options['secure'],
            $__session_options['httponly']
        );
    }
    unset($__session_options);
    session_start();
}

/* ---------- Header keamanan ---------- */
if (!function_exists('send_security_headers')) {
    function send_security_headers(): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
        header('X-Permitted-Cross-Domain-Policies: none');

        if (is_https()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }

        // Tahap awal: Report-Only agar tidak memutus inline script yang ada.
        // Setelah semua inline script dirapikan, kebijakan ini bisa diubah
        // menjadi Content-Security-Policy (enforced).
        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "img-src 'self' data: https:",
            "font-src 'self' data: https://fonts.gstatic.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://translate.googleapis.com https://www.gstatic.com",
            "script-src 'self' 'unsafe-inline' https://translate.google.com https://translate.googleapis.com https://translate-pa.googleapis.com https://www.googletagmanager.com https://www.google-analytics.com",
            "connect-src 'self' https://translate.googleapis.com https://translate-pa.googleapis.com https://www.google-analytics.com https://www.googletagmanager.com https://region1.google-analytics.com",
            "frame-src 'self' https://translate.google.com https://www.googletagmanager.com",
            "worker-src 'self' blob:",
        ]);
        header('Content-Security-Policy-Report-Only: ' . $csp);
    }
}
send_security_headers();

/* ---------- Preferensi bahasa ---------- */
$__simpati_lang = isset($_GET['lang']) ? strtolower(trim((string)$_GET['lang'])) : '';
if (in_array($__simpati_lang, ['id', 'en'], true)) {
    if (!headers_sent()) {
        setcookie('simpati_lang', $__simpati_lang, [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'secure'   => is_https(),
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE['simpati_lang'] = $__simpati_lang;
}
unset($__simpati_lang);

/* ---------- Helper umum ---------- */
if (!function_exists('redirect')) {
    function redirect($url)
    {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in()
    {
        return isset($_SESSION['admin_id']);
    }
}

if (!function_exists('require_login')) {
    function require_login()
    {
        if (!is_logged_in()) {
            redirect(admin_url('login.php'));
        }
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token()
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field()
    {
        $token = csrf_token();
        echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
                die('Token CSRF tidak valid.');
            }
        }
    }
}
