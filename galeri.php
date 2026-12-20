<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/tracking.php';
$siteWa = wa_number();
$sitePhone = phone_display($siteWa);
$siteEmail = get_setting('email', 'simpatitransmks03@gmail.com');
$siteAddress = get_setting('alamat', 'Jl. Adyaksa Baru No.40, Pandang, Panakkukang, Makassar 90231');
$siteHours = get_setting('jam_operasional', 'Setiap hari, 24 jam');
$igUrl = get_setting('instagram', 'https://www.instagram.com/rentalsimpatitrans');

/* Galeri foto wisatawan: dibaca otomatis dari assets/galeri/<kategori>. */
$galleryFolders = [
    'wisata gowa'     => 'Wisata Gowa',
    'makassar'        => 'Makassar',
    'rammang-rammang' => 'Rammang-Rammang',
    'bira'            => 'Tanjung Bira',
    'toraja'          => 'Toraja',
];
$galleryCounts = array_fill_keys(array_keys($galleryFolders), 0);
$galleryItems  = [];
foreach ($galleryFolders as $folder => $label) {
    $dir = __DIR__ . '/assets/galeri/' . $folder;
    if (!is_dir($dir)) continue;
    $files = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG,WEBP}', GLOB_BRACE);
    if (!$files) continue;
    usort($files, function ($a, $b) { return strnatcasecmp(basename($a), basename($b)); });
    foreach ($files as $file) {
        $relative = 'assets/galeri/' . $folder . '/' . basename($file);
        $size = @getimagesize($file);
        $galleryItems[] = [
            'src'      => $relative,
            'category' => $folder,
            'label'    => $label,
            'alt'      => 'Foto wisatawan di ' . $label . ' — CV. Simpati Trans Makassar',
            'width'    => $size ? (int) $size[0] : 0,
            'height'   => $size ? (int) $size[1] : 0,
        ];
        $galleryCounts[$folder]++;
    }
}
$galleryTotal   = count($galleryItems);
$galleryOgImage = $galleryTotal ? $galleryItems[0]['src'] : 'assets/logo.png';
$seo = seo_page_meta('galeri', [
  'title' => 'Galeri Foto Wisatawan — CV. Simpati Trans Makassar',
  'description' => 'Dokumentasi momen perjalanan wisatawan bersama CV. Simpati Trans Makassar di Makassar, Wisata Gowa, Rammang-Rammang, Tanjung Bira, dan Toraja.',
  'path' => 'galeri',
  'image' => $galleryOgImage,
  'image_alt' => 'Galeri foto wisatawan CV. Simpati Trans Makassar',
]);
?>

<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>" data-translation-mode="<?= e(translation_mode()) ?>">
<head>
  <?php tracking_head(); ?>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <title><?= e($seo['title']) ?></title>
  <meta name="description" content="<?= e($seo['description']) ?>">
  <meta name="author" content="A.Haerul Fajar.S">
  <?= seo_meta([
    'title' => $seo['title'],
    'description' => $seo['description'],
    'canonical' => $seo['canonical'],
    'image' => $seo['image'],
    'image_alt' => $seo['image_alt'],
    'robots' => $seo['noindex'] ? 'noindex,follow' : '',
    'schema' => [
      seo_breadcrumb_node([
        ['name' => 'Beranda', 'url' => seo_url('')],
        ['name' => 'Galeri', 'url' => seo_url('galeri')],
      ]),
    ],
  ]) ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/galeri.css')) ?>">
  <link rel="icon" href="favicon.ico" sizes="any">
  <link rel="icon" type="image/png" sizes="16x16" href="assets/icon/favicon-16x16.png">
  <link rel="icon" type="image/png" sizes="32x32" href="assets/icon/favicon-32x32.png">
  <link rel="icon" type="image/png" sizes="192x192" href="assets/icon/android-chrome-192x192.png">
  <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
  <link rel="manifest" href="assets/icon/site.webmanifest">
  <meta name="theme-color" content="#031f4e">
