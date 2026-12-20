<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/tracking.php';
$homeVehicles = get_armada(8, true);
$heroBanner = get_banners(1)[0] ?? null;
$siteWa = wa_number();
$sitePhone = phone_display($siteWa);
$siteEmail = get_setting('email', 'simpatitransmks03@gmail.com');
$siteAddress = get_setting('alamat', 'Jl. Adyaksa Baru No.40, Pandang, Panakkukang, Makassar 90231');
$siteHours = get_setting('jam_operasional', 'Setiap hari, 24 jam');
$publicStats = get_public_stats();
$homeTestimonials = get_testimonials();
$testimonialSummary = testimonial_rating_summary($homeTestimonials);
$reviewSchema = seo_testimonial_review_schemas($homeTestimonials);
$googleReviewUrl = testimonial_source_url(get_setting('google_review_url', ''));
$homeArticles = get_articles(['limit' => 4, 'order' => 'latest']);

if ($heroBanner) {
    $heroImage = $heroBanner['image_path'] ?: 'assets/ikon%20makassar%20lanscape.jpg';
    $heroTitleHtml = e($heroBanner['title']);
    $heroSubtitle = $heroBanner['subtitle'] ?: 'Armada terawat, driver berpengalaman, dan harga transparan untuk perjalanan Anda di Sulawesi Selatan.';
    $heroButtonText = $heroBanner['button_text'] ?: 'Sewa via WhatsApp';
    $heroButtonUrl = $heroBanner['button_url'] ?: wa_link('Halo Simpati Trans, saya mau sewa mobil');
} else {
    $heroImage = 'assets/ikon%20makassar%20lanscape.jpg';
    $heroTitleHtml = 'Solusi Perjalanan <span class="accent">Nyaman</span> & Aman di Sulawesi Selatan';
    $heroSubtitle = 'CV. Simpati Trans Makassar menghadirkan armada terlengkap dengan driver berpengalaman — siapantar Anda keliling Makassar, Toraja, Bira, hingga Rammang-Rammang.';
    $heroButtonText = 'Sewa via WhatsApp';
    $heroButtonUrl = wa_link('Halo Simpati Trans, saya mau sewa mobil');
}
$seo = seo_page_meta('beranda', [
  'title' => 'CV. Simpati Trans Makassar — Rental Mobil & Tour Terpercaya',
  'description' => 'CV. Simpati Trans Makassar melayani rental mobil harian, lepas kunci, dan dengan driver. Armada prima, harga jelas, siap antar wisata dan bandara.',
  'path' => '',
  'image' => 'assets/ikon makassar lanscape.jpg',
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
  'schema' => $reviewSchema,
]) ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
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

<!-- ============ TOPBAR ============ -->
<div class="topbar">
  <div class="container">
    <div class="topbar-left">
      <a class="topbar-item" href="<?= e(wa_link('Halo Simpati Trans, saya mau tanya sewa mobil')) ?>" target="_blank" rel="noopener">
        <svg><use href="#i-wa"/></svg> Hub : <?= e($sitePhone) ?>
      </a>
      <a class="topbar-item" href="mailto:<?= e($siteEmail) ?>">
        <svg><use href="#i-mail"/></svg> <?= e($siteEmail) ?>
      </a>
      <span class="topbar-item topbar-item--address" title="<?= e($siteAddress) ?>"><svg><use href="#i-pin"/></svg> <span class="topbar-address-text"><?= e(site_address_short($siteAddress)) ?></span></span>
    </div>
    <div class="topbar-socials">
      <a href="<?= e(get_setting('instagram', '#')) ?>" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
      <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
      <a href="#" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
      <a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
    </div>
  </div>
</div>

<div class="ticker">
  <div class="ticker-track">
    <span>★ <b>ARMADA PRIMA</b> — 8+ pilihan mobil siap jalan setiap hari</span>
    <span>★ <b>LEPAS KUNCI &amp; + DRIVER</b> — fleksibel sesuai kebutuhan perjalanan Anda</span>
    <span>★ <b>HARGA TRANSPARAN</b> — tanpa biaya tersembunyi</span>
    <span>★ <b>BOOKING 24 JAM</b> — WhatsApp <?= e($sitePhone) ?></span>
  </div>
</div>

