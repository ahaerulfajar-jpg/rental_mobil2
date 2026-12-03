<?php
/**
 * Migrasi 1x: membuat tabel artikel, seed kategori, dan memindahkan
 * 9 artikel statis (.html) ke database agar bisa dikelola dari admin.
 *
 * Jalankan: C:\xampp\php\php.exe tools\migrate-articles.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

/* ---------- 1. Buat tabel ---------- */
$sql = file_get_contents(__DIR__ . '/articles-setup.sql');
if ($sql === false) {
    fwrite(STDERR, "Gagal membaca tools/articles-setup.sql\n");
    exit(1);
}
$sql = preg_replace('/^\s*--.*$/m', '', $sql);
foreach (explode(';', $sql) as $statement) {
    $statement = trim($statement);
    if ($statement === '') continue;
    $pdo->exec($statement);
}
echo "OK: tabel & kategori siap.\n";

/* ---------- 2. Mapping artikel lama ---------- */
$files = [
    ['file' => 'artikel-rental-mobil-makassar.html', 'slug' => 'rental-mobil-makassar', 'category' => 'rental-mobil', 'date' => '2026-10-12', 'featured' => 1],
    ['file' => 'artikel-sewa-mobil-lepas-kunci.html', 'slug' => 'sewa-mobil-lepas-kunci', 'category' => 'lepas-kunci', 'date' => '2026-10-05', 'featured' => 1],
    ['file' => 'artikel-paket-wisata-makassar.html', 'slug' => 'paket-wisata-makassar', 'category' => 'paket-wisata', 'date' => '2026-09-28', 'featured' => 1],
    ['file' => 'artikel-wisata-toraja.html', 'slug' => 'wisata-toraja', 'category' => 'paket-wisata', 'date' => '2026-09-20', 'featured' => 0],
    ['file' => 'artikel-wisata-bira.html', 'slug' => 'wisata-bira', 'category' => 'paket-wisata', 'date' => '2026-09-14', 'featured' => 0],
    ['file' => 'artikel-tips-sewa-mobil.html', 'slug' => 'tips-sewa-mobil', 'category' => 'tips-perjalanan', 'date' => '2026-09-08', 'featured' => 0],
    ['file' => 'artikel-antar-jemput-bandara.html', 'slug' => 'antar-jemput-bandara', 'category' => 'rental-mobil', 'date' => '2026-08-30', 'featured' => 0],
    ['file' => 'artikel-wisata-malino.html', 'slug' => 'wisata-malino', 'category' => 'tips-perjalanan', 'date' => '2026-08-22', 'featured' => 0],
    ['file' => 'artikel-promo-sewa-mobil.html', 'slug' => 'promo-sewa-mobil', 'category' => 'promo', 'date' => '2026-08-15', 'featured' => 0],
];

$linkMap = [
    'index.html' => 'index.php',
    'tentang.html' => 'galeri.php',
    'rental.html' => 'rental.php',
    'event.html' => 'event.php',
    'tour.html' => 'tour.php',
    'katalog.html' => 'rental.php',
    'artikel.html' => 'artikel.php',
    'kontak.html' => 'kontak.php',
    'artikel-rental-mobil-makassar.html' => 'artikel-detail.php?slug=rental-mobil-makassar',
    'artikel-sewa-mobil-lepas-kunci.html' => 'artikel-detail.php?slug=sewa-mobil-lepas-kunci',
    'artikel-paket-wisata-makassar.html' => 'artikel-detail.php?slug=paket-wisata-makassar',
    'artikel-wisata-toraja.html' => 'artikel-detail.php?slug=wisata-toraja',
    'artikel-wisata-bira.html' => 'artikel-detail.php?slug=wisata-bira',
    'artikel-tips-sewa-mobil.html' => 'artikel-detail.php?slug=tips-sewa-mobil',
    'artikel-antar-jemput-bandara.html' => 'artikel-detail.php?slug=antar-jemput-bandara',
    'artikel-wisata-malino.html' => 'artikel-detail.php?slug=wisata-malino',
    'artikel-promo-sewa-mobil.html' => 'artikel-detail.php?slug=promo-sewa-mobil',
];

