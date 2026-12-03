<?php
/**
 * Endpoint form kontak publik.
 * Menyimpan data pelanggan lalu mengembalikan respons yang dipakai
 * JavaScript untuk membuka WhatsApp.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/rate-limit.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function contact_reply(int $status, array $payload, array $rate = []): void
{
    http_response_code($status);
    if ($rate) {
        rate_limit_headers($rate);
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    contact_reply(405, ['ok' => false, 'message' => 'Metode tidak diizinkan.']);
}

if (!app_request_is_same_origin()) {
    contact_reply(403, ['ok' => false, 'message' => 'Permintaan tidak diizinkan.']);
}

$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 65536) {
    contact_reply(413, ['ok' => false, 'message' => 'Data yang dikirim terlalu besar.']);
}

// Batasi spam: maksimal 5 kiriman per 10 menit untuk setiap pengunjung.
$rate = rate_limit_hit('contact', 5, 600);
if (!$rate['allowed']) {
    contact_reply(429, [
        'ok' => false,
        'message' => 'Terlalu banyak permintaan. Silakan coba lagi dalam beberapa menit.',
    ], $rate);
}

// Honeypot sederhana: field ini tidak boleh diisi manusia.
if (!empty($_POST['website'])) {
    contact_reply(200, ['ok' => true, 'message' => 'Terima kasih.'], $rate);
}

try {
    create_public_lead($_POST);
    contact_reply(200, [
        'ok' => true,
        'message' => 'Permintaan Anda sudah kami terima. Silakan lanjutkan ke WhatsApp untuk respon lebih cepat.',
    ], $rate);
} catch (RuntimeException $e) {
    // Kesalahan validasi memang perlu ditampilkan agar pelanggan dapat memperbaiki.
    contact_reply(422, ['ok' => false, 'message' => $e->getMessage()], $rate);
} catch (Throwable $e) {
    app_log('Form kontak gagal diproses: ' . $e->getMessage(), [
        'uri' => $_SERVER['REQUEST_URI'] ?? '',
    ]);
    contact_reply(500, [
        'ok' => false,
        'message' => 'Permintaan belum dapat diproses. Silakan coba lagi atau hubungi kami lewat WhatsApp.',
    ], $rate);
}
