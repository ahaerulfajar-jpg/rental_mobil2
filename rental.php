<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/tracking.php';
$rentalVehicles = get_armada(null, true);
$rentalFaqs = get_faqs();
$waNumber = wa_number();
$siteWa = $waNumber;
$sitePhone = phone_display($waNumber);
$siteEmail = get_setting('email', 'simpatitransmks03@gmail.com');
$siteAddress = get_setting('alamat', 'Jl. Adyaksa Baru No.40, Panakkukang, Makassar');
$siteHours = get_setting('jam_operasional', 'Setiap hari, 24 jam');
$rentalCategories = get_categories();
$publicStats = get_public_stats();
$filterPills = [];
foreach ($rentalCategories as $category) {
    $filterPills[$category['slug']] = $category['name'];
}
$filterPills['lepas-kunci'] = 'Lepas Kunci';
$filterPills['driver'] = '+ Driver';
?>

<?php
$seo = seo_page_meta('rental', [
  'title' => 'Rental Mobil Makassar — CV. Simpati Trans',
  'description' => 'Rental mobil Makassar lepas kunci dan dengan driver. Armada lengkap, harga transparan, pemesanan mudah via WhatsApp.',
  'path' => 'rental',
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
  <link rel="stylesheet" href="<?= e(asset_url('css/rental.css')) ?>">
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
        <a href="#" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a>
        <a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a>
        <a href="https://www.tiktok.com/" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
        <a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
      </div>
    </div>
  </div>
  <div class="ticker">
    <div class="ticker-track">
      <span>★ <b>RENTAL MOBIL MAKASSAR</b> — Lepas Kunci &amp; + Driver</span>
      <span>★ <b>ARMADA PRIMA</b> — Tersedia Avanza, Innova, HiAce &amp; Premium</span>
      <span>★ <b>HARGA TRANSPARAN</b> — Tanpa biaya tersembunyi</span>
      <span>★ <b>BOOKING WA 24 JAM</b> — <?= e($sitePhone) ?></span>
    </div>
  </div>
  <!-- NAVBAR -->
  <header class="navbar">
    <div class="container">
      <a class="logo" href="./"><img src="assets/logo.png" alt="CV. Simpati Trans" class="logo-img" decoding="async"></a>
      <nav class="nav-menu">
        <a href="./">Beranda</a>
        <a href="rental" class="active">Rental Mobil</a>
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
  <!-- HERO -->
  <section class="page-hero" id="main-content" tabindex="-1">
    <div class="page-hero-bg"></div>
    <div class="page-hero-blobs"><span></span><span></span><span></span></div>
    <div class="container page-hero-grid reveal">
      <nav class="breadcrumb"><a href="./">Beranda</a> <span>/</span> <span>Rental Mobil Makassar</span></nav>
      <h1>Rental Mobil Makassar</h1>
      <p>Lepas kunci &amp; + driver • Armada bersih, terawat &amp; siap antar ke seluruh Makassar &amp; Sulawesi Selatan</p>
    </div>
  </section>
  <!-- FILTER -->
  <section class="filter-bar">
    <div class="fb-wrap reveal" data-delay="1">
      <div class="fb-search"><svg><use href="#i-search"/></svg><input id="searchCar" type="search" aria-label="Cari nama mobil" placeholder="Cari nama mobil... (Avanza, Innova, HiAce)"></div>
      <div class="fb-pills">
        <button class="pill active" data-filter="all">Semua</button>
        <?php foreach ($filterPills as $slug => $label): ?>
          <button class="pill" data-filter="<?= e($slug) ?>"><?= e($label === 'driver' ? '+ Driver' : $label) ?></button>
        <?php endforeach; ?>
      </div>
      <div class="fb-count">Menampilkan <b id="countShow">0</b> mobil</div>
    </div>
  </section>
  <!-- FLEET -->
  <section class="section soft">
    <div class="container">
      <div class="fleet-grid fleet-grid-fade" id="fleetGrid">
        <?php if ($rentalVehicles): foreach ($rentalVehicles as $i => $vehicle):
          $services = array_values(array_filter(array_map('trim', explode(',', (string)($vehicle['service_types'] ?? '')))));
          $cats = vehicle_categories($vehicle);
          $labelBlue = in_array(strtolower((string)$vehicle['label']), ['favorite', 'comfort'], true);
        ?>
        <article class="car-card tilt reveal" data-delay="<?= ($i % 3) + 1 ?>" data-name="<?= e(strtolower($vehicle['name'])) ?>" data-cats="<?= e(implode(' ', $cats)) ?>" data-analytics-type="vehicle" data-analytics-id="<?= (int)$vehicle['id'] ?>" data-analytics-name="<?= e($vehicle['name']) ?>">
          <div class="car-media">
            <?php if (!empty($vehicle['label'])): ?><span class="car-tag<?= $labelBlue ? ' blue' : '' ?>"><?= e($vehicle['label']) ?></span><?php endif; ?>
            <img src="<?= e($vehicle['image_path'] ?: 'assets/logo.png') ?>" alt="<?= e($vehicle['name']) ?>" class="car-art-img" loading="lazy">
          </div>
          <div class="car-body">
            <h3><?= e($vehicle['name']) ?></h3>
            <div class="car-specs">
              <?php if (!empty($vehicle['capacity'])): ?><span class="spec"><svg><use href="#i-seat"/></svg> <?= (int)$vehicle['capacity'] ?> Seat</span><?php endif; ?>
              <?php if (in_array('driver', $services, true)): ?><span class="spec"><svg><use href="#i-driver"/></svg> + Driver</span><?php endif; ?>
              <?php if (in_array('lepas-kunci', $services, true)): ?><span class="spec tag"><svg><use href="#i-key"/></svg> Lepas Kunci</span><?php endif; ?>
              <?= render_vehicle_fuel_badge($vehicle) ?>
            </div>
            <div class="car-price"><b><?= e(rupiah($vehicle['price'])) ?></b><span>/ <?= e(vehicle_price_label($vehicle)) ?></span></div>
            <div class="car-foot">
              <a class="btn btn-primary" href="<?= e(vehicle_wa_link($vehicle)) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Sewa</a>
              <a class="btn btn-outline btn-sm" href="#kalkulasi" data-calc-vehicle="<?= (int)$vehicle['id'] ?>">Kalkulasi</a>
            </div>
          </div>
        </article>
        <?php endforeach; else: ?>
          <p>Armada sedang tidak tersedia. Silakan hubungi kami untuk informasi lebih lanjut.</p>
        <?php endif; ?>

      </div>
    </div>
  </section>
  <!-- HOW -->
  <section class="section how">
    <div class="road-wrap"><div class="road-line"></div><div class="road-cars"><svg class="rc1"><use href="#car-mpv"/></svg><svg class="rc2"><use href="#car-suv"/></svg></div></div>
    <div class="container">
      <div class="section-head reveal"><span class="eyebrow">Cara Sewa Mobil</span><h2>3 Langkah Cepat &amp; Mudah</h2><p>Sewa mobil di CV. Simpati Trans hanya butuh 3 langkah untuk bisa langsung jalan.</p><div class="divider-line"></div></div>
      <div class="how-grid">
        <div class="how-card reveal" data-delay="1"><div class="ico"><svg><use href="#i-phone"/></svg></div><span class="how-num">01</span><h3>Hubungi Kami</h3><p>Kirim pesan via WhatsApp ke <b><?= e($sitePhone) ?></b>. Sampaikan tipe mobil, tanggal &amp; lokasi pemakaian.</p></div>
        <div class="how-card reveal" data-delay="2"><div class="ico"><svg><use href="#i-shield"/></svg></div><span class="how-num">02</span><h3>Konfirmasi &amp; DP</h3><p>Kami cek ketersediaan armada, berikan penawaran harga transparan, lalu lakukan konfirmasi booking.</p></div>
        <div class="how-card reveal" data-delay="3"><div class="ico"><svg><use href="#i-key"/></svg></div><span class="how-num">03</span><h3>Ambil Mobil</h3><p>Mobil siap diambil sesuai jadwal (atau antar ke lokasi). Anda siap berangkat dengan nyaman.</p></div>
        <div class="how-card reveal" data-delay="4"><div class="ico"><svg><use href="#i-star"/></svg></div><span class="how-num">04</span><h3>Perjalanan Nyaman</h3><p>Armada terawat, bersih &amp; siap menemani perjalanan Anda. Ada opsi + Driver untuk kenyamanan maksimal.</p></div>
      </div>
    </div>
  </section>
  <!-- CALC -->
  <section class="section calc" id="kalkulasi">
    <div class="container calc-grid">
      <div class="reveal"><span class="eyebrow light">Kalkulasi Estimasi Sewa</span><h2 style="color:#fff">Estimasi Harga Otomatis</h2><p style="color:#dbe7ff">Pilih mobil dan durasi sewa dalam hari untuk mendapatkan estimasi biaya. Harga bisa menyesuaikan sesuai kebutuhan (rute, overtime).</p><div style="margin-top:1.4rem; display:flex; gap:.6rem; flex-wrap:wrap;"><a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, mau konsultasi sewa mobil')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Konsultasi Langsung</a><a class="btn btn-ghost" href="#faq">Lihat FAQ</a></div></div>
      <div class="calc-card reveal" data-delay="1">
        <div class="field">
          <label for="carSel"><b>Pilih Armada</b></label>
          <select id="carSel">
            <?php if ($rentalVehicles): foreach ($rentalVehicles as $vehicle): ?>
              <option value="<?= (int)$vehicle['id'] ?>"
                data-price="<?= (int)$vehicle['price'] ?>"
                data-name="<?= e($vehicle['name']) ?>"><?= e($vehicle['name']) ?> — <?= e(rupiah($vehicle['price'])) ?> / <?= e(vehicle_price_label($vehicle)) ?></option>
            <?php endforeach; else: ?>
              <option value="">Armada belum tersedia</option>
            <?php endif; ?>
          </select>
        </div>
        <div class="row"><div class="field"><label for="dur"><b>Durasi (Hari)</b></label><input id="dur" type="number" min="1" value="1" step="1" placeholder="Contoh: 1, 3"></div><div class="field"><label for="catatan"><b>Catatan</b></label><input id="catatan" disabled value="Perkiraan (bisa berbeda sesuai rute)"></div></div>
        <div class="res"><span>Estimasi Total</span><b id="harga">Rp 0</b></div>
        <div class="calc-actions"><a class="btn btn-wa" id="waCalc" data-wa-number="<?= e($siteWa) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Booking via WhatsApp</a><a class="btn btn-outline" href="tel:+<?= e($siteWa) ?>"><svg><use href="#i-phone"/></svg> Telepon</a></div>
        <small style="color:var(--muted)">*Estimasi tidak mengikat. Untuk harga pasti, silakan konfirmasi ketersediaan via WhatsApp.</small>
      </div>
    </div>
  </section>
  <!-- FAQ -->
  <section class="section" id="faq">
    <div class="container">
      <div class="section-head reveal"><span class="eyebrow">Pertanyaan Umum</span><h2>FAQ Rental Mobil Makassar</h2><p>Beberapa pertanyaan yang sering ditanyakan pelanggan kami.</p><div class="divider-line"></div></div>
      <div class="faq-grid">
        <?php if ($rentalFaqs): foreach ($rentalFaqs as $i => $faq): ?>
        <div class="faq-item reveal<?= $i === 0 ? ' open' : '' ?>" data-delay="<?= $i + 1 ?>"><button class="faq-q"><?= e($faq['question']) ?><svg><use href="#i-chevL" style="transform:rotate(-90deg)"/></svg></button><div class="faq-a"><p><?= nl2br(e($faq['answer'])) ?></p></div></div>
        <?php endforeach; else: ?>
        <div class="faq-item reveal open"><button class="faq-q">Apa beda sewa + Driver dan Lepas Kunci?<svg><use href="#i-chevL" style="transform:rotate(-90deg)"/></svg></button><div class="faq-a"><p><b>+ Driver</b>: mobil disertai sopir berpengalaman, BBM &amp; parkir umumnya dibicarakan sesuai paket (area Makassar). <b>Lepas Kunci</b>: Anda yang mengemudi, wajib punya SIM yang sesuai, KTP &amp; jaminan sesuai ketentuan.</p></div></div>
        <div class="faq-item reveal" data-delay="1"><button class="faq-q">Apakah harga sudah termasuk BBM &amp; parkir?<svg><use href="#i-chevL" style="transform:rotate(-90deg)"/></svg></button><div class="faq-a"><p>Harga yang tertera umumnya untuk paket + Driver dalam area Makassar. Untuk Lepas Kunci &amp; rute luar kota bisa dibicarakan saat konfirmasi untuk memastikan transparan.</p></div></div>
        <div class="faq-item reveal" data-delay="2"><button class="faq-q">Armada tersedia kapan saja?<svg><use href="#i-chevL" style="transform:rotate(-90deg)"/></svg></button><div class="faq-a"><p>Ketersediaan armada bisa berubah tergantung booking. Kami sarankan untuk konfirmasi minimal 1–2 hari sebelumnya, terutama weekend/libur panjang.</p></div></div>
        <div class="faq-item reveal" data-delay="3"><button class="faq-q">Bisa antar jemput ke Bandara/Hotel?<svg><use href="#i-chevL" style="transform:rotate(-90deg)"/></svg></button><div class="faq-a"><p>Bisa! Kami melayani antar jemput Bandara, Hotel, Stasiun, Pelabuhan &amp; lokasi sesuai permintaan. Tinggal infokan alamat &amp; waktu saat booking via WA.</p></div></div>
        <div class="faq-item reveal" data-delay="4"><button class="faq-q">Cara pembayaran seperti apa?<svg><use href="#i-chevL" style="transform:rotate(-90deg)"/></svg></button><div class="faq-a"><p>Transfer ke rekening resmi CV. Simpati Trans (BRI tertera di footer). Biasanya ada DP untuk mengamankan booking, sisanya bisa dibicarakan saat serah terima.</p></div></div>
        <?php endif; ?>
      </div>
    </div>
  </section>
  <!-- FOOTER -->
  <footer class="footer">
    <div class="container">
      <div class="footer-top">
        <div><div class="logo" style="margin-bottom:1rem"><img src="assets/logo2.png" alt="CV. Simpati Trans" class="logo-img" decoding="async"></div><p>Rental mobil murah di Makassar &amp; tour terpercaya. Armada prima, driver berpengalaman, harga transparan.</p><div class="footer-socials"><a href="#" aria-label="Facebook"><svg><use href="#i-fb"/></svg></a><a href="#" aria-label="Instagram"><svg><use href="#i-ig"/></svg></a><a href="https://www.tiktok.com/" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a><a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a></div></div>
        <div><h4>Alamat</h4><ul class="footer-list"><li><span class="li-ico"><svg><use href="#i-pin"/></svg></span> <?= e($siteAddress) ?></li><li><span class="li-ico"><svg><use href="#i-phone"/></svg></span> Telephone : <?= e($sitePhone) ?></li><li><span class="li-ico"><svg><use href="#i-wa"/></svg></span> Whatsapp : <?= e($sitePhone) ?></li><li><span class="li-ico"><svg><use href="#i-mail"/></svg></span> <?= e($siteEmail) ?></li></ul><div class="bank-card"><img class="b-mark" src="assets/logo-bank2.png" alt="Bank BRI" loading="lazy"><span>No. rek : 221901000558561<br><b>An. CV. Simpati Trans</b></span></div></div>
        <div><h4>Layanan</h4><ul class="footer-list"><li><span class="li-ico"><svg><use href="#i-user"/></svg></span> <a href="rental">Rental Mobil + Driver</a></li><li><span class="li-ico"><svg><use href="#i-key"/></svg></span> <a href="rental">Rental Lepas Kunci</a></li><li><span class="li-ico"><svg><use href="#i-award"/></svg></span> <a href="tour">Tour Wisata &amp; Hotel</a></li><li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="rental">Antar Jemput Bandara</a></li><li><span class="li-ico"><svg><use href="#i-shield"/></svg></span> <a href="event">Corporate &amp; Event</a></li></ul></div>
        <div><h4 class="notranslate" translate="no">Members of BRN</h4><div class="footer-brn"><img src="assets/logobuser.png" alt="Members of BRN" width="384" height="384" loading="lazy" decoding="async"></div><a class="btn btn-white btn-sm" href="<?= e(wa_link('')) ?>" target="_blank" rel="noopener" style="margin-top:.6rem"><svg><use href="#i-wa"/></svg> Hubungi Kami</a></div>
      </div>
      <div class="footer-bottom"><span>© <span data-year>2026</span> CV. Simpati Trans Makassar. All Rights Reserved.</span><span><a href="./">Beranda</a> · <a href="galeri">Galeri</a> · <a href="rental">Rental Mobil</a> · <a href="kontak">Kontak</a> · <a href="kebijakan-privasi">Privasi</a> · <a href="syarat-ketentuan">Ketentuan</a></span><span class="footer-credit"><a class="fc-made" href="https://wa.me/6285956497546?text=Halo%20A.Haerul%20Fajar.S%2C%20saya%20ingin%20bertanya%20soal%20pembuatan%20website" target="_blank" rel="noopener" aria-label="WhatsApp A.Haerul Fajar.S"><span class="fc-badge"><svg aria-hidden="true"><use href="#i-verified"/></svg></span><span class="fc-by">Dibuat oleh <strong>A.Haerul Fajar.S</strong></span></a></span></div>
    </div>
  </footer>
  <a class="float-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin sewa mobil')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-wa"/></svg></a>
  <button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>
  <script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <script src="<?= e(asset_url('js/rental.js')) ?>"></script>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
</body>
</html>