<!-- ============ NAVBAR ============ -->
<header class="navbar">
  <div class="container">
    <a class="logo" href="./">
      <img src="assets/logo.png" alt="CV. Simpati Trans Makassar" class="logo-img" decoding="async">
    </a>
    <nav class="nav-menu">
      <a href="./" class="active">Beranda</a>
      <a href="rental">Rental Mobil</a>
      <a href="event">Event &amp; Acara</a>
      <a href="tour">Tour &amp; Hotel</a>
      <a href="galeri">Galeri</a>
      <a href="artikel">Artikel</a>
      <a href="kontak">Kontak</a>
    </nav>
    <div class="nav-cta">
      <div class="lang-switch notranslate" role="group" translate="no" aria-label="Pilih bahasa / Language"><button type="button" data-lang="id" class="active" aria-pressed="true" title="Bahasa Indonesia">ID</button><button type="button" data-lang="en" aria-pressed="false" title="English">EN</button></div>
      <button class="hamburger" aria-label="Menu"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>

<!-- ============ HERO ============ -->
<section class="hero" id="main-content" tabindex="-1">
  <div class="hero-slide active">
    <div class="hero-bg" style="background-image:url('assets/ikon%20makassar%20lanscape.jpg')"></div>
    <div class="hero-overlay"></div>
    <div class="hero-grid-pattern"></div>
    <div class="container hero-grid">
      <div class="hero-content">
      <span class="hero-badge stagger"><i></i> Rental Mobil &amp; Tour Makassar</span>
      <h1 class="stagger"><?= $heroBanner ? htmlspecialchars($heroBanner['title'], ENT_QUOTES, 'UTF-8') : 'Solusi Perjalanan <span class="accent">Nyaman</span> &amp; Aman di Sulawesi Selatan' ?></h1>
      <p class="lead stagger"><?= $heroBanner && $heroBanner['subtitle'] ? htmlspecialchars($heroBanner['subtitle'], ENT_QUOTES, 'UTF-8') : 'CV. Simpati Trans Makassar menghadirkan armada terlengkap dengan driver berpengalaman — siap antar Anda keliling Makassar, Toraja, Bira, hingga Rammang-Rammang.' ?></p>
      <div class="hero-actions stagger">
        <a class="btn btn-wa" href="<?= htmlspecialchars($heroBanner && $heroBanner['button_url'] ? $heroBanner['button_url'] : 'https://wa.me/'.$siteWa.'?text=Halo%20Simpati%20Trans%2C%20saya%20mau%20sewa%20mobil', ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> <?= htmlspecialchars($heroBanner && $heroBanner['button_text'] ? $heroBanner['button_text'] : 'Sewa via WhatsApp', ENT_QUOTES, 'UTF-8') ?></a>
        <a class="btn btn-ghost" href="#armada"><svg><use href="#i-car"/></svg> Lihat Armada</a>
      </div>
      </div>
      <div class="hero-visual">
        <img src="<?= htmlspecialchars($heroBanner && $heroBanner['image_path'] ? $heroBanner['image_path'] : 'assets/BANNNNER 1.png', ENT_QUOTES, 'UTF-8') ?>" alt="Banner Simpati Trans" class="hero-banner">
      </div>
    </div>
  </div>

  <div class="hero-slide">
    <div class="hero-bg" style="background-image:url('assets/toraja.jpg')"></div>
    <div class="hero-overlay"></div>
    <div class="hero-grid-pattern"></div>
    <div class="container hero-grid">
      <div class="hero-content">
      <span class="hero-badge stagger"><i></i> Paket Tour &amp; Travel</span>
      <h2 class="hero-title stagger">Jelajahi Keindahan <span class="accent">Toraja</span> &amp; Bira Bersama Kami</h2>
      <p class="lead stagger">Paket wisata private, family trip, corporate travel, hingga antar-jemput bandara — semua terencana, transparan, dan ditemani guide lokal berpengalaman.</p>
      <div class="hero-actions stagger">
        <a class="btn btn-red" href="#tour"><svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 20 20"><path fill="currentColor" d="M10 20S3 10.87 3 7a7 7 0 1 1 14 0c0 3.87-7 13-7 13zm0-11a2 2 0 1 0 0-4a2 2 0 0 0 0 4z"/></svg> Paket Tour Unggulan</a>
        <a class="btn btn-ghost" href="kontak"><svg><use href="#i-phone"/></svg> Konsultasi Gratis</a>
      </div>
      </div>
      <div class="hero-visual">
        <img src="assets/BANNNNER%202.png" alt="Banner Simpati Trans — jembatan, patung &amp; pantai" class="hero-banner">
      </div>
    </div>
  </div>

  <div class="hero-slide">
    <div class="hero-bg" style="background-image:url('assets/Desain Serupa.png')"></div>
    <div class="hero-overlay"></div>
    <div class="hero-grid-pattern"></div>
    <div class="container hero-grid">
      <div class="hero-content">
      <span class="hero-badge stagger"><i></i> Lepas Kunci 24 Jam</span>
      <h2 class="hero-title stagger">Sewa Mobil <span class="accent">Lepas Kunci</span> Harga Terbaik</h2>
      <p class="lead stagger">Proses booking cepat cukup via WhatsApp, unit bersih &amp; terawat, gratis antar unit ke hotel, stasiun, maupun bandara Sultan Hasanuddin.</p>
      <div class="hero-actions stagger">
        <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Halo%20Simpati%20Trans%2C%20saya%20mau%20sewa%20mobil%20lepas%20kunci" target="_blank" rel="noopener"><svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 20 20"><path fill="currentColor" d="M12.26 11.74L10 14H8v2H6v2l-2 2H0v-4l8.26-8.26a6 6 0 1 1 4 4zm4.86-4.62A3 3 0 0 0 15 2a3 3 0 0 0-2.12.88l4.24 4.24z"/></svg> Booking Lepas Kunci</a>
        <a class="btn btn-ghost" href="#layanan"><svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 24 24"><path fill="currentColor" d="M21 8a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-1.062A8.001 8.001 0 0 1 12 23v-2a6 6 0 0 0 6-6V9A6 6 0 0 0 6 9v7H3a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h1.062a8.001 8.001 0 0 1 15.876 0H21ZM7.76 15.785l1.06-1.696A5.972 5.972 0 0 0 12 15a5.972 5.972 0 0 0 3.18-.911l1.06 1.696A7.963 7.963 0 0 1 12 17a7.962 7.962 0 0 1-4.24-1.215Z"/></svg> Layanan Kami</a>
      </div>
      </div>
      <div class="hero-visual">
        <img src="assets/BANNNNER%203.png" alt="Banner Simpati Trans — gereja, goa &amp; pantai" class="hero-banner">
      </div>
    </div>
  </div>

  <div class="container hero-nav">
    <div class="hero-dots"></div>
    <div class="hero-arrows">
      <button class="prev" aria-label="Sebelumnya"><svg><use href="#i-chevL"/></svg></button>
      <button class="next" aria-label="Berikutnya"><svg><use href="#i-chevR"/></svg></button>
    </div>
  </div>

  <div class="hero-wave">
    <svg viewBox="0 0 1440 90" preserveAspectRatio="none">
      <path fill="#ffffff" d="M0 60c180 32 360 32 720 0s540-32 720 0v30H0V60z"/>
      <path fill="#ffffff" opacity=".55" d="M0 74c240 22 480 22 720 0s480-22 720 0v16H0V74z"/>
    </svg>
  </div>
