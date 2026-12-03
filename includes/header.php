<?php
/**
 * CATATAN (Fase 3): file ini WARISAN dan TIDAK DIPAKAI lagi.
 *
 * Halaman publik saat ini menulis <head> dan header-nya sendiri
 * (lihat index.php, rental.php, dst.), sedangkan halaman artikel memakai
 * includes/article-chrome.php. Jangan mengedit file ini untuk mengubah
 * tampilan situs karena perubahannya tidak akan muncul.
 *
 * Disimpan hanya sebagai referensi sejarah. Kandidat dihapus pada
 * pembersihan berikutnya setelah dipastikan tidak ada yang membutuhkannya.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$pdo = getDB();
$wa = get_setting('wa_number', '6281242265207');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= isset($page_title) ? $page_title . ' — ' . SITE_NAME : SITE_NAME . ' — Rental Mobil & Tour Terpercaya' ?></title>
<meta name="description" content="<?= isset($page_desc) ? htmlspecialchars($page_desc) : 'CV. Simpati Trans Makassar — rental mobil lepas kunci dan + driver, paket tour Sulawesi Selatan, armada lengkap, harga transparan.' ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%23031f4e'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>ST</text></svg>">
</head>
<body>

<!-- ============ SVG SPRITE ============ -->
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-wa" viewBox="0 0 24 24"><g fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></g></symbol>
  <symbol id="i-phone" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 4h4l2 5l-2.5 1.5a11 11 0 0 0 5 5l1.5 -2.5l5 2v4a2 2 0 0 1 -2 2a16 16 0 0 1 -15 -15a2 2 0 0 1 2 -2" /></g></symbol>
  <symbol id="i-mail" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10z" /><path d="M3 7l9 6l9 -6" /></g></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" /><path d="M17.657 16.657l-4.243 4.243a2 2 0 0 1 -2.827 0l-4.244 -4.243a8 8 0 1 1 11.314 0z" /></g></symbol>
  <symbol id="i-car" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0" /><path d="M5 17h-2v-6l2 -5h9l4 5h1a2 2 0 0 1 2 2v4h-2m-4 0h-6m-6 -6h15m-6 0v-5" /></g></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><g fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l14 0" /><path d="M13 18l6 -6" /><path d="M13 6l6 6" /></g></symbol>
</svg>

<!-- ============ TOPBAR ============ -->
<div class="topbar">
  <div class="container">
    <div class="topbar-left">
      <a class="topbar-item" href="https://wa.me/<?= $wa ?>" target="_blank" rel="noopener">
        <svg><use href="#i-wa"/></svg> Hub : <?= preg_replace('/(\d{4})(\d{4})(\d{4})/', '$1 $2 $3', substr($wa,2)) ?>
      </a>
      <a class="topbar-item" href="mailto:<?= get_setting('email','simpatitransmks03@gmail.com') ?>">
        <svg><use href="#i-mail"/></svg> <?= get_setting('email','simpatitransmks03@gmail.com') ?>
      </a>
      <span class="topbar-item"><svg><use href="#i-pin"/></svg> <?= get_setting('alamat','Jl. Adyaksa Baru No.40, Panakkukang, Makassar') ?></span>
    </div>
  </div>
</div>

<div class="ticker">
  <div class="ticker-track">
    <span>★ <b>ARMADA PRIMA</b> — Pilihan mobil siap jalan setiap hari</span>
    <span>★ <b>LEPAS KUNCI &amp; + DRIVER</b> — fleksibel sesuai kebutuhan</span>
    <span>★ <b>HARGA TRANSPARAN</b> — tanpa biaya tersembunyi</span>
    <span>★ <b>BOOKING 24 JAM</b> — WhatsApp <?= substr($wa,2) ?></span>
  </div>
</div>

<!-- ============ NAVBAR ============ -->
<header class="navbar">
  <div class="container">
    <a class="logo" href="./">
      <img src="assets/logo.png" alt="CV. Simpati Trans Makassar" class="logo-img">
    </a>
    <nav class="nav-menu">
      <a href="./" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">Beranda</a>
      <a href="rental" class="<?= basename($_SERVER['PHP_SELF']) == 'rental.php' ? 'active' : '' ?>">Rental Mobil</a>
      <a href="event" class="<?= basename($_SERVER['PHP_SELF']) == 'event.php' ? 'active' : '' ?>">Event &amp; Acara</a>
      <a href="tour" class="<?= basename($_SERVER['PHP_SELF']) == 'tour.php' ? 'active' : '' ?>">Tour &amp; Hotel</a>
      <a href="galeri" class="<?= basename($_SERVER['PHP_SELF']) == 'galeri.php' ? 'active' : '' ?>">Galeri</a>
      <a href="artikel" class="<?= basename($_SERVER['PHP_SELF']) == 'artikel.php' ? 'active' : '' ?>">Artikel</a>
      <a href="kontak" class="<?= basename($_SERVER['PHP_SELF']) == 'kontak.php' ? 'active' : '' ?>">Kontak</a>
    </nav>
    <div class="nav-cta">
      <button class="hamburger" aria-label="Menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
