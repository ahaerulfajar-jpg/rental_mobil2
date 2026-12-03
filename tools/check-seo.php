<?php
/**
 * Audit SEO dasar CV. Simpati Trans.
 *
 * Jalankan: C:\xampp\php\php.exe tools\check-seo.php
 * Memeriksa title, description, canonical, meta robots, Open Graph,
 * JSON-LD, H1, alt gambar, robots.txt, dan sitemap.xml.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/seo.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip audit hanya dapat dijalankan dari CLI.');
}

$origin = seo_origin();
$overrideBase = trim((string)($argv[1] ?? getenv('SEO_BASE_URL') ?? ''));
if ($overrideBase !== '') {
    $base = rtrim($overrideBase, '/');
} else {
    $folder = basename(dirname(__DIR__));
    $isWebRoot = in_array(strtolower($folder), ['htdocs', 'www', 'public_html', 'web'], true);
    $basePath = $isWebRoot ? '' : '/' . rawurlencode($folder);
    $base = $origin . $basePath;
}

$pages = [
    'index.php' => 'index.php',
    'rental.php' => 'rental.php',
    'event.php' => 'event.php',
    'tour.php' => 'tour.php',
    'galeri.php' => 'galeri.php',
    'artikel.php' => 'artikel.php',
    'artikel.php?q=toraja' => 'artikel.php?q=toraja',
    'artikel.php?kategori=paket-wisata' => 'artikel.php?kategori=paket-wisata',
    'artikel.php?sort=views' => 'artikel.php?sort=views',
    'artikel.php?page=2' => 'artikel.php?page=2',
    'artikel-detail.php?slug=rental-mobil-makassar' => 'artikel-detail.php?slug=rental-mobil-makassar',
    'kontak.php' => 'kontak.php',
    'kebijakan-privasi.php' => 'kebijakan-privasi.php',
    'syarat-ketentuan.php' => 'syarat-ketentuan.php',
];

$fail = 0;
$warn = 0;
$ok = 0;
$titles = [];

function seo_fetch(string $url): array
{
    $ctx = stream_context_create([
        'http' => [
            'ignore_errors' => true,
            'timeout' => 25,
            'header' => "User-Agent: SimpatiTrans-SEO-Audit/1.0\r\n",
        ],
    ]);
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header) && is_array($http_response_header)) {
        foreach ($http_response_header as $line) {
            if (preg_match('~^HTTP/\S+\s+(\d{3})~', $line, $m)) {
                $status = (int)$m[1];
            }
        }
    }
    return ['status' => $status, 'body' => $body === false ? '' : $body];
}

function seo_attr(string $html, string $tag, string $attr): string
{
    $pattern = '~<' . preg_quote($tag, '~') . '\b[^>]*\b' . preg_quote($attr, '~') . '\s*=\s*(["\'])(.*?)\1~is';
    if (preg_match($pattern, $html, $m)) {
        return html_entity_decode(trim($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function seo_meta_content(string $html, string $name): string
{
    $pattern = '~<meta\b[^>]*\bname\s*=\s*(["\'])' . preg_quote($name, '~') . '\1[^>]*\bcontent\s*=\s*(["\'])(.*?)\2~is';
    if (preg_match($pattern, $html, $m)) {
        return html_entity_decode(trim($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $pattern = '~<meta\b[^>]*\bcontent\s*=\s*(["\'])(.*?)\1[^>]*\bname\s*=\s*(["\'])' . preg_quote($name, '~') . '\3~is';
    if (preg_match($pattern, $html, $m)) {
        return html_entity_decode(trim($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function seo_og_content(string $html, string $property): string
{
    $pattern = '~<meta\b[^>]*\bproperty\s*=\s*(["\'])' . preg_quote($property, '~') . '\1[^>]*\bcontent\s*=\s*(["\'])(.*?)\2~is';
    if (preg_match($pattern, $html, $m)) {
        return html_entity_decode(trim($m[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    return '';
}

function seo_report(string $level, string $label, string $message): void
{
    global $fail, $warn, $ok;
    if ($level === 'FAIL') $fail++;
    elseif ($level === 'WARN') $warn++;
    else $ok++;
    echo '[' . $level . '] ' . $label . ' — ' . $message . "\n";
}

echo 'Audit SEO: ' . $base . "\n\n";

foreach ($pages as $label => $path) {
    $url = $base . '/' . ltrim(str_replace(' ', '%20', $path), '/');
    $res = seo_fetch($url);
    if ($res['status'] !== 200 || $res['body'] === '') {
        seo_report('FAIL', $label, 'HTTP ' . $res['status']);
        continue;
    }
    $html = $res['body'];
    $issues = [];
    $notes = [];
    $isVariant = strpos($label, 'artikel.php?') === 0;

    preg_match('~<title\b[^>]*>(.*?)</title>~is', $html, $tm);
    $title = html_entity_decode(trim($tm[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    if ($title === '') {
        $issues[] = 'title kosong';
    } elseif (!$isVariant && isset($titles[$title])) {
        $issues[] = 'judul duplikat dengan ' . $titles[$title];
    } else {
        if (!$isVariant) $titles[$title] = $label;
    }
    $titleLen = mb_strlen($title);
    if ($titleLen < 15 || $titleLen > 70) $notes[] = 'title ' . $titleLen . ' karakter';

    $description = seo_meta_content($html, 'description');
    $descLen = mb_strlen($description);
    if ($description === '') $issues[] = 'meta description kosong';
    elseif ($descLen < 80 || $descLen > 175) $notes[] = 'description ' . $descLen . ' karakter';

    $canonical = seo_attr($html, 'link', 'href');
    if (preg_match('~<link\b[^>]*\brel\s*=\s*(["\'])canonical\1[^>]*>~is', $html)) {
        $cm = [];
        if (preg_match('~<link\b[^>]*\brel\s*=\s*(["\'])canonical\1[^>]*\bhref\s*=\s*(["\'])(.*?)\2~is', $html, $cm)) {
            $canonical = html_entity_decode(trim($cm[3]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        } elseif (preg_match('~<link\b[^>]*\bhref\s*=\s*(["\'])(.*?)\1[^>]*\brel\s*=\s*(["\'])canonical\3~is', $html, $cm)) {
            $canonical = html_entity_decode(trim($cm[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
    }
    if ($canonical === '' || !preg_match('~^https?://~i', $canonical)) $issues[] = 'canonical tidak absolut';

    $robots = seo_meta_content($html, 'robots');
    if ($isVariant && stripos($robots, 'noindex') === false) {
        $issues[] = 'halaman varian tanpa noindex';
    }
    if (!$isVariant && stripos($robots, 'noindex') !== false) {
        $notes[] = 'noindex aktif';
    }

    foreach (['og:title', 'og:url', 'og:image'] as $prop) {
        if (seo_og_content($html, $prop) === '') $issues[] = $prop . ' kosong';
    }
    foreach (['og:image:width', 'og:image:height'] as $prop) {
        if (seo_og_content($html, $prop) === '') $notes[] = $prop . ' kosong';
    }
    if (seo_meta_content($html, 'twitter:card') === '') $notes[] = 'twitter:card kosong';

    $ld = [];
    if (preg_match_all('~<script\b[^>]*\btype\s*=\s*(["\'])application/ld\+json\1[^>]*>(.*?)</script>~is', $html, $lm)) {
        foreach ($lm[2] as $json) {
            $decoded = json_decode(html_entity_decode($json, ENT_QUOTES | ENT_HTML5, 'UTF-8'), true);
            if (json_last_error() !== JSON_ERROR_NONE) $issues[] = 'JSON-LD tidak valid';
            $ld[] = json_encode($decoded);
        }
    }
    if ($ld === []) $issues[] = 'JSON-LD tidak ditemukan';
    if (strpos($label, 'artikel') === 0 && strpos(implode(' ', $ld), 'BreadcrumbList') === false) {
        $notes[] = 'BreadcrumbList belum ada';
    }

    $h1 = preg_match_all('~<h1\b~i', $html);
    if ($h1 !== 1) $issues[] = 'H1 berjumlah ' . $h1;

    preg_match_all('~<img\b[^>]*>~is', $html, $im);
    $noAlt = 0;
    foreach ($im[0] ?? [] as $tag) {
        if (!preg_match('~\balt\s*=~i', $tag)) $noAlt++;
    }
    if ($noAlt > 0) $notes[] = $noAlt . ' gambar tanpa atribut alt';

    if ($issues) {
        seo_report('FAIL', $label, implode('; ', $issues));
    } elseif ($notes) {
        seo_report('WARN', $label, implode('; ', $notes));
    } else {
        seo_report('OK', $label, 'title, description, canonical, OG, JSON-LD, H1, alt');
    }
}

/* robots.txt */
$robots = seo_fetch($base . '/robots.txt');
if ($robots['status'] !== 200 || stripos($robots['body'], 'Sitemap:') === false) {
    seo_report('FAIL', 'robots.txt', 'HTTP ' . $robots['status'] . ' / baris Sitemap tidak ada');
} else {
    seo_report('OK', 'robots.txt', 'Sitemap ditemukan');
}

/* sitemap.xml */
$sitemap = seo_fetch($base . '/sitemap.xml');
if ($sitemap['status'] !== 200) {
    seo_report('FAIL', 'sitemap.xml', 'HTTP ' . $sitemap['status']);
} else {
    $xml = @simplexml_load_string($sitemap['body']);
    if ($xml === false) {
        seo_report('FAIL', 'sitemap.xml', 'XML tidak valid');
    } else {
        $locs = [];
        foreach ($xml->url as $node) $locs[] = (string)$node->loc;
        if (count($locs) < 5) {
            seo_report('FAIL', 'sitemap.xml', 'hanya ' . count($locs) . ' URL');
        } else {
            seo_report('OK', 'sitemap.xml', count($locs) . ' URL, XML valid');
        }
    }
}

echo "\nRingkasan: FAIL {$fail} | WARN {$warn} | OK {$ok}\n";
exit($fail > 0 ? 1 : 0);