</section>

<!-- ============ INTRO STRIP ============ -->
<section class="intro-strip">
  <div class="container">
    <div class="intro-grid reveal">
      <div class="intro-cell">
        <span class="small">Selamat Datang di</span>
        <strong class="site">CV.SIMPATI TRANS MAKASSAR</strong>
        <div class="stars">★★★★★ <span style="color:#60697b;font-size:.8rem;letter-spacing:0">5.0 Rating Pelanggan</span></div>
      </div>
      <div class="intro-cell dark">
        <h3>SIMPATI TRANS MAKASSAR</h3>
        <span class="small">— Transport Solutions for Makassar &amp; Beyond</span>
      </div>
      <div class="intro-cell" style="align-items:flex-start">
        <span class="small" style="margin-bottom:.6rem">Butuh kendaraan hari ini?</span>
        <a class="btn btn-red" href="https://wa.me/<?= $siteWa ?>" target="_blank" rel="noopener">Hubungi Kami <svg><use href="#i-arrow"/></svg></a>
      </div>
    </div>
  </div>
</section>

<!-- ============ KEUNGGULAN ============ -->
<section class="section" id="tentang">
  <div class="container">
    <div class="split" style="align-items:flex-start">
      <div class="reveal left">
        <span class="eyebrow">Keunggulan Kami</span>
        <h2>Kenapa Memilih CV. Simpati Trans?</h2>
        <p>Kami berkomitmen menghadirkan layanan terbaik untuk menjadikan perjalanan Anda aman, nyaman, dan berkesan. Dari pemilihan unit, driver, hingga harga — semuanya kami transparansikan sejak awal.</p>
        <ul class="check-list">
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Harga sewa jelas &amp; tanpa kejutan</li>
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Unit bersih, wangi &amp; terawat</li>
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Driver ramah &amp; paham rute</li>
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Booking cepat via WhatsApp</li>
        </ul>
        <div style="display:flex;gap:.8rem;flex-wrap:wrap">
          <a class="btn btn-primary" href="galeri">Tentang Kami <svg><use href="#i-arrow"/></svg></a>
          <a class="btn btn-outline" href="https://wa.me/<?= $siteWa ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Chat Sekarang</a>
        </div>
      </div>
      <div class="feature-grid reveal right" style="grid-template-columns:1fr 1fr">
        <div class="feature-card">
          <div class="feature-icon"><svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 384 384"><path fill="currentColor" d="m340 64l44 128v171q0 8-6.5 14.5T363 384h-22q-8 0-14.5-6.5T320 363v-22H64v22q0 8-6.5 14.5T43 384H21q-8 0-14.5-6.5T0 363V192L44 64q8-21 31-21h234q23 0 31 21zM74.5 277q13.5 0 23-9t9.5-22.5t-9.5-23t-23-9.5t-22.5 9.5t-9 23t9 22.5t22.5 9zm235 0q13.5 0 22.5-9t9-22.5t-9-23t-22.5-9.5t-23 9.5t-9.5 23t9.5 22.5t23 9zM43 171h298l-32-96H75z"/></svg></div>
          <h3>Pilihan Terlengkap</h3>
          <p>Rental mobil dengan pilihan armada terlengkap di Makassar dan sekitarnya.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><svg><use href="#i-star"/></svg></div>
          <h3>Nyaman &amp; Bersih</h3>
          <p>Kenyamanan dan kebersihan adalah prioritas utama layanan kami.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><svg><use href="#i-shield"/></svg></div>
          <h3>Armada Prima</h3>
          <p>Kondisi armada siap beroperasi kapanpun dan kemanapun tujuan Anda.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon"><svg><use href="#i-wallet"/></svg></div>
          <h3>Akses Mudah</h3>
          <p>Dapatkan layanan terbaik Simpati Trans cukup dari gadget Anda.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ ARMADA ============ -->
