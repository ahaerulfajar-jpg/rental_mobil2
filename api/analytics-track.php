<?php
/**
 * Endpoint pencatatan analytics publik.
 * Tidak menyimpan alamat IP maupun user-agent mentah.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/rate-limit.php';

date_default_timezone_set('Asia/Makassar');
// Jangan masukkan kunjungan administrator ke statistik pengunjung publik.
if (!empty($_SESSION['admin_id'])) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(200);
    echo json_encode(['ok' => true, 'ignored' => true]);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

function analytics_reply($status, $payload) {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function analytics_clean($value, $max = 255) {
    if (!is_scalar($value)) return '';
    $value = trim(strip_tags((string)$value));
    $value = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value);
    $value = preg_replace('/\s+/u', ' ', $value);
    return function_exists('mb_substr') ? mb_substr($value, 0, $max, 'UTF-8') : substr($value, 0, $max);
}
function analytics_key($value) {
    $value = (string)$value;
    return preg_match('/^[a-fA-F0-9_-]{16,64}$/', $value) ? $value : '';
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    analytics_reply(405, ['ok' => false, 'message' => 'Method tidak diizinkan.']);
}

if (!app_request_is_same_origin()) {
    analytics_reply(403, ['ok' => false, 'message' => 'Permintaan tidak diizinkan.']);
}

// Batasi lonjakan event: maksimal 120 event per menit per pengunjung.
$rate = rate_limit_hit('analytics', 120, 60);
rate_limit_headers($rate);
if (!$rate['allowed']) {
    analytics_reply(429, ['ok' => false, 'message' => 'Terlalu banyak event. Silakan coba lagi.']);
}

$raw = file_get_contents('php://input', false, null, 0, 8193);
if ($raw === false || strlen($raw) > 8192) {
    analytics_reply(413, ['ok' => false, 'message' => 'Payload terlalu besar.']);
}
$data = json_decode($raw, true);
if (!is_array($data)) {
    analytics_reply(400, ['ok' => false, 'message' => 'Payload tidak valid.']);
}

$eventType = analytics_clean($data['event_type'] ?? '', 30);
if (!in_array($eventType, ['page_view', 'item_view', 'whatsapp_click'], true)) {
    analytics_reply(422, ['ok' => false, 'message' => 'Jenis event tidak dikenal.']);
}
$visitorKey = analytics_key($data['visitor_key'] ?? '');
$sessionKey = analytics_key($data['session_key'] ?? '');
if ($visitorKey === '' || $sessionKey === '') {
    analytics_reply(422, ['ok' => false, 'message' => 'Identitas pengunjung tidak valid.']);
}

$pageKey = analytics_clean($data['page_key'] ?? 'unknown', 190);
$pageKey = preg_replace('/[^a-zA-Z0-9._:\/-]/', '', $pageKey);
if ($pageKey === '') $pageKey = 'unknown';
$pageTitle = analytics_clean($data['page_title'] ?? '', 255);
$contentType = analytics_clean($data['content_type'] ?? '', 30);
if (!in_array($contentType, ['', 'page', 'vehicle', 'tour', 'hotel'], true)) $contentType = '';
$contentId = analytics_clean($data['content_id'] ?? '', 100);
$contentName = analytics_clean($data['content_name'] ?? '', 255);
$referrerHost = strtolower(analytics_clean($data['referrer_host'] ?? '', 190));
$referrerHost = preg_replace('/[^a-z0-9.:-]/', '', $referrerHost);
$trafficSource = analytics_clean($data['traffic_source'] ?? 'Direct', 100);
$trafficMedium = analytics_clean($data['traffic_medium'] ?? 'none', 100);
$campaign = analytics_clean($data['campaign'] ?? '', 150);
$deviceType = analytics_clean($data['device_type'] ?? 'unknown', 20);
if (!in_array($deviceType, ['mobile', 'tablet', 'desktop', 'unknown'], true)) $deviceType = 'unknown';

if ($eventType === 'item_view' && !in_array($contentType, ['vehicle', 'tour', 'hotel'], true)) {
    analytics_reply(422, ['ok' => false, 'message' => 'Jenis konten tidak valid.']);
}
if ($eventType === 'whatsapp_click' && $contentType === '') $contentType = 'page';

try {
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO rental_analytics_events
        (event_type, visitor_key, session_key, page_key, page_title, content_type, content_id, content_name, referrer_host, traffic_source, traffic_medium, campaign, device_type, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $eventType,
        $visitorKey,
        $sessionKey,
        $pageKey,
        $pageTitle !== '' ? $pageTitle : null,
        $contentType !== '' ? $contentType : null,
        $contentId !== '' ? $contentId : null,
        $contentName !== '' ? $contentName : null,
        $referrerHost !== '' ? $referrerHost : null,
        $trafficSource !== '' ? $trafficSource : 'Direct',
        $trafficMedium !== '' ? $trafficMedium : 'none',
        $campaign !== '' ? $campaign : null,
        $deviceType,
        date('Y-m-d H:i:s')
    ]);
    analytics_reply(200, ['ok' => true]);
} catch (Throwable $e) {
    error_log('Simpati Trans analytics: ' . $e->getMessage());
    analytics_reply(500, ['ok' => false, 'message' => 'Analytics belum dapat menyimpan data.']);
}
