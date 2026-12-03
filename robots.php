<?php
/**
 * robots.txt dinamis.
 *
 * Dibuat dinamis agar baris Sitemap selalu memakai domain yang sedang aktif
 * (localhost saat pengembangan, domain asli saat produksi).
 *
 * Diakses lewat rewrite: /robots.txt -> robots.php
 */
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/seo.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: public, max-age=3600');

$basePath = rtrim(str_replace(' ', '%20', base_url()), '/');

echo "User-agent: *\n";
echo "Allow: /\n";
echo "Disallow: /admin/\n";
echo "Disallow: /api/\n";
echo "Disallow: /config/\n";
echo "Disallow: /includes/\n";
echo "Disallow: /storage/\n";
echo "Disallow: /tools/\n";
echo "Disallow: /artikel-detail.php?preview=\n";
echo "Disallow: /artikel/*?preview=\n";
echo "\n";
echo "# Halaman pencarian/filter artikel sengaja DIBOLEHKAN untuk di-crawl\n";
echo "# agar Google membaca meta robots noindex,follow pada halaman tersebut.\n";
echo "\n";
echo 'Sitemap: ' . seo_origin() . $basePath . "/sitemap.xml\n";