<section class="section soft" id="armada">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Rental Mobil Makassar</span>
      <h2>Armada Terbaik Kami</h2>
      <p>Pilih armada terbaik kami — dengan senang hati kami akan mengantarkan Anda kemanapun. Tersedia sewa <b>+ Driver</b> dan <b>Lepas Kunci</b>.</p>
      <div class="divider-line"></div>
    </div>

    <div class="fleet-grid">
      <?php foreach ($homeVehicles as $i => $vehicle): ?>
        <?= render_vehicle_card($vehicle, 'home', $i) ?>
      <?php endforeach; ?>
      <?php if (!$homeVehicles): ?>
        <p class="muted">Informasi armada akan segera tersedia. Silakan hubungi kami melalui WhatsApp.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ LAYANAN ============ -->
<section class="section" id="layanan">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Layanan Kami</span>
      <h2>Solusi Terbaik Rental Mobil di Makassar</h2>
      <p>Kami berkomitmen menghadirkan layanan terbaik untuk menjadikan perjalanan Anda aman, nyaman, dan berkesan.</p>
      <div class="divider-line"></div>
    </div>

    <div class="svc-grid">
      <article class="svc-card reveal" data-delay="1"><div class="svc-bg"><img src="assets/layana1.jpg" alt="" loading="lazy" decoding="async"></div><div class="svc-num">01</div>
        <h3>Rental Mobil + Driver</h3>
        <p>Driver profesional, ramah, dan paham rute — cocok untuk perjalanan dinas, keluarga, dan antar-jemput bandara.</p>
        <a class="btn btn-white btn-sm" href="#armada" style="width:fit-content"><svg><use href="#i-car"/></svg> Lihat Armada</a>
      </article>

      <article class="svc-card reveal" data-delay="2"><div class="svc-bg"><img src="assets/layanan2.jpeg" alt="" loading="lazy" decoding="async"></div><div class="svc-num">02</div>
        <h3>Rental Mobil Lepas Kunci</h3>
        <p>Unit diantar ke lokasi Anda, harga hemat untuk harian hingga bulanan. Syarat mudah, proses cepat.</p>
        <a class="btn btn-white btn-sm" href="#armada" style="width:fit-content"><svg><use href="#i-key"/></svg> Lihat Armada</a>
      </article>

      <article class="svc-card reveal" data-delay="3"><div class="svc-bg"><img src="assets/layanan3.jpeg" alt="" loading="lazy" decoding="async"></div><div class="svc-num">03</div>
        <h3>Paket Wisata &amp; Tour</h3>
        <p>Toraja, Bira, Rammang-Rammang, Malino, hingga city tour Makassar — lengkap dengan guide lokal.</p>
        <a class="btn btn-white btn-sm" href="tour" style="width:fit-content"><svg><use href="#i-arrow"/></svg> Lihat Detail</a>
      </article>
    </div>
  </div>
</section>