</head>
<body>
  <?php tracking_body_open(); ?>
  <a class="skip-link" href="#main-content">Lewati ke konten utama</a>
  <div class="scroll-prog" id="scrollProg"></div>
  <?php require __DIR__ . '/includes/icons.php'; ?>
  <!-- TOPBAR -->
  <div class="topbar">
    <div class="container">
      <div class="topbar-left">
        <a class="topbar-item" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Hub : <?= e($sitePhone) ?></a>
        <a class="topbar-item" href="mailto:<?= e($siteEmail) ?>"><svg><use href="#i-mail"/></svg> <?= e($siteEmail) ?></a>
        <span class="topbar-item topbar-item--address" title="<?= e($siteAddress) ?>"><svg><use href="#i-pin"/></svg> <span class="topbar-address-text"><?= e(site_address_short($siteAddress)) ?></span></span>
      </div>
      <div class="topbar-socials">
        <a href="https://www.instagram.com/rentalsimpatitrans" target="_blank" rel="noopener" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
        <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
        <a href="https://www.tiktok.com/" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
        <a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
      </div>
    </div>
  </div>
  <div class="ticker">
    <div class="ticker-track">
      <span>★ <b>GALERI FOTO WISATAWAN</b> — dokumentasi perjalanan bersama CV. Simpati Trans</span>
      <span>★ <b>5 DESTINASI FAVORIT</b> — Makassar, Gowa, Rammang-Rammang, Bira &amp; Toraja</span>
      <span>★ <b><?= (int) $galleryTotal ?> FOTO ASLI</b> — dari perjalanan wisatawan kami</span>
      <span>★ <b>BOOKING WA 24 JAM</b> — <?= e($sitePhone) ?></span>
    </div>
  </div>
  <!-- NAVBAR -->
  <header class="navbar">
    <div class="container">
      <a class="logo" href="./"><img src="assets/logo.png" alt="CV. Simpati Trans" class="logo-img" decoding="async"></a>
      <nav class="nav-menu" id="primary-menu">
        <a href="./">Beranda</a>
        <a href="rental">Rental Mobil</a>
        <a href="event">Event &amp; Acara</a>
        <a href="tour">Tour &amp; Hotel</a>
        <a href="galeri" class="active">Galeri</a>
        <a href="artikel">Artikel</a>
        <a href="kontak">Kontak</a>
      </nav>
      <div class="nav-cta">
      <div class="lang-switch notranslate" role="group" translate="no" aria-label="Pilih bahasa / Language"><button type="button" data-lang="id" class="active" aria-pressed="true" title="Bahasa Indonesia">ID</button><button type="button" data-lang="en" aria-pressed="false" title="English">EN</button></div>
        <button class="hamburger" type="button" aria-label="Menu" aria-controls="primary-menu" aria-expanded="false"><span></span><span></span><span></span></button>
      </div>
    </div>
  </header>
  <!-- HERO -->
  <section class="page-hero" id="main-content" tabindex="-1">
    <div class="page-hero-bg"></div>
    <div class="page-hero-blobs"><span></span><span></span><span></span></div>
    <div class="container page-hero-grid reveal">
      <nav class="breadcrumb"><a href="./">Beranda</a> <span>/</span> <span>Galeri</span></nav>
      <h1>Galeri Foto Wisatawan</h1>
      <p>Dokumentasi momen perjalanan wisatawan bersama CV. Simpati Trans Makassar di destinasi favorit Sulawesi Selatan.</p>
    </div>
  </section>
  <!-- ============ GALERI FOTO WISATAWAN ============ -->
  <section class="section gallery-section" id="galeri">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Dokumentasi Perjalanan</span>
        <h2>Galeri Foto Wisatawan</h2>
        <div class="divider-line"></div>
      </div>

      <div class="gallery-filters reveal" role="group" aria-label="Filter kategori galeri">
        <button type="button" class="filter-pill active" data-filter="all" aria-pressed="true">Semua <span><?= (int) $galleryTotal ?></span></button>
        <?php foreach ($galleryFolders as $folder => $label) : ?>
        <button type="button" class="filter-pill" data-filter="<?= e($folder) ?>" aria-pressed="false"><?= e($label) ?> <span><?= (int) $galleryCounts[$folder] ?></span></button>
        <?php endforeach; ?>
      </div>

      <div class="gallery-grid" id="galleryGrid">
        <?php foreach ($galleryItems as $index => $photo) : ?>
        <figure class="gallery-item" data-category="<?= e($photo['category']) ?>" data-label="<?= e($photo['label']) ?>" data-index="<?= (int) $index ?>"<?= $index >= 30 ? ' hidden' : '' ?>>
          <?php $dim = $photo['width'] > 0 && $photo['height'] > 0 ? ' width="' . (int) $photo['width'] . '" height="' . (int) $photo['height'] . '"' : ''; ?>
          <button type="button" class="gallery-media" data-index="<?= (int) $index ?>" aria-label="Perbesar foto wisatawan">
            <img src="<?= e(asset_url($photo['src'])) ?>" alt="<?= e($photo['alt']) ?>"<?= $dim ?> loading="<?= $index < 6 ? 'eager' : 'lazy' ?>" decoding="async">
          </button>
        </figure>
        <?php endforeach; ?>
      </div>

      <p class="gallery-empty" id="galleryEmpty" hidden>Belum ada foto di kategori ini.</p>

      <div class="gallery-foot">
        <p class="gallery-count" id="galleryCount" aria-live="polite">Menampilkan <?= min(30, (int) $galleryTotal) ?> dari <?= (int) $galleryTotal ?> foto</p>
        <button class="btn btn-outline gallery-more" id="galleryMore" type="button"<?= $galleryTotal <= 30 ? ' hidden' : '' ?>>Muat lebih banyak <span>+30</span></button>
      </div>
    </div>
  </section>
  <!-- CTA KONTAK -->
  <section class="contact-banner" id="kontak-banner">
    <span class="orb o1"></span><span class="orb o2"></span><span class="orb o3"></span>
    <span class="cb-grid"></span>
    <div class="container">
      <div class="cb-inner">
        <div class="reveal left">
          <span class="eyebrow light">Kontak Perusahaan</span>
          <h2>Siap Melayani Perjalanan Anda 24 Jam</h2>
          <p>Tim CV. Simpati Trans Makassar siap membantu kebutuhan sewa mobil, antar-jemput, hingga paket tour. Hubungi kami sekarang — respon cepat via WhatsApp, telepon, maupun email.</p>

          <div class="cb-contacts">
            <a class="cb-chip pulse" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener">
              <span class="cb-ico"><svg><use href="#i-wa"/></svg></span>
              <span><small>WhatsApp</small><b><?= e($sitePhone) ?></b></span>
            </a>
            <a class="cb-chip" href="tel:+<?= e($siteWa) ?>">
              <span class="cb-ico"><svg><use href="#i-phone"/></svg></span>
              <span><small>Telepon</small><b><?= e($sitePhone) ?></b></span>
            </a>
            <a class="cb-chip" href="mailto:<?= e($siteEmail) ?>">
              <span class="cb-ico"><svg><use href="#i-mail"/></svg></span>
              <span><small>Email</small><b><?= e($siteEmail) ?></b></span>
            </a>
          </div>

          <div style="margin-top:1.8rem;display:flex;gap:.8rem;flex-wrap:wrap">
            <a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin konsultasi')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Chat Langsung</a>
            <a class="btn btn-ghost" href="rental"><svg><use href="#i-car"/></svg> Lihat Armada</a>
          </div>
        </div>

        <aside class="cb-card reveal right">
          <h3>CV. Simpati Trans Makassar</h3>
          <p class="hours"><?= e($siteAddress) ?></p>

          <div class="cb-line">
            <span class="l-ico"><svg><use href="#i-clock"/></svg></span>
            <span><small>Jam Operasional</small><b>Senin – Minggu · 24 Jam</b></span>
          </div>
          <div class="cb-line">
            <span class="l-ico"><svg><use href="#i-pin"/></svg></span>
            <span><small>Alamat Kantor</small><b><?= e($siteAddress) ?></b></span>
          </div>
          <div class="cb-line">
            <span class="l-ico"><svg><use href="#i-mail"/></svg></span>
            <span><small>Email Resmi</small><b><?= e($siteEmail) ?></b></span>
          </div>
          <div class="cb-line">
            <span class="l-ico"><svg><use href="#i-wallet"/></svg></span>
            <span><small>Rekening Pembayaran</small><b>BRI 221901000558561 · An. CV. Simpati Trans</b></span>
          </div>

          <a class="btn btn-white" style="width:100%;justify-content:center;margin-top:1.3rem" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener"><svg><use href="#i-play"/></svg> Konsultasi Gratis</a>
        </aside>
      </div>
    </div>
  </section>
  <!-- FOOTER -->
  <footer class="footer">
    <div class="container">
      <div class="footer-top">
        <div><div class="logo" style="margin-bottom:1rem"><img src="assets/logo2.png" alt="CV. Simpati Trans" class="logo-img" decoding="async"></div><p>Rental mobil murah di Makassar &amp; tour terpercaya. Armada prima, driver berpengalaman, harga transparan.</p><div class="footer-socials"><a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a><a href="https://www.instagram.com/rentalsimpatitrans" target="_blank" rel="noopener" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a><a href="https://www.tiktok.com/" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a><a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a></div></div>
        <div><h4>Alamat</h4><ul class="footer-list"><li><span class="li-ico"><svg><use href="#i-pin"/></svg></span> <?= e($siteAddress) ?></li><li><span class="li-ico"><svg><use href="#i-phone"/></svg></span> Telephone : <?= e($sitePhone) ?></li><li><span class="li-ico"><svg><use href="#i-wa"/></svg></span> Whatsapp : <?= e($sitePhone) ?></li><li><span class="li-ico"><svg><use href="#i-mail"/></svg></span> <?= e($siteEmail) ?></li></ul><div class="bank-card"><img class="b-mark" src="assets/logo-bank2.png" alt="Bank BRI" loading="lazy"><span>No. rek : 221901000558561<br><b>An. CV. Simpati Trans</b></span></div></div>
        <div><h4>Layanan</h4><ul class="footer-list"><li><span class="li-ico"><svg><use href="#i-user"/></svg></span> <a href="rental">Rental Mobil + Driver</a></li><li><span class="li-ico"><svg><use href="#i-key"/></svg></span> <a href="rental">Rental Lepas Kunci</a></li><li><span class="li-ico"><svg><use href="#i-award"/></svg></span> <a href="tour">Tour Wisata &amp; Hotel</a></li><li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="rental">Antar Jemput Bandara</a></li><li><span class="li-ico"><svg><use href="#i-shield"/></svg></span> <a href="event">Corporate &amp; Event</a></li></ul></div>
        <div><h4 class="notranslate" translate="no">Members of BRN</h4><div class="footer-brn"><img src="assets/logobuser.png" alt="Members of BRN" width="384" height="384" loading="lazy" decoding="async"></div><a class="btn btn-white btn-sm" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener" style="margin-top:.6rem"><svg><use href="#i-wa"/></svg> Hubungi Kami</a></div>
      </div>
      <div class="footer-bottom"><span>© <span data-year>2026</span> CV. Simpati Trans Makassar. All Rights Reserved.</span><span><a href="./">Beranda</a> · <a href="galeri">Galeri</a> · <a href="rental">Rental Mobil</a> · <a href="kontak">Kontak</a> · <a href="kebijakan-privasi">Privasi</a> · <a href="syarat-ketentuan">Ketentuan</a></span><span class="footer-credit"><a class="fc-made" href="https://wa.me/6285956497546?text=Halo%20A.Haerul%20Fajar.S%2C%20saya%20ingin%20bertanya%20soal%20pembuatan%20website" target="_blank" rel="noopener" aria-label="WhatsApp A.Haerul Fajar.S"><span class="fc-badge"><svg aria-hidden="true"><use href="#i-verified"/></svg></span><span class="fc-by">Dibuat oleh <strong>A.Haerul Fajar.S</strong></span></a></span></div>
    </div>
  </footer>
  <a class="float-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin sewa mobil')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-wa"/></svg></a>
  <button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>
  <!-- LIGHTBOX GALERI -->
  <div class="glightbox" id="glightbox" aria-hidden="true" role="dialog" aria-label="Galeri foto wisatawan">
    <button class="gl-btn gl-close" type="button" aria-label="Tutup galeri"><svg><use href="#i-x"/></svg></button>
    <button class="gl-btn gl-prev" type="button" aria-label="Foto sebelumnya"><svg><use href="#i-chevL"/></svg></button>
    <figure class="gl-stage">
      <img id="glImg" alt="">
      <figcaption class="gl-cap"><b id="glTitle"></b> <span class="gl-count" id="glCount"></span></figcaption>
    </figure>
    <button class="gl-btn gl-next" type="button" aria-label="Foto berikutnya"><svg><use href="#i-chevR"/></svg></button>
  </div>
  <script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <script src="<?= e(asset_url('js/rental.js')) ?>"></script>
  <script src="<?= e(asset_url('js/galeri.js')) ?>"></script>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
</body>
</html>