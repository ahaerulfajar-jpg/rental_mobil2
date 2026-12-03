<?php
/**
 * Halaman error mandiri (tidak membutuhkan database) agar pengunjung
 * tetap mendapat pesan yang ramah saat terjadi gangguan.
 */

if (!function_exists('app_error_home_url')) {
    function app_error_home_url(): string
    {
        if (defined('BASE_URL')) {
            $base = str_replace('%20', ' ', (string)BASE_URL);
            return str_replace(' ', '%20', rtrim($base, '/')) . '/';
        }
        return '/';
    }
}

if (!function_exists('app_wants_json')) {
    function app_wants_json(): bool
    {
        $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if (strpos($script, '/api/') !== false) {
            return true;
        }
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        return strpos($accept, 'application/json') !== false
            && strpos($accept, 'text/html') === false;
    }
}

if (!function_exists('app_render_error_page')) {
    /**
     * @param int    $status  HTTP status code.
     * @param string $title   Judul singkat.
     * @param string $message Penjelasan untuk pengunjung.
     */
    function app_render_error_page(int $status, string $title, string $message): void
    {
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, $status . ' ' . $title . ': ' . $message . PHP_EOL);
            return;
        }

        if (!headers_sent()) {
            // Saat dipanggil sebagai ErrorDocument Apache, REDIRECT_STATUS
            // sama dengan status yang diminta. Menyetel ulang status yang
            // sama memicu rekursi internal dan body kosong.
            $redirectStatus = isset($_SERVER['REDIRECT_STATUS']) ? (int)$_SERVER['REDIRECT_STATUS'] : 0;
            if ($redirectStatus !== $status) {
                http_response_code($status);
            }
            header('Content-Type: text/html; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store, max-age=0');
        }

        $home = htmlspecialchars(app_error_home_url(), ENT_QUOTES, 'UTF-8');
        $titleSafe = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $messageSafe = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $code = (string)$status;

        echo '<!DOCTYPE html>' . "\n";
        echo '<html lang="id"><head><meta charset="utf-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<meta name="robots" content="noindex">';
        echo '<title>' . $titleSafe . ' — CV. Simpati Trans Makassar</title>';
        echo '<style>'
            . ':root{--red:#c8102e;--dark:#101828;--muted:#475467}'
            . '*{box-sizing:border-box}'
            . 'body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;'
            . 'font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f7f8fa;color:var(--dark)}'
            . '.card{width:100%;max-width:640px;background:#fff;border:1px solid #e4e7ec;border-radius:20px;'
            . 'padding:40px 32px;text-align:center;box-shadow:0 24px 60px rgba(16,24,40,.08)}'
            . '.code{display:inline-block;font-size:14px;font-weight:700;letter-spacing:.18em;'
            . 'color:var(--red);background:rgba(200,16,46,.08);padding:6px 14px;border-radius:999px}'
            . 'h1{font-size:clamp(24px,4vw,32px);margin:18px 0 10px;line-height:1.2}'
            . 'p{margin:0 auto 26px;max-width:46ch;color:var(--muted);line-height:1.7}'
            . '.btn{display:inline-block;text-decoration:none;font-weight:700;padding:13px 22px;'
            . 'border-radius:12px;background:var(--red);color:#fff}'
            . '.btn:focus-visible{outline:3px solid rgba(200,16,46,.35);outline-offset:3px}'
            . '.brand{margin-top:26px;font-size:13px;color:#98a2b3}'
            . '</style></head><body><main class="card" role="main">';
        echo '<span class="code">' . $code . '</span>';
        echo '<h1>' . $titleSafe . '</h1>';
        echo '<p>' . $messageSafe . '</p>';
        echo '<a class="btn" href="' . $home . '">Kembali ke Beranda</a>';
        echo '<div class="brand">CV. Simpati Trans Makassar</div>';
        echo '</main></body></html>';
    }
}