<!-- ============ TENTANG / SPLIT ============ -->
<section class="section soft">
  <div class="container">
    <div class="split">
      <div class="reveal left">
        <span class="eyebrow">Tentang Kami</span>
        <h2>Solusi Transportasi &amp; Wisata Terbaik Anda di Makassar</h2>
        <p>Percayakan perjalanan Anda kepada <b style="color:var(--navy)">CV. Simpati Trans</b>. Kami siap menjadi mitra terbaik untuk kebutuhan transportasi dan wisata Anda di Sulawesi Selatan. Dengan layanan kami, perjalanan Anda akan menjadi lebih nyaman, aman, dan berkesan!</p>
        <ul class="check-list">
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Antar-jemput bandara 24 jam</li>
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Sewa harian, mingguan, bulanan</li>
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Corporate &amp; event transportation</li>
          <li><span class="check-dot"><svg><use href="#i-check"/></svg></span> Paket tour keluarga &amp; rombongan</li>
        </ul>
        <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Rent Now</a>
      </div>

      <div class="split-visual reveal right zoom">
        <span class="blob"></span>
        <div class="frame">
          <img src="assets/promo.jpeg" alt="Promo rental mobil &amp; tour CV. Simpati Trans Makassar" loading="lazy">
        </div>
        <div class="badge-float">
          <span class="b-icon"><svg><use href="#i-shield"/></svg></span>
          <span><b>100%</b><span>Aman &amp; Terpercaya</span></span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ============ PAKET TOUR ============ -->
<section class="section" id="tour">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Paket Tour</span>
      <h2>Destinasi Unggulan Sulawesi Selatan</h2>
      <p>Simpati Trans menghadirkan pilihan paket tour menarik di Makassar dan sekitarnya — siap dikustom sesuai jadwal dan jumlah peserta Anda.</p>
      <div class="divider-line"></div>
    </div>

    <div class="tour-wrap reveal">
      <button class="tour-arrow prev" aria-label="Sebelumnya"><svg><use href="#i-chevL"/></svg></button>
      <button class="tour-arrow next" aria-label="Berikutnya"><svg><use href="#i-chevR"/></svg></button>
      <div class="tour-track">
        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/toraja-1.jpg" alt="Tana Toraja 3 Hari 2 Malam" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>Tana Toraja 3 Hari 2 Malam</h3>
            <div class="tour-rate">★★★★★ <span>Recommended!</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20Tana%20Toraja%203H2M" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>

        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/bira-1.jpg" alt="Tanjung Bira 2 Hari 1 Malam" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>Tanjung Bira 2 Hari 1 Malam</h3>
            <div class="tour-rate">★★★★★ <span>Favorit Keluarga</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20Tanjung%20Bira" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>

        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/rammang-1.jpg" alt="Rammang-Rammang One Day Tour" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>Rammang-Rammang One Day Tour</h3>
            <div class="tour-rate">★★★★★ <span>Healing Forest</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20Rammang%20Rammang" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>

        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/losari-1.jpg" alt="City Tour Makassar 1 Hari" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>City Tour Makassar 1 Hari</h3>
            <div class="tour-rate">★★★★★ <span>Pantai Losari &amp; Fort Rotterdam</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20City%20Tour%20Makassar" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>

        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/malino-1.jpg" alt="Malino & Bantimurung 2 Hari" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>Malino &amp; Bantimurung 2 Hari</h3>
            <div class="tour-rate">★★★★★ <span>Dataran Tinggi</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20Malino" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>

        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/selayar-1.jpg" alt="Pulau Selayar & Takabonerate" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>Pulau Selayar &amp; Takabonerate</h3>
            <div class="tour-rate">★★★★★ <span>Snorkeling Spot</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20Selayar" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>

        <article class="tour-card">
          <div class="tour-media">
            <img src="assets/wisata/masjid-1.jpg" alt="Tour Religi & Kuliner Makassar" loading="lazy" decoding="async">
          </div>
          <div class="tour-body">
            <h3>Tour Religi &amp; Kuliner Makassar</h3>
            <div class="tour-rate">★★★★★ <span>Coto &amp; Pisang Epe</span></div>
            <div class="tour-btns">
              <a class="btn btn-wa" href="https://wa.me/<?= $siteWa ?>?text=Info%20paket%20Tour%20Religi%20Makassar" target="_blank" rel="noopener">Pesan</a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<!-- ============ BANNER KONTAK PERUSAHAAN (elemen animasi) ============ -->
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
          <a class="cb-chip pulse" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin konsultasi')) ?>" target="_blank" rel="noopener">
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
          <a class="btn btn-ghost" href="kontak"><svg><use href="#i-pin"/></svg> Alamat Lengkap</a>
        </div>
      </div>

      <aside class="cb-card reveal right">
        <h3>CV. Simpati Trans Makassar</h3>
        <p class="hours"><?= e($siteAddress) ?></p>

        <div class="cb-line">
          <span class="l-ico"><svg><use href="#i-clock"/></svg></span>
          <span><small>Jam Operasional</small><b><?= e($siteHours) ?></b></span>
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

        <a class="btn btn-white" style="width:100%;justify-content:center;margin-top:1.3rem" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin konsultasi')) ?>" target="_blank" rel="noopener"><svg><use href="#i-play"/></svg> Konsultasi Gratis</a>
      </aside>
    </div>
  </div>
