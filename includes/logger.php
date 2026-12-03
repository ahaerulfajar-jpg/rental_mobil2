<?php
/**
 * Logger terpusat CV. Simpati Trans.
 *
 * Semua error aplikasi ditulis ke storage/logs/ agar tidak pernah
 * ditampilkan ke pengunjung. Folder ini diblokir dari akses web
 * melalui storage/.htaccess.
 */

if (!defined('APP_LOG_DIR')) {
    define('APP_LOG_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs');
}

if (!function_exists('app_log_dir')) {
    function app_log_dir(): string
    {
        if (!is_dir(APP_LOG_DIR)) {
            @mkdir(APP_LOG_DIR, 0775, true);
        }
        return APP_LOG_DIR;
    }
}

if (!function_exists('app_log')) {
    /**
     * Tulis satu baris log. Tidak pernah melempar exception agar
     * kegagalan logging tidak memutus alur bisnis.
     */
    function app_log(string $message, array $context = []): void
    {
        try {
            $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;

            if ($context) {
                $json = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                if ($json !== false) {
                    $line .= ' ' . $json;
                }
            }

            $file = app_log_dir() . DIRECTORY_SEPARATOR . 'app-' . date('Y-m-d') . '.log';
            @file_put_contents($file, $line . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (Throwable $e) {
            // Upaya terakhir: gunakan error_log bawaan PHP.
            error_log($message);
        }
    }
}

if (!function_exists('app_client_ip')) {
    /**
     * Alamat IP pengunjung. Header proxy tidak dipercaya secara default
     * agar tidak bisa dipalsukan; aktifkan TRUST_PROXY di local.php bila
     * aplikasi berada di belakang reverse proxy tepercaya.
     */
    function app_client_ip(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

        $trustProxy = defined('TRUST_PROXY') && TRUST_PROXY;
        if ($trustProxy) {
            $forwarded = (string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
            if ($forwarded !== '') {
                $first = trim(explode(',', $forwarded)[0]);
                if (filter_var($first, FILTER_VALIDATE_IP)) {
                    $ip = $first;
                }
            }
        }

        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}
