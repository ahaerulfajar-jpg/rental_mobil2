<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/tracking.php';

$siteWa = wa_number();
$sitePhone = phone_display();
$siteEmail = get_setting('email', 'simpatitransmks03@gmail.com');
$siteAddress = get_setting('alamat', 'Simpati Trans Makassar, Jl. Adyaksa Baru No.40, Pandang, Kec. Panakkukang, Kota Makassar, Sulawesi Selatan 90231');
$siteMapUrl = trim((string)get_setting('google_maps_url', 'https://maps.app.goo.gl/ufkwUcMz1USouaPe7'));
if ($siteMapUrl === '') $siteMapUrl = 'https://maps.app.goo.gl/ufkwUcMz1USouaPe7';
/* Embed memakai alamat lengkap; Google Maps menempatkan pin di titik yang sama dengan tautan share (-5.1552943,119.4479623). */
$siteMapEmbed = 'https://www.google.com/maps?q=' . rawurlencode($siteAddress) . '&z=17&output=embed';
$siteHours = get_setting('jam_operasional', 'Setiap hari, 24 jam');
$contactVehicles = get_armada();
?>
<?php
$seo = seo_page_meta('kontak', [
  'title' => 'Kontak Kami — CV. Simpati Trans Makassar',
  'description' => 'Hubungi Simpati Trans Makassar, Jl. Adyaksa Baru No.40, Pandang, Kec. Panakkukang, Kota Makassar, Sulawesi Selatan 90231. Telepon, WhatsApp, email, peta lokasi, dan galeri Instagram kami.',
  'path' => 'kontak',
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
  ]) ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/kontak.css')) ?>">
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
        <a class="topbar-item" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Hub : <?= e($sitePhone) ?></a>
        <a class="topbar-item" href="mailto:<?= e($siteEmail) ?>"><svg><use href="#i-mail"/></svg> <?= e($siteEmail) ?></a>
        <span class="topbar-item topbar-item--address" title="<?= e($siteAddress) ?>"><svg><use href="#i-pin"/></svg> <span class="topbar-address-text"><?= e(site_address_short($siteAddress)) ?></span></span>
      </div>
      <div class="topbar-socials">
        <a href="https://www.instagram.com/rentalsimpatitrans" aria-label="Instagram" target="_blank" rel="noopener"><svg><use href="#i-ig"/></svg></a>
        <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
        <a href="https://www.tiktok.com/" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
        <a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
      </div>
    </div>
  </div>

  <div class="ticker">
    <div class="ticker-track">
      <span>&#9733; <b>HUBUNGI KAMI</b> — CV. Simpati Trans Makassar</span>
      <span>&#9733; <b>KANTOR</b> — <?= e($siteAddress) ?></span>
      <span>&#9733; <b>BOOKING WA 24 JAM</b> — <?= e($sitePhone) ?></span>
      <span>&#9733; <b>EMAIL</b> — <?= e($siteEmail) ?></span>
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
        <a href="galeri">Galeri</a>
        <a href="artikel">Artikel</a>
        <a href="kontak" class="active">Kontak</a>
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
      <nav class="breadcrumb"><a href="./">Beranda</a> <span>/</span> <span>Kontak Kami</span></nav>
      <h1>Kontak Kami</h1>
      <p>Kunjungi kantor kami di <?= e($siteAddress) ?> — atau hubungi langsung lewat WhatsApp, telepon, dan email. Tim kami siap melayani Anda.</p>
    </div>
  </section>

  <!-- ============ KONTAK & PETA ============ -->
  <section class="kontak-section">
    <div class="container">
      <div class="kontak-grid">

        <!-- KIRI: info kontak -->
        <div class="reveal left">
          <span class="eyebrow">Informasi Kontak</span>
          <h2 style="font-size:clamp(1.6rem,3vw,2.2rem);margin-bottom:.6rem">Mudah Dihubungi, Cepat Direspon</h2>
          <p style="color:var(--muted)">Pilih kanal yang paling nyaman untuk Anda. Untuk respon tercepat, gunakan WhatsApp — kami aktif setiap hari termasuk hari libur.</p>

          <div class="kontak-cards">
            <a class="k-card wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin bertanya')) ?>" target="_blank" rel="noopener">
              <span class="k-ico"><svg><use href="#i-wa"/></svg></span>
              <span>
                <small>WhatsApp</small>
                <b class="k-val"><?= e($sitePhone) ?></b>
                <span class="k-sub">Respon cepat 24 jam</span>
              </span>
            </a>

            <a class="k-card" href="tel:+<?= e($siteWa) ?>">
              <span class="k-ico"><svg><use href="#i-phone"/></svg></span>
              <span>
                <small>Telepon</small>
                <b class="k-val"><?= e($sitePhone) ?></b>
                <span class="k-sub">Panggilan langsung</span>
              </span>
            </a>

            <a class="k-card mail" href="mailto:<?= e($siteEmail) ?>">
              <span class="k-ico"><svg><use href="#i-mail"/></svg></span>
              <span>
                <small>Email</small>
                <b class="k-val"><?= e($siteEmail) ?></b>
                <span class="k-sub">Untuk penawaran &amp; kerja sama</span>
              </span>
            </a>

            <div class="k-card jam">
              <span class="k-ico"><svg><use href="#i-clock"/></svg></span>
              <span>
                <small>Jam Operasional</small>
                <b class="k-val"><?= e($siteHours) ?></b>
                <span class="k-sub">Termasuk hari libur nasional</span>
              </span>
            </div>
          </div>

          <div class="kontak-panel">
            <h3><svg style="width:18px;height:18px"><use href="#i-pin"/></svg> Alamat Kantor</h3>
            <p><?= e($siteAddress) ?></p>
            <div class="kontak-actions">
              <a class="btn btn-wa" href="<?= e($siteMapUrl) ?>" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Petunjuk Arah</a>
              <a class="btn btn-white" href="<?= e(wa_link('Halo Simpati Trans, saya ingin datang ke kantor')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Konfirmasi Kedatangan</a>
            </div>
          </div>
        </div>

        <!-- KANAN: peta -->
        <div class="reveal right">
          <div class="kontak-map">
            <div class="map-head">
              <span class="k-ico"><svg><use href="#i-pin"/></svg></span>
              <span>
                <b>Lokasi Kantor CV. Simpati Trans</b>
                <small><?= e($siteAddress) ?></small>
              </span>
            </div>
            <iframe
              src="<?= e($siteMapEmbed) ?>"
              title="Peta lokasi kantor CV. Simpati Trans Makassar"
              loading="lazy"
              referrerpolicy="no-referrer-when-downgrade"
              allowfullscreen></iframe>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- ============ FORM PESAN ============ -->
  <section class="kontak-form-section">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Kirim Pesan</span>
        <h2>Butuh Penawaran atau Ada Pertanyaan?</h2>
        <p>Isi form di bawah — permintaan Anda akan kami simpan di sistem dan diteruskan ke WhatsApp agar bisa dibalas lebih cepat.</p>
        <div class="divider-line"></div>
      </div>

      <form class="kform reveal" id="kontakForm" method="post" action="api/contact.php" data-wa="<?= e($siteWa) ?>">
        <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0" aria-hidden="true">
        <div class="row">
          <div class="field">
            <label for="kNama">Nama Lengkap</label>
            <input id="kNama" name="nama" type="text" autocomplete="name" placeholder="Contoh: Andi Pratama" required>
          </div>
          <div class="field">
            <label for="kHp">Nomor WhatsApp</label>
            <input id="kHp" name="whatsapp" type="tel" inputmode="tel" autocomplete="tel" placeholder="Contoh: 0812xxxxxxx" required>
          </div>
        </div>
        <div class="row">
          <div class="field">
            <label for="kKebutuhan">Kebutuhan</label>
            <select id="kKebutuhan" name="kebutuhan">
              <option>Rental Mobil + Driver</option>
              <option>Rental Lepas Kunci</option>
              <option>Antar Jemput Bandara</option>
              <option>Paket Tour Wisata</option>
              <option>Rekomendasi Hotel</option>
              <option>Corporate &amp; Event</option>
              <option>Lainnya</option>
            </select>
          </div>
          <div class="field">
            <label for="kTanggal">Perkiraan Tanggal</label>
            <input id="kTanggal" name="tanggal" type="date">
          </div>
        </div>
        <div class="field">
          <label for="kArmada">Armada yang Diminati (opsional)</label>
          <select id="kArmada" name="vehicle_id">
            <option value="">Belum menentukan / minta rekomendasi</option>
            <?php foreach ($contactVehicles as $vehicle): ?>
              <option value="<?= (int)$vehicle['id'] ?>"><?= e($vehicle['name']) ?> — <?= e(rupiah($vehicle['price'])) ?> / <?= e(vehicle_price_label($vehicle)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="kPesan">Pesan</label>
          <textarea id="kPesan" name="pesan" placeholder="Ceritakan kebutuhan perjalanan Anda — rute, jumlah penumpang, durasi, dsb."></textarea>
        </div>
        <button class="btn btn-wa" type="submit" style="width:100%;justify-content:center"><svg><use href="#i-send"/></svg> Kirim &amp; Lanjut ke WhatsApp</button>
        <p class="kform-note">Dengan mengirim form ini, permintaan Anda tersimpan di sistem kami dan Anda akan diarahkan ke WhatsApp dengan pesan yang sudah terisi otomatis.</p>
      </form>
    </div>
  </section>

  <!-- FOOTER -->
  <footer class="footer">
    <div class="container">
      <div class="footer-top">
        <div>
          <div class="logo" style="margin-bottom:1rem"><img src="assets/logo2.png" alt="CV. Simpati Trans" class="logo-img" decoding="async"></div>
          <p>Rental mobil murah di Makassar &amp; tour terpercaya. Armada prima, driver berpengalaman, harga transparan.</p>
          <div class="footer-socials">
            <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
            <a href="https://www.instagram.com/rentalsimpatitrans" aria-label="Instagram" target="_blank" rel="noopener"><svg><use href="#i-ig"/></svg></a>
            <a href="https://www.tiktok.com/" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
            <a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
          </div>
        </div>
        <div>
          <h4>Alamat</h4>
          <ul class="footer-list">
            <li><span class="li-ico"><svg><use href="#i-pin"/></svg></span> <?= e($siteAddress) ?></li>
            <li><span class="li-ico"><svg><use href="#i-phone"/></svg></span> Telephone : <?= e($sitePhone) ?></li>
            <li><span class="li-ico"><svg><use href="#i-wa"/></svg></span> Whatsapp : <?= e($sitePhone) ?></li>
            <li><span class="li-ico"><svg><use href="#i-mail"/></svg></span> <?= e($siteEmail) ?></li>
          </ul>
          <div class="bank-card"><img class="b-mark" src="assets/logo-bank2.png" alt="Bank BRI" loading="lazy"><span>No. rek : 221901000558561<br><b>An. CV. Simpati Trans</b></span></div>
        </div>
        <div>
          <h4>Layanan</h4>
          <ul class="footer-list">
            <li><span class="li-ico"><svg><use href="#i-user"/></svg></span> <a href="rental">Rental Mobil + Driver</a></li>
            <li><span class="li-ico"><svg><use href="#i-key"/></svg></span> <a href="rental">Rental Lepas Kunci</a></li>
            <li><span class="li-ico"><svg><use href="#i-award"/></svg></span> <a href="tour">Tour Wisata &amp; Hotel</a></li>
            <li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="rental">Antar Jemput Bandara</a></li>
            <li><span class="li-ico"><svg><use href="#i-shield"/></svg></span> <a href="event">Corporate &amp; Event</a></li>
          </ul>
        </div>
        <div>
          <h4 class="notranslate" translate="no">Members of BRN</h4>
          <div class="footer-brn">
            <img src="assets/logobuser.png" alt="Members of BRN" width="384" height="384" loading="lazy" decoding="async">
          </div>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" style="margin-top:.6rem"><svg><use href="#i-wa"/></svg> Hubungi Kami</a>
        </div>
      </div>
      <div class="footer-bottom">
        <span>&copy; <span data-year>2026</span> CV. Simpati Trans Makassar. All Rights Reserved.</span>
        <span><a href="./">Beranda</a> &middot; <a href="galeri">Galeri</a> &middot; <a href="rental">Rental Mobil</a> &middot; <a href="kontak">Kontak</a> &middot; <a href="kebijakan-privasi">Privasi</a> &middot; <a href="syarat-ketentuan">Ketentuan</a></span>
        <span class="footer-credit"><a class="fc-made" href="https://wa.me/6285956497546?text=Halo%20A.Haerul%20Fajar.S%2C%20saya%20ingin%20bertanya%20soal%20pembuatan%20website" target="_blank" rel="noopener" aria-label="WhatsApp A.Haerul Fajar.S"><span class="fc-badge"><svg aria-hidden="true"><use href="#i-verified"/></svg></span><span class="fc-by">Dibuat oleh <strong>A.Haerul Fajar.S</strong></span></a></span>
      </div>
    </div>
  </footer>

  <a class="float-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin bertanya')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-wa"/></svg></a>
  <button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>

  <script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <script src="<?= e(asset_url('js/kontak.js')) ?>"></script>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
</body>
</html>