</section>

<!-- ============ STATS ============ -->
<section class="stats">
  <div class="container">
    <div class="stats-grid">
      <div class="stat reveal"><div class="num"><span data-count="3000" data-suffix="+">0</span></div><div class="lbl">Pelanggan Puas</div></div>
      <div class="stat reveal" data-delay="1"><div class="num"><span data-count="16" data-suffix="+">0</span></div><div class="lbl">Tahun Pengalaman</div></div>
      <div class="stat reveal" data-delay="2"><div class="num"><span data-count="180" data-suffix="+">0</span></div><div class="lbl">Perusahaan Klien</div></div>
      <div class="stat reveal" data-delay="3"><div class="num"><span data-count="8" data-suffix="+">0</span></div><div class="lbl">Armada Tersedia</div></div>
    </div>
  </div>
</section>

<!-- ============ TESTIMONI ============ -->
<section class="section" id="testimoni">
  <div class="container">
    <div class="testi-hero">
      <div class="testi-hero-intro reveal left">
        <span class="eyebrow">Testimoni Pelanggan</span>
        <h2>Kepuasan Pelanggan adalah Prioritas Utama Kami</h2>
        <p>Kepuasan pelanggan adalah prioritas utama kami. ratusan wisatawan telah mempercayakan perjalanan mereka bersama CV.Simpati Trans Makassar dan merasakan langsung pelayanan ramah, profesional, serta pengalaman liburan yang menyenangkan.</p>
        <?php if ($googleReviewUrl !== ''): ?>
        <a class="btn btn-secondary testi-google" href="<?= e($googleReviewUrl) ?>" target="_blank" rel="noopener noreferrer"><svg aria-hidden="true"><use href="#i-google"/></svg> Lihat ulasan di Google <span aria-hidden="true">&nearr;</span></a>
        <?php endif; ?>
      </div>
      <?php if (!empty($homeTestimonials)): $testimonialCount = count($homeTestimonials); ?>
      <div class="testi-slider reveal right" data-testi-slider data-autoplay="5500">
        <div class="testi-viewport">
          <div class="testi-track">
            <?php foreach ($homeTestimonials as $i => $t):
              $words = preg_split('/\s+/', trim((string)$t['customer_name']));
              $ini = strtoupper(substr($words[0] ?? '', 0, 1) . substr($words[1] ?? '', 0, 1));
              $rating = max(0, min(5, (int)$t['rating']));
              $sourceUrl = testimonial_source_url($t['source_url'] ?? '');
              $dateInfo = testimonial_date_info($t);
              $tripMeta = array_filter([
                  trim((string)($t['service_type'] ?? '')),
                  trim((string)($t['trip_detail'] ?? ''))
              ]);
              $photos = testimonial_photos($t['id'] ?? 0, $t['photo'] ?? '');
              $sourceIcon = testimonial_source_icon($t['source'] ?? 'internal');
              $sourceLabel = testimonial_source_label($t['source'] ?? 'internal');
              $photoCaption = e($t['customer_name'] . ($tripMeta ? ' · ' . implode(' · ', $tripMeta) : ''));
            ?>
            <article class="testi-feature testi-slide" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
              <div class="testi-card-top">
                <div class="stars"><?= str_repeat('&#9733;', $rating) ?></div>
                <?php if (!empty($t['verified'])): ?>
                <span class="testi-verified"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg> Terverifikasi</span>
                <?php endif; ?>
              </div>
              <p>&ldquo;<?= nl2br(e($t['content'])) ?>&rdquo;</p>
              <?php if ($tripMeta): ?>
              <p class="testi-trip"><?= e(implode(' · ', $tripMeta)) ?></p>
              <?php endif; ?>
              <?php if (!empty($t['owner_reply'])): ?>
              <div class="testi-reply"><b>Tanggapan Simpati Trans</b><p><?= nl2br(e($t['owner_reply'])) ?></p></div>
              <?php endif; ?>
              <div class="testi-feature-user">
                <div class="testi-photo-gallery" aria-label="Foto perjalanan <?= e($t['customer_name']) ?>">
                  <?php if ($photos): ?>
                  <?php foreach ($photos as $photoIndex => $photo): ?>
                  <button type="button" class="testi-photo-thumb" data-testi-gallery="<?= (int)$t['id'] ?>" data-testi-index="<?= (int)$photoIndex ?>" data-full="<?= e(asset_url($photo)) ?>" data-caption="<?= $photoCaption ?>" aria-label="Lihat foto perjalanan <?= e($t['customer_name']) ?> ke-<?= (int)$photoIndex + 1 ?>">
                    <img src="<?= e(asset_url($photo)) ?>" alt="Foto perjalanan <?= e($t['customer_name']) ?> <?= (int)$photoIndex + 1 ?>" loading="lazy">
                  </button>
                  <?php endforeach; ?>
                  <?php else: ?>
                  <span class="avatar"><?= e($ini) ?></span>
                  <?php endif; ?>
                </div>
                <span class="testi-person">
                  <b><?= e($t['customer_name']) ?></b>
                  <?php if ($sourceUrl !== ''): ?>
                  <a class="testi-source-badge testi-source-badge--<?= e($sourceIcon['class']) ?>" href="<?= e($sourceUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Lihat ulasan asli di <?= e($sourceLabel) ?>"><svg aria-hidden="true"><use href="#<?= e($sourceIcon['symbol']) ?>"/></svg><?= e($sourceLabel) ?></a>
                  <?php else: ?>
                  <span class="testi-source-badge testi-source-badge--<?= e($sourceIcon['class']) ?>"><svg aria-hidden="true"><use href="#<?= e($sourceIcon['symbol']) ?>"/></svg><?= e($sourceLabel) ?></span>
                  <?php endif; ?>
                </span>
                <?php if ($dateInfo['date'] !== ''): ?>
                <span class="testi-date"><small><?= e($dateInfo['label']) ?></small><?= e($dateInfo['date']) ?></span>
                <?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
        </div>
        <?php if ($testimonialCount > 1): ?>
        <div class="testi-controls">
          <button type="button" class="testi-nav prev" aria-label="Testimoni sebelumnya"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>
          <div class="testi-dots" aria-label="Pilih testimoni"></div>
          <button type="button" class="testi-nav next" aria-label="Testimoni berikutnya"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg></button>
        </div>
        <?php endif; ?>
      </div>
      <?php else: ?>
      <article class="testi-feature reveal right">
        <p>Belum ada testimoni yang ditampilkan. Jika Anda sudah menggunakan layanan kami, silakan bagikan pengalaman Anda lewat WhatsApp atau lihat ulasan independen di Google.</p>
        <div class="testi-feature-user">
          <span class="avatar">ST</span>
          <span class="testi-person"><b>Simpati Trans Makassar</b><span>Undangan ulasan</span></span>
        </div>
        <?php if ($googleReviewUrl !== ''): ?>
        <a class="testi-source-link" href="<?= e($googleReviewUrl) ?>" target="_blank" rel="noopener noreferrer">Lihat ulasan di Google <span aria-hidden="true">&nearr;</span></a>
        <?php endif; ?>
      </article>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- ============ KLIEN & PARTNER ============ -->
