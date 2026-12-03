<?php
/**
 * sitemap.xml dinamis.
 *
 * Halaman statis + seluruh artikel terbit. Artikel baru otomatis masuk
 * tanpa perlu membuat ulang file.
 *
 * Diakses lewat rewrite: /sitemap.xml -> sitemap.php
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/seo.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

if (!function_exists('sitemap_escape')) {
    function sitemap_escape($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}

$pages = [
    ['path' => '', 'file' => 'index.php', 'changefreq' => 'weekly', 'priority' => '1.0'],
    ['path' => 'galeri', 'file' => 'galeri.php', 'changefreq' => 'monthly', 'priority' => '0.8'],
    ['path' => 'rental', 'file' => 'rental.php', 'changefreq' => 'weekly', 'priority' => '0.9'],
    ['path' => 'event', 'file' => 'event.php', 'changefreq' => 'monthly', 'priority' => '0.8'],
    ['path' => 'tour', 'file' => 'tour.php', 'changefreq' => 'monthly', 'priority' => '0.8'],
    ['path' => 'artikel', 'file' => 'artikel.php', 'changefreq' => 'weekly', 'priority' => '0.8'],
    ['path' => 'kontak', 'file' => 'kontak.php', 'changefreq' => 'yearly', 'priority' => '0.7'],
    ['path' => 'kebijakan-privasi', 'file' => 'kebijakan-privasi.php', 'changefreq' => 'yearly', 'priority' => '0.3'],
    ['path' => 'syarat-ketentuan', 'file' => 'syarat-ketentuan.php', 'changefreq' => 'yearly', 'priority' => '0.3'],
];

$urls = [];
foreach ($pages as $page) {
    $pageKey = $page['path'] === '' ? 'beranda' : basename($page['path']);
    $override = seo_page_override($pageKey);
    if (!empty($override['noindex'])) {
        continue;
    }
    $file = __DIR__ . '/' . $page['file'];
    $loc = trim((string)($override['canonical'] ?? ''));
    if ($loc === '') {
        $loc = seo_url($page['path']);
    } elseif (!preg_match('~^https?://~i', $loc)) {
        $loc = seo_url(ltrim(str_replace('\\', '/', $loc), '/'));
    }
    $urls[] = [
        'loc' => seo_canonical_url($loc),
        'lastmod' => is_file($file) ? date('Y-m-d', filemtime($file)) : date('Y-m-d'),
        'changefreq' => $page['changefreq'],
        'priority' => $page['priority'],
    ];
}

try {
    foreach (get_articles(['limit' => 1000]) as $article) {
        $slug = trim((string)($article['slug'] ?? ''));
        if ($slug === '' || !empty($article['noindex'])) {
            continue;
        }
        $stamp = $article['updated_at'] ?: ($article['published_at'] ?: ($article['created_at'] ?? ''));
        $time = $stamp !== '' ? strtotime((string)$stamp) : time();
        $urls[] = [
            'loc' => seo_canonical_url(seo_url('artikel/' . rawurlencode($slug))),
            'lastmod' => date('Y-m-d', $time ?: time()),
            'changefreq' => 'monthly',
            'priority' => '0.6',
        ];
    }
} catch (Throwable $e) {
    // Sitemap tetap tampil walau database sedang tidak tersedia.
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $url) {
    echo "  <url>\n";
    echo '    <loc>' . sitemap_escape($url['loc']) . "</loc>\n";
    echo '    <lastmod>' . sitemap_escape($url['lastmod']) . "</lastmod>\n";
    echo '    <changefreq>' . sitemap_escape($url['changefreq']) . "</changefreq>\n";
    echo '    <priority>' . sitemap_escape($url['priority']) . "</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";
