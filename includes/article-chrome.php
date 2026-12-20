<?php
/**
 * Kerangka halaman publik khusus artikel.
 * Dipakai oleh artikel.php dan artikel-detail.php agar header/footer konsisten.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/tracking.php';

function article_chrome_context() {
    static $ctx = null;
    if ($ctx !== null) return $ctx;

    $ctx = [
        'wa' => wa_number(),
        'phone' => phone_display(),
        'email' => get_setting('email', 'simpatitransmks03@gmail.com'),
        'address' => get_setting('alamat', 'Jl. Adyaksa Baru No.40, Pandang, Panakkukang, Makassar 90231'),
        'hours' => get_setting('jam_operasional', 'Setiap hari, 24 jam'),
        'instagram' => get_setting('instagram', 'https://www.instagram.com/rentalsimpatitrans'),
        'facebook' => get_setting('facebook', '#'),
        'tiktok' => get_setting('tiktok', 'https://www.tiktok.com/'),
        'youtube' => get_setting('youtube', '#'),
    ];
    return $ctx;
}

/**
 * Cetak <head> + pembuka <body> + SVG sprite.
 */
function article_document_head($title, $description = '', $extraHead = '', $ogType = 'article') {
    $ctx = article_chrome_context();
    $title = trim((string)$title);
    if ($title === '') $title = 'Artikel — CV. Simpati Trans Makassar';
    $description = trim((string)$description);
    if ($description === '') {
        $description = 'Artikel, tips perjalanan, panduan rental mobil Makassar, dan info wisata Sulawesi Selatan dari CV. Simpati Trans.';
    }
    ?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" data-translation-mode="<?= e(translation_mode()) ?>">
<head>
  <?php tracking_head(); ?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= e($title) ?></title>
  <meta name="description" content="<?= e($description) ?>">
  <meta name="author" content="A.Haerul Fajar.S">
  <?= seo_verification_meta() ?>
  <?= seo_json_ld([seo_business_schema(), seo_website_schema()]) ?>
  <meta name="theme-color" content="#021533">
  <meta property="og:type" content="<?= e($ogType) ?>">
  <meta property="og:site_name" content="CV. Simpati Trans Makassar">
  <meta property="og:title" content="<?= e($title) ?>">
  <meta property="og:description" content="<?= e($description) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/artikel.css')) ?>">
  <link rel="icon" href="<?= e(base_url('favicon.ico')) ?>" sizes="any">
  <link rel="icon" type="image/png" sizes="16x16" href="<?= e(base_url('assets/icon/favicon-16x16.png')) ?>">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= e(base_url('assets/icon/favicon-32x32.png')) ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= e(base_url('assets/icon/android-chrome-192x192.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(base_url('assets/icon/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="<?= e(base_url('assets/icon/site.webmanifest')) ?>">
  <meta name="theme-color" content="#031f4e">
  <?= $extraHead ?>
</head>
<body>
  <?php tracking_body_open(); ?>
  <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
  <div class="scroll-prog" id="scrollProg"></div>
  <?php readfile(__DIR__ . '/article-sprite.php'); ?>
    <?php
}

/**
 * Topbar + ticker + navbar.
 */
function article_site_header($active = 'artikel') {
    $ctx = article_chrome_context();
    $navItems = [
        'beranda' => ['Beranda', './'],
        'rental' => ['Rental Mobil', 'rental'],
        'event' => ['Event & Acara', 'event'],
        'tour' => ['Tour & Hotel', 'tour'],
        'tentang' => ['Galeri', 'galeri'],
        'artikel' => ['Artikel', 'artikel'],
        'kontak' => ['Kontak', 'kontak'],
    ];
    ?>
  <div class="topbar">
    <div class="container">
      <div class="topbar-left">
        <a class="topbar-item" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Hub : <?= e($ctx['phone']) ?></a>
        <a class="topbar-item" href="mailto:<?= e($ctx['email']) ?>"><svg><use href="#i-mail"/></svg> <?= e($ctx['email']) ?></a>
        <span class="topbar-item topbar-item--address" title="<?= e($ctx['address']) ?>"><svg><use href="#i-pin"/></svg> <span class="topbar-address-text"><?= e(site_address_short($ctx['address'])) ?></span></span>
      </div>
      <div class="topbar-socials">
        <a href="<?= e($ctx['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
        <a href="<?= e($ctx['facebook']) ?>" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
        <a href="<?= e($ctx['tiktok']) ?>" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
        <a href="<?= e($ctx['youtube']) ?>" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
      </div>
    </div>
  </div>
  <div class="ticker">
    <div class="ticker-track">
      <span>★ <b>ARTIKEL &amp; TIPS</b> — panduan perjalanan dari CV. Simpati Trans Makassar</span>
      <span>★ <b>RENTAL MOBIL</b> — lepas kunci &amp; + driver, harga transparan</span>
      <span>★ <b>WISATA SULSEL</b> — Toraja, Bira, Rammang-Rammang &amp; lainnya</span>
      <span>★ <b>BOOKING WA 24 JAM</b> — <?= e($ctx['phone']) ?></span>
    </div>
  </div>
  <header class="navbar">
    <div class="container">
      <a class="logo" href="<?= e(base_url('')) ?>"><img src="<?= e(base_url('assets/logo.png')) ?>" alt="CV. Simpati Trans" class="logo-img" decoding="async"></a>
      <nav class="nav-menu" id="primary-menu">
        <?php foreach ($navItems as $key => $item): ?>
        <a href="<?= e(base_url($item[1])) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>><?= $item[0] ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="nav-cta">
        <div class="lang-switch notranslate" role="group" translate="no" aria-label="Pilih bahasa / Language"><button type="button" data-lang="id" class="active" aria-pressed="true" title="Bahasa Indonesia">ID</button><button type="button" data-lang="en" aria-pressed="false" title="English">EN</button></div>
        <button class="hamburger" type="button" aria-label="Menu" aria-controls="primary-menu" aria-expanded="false"><span></span><span></span><span></span></button>
      </div>
    </div>
  </header>
    <?php
}

/**
 * Footer + tombol mengambang + script penutup.
 */
function article_site_footer($extraScripts = '') {
    $ctx = article_chrome_context();
    ?>
  <footer class="footer">
    <div class="container">
      <div class="footer-top">
        <div>
          <div class="logo" style="margin-bottom:1rem"><img src="<?= e(base_url('assets/logo2.png')) ?>" alt="CV. Simpati Trans" class="logo-img" decoding="async"></div>
          <p>Rental mobil murah di Makassar &amp; tour terpercaya. Armada prima, driver berpengalaman, harga transparan.</p>
          <div class="footer-socials">
            <a href="<?= e($ctx['facebook']) ?>" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
            <a href="<?= e($ctx['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
            <a href="<?= e($ctx['tiktok']) ?>" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
            <a href="<?= e($ctx['youtube']) ?>" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
          </div>
        </div>
        <div>
          <h4>Alamat</h4>
          <ul class="footer-list">
            <li><span class="li-ico"><svg><use href="#i-pin"/></svg></span> <?= e($ctx['address']) ?></li>
            <li><span class="li-ico"><svg><use href="#i-phone"/></svg></span> Telephone : <?= e($ctx['phone']) ?></li>
            <li><span class="li-ico"><svg><use href="#i-wa"/></svg></span> Whatsapp : <?= e($ctx['phone']) ?></li>
            <li><span class="li-ico"><svg><use href="#i-mail"/></svg></span> <?= e($ctx['email']) ?></li>
            <li><span class="li-ico"><svg><use href="#i-clock"/></svg></span> <?= e($ctx['hours']) ?></li>
          </ul>
          <div class="bank-card"><img class="b-mark" src="<?= e(base_url('assets/logo-bank2.png')) ?>" alt="Bank BRI" loading="lazy"><span>No. rek : 221901000558561<br><b>An. CV. Simpati Trans</b></span></div>
        </div>
        <div>
          <h4>Layanan</h4>
          <ul class="footer-list">
            <li><span class="li-ico"><svg><use href="#i-user"/></svg></span> <a href="<?= e(base_url('rental')) ?>">Rental Mobil + Driver</a></li>
            <li><span class="li-ico"><svg><use href="#i-key"/></svg></span> <a href="<?= e(base_url('rental')) ?>">Rental Lepas Kunci</a></li>
            <li><span class="li-ico"><svg><use href="#i-award"/></svg></span> <a href="<?= e(base_url('tour')) ?>">Tour Wisata &amp; Hotel</a></li>
            <li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="<?= e(base_url('rental')) ?>">Antar Jemput Bandara</a></li>
            <li><span class="li-ico"><svg><use href="#i-shield"/></svg></span> <a href="<?= e(base_url('event')) ?>">Corporate &amp; Event</a></li>
          </ul>
        </div>
        <div>
          <h4 class="notranslate" translate="no">Members of BRN</h4>
          <div class="footer-brn">
            <img src="<?= e(base_url('assets/logobuser.png')) ?>" alt="Members of BRN" width="384" height="384" loading="lazy" decoding="async">
          </div>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener" style="margin-top:.6rem"><svg><use href="#i-wa"/></svg> Hubungi Kami</a>
        </div>
      </div>
      <div class="footer-bottom"><span>© <span data-year>2026</span> CV. Simpati Trans Makassar. All Rights Reserved.</span><span><a href="<?= e(base_url('')) ?>">Beranda</a> · <a href="<?= e(base_url('galeri')) ?>">Galeri</a> · <a href="<?= e(base_url('artikel')) ?>">Artikel</a> · <a href="<?= e(base_url('kontak')) ?>">Kontak</a> · <a href="<?= e(base_url('kebijakan-privasi')) ?>">Privasi</a> · <a href="<?= e(base_url('syarat-ketentuan')) ?>">Ketentuan</a></span><span class="footer-credit"><a class="fc-made" href="https://wa.me/6285956497546?text=Halo%20A.Haerul%20Fajar.S%2C%20saya%20ingin%20bertanya%20soal%20pembuatan%20website" target="_blank" rel="noopener" aria-label="WhatsApp A.Haerul Fajar.S"><span class="fc-badge"><svg aria-hidden="true"><use href="#i-verified"/></svg></span><span class="fc-by">Dibuat oleh <strong>A.Haerul Fajar.S</strong></span></a></span></div>
    </div>
  </footer>
  <a class="float-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin sewa mobil')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-wa"/></svg></a>
  <button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
  <script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <?= $extraScripts ?>
</body>
</html>
    <?php
}