<section class="section clients-section">
  <div class="container">
    <div class="clients-head reveal">
      <span class="eyebrow">Our Clients</span>
      <h2>Klien &amp; Partner Terpercaya Kami</h2>
      <p>Selama lebih dari 10 tahun, CV. Simpati Trans telah dipercaya berbagai perusahaan, instansi, dan komunitas dalam penyelenggaraan perjalanan wisata domestik maupun internasional. Kami bangga dapat bermitra dengan berbagai pihak yang mendukung misi kami memberikan layanan perjalanan terbaik, aman, dan berkesan.</p>
    </div>
    <div class="clients-grid">
      <img class="client-logo reveal" data-delay="1" src="assets/klien1.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="2" src="assets/klien2.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="3" src="assets/klien3.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="4" src="assets/klien4.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="5" src="assets/klien5.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="1" src="assets/klien6.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="2" src="assets/klien7.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="3" src="assets/klien8.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="4" src="assets/klien9.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
      <img class="client-logo reveal" data-delay="5" src="assets/klien10.png" alt="Logo klien CV. Simpati Trans" loading="lazy">
    </div>
  </div>
</section>

<!-- ============ ARTIKEL ============ -->
<section class="section" id="artikel">
  <div class="container">
    <div class="section-head reveal">
      <span class="eyebrow">Latest Post</span>
      <h2>Artikel &amp; Tips Perjalanan</h2>
      <p>Informasi seputar rental mobil Makassar, tips wisata, dan promo terbaru dari kami.</p>
      <div class="divider-line"></div>
    </div>
    <?php if ($homeArticles): ?>
    <div class="blog-grid">
      <?php foreach ($homeArticles as $i => $homeArticle): ?>
      <?= render_article_card($homeArticle, $i) ?>
      <?php endforeach; ?>
    </div>
    <div class="home-article-more reveal" style="text-align:center;margin-top:2.2rem">
      <a class="btn btn-outline" href="artikel"><svg><use href="#i-arrow"/></svg> Lihat Semua Artikel</a>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ FOOTER ============ -->
