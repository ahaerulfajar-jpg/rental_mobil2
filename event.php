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
?>
<?php
$seo = seo_page_meta('event', [
  'title' => 'Sewa Armada Event & Pernikahan | CV. Simpati Trans',
  'description' => 'Sewa armada event di Makassar untuk pernikahan, gathering, dan acara dinas. Driver profesional, harga transparan, penawaran cepat 24 jam.',
  'path' => 'event',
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
  <link rel="stylesheet" href="<?= e(asset_url('css/event.css')) ?>">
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
      <span>★ <b>SEWA ARMADA EVENT</b> — pernikahan, gathering &amp; dinas</span>
      <span>★ <b>PENAWARAN CEPAT</b> — estimasi biaya dalam hitungan menit</span>
      <span>★ <b>ARMADA PRIMA</b> — Hiace, Elf, Bus &amp; unit premium</span>
      <span>★ <b>BOOKING 24 JAM</b> — WhatsApp <?= e($sitePhone) ?></span>
    </div>
  </div>

  <!-- NAVBAR -->
  <header class="navbar">
    <div class="container">
      <a class="logo" href="./"><img src="assets/logo.png" alt="CV. Simpati Trans Makassar" class="logo-img" decoding="async"></a>
      <nav class="nav-menu" id="primary-menu">
        <a href="./">Beranda</a>
        <a href="rental">Rental Mobil</a>
        <a href="event" class="active">Event &amp; Acara</a>
        <a href="tour">Tour &amp; Hotel</a>
        <a href="galeri">Galeri</a>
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
      <nav class="breadcrumb"><a href="./">Beranda</a> <span>/</span> <span>Event &amp; Acara</span></nav>
      <h1>Sewa Armada &amp; Transportasi Event di Makassar</h1>
      <p>Pernikahan, gathering kantor, event pemerintah, konvoi, hingga antar-jemput peserta. Kami siapkan armada, driver, dan koordinasi transportasi agar acara Anda berjalan lancar dari awal hingga akhir.</p>
      <div class="hero-cta">
        <a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin minta penawaran sewa armada untuk acara')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Minta Penawaran</a>
        <a class="btn btn-ghost" href="#jenis"><svg><use href="#i-flag"/></svg> Lihat Jenis Acara</a>
      </div>
    </div>
  </section>

  <!-- STATS STRIP -->
  <section class="ev-stats">
    <div class="container ev-stats-inner">
      <div class="ev-stat reveal"><b data-count="120" data-suffix="+">0</b><span>Event Ditangani</span></div>
      <div class="ev-stat reveal"><b data-count="35" data-suffix="+">0</b><span>Unit Armada Siap</span></div>
      <div class="ev-stat reveal"><b data-count="8" data-suffix="+">0</b><span>Tahun Pengalaman</span></div>
      <div class="ev-stat reveal"><b>24<span> Jam</span></b><span>Respon &amp; Koordinasi</span></div>
    </div>
  </section>

  <!-- JENIS ACARA -->
  <section class="section" id="jenis">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Jenis Acara</span>
        <h2>Transportasi untuk Berbagai Jenis Acara</h2>
        <p>Setiap acara punya kebutuhan berbeda. Kami bantu pilih armada dan susun rute yang paling sesuai dengan jumlah tamu, jadwal, dan lokasi Anda.</p>
        <div class="divider-line"></div>
      </div>

      <div class="svc-grid">
        <article class="svc-card reveal" data-delay="1">
          <div class="svc-bg"><img src="assets/nikah.jpg" alt="Armada pernikahan dan resepsi" loading="lazy"></div>
          <div class="svc-num">01</div>
          <h3>Pernikahan &amp; Resepsi</h3>
          <p>Armada untuk keluarga, rombongan tamu, dan pengantin. Termasuk koordinasi jam antar-jemput agar tidak ada tamu yang terlambat.</p>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya armada untuk pernikahan')) ?>" target="_blank" rel="noopener" style="width:fit-content"><svg><use href="#i-heart"/></svg> Tanya Paket</a>
        </article>

        <article class="svc-card reveal" data-delay="2">
          <div class="svc-bg"><img src="assets/outing-kantor.jpg" alt="Transportasi gathering dan outing kantor" loading="lazy"></div>
          <div class="svc-num">02</div>
          <h3>Gathering &amp; Outing Kantor</h3>
          <p>Transportasi rombongan karyawan untuk outing, meeting, dan trip kantor. Bisa harian atau paket beberapa hari sekaligus.</p>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya armada untuk gathering kantor')) ?>" target="_blank" rel="noopener" style="width:fit-content"><svg><use href="#i-briefcase"/></svg> Tanya Paket</a>
        </article>

        <article class="svc-card reveal" data-delay="3">
          <div class="svc-bg"><img src="assets/instansi pemerintah.jpg" alt="Armada event pemerintah dan instansi" loading="lazy"></div>
          <div class="svc-num">03</div>
          <h3>Event Pemerintah &amp; Instansi</h3>
          <p>Dukungan transportasi kegiatan dinas, pelatihan, dan kunjungan kerja. Administrasi rapi, siap kerja sama resmi/instansi.</p>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya armada untuk event instansi')) ?>" target="_blank" rel="noopener" style="width:fit-content"><svg><use href="#i-flag"/></svg> Tanya Paket</a>
        </article>

        <article class="svc-card reveal" data-delay="1">
          <div class="svc-bg"><img src="assets/drop off.jpg" alt="Antar-jemput peserta acara" loading="lazy"></div>
          <div class="svc-num">04</div>
          <h3>Antar-Jemput Peserta</h3>
          <p>Layanan shuttle bandara, hotel, dan venue acara. Cocok untuk seminar, konferensi, dan event dengan banyak peserta luar kota.</p>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya shuttle peserta acara')) ?>" target="_blank" rel="noopener" style="width:fit-content"><svg><use href="#i-bus"/></svg> Tanya Paket</a>
        </article>

        <article class="svc-card reveal" data-delay="2">
          <div class="svc-bg"><img src="assets/konvoi.jpg" alt="Armada konvoi dan karnaval" loading="lazy"></div>
          <div class="svc-num">05</div>
          <h3>Konvoi &amp; Karnaval</h3>
          <p>Penyediaan banyak unit sekaligus dengan pengaturan barisan dan koordinasi lapangan, termasuk unit cadangan bila diperlukan.</p>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya armada untuk konvoi')) ?>" target="_blank" rel="noopener" style="width:fit-content"><svg><use href="#i-car"/></svg> Tanya Paket</a>
        </article>

        <article class="svc-card reveal" data-delay="3">
          <div class="svc-bg"><img src="assets/event makassar.jpg" alt="Transportasi event musik dan panggung" loading="lazy"></div>
          <div class="svc-num">06</div>
          <h3>Event Musik &amp; Panggung</h3>
          <p>Transportasi kru, artis, dan penonton. Kami bantu jadwal antar-jemput yang ketat dengan unit siaga selama acara berlangsung.</p>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya armada untuk event musik')) ?>" target="_blank" rel="noopener" style="width:fit-content"><svg><use href="#i-mic"/></svg> Tanya Paket</a>
        </article>
      </div>
    </div>
  </section>

  <!-- KEUNGGULAN / INCLUDED -->
  <section class="section soft">
    <div class="container">
      <div class="split">
        <div class="reveal left">
          <span class="eyebrow">Kenapa Kami</span>
          <h2>Koordinasi Rapi, Armada Siap, Acara Tenang</h2>
          <p>Menangani transportasi acara bukan sekadar menyediakan mobil. Kami bantu perencanaan rute, pembagian unit, sampai pengaturan waktu agar setiap tamu terlayani tepat waktu.</p>
          <ul class="check-list">
            <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Driver profesional &amp; berpengalaman</li>
            <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Armada bersih, wangi &amp; prima</li>
            <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Koordinator acara khusus</li>
            <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Unit cadangan siap siaga</li>
            <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Harga transparan &amp; tanpa biaya tersembunyi</li>
            <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Bisa kerja sama instansi/perusahaan</li>
          </ul>
          <div style="display:flex;gap:.8rem;flex-wrap:wrap">
            <a class="btn btn-primary" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin konsultasi transportasi acara')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Konsultasi Gratis</a>
            <a class="btn btn-outline" href="rental"><svg><use href="#i-car"/></svg> Lihat Armada</a>
          </div>
        </div>
        <div class="reveal right">
          <div class="ev-panel">
            <h3>Cakupan Layanan Event</h3>
            <div class="ev-line"><span class="ev-ico"><svg><use href="#i-users"/></svg></span><span><small>Kapasitas Rombongan</small><b>Mulai 4 hingga 45 kursi per unit</b></span></div>
            <div class="ev-line"><span class="ev-ico"><svg><use href="#i-bus"/></svg></span><span><small>Jenis Armada</small><b>Hiace, Elf, Bus, MPV &amp; Sedan</b></span></div>
            <div class="ev-line"><span class="ev-ico"><svg><use href="#i-clock"/></svg></span><span><small>Durasi</small><b>Harian, mingguan &amp; paket bundling</b></span></div>
            <div class="ev-line"><span class="ev-ico"><svg><use href="#i-pin"/></svg></span><span><small>Area Layanan</small><b>Makassar, Gowa, Maros &amp; sekitarnya</b></span></div>
            <div class="ev-line"><span class="ev-ico"><svg><use href="#i-shield"/></svg></span><span><small>Jaminan</small><b>Unit pengganti bila ada kendala</b></span></div>
            <a class="btn btn-wa" style="width:100%;justify-content:center;margin-top:1.2rem" href="<?= e(wa_link('Halo Simpati Trans, saya ingin minta estimasi biaya event')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Minta Estimasi Biaya</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- PROSES -->
  <section class="section">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Alur Pemesanan</span>
        <h2>Mudah, Cepat, dan Jelas</h2>
        <p>Empat langkah sederhana dari konsultasi sampai hari-H, tanpa proses berbelit.</p>
        <div class="divider-line"></div>
      </div>
      <div class="ev-steps">
        <article class="ev-step reveal" data-delay="1">
          <span class="ev-step-num">1</span>
          <h3>Hubungi Kami</h3>
          <p>Kirim detail acara: tanggal, lokasi, jumlah tamu, dan kebutuhan unit via WhatsApp.</p>
        </article>
        <article class="ev-step reveal" data-delay="2">
          <span class="ev-step-num">2</span>
          <h3>Dapat Penawaran</h3>
          <p>Kami susun rekomendasi armada dan estimasi biaya yang jelas sesuai kebutuhan Anda.</p>
        </article>
        <article class="ev-step reveal" data-delay="3">
          <span class="ev-step-num">3</span>
          <h3>Konfirmasi &amp; Jadwal</h3>
          <p>Setelah cocok, kami kunci jadwal, unit, dan koordinator yang akan mendampingi acara.</p>
        </article>
        <article class="ev-step reveal" data-delay="4">
          <span class="ev-step-num">4</span>
          <h3>Hari-H Lancar</h3>
          <p>Armada tiba tepat waktu, driver siap, dan koordinasi berjalan sampai acara selesai.</p>
        </article>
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
          <h2>Rencanakan Transportasi Acara Anda</h2>
          <p>Ceritakan acara Anda — pernikahan, gathering, event instansi, atau konvoi. Tim CV. Simpati Trans Makassar siap membantu menyusun kebutuhan armada dan transportasi, respon cepat 24 jam.</p>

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
            <a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin konsultasi transportasi acara')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Chat Langsung</a>
            <a class="btn btn-ghost" href="rental"><svg><use href="#i-car"/></svg> Sewa Mobil</a>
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
        <div>
          <div class="logo" style="margin-bottom:1rem"><img src="assets/logo2.png" alt="CV. Simpati Trans" class="logo-img" decoding="async"></div>
          <p>Rental mobil murah di Makassar &amp; tour terpercaya. Armada prima, driver berpengalaman, harga transparan.</p>
          <div class="footer-socials">
            <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
            <a href="https://www.instagram.com/rentalsimpatitrans" target="_blank" rel="noopener" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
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
            <li><span class="li-ico"><svg><use href="#i-award"/></svg></span> <a href="tour">Paket Wisata &amp; Tour</a></li>
            <li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="event">Event &amp; Acara</a></li>
            <li><span class="li-ico"><svg><use href="#i-flag"/></svg></span> <a href="rental">Antar Jemput Bandara</a></li>
          </ul>
        </div>
        <div>
          <h4 class="notranslate" translate="no">Members of BRN</h4>
          <div class="footer-brn">
            <img src="assets/logobuser.png" alt="Members of BRN" width="384" height="384" loading="lazy" decoding="async">
          </div>
          <a class="btn btn-white btn-sm" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener" style="margin-top:.6rem"><svg><use href="#i-wa"/></svg> Hubungi Kami</a>
        </div>
      </div>
      <div class="footer-bottom">
        <span>© <span data-year>2026</span> CV. Simpati Trans Makassar. All Rights Reserved.</span>
        <span><a href="./">Beranda</a> · <a href="galeri">Galeri</a> · <a href="rental">Rental Mobil</a> · <a href="kontak">Kontak</a> · <a href="kebijakan-privasi">Privasi</a> · <a href="syarat-ketentuan">Ketentuan</a></span>
        <span class="footer-credit"><a class="fc-made" href="https://wa.me/6285956497546?text=Halo%20A.Haerul%20Fajar.S%2C%20saya%20ingin%20bertanya%20soal%20pembuatan%20website" target="_blank" rel="noopener" aria-label="WhatsApp A.Haerul Fajar.S"><span class="fc-badge"><svg aria-hidden="true"><use href="#i-verified"/></svg></span><span class="fc-by">Dibuat oleh <strong>A.Haerul Fajar.S</strong></span></a></span>
      </div>
    </div>
  </footer>

  <a class="float-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin tanya sewa armada untuk acara')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-wa"/></svg></a>
  <button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>

  <script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
</body>
</html>