$decode = static function ($value) {
    return trim(html_entity_decode(strip_tags((string)$value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
};

$catStmt = $pdo->prepare('SELECT id FROM rental_article_categories WHERE slug = ? LIMIT 1');
$existsStmt = $pdo->prepare('SELECT id FROM rental_articles WHERE slug = ? LIMIT 1');
$insertStmt = $pdo->prepare(
    'INSERT INTO rental_articles
        (title, slug, excerpt, content, category_id, cover_image, author, status, is_featured, views, meta_title, meta_description, published_at)
     VALUES (?, ?, ?, ?, ?, NULL, ?, ?, ?, 0, ?, ?, ?)'
);

$inserted = 0;
$skipped = 0;

foreach ($files as $item) {
    $path = __DIR__ . '/../' . $item['file'];
    if (!is_file($path)) {
        echo "SKIP: {$item['file']} tidak ditemukan.\n";
        $skipped++;
        continue;
    }

    $existsStmt->execute([$item['slug']]);
    if ($existsStmt->fetchColumn()) {
        echo "SKIP: {$item['slug']} sudah ada.\n";
        $skipped++;
        continue;
    }

    $html = file_get_contents($path);
    $pick = static function ($pattern, $default = '') use ($html) {
        return preg_match($pattern, $html, $m) ? trim($m[1]) : $default;
    };

    $title = $decode($pick('~<h1[^>]*>(.*?)</h1>~s'));
    if ($title === '') $title = ucwords(str_replace('-', ' ', $item['slug']));

    $categoryName = $decode($pick('~<span class="read-tag">(.*?)</span>~s'));
    $categorySlug = $categoryName !== '' ? slugify($categoryName) : $item['category'];

    if ($categorySlug === '') $categorySlug = $item['category'];
    $catStmt->execute([$categorySlug]);
    $categoryId = $catStmt->fetchColumn() ?: null;
    if ($categoryId === null) {
        $catStmt->execute([$item['category']]);
        $categoryId = $catStmt->fetchColumn() ?: null;
    }

    $dateText = $decode($pick('~<use href="#i-cal"/></svg>\s*([^<]+)</span>~s'));
    $timestamp = $dateText !== '' ? strtotime($dateText) : false;
    if (!$timestamp) $timestamp = strtotime($item['date'] . ' 09:00:00');

    $author = $decode($pick('~<use href="#i-user"/></svg>\s*([^<]+)</span>~s'));
    if ($author === '') $author = 'Tim CV. Simpati Trans';

    $lead = $decode($pick('~<p class="read-lead">(.*?)</p>~s'));
    $metaDesc = $decode($pick('~<meta name="description" content="(.*?)">~s'));
    $excerpt = $metaDesc !== '' ? $metaDesc : $lead;
    if (mb_strlen($excerpt) > 300) $excerpt = rtrim(mb_substr($excerpt, 0, 297)) . '...';

    $content = $pick('~<article>(.*?)</article>~s');
    $content = str_replace(array_keys($linkMap), array_values($linkMap), $content);

    if (function_exists('sanitize_article_html')) {
        $content = sanitize_article_html($content);
    }

    $insertStmt->execute([
        $title,
        $item['slug'],
        $excerpt !== '' ? $excerpt : null,
        $content !== '' ? $content : null,
        $categoryId,
        $author,
        'terbit',
        (int)$item['featured'],
        $title,
        $excerpt !== '' ? mb_substr($excerpt, 0, 255) : null,
        date('Y-m-d H:i:s', $timestamp),
    ]);
    $inserted++;
    echo "OK: {$item['slug']} -> {$title}\n";
}

echo "\nSelesai. Ditambahkan: {$inserted}, dilewati: {$skipped}.\n";