<footer class="footer">
  <div class="container">
    <div class="footer-top">
      <div>
        <div class="logo" style="margin-bottom:1rem">
          <img src="assets/logo2.png" alt="CV. Simpati Trans Makassar" class="logo-img" decoding="async">
        </div>
        <p>Rental mobil murah di Makassar &amp; tour terpercaya sejak 2010. Armada prima, driver berpengalaman, harga transparan.</p>
        <div class="footer-socials">
          <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
          <a href="<?= e(get_setting('instagram', '#')) ?>" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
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
        <div class="bank-card">
          <img class="b-mark" src="assets/logo-bank2.png" alt="Bank BRI" loading="lazy">
          <span>No. rek : 221901000558561<br><b>An. CV. Simpati Trans</b></span>
        </div>
      </div>

      <div>
        <h4>Layanan</h4>
        <ul class="footer-list">
          <li><span class="li-ico"><svg><use href="#i-user"/></svg></span> <a href="#armada">Rental Mobil + Driver</a></li>
          <li><span class="li-ico"><svg><use href="#i-key"/></svg></span> <a href="#armada">Rental Lepas Kunci</a></li>
          <li><span class="li-ico"><svg><use href="#i-award"/></svg></span> <a href="tour">Tour Wisata &amp; Hotel</a></li>
          <li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="#armada">Antar Jemput Bandara</a></li>
          <li><span class="li-ico"><svg><use href="#i-shield"/></svg></span> <a href="event">Corporate &amp; Event</a></li>
        </ul>
      </div>

      <div>
        <h4 class="notranslate" translate="no">Members of BRN</h4>
        <div class="footer-brn">
          <img src="assets/logobuser.png" alt="Members of BRN" width="384" height="384" loading="lazy" decoding="async">
        </div>
        <a class="btn btn-white btn-sm" href="https://wa.me/<?= $siteWa ?>" target="_blank" rel="noopener" style="margin-top:.6rem"><svg><use href="#i-wa"/></svg> Hubungi Kami</a>
      </div>
    </div>

    <div class="footer-bottom">
      <span>© <span data-year>2026</span> CV. Simpati Trans Makassar. All Rights Reserved.</span>
      <span>Dibuat dengan &hearts; untuk perjalanan Anda · <a href="kebijakan-privasi">Privasi</a> · <a href="syarat-ketentuan">Ketentuan</a></span>
      <span class="footer-credit"><a class="fc-made" href="https://wa.me/6285956497546?text=Halo%20A.Haerul%20Fajar.S%2C%20saya%20ingin%20bertanya%20soal%20pembuatan%20website" target="_blank" rel="noopener" aria-label="WhatsApp A.Haerul Fajar.S"><span class="fc-badge"><svg aria-hidden="true"><use href="#i-verified"/></svg></span><span class="fc-by">Dibuat oleh <strong>A.Haerul Fajar.S</strong></span></a></span>
    </div> 
  </div>
</footer>

<!-- ============ FLOATING ============ -->
<a class="float-wa" href="https://wa.me/<?= $siteWa ?>?text=Halo%20CV.%20Simpati%20Trans%2C%20saya%20ingin%20sewa%20mobil" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg><use href="#i-wa"/></svg>
</a>
<button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>

<!-- ============ LIGHTBOX FOTO PERJALANAN TESTIMONI ============ -->
<div class="testi-lightbox" id="testiLightbox" aria-hidden="true" role="dialog" aria-label="Galeri foto perjalanan pelanggan">
  <button class="tl-btn tl-close" type="button" aria-label="Tutup galeri"><svg><use href="#i-x"/></svg></button>
  <button class="tl-btn tl-prev" type="button" aria-label="Foto sebelumnya"><svg><use href="#i-chevL"/></svg></button>
  <figure class="tl-stage">
    <img id="tlImg" alt="">
    <figcaption><b id="tlTitle"></b> <span id="tlCount"></span></figcaption>
  </figure>
  <button class="tl-btn tl-next" type="button" aria-label="Foto berikutnya"><svg><use href="#i-chevR"/></svg></button>
</div>

<script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
</body>
</html>