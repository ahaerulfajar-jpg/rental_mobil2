<?php
/**
 * Rate limit sederhana berbasis database untuk endpoint publik.
 *
 * Tabel: rental_rate_limits (dibuat oleh tools/migrate-rate-limits.php).
 * Identifier disimpan sebagai hash agar alamat IP mentah tidak tersimpan.
 */

require_once __DIR__ . '/../config/database.php';

if (!function_exists('rate_limit_identifier')) {
    function rate_limit_identifier(): string
    {
        $ip = app_client_ip();
        $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        $key = defined('APP_KEY') ? (string)APP_KEY : 'simpati-trans-fallback-key';

        return hash('sha256', $ip . '|' . $ua . '|' . $key);
    }
}

if (!function_exists('rate_limit_hit')) {
    /**
     * Catat satu percobaan dan tentukan apakah masih diizinkan.
     *
     * @return array{allowed:bool,limit:int,remaining:int,retry_after:int}
     */
    function rate_limit_hit(string $bucket, int $limit, int $windowSeconds): array
    {
        $limit = max(1, $limit);
        $windowSeconds = max(1, $windowSeconds);
        $result = [
            'allowed'     => true,
            'limit'       => $limit,
            'remaining'   => $limit,
            'retry_after' => 0,
        ];

        try {
            $pdo = getDB();

            // Bersihkan data kedaluwarsa sesekali (1 dari 100 request).
            if (random_int(1, 100) === 1) {
                $pdo->exec('DELETE FROM rental_rate_limits WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
            }

            $sql = 'INSERT INTO rental_rate_limits (bucket, identifier_hash, hits, window_start, expires_at)
                    VALUES (?, ?, 1, NOW(), DATE_ADD(NOW(), INTERVAL ' . $windowSeconds . ' SECOND))
                    ON DUPLICATE KEY UPDATE
                        hits = IF(expires_at <= NOW(), 1, hits + 1),
                        window_start = IF(expires_at <= NOW(), NOW(), window_start),
                        expires_at = IF(expires_at <= NOW(), DATE_ADD(NOW(), INTERVAL ' . $windowSeconds . ' SECOND), expires_at)';
            $pdo->prepare($sql)->execute([$bucket, rate_limit_identifier()]);

            $stmt = $pdo->prepare('SELECT hits, GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), expires_at)) AS ttl
                                   FROM rental_rate_limits
                                   WHERE bucket = ? AND identifier_hash = ? LIMIT 1');
            $stmt->execute([$bucket, rate_limit_identifier()]);
            $row = $stmt->fetch();

            if ($row) {
                $hits = (int)$row['hits'];
                $result['remaining'] = max(0, $limit - $hits);
                if ($hits > $limit) {
                    $result['allowed'] = false;
                    $result['retry_after'] = max(1, (int)$row['ttl']);
                }
            }
        } catch (Throwable $e) {
            // Fail-open: bila tabel belum ada / DB sibuk, jangan hentikan
            // layanan pelanggan. Masalah tetap dicatat untuk ditindaklanjuti.
            app_log('Rate limit tidak tersedia: ' . $e->getMessage(), ['bucket' => $bucket]);
        }

        return $result;
    }
}

if (!function_exists('rate_limit_headers')) {
    function rate_limit_headers(array $result): void
    {
        if (PHP_SAPI === 'cli' || headers_sent()) {
            return;
        }

        header('X-RateLimit-Limit: ' . (int)$result['limit']);
        header('X-RateLimit-Remaining: ' . (int)$result['remaining']);

        if (empty($result['allowed'])) {
            header('Retry-After: ' . (int)$result['retry_after']);
        }
    }
}
