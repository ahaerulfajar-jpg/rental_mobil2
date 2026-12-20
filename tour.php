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

$tourDestinations = [
    'Pantai Losari',
    'Benteng Rotterdam',
    'Rammang-Rammang',
    'Tana Toraja 3 Hari 2 Malam',
    'Tanjung Bira 2 Hari 1 Malam',
    'Pulau Samalona',
    'Tour Religi & Kuliner Makassar',
    'Malino Highlands',
    'Pulau Selayar & Takabonerate',
];
$tourSchema = [
    '@type' => 'ItemList',
    'name' => 'Destinasi wisata Makassar & Sulawesi Selatan',
    'itemListElement' => [],
];
foreach ($tourDestinations as $index => $destination) {
    $tourSchema['itemListElement'][] = [
        '@type' => 'ListItem',
        'position' => $index + 1,
        'item' => [
            '@type' => 'TouristAttraction',
            'name' => $destination,
            'url' => seo_url('tour') . '#wisata',
        ],
    ];
}

/* Rekomendasi kuliner pilihan di Makassar (statis, tanpa CMS). */
$culinarySpots = [
    [
        'slug' => 'coto-nusantara',
        'name' => 'Coto Nusantara',
        'tag' => 'Coto Makassar',
        'area' => 'Jl. Nusantara, Wajo, Makassar',
        'when' => 'Pagi–siang',
        'desc' => 'Coto Nusantara termasuk warung coto paling legendaris di Makassar. Kuahnya kental dan kaya rempah, disajikan dengan irisan daging sapi, jeroan, serta ketupat atau burasa. Cocok untuk sarapan atau makan siang sekaligus mencicipi coto versi asli kota.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Ketupat & Burasa'],
        'photo' => 'assets/kuliner/kuliner1.jpg',
        'alt' => 'Semangkuk coto Makassar di Coto Nusantara',
        'maps' => 'Coto Nusantara Jl. Nusantara Makassar',
    ],
    [
        'slug' => 'coto-daeng-sirua',
        'name' => 'Coto Daeng Sirua',
        'tag' => 'Coto Makassar',
        'area' => 'Jl. Abdullah Dg. Sirua, Panakkukang',
        'when' => 'Pagi–siang',
        'desc' => 'Coto Daeng Sirua dikenal dengan kuah coto yang gurih dan porsi daging yang melimpah. Lokasinya di Jl. Abdullah Dg. Sirua, salah satu kawasan kuliner ramai di Panakkukang. Banyak warga menjadikannya pilihan sarapan sebelum memulai aktivitas.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Parkir'],
        'photo' => 'assets/kuliner/kuliner2.jpg',
        'alt' => 'Coto Makassar di Coto Daeng Sirua',
        'maps' => 'Coto Daeng Sirua Makassar',
    ],
    [
        'slug' => 'pallubasa-serigala',
        'name' => 'Pallubasa Serigala',
        'tag' => 'Pallubasa',
        'area' => 'Jl. Serigala No.56, Mamajang, Makassar',
        'when' => 'Siang–malam',
        'desc' => 'Pallubasa Serigala menyajikan pallubasa khas Makassar: daging sapi empuk dengan kuah kental dari kelapa sangrai dan rempah. Disajikan bersama kuning telur, sambal, dan perasan jeruk nipis untuk rasa yang lebih segar. Salah satu pallubasa paling terkenal di kota.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Sambal & Jeruk'],
        'photo' => 'assets/kuliner/kuliner3.jpeg',
        'alt' => 'Pallubasa dengan kuah kental di Pallubasa Serigala',
        'maps' => 'Pallubasa Serigala Jl. Serigala No.56, Mamajang, Makassar',
    ],
    [
        'slug' => 'coto-daeng-tayang',
        'name' => 'Coto Daeng Tayang',
        'tag' => 'Coto Makassar',
        'area' => 'Makassar',
        'when' => 'Pagi–siang',
        'desc' => 'Coto Daeng Tayang adalah pilihan lain untuk menikmati coto Makassar dengan kuah pekat dan bumbu yang kuat. Porsinya pas untuk sarapan atau makan siang, dengan tambahan ketupat, burasa, dan aneka jeroan sesuai selera.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Porsi Besar'],
        'photo' => 'assets/kuliner/kuliner4.jpeg',
        'alt' => 'Coto Makassar di Coto Daeng Tayang',
        'maps' => 'Coto Daeng Tayang Makassar',
    ],
    [
        'slug' => 'rm-apong-seafood',
        'name' => 'Rumah Makan Apong Seafood',
        'tag' => 'Seafood',
        'area' => 'Jl. Pangeran Diponegoro, Melayu, Wajo',
        'when' => 'Siang–malam',
        'desc' => 'Rumah Makan Apong Seafood menyajikan aneka hidangan laut segar seperti ikan, kepiting, udang, dan cumi yang diolah bakar, goreng, atau saus. Terletak di Jl. Pangeran Diponegoro, tempat ini cocok untuk makan bersama keluarga atau rombongan.',
        'facilities' => ['Makan di Tempat', 'Rombongan', 'Seafood Segar'],
        'photo' => 'assets/kuliner/kuliner5.jpg',
        'alt' => 'Hidangan seafood di Rumah Makan Apong Seafood',
        'maps' => 'RM Apong Seafood Jl. Pangeran Diponegoro Makassar',
    ],
    [
        'slug' => 'rm-nelayan',
        'name' => 'Rumah Makan Nelayan',
        'tag' => 'Seafood',
        'area' => 'Makassar',
        'when' => 'Siang–malam',
        'desc' => 'Rumah Makan Nelayan terkenal dengan olahan seafood dan ikan bakar khas Makassar. Pilih ikan atau hasil laut favorit Anda, lalu minta diolah sesuai selera — dari bakar kecap hingga saus padang. Suasananya cocok untuk makan siang maupun malam bersama keluarga.',
        'facilities' => ['Makan di Tempat', 'Keluarga', 'Ikan Bakar'],
        'photo' => 'assets/kuliner/kuliner6.jpg',
        'alt' => 'Ikan bakar dan seafood di Rumah Makan Nelayan',
        'maps' => 'Rumah Makan Nelayan Makassar',
    ],
    [
        'slug' => 'sop-konro-karebosi',
        'name' => 'Sop Konro Karebosi',
        'tag' => 'Sop Konro',
        'area' => 'Jl. Gunung Lompobattang, Makassar',
        'when' => 'Pagi–malam',
        'desc' => 'Sop Konro Karebosi menyajikan sop konro dengan iga sapi empuk dan kuah gelap kaya rempah dari kluwak. Nikmat disantap bersama burasa, ketupat, atau nasi putih, ditambah sambal dan jeruk nipis. Salah satu rujukan sop konro di pusat kota Makassar.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Iga Sapi'],
        'photo' => 'assets/kuliner/kuliner7.jpg',
        'alt' => 'Sop konro iga sapi di Sop Konro Karebosi',
        'maps' => 'Sop Konro Karebosi Jl. Gn. Lompobattang No.41-43, Pisang Utara, Kec. Ujung Pandang, Kota Makassar, Sulawesi Selatan 90115, Indonesia',
    ],
    [
        'slug' => 'ratu-gurih-seafood',
        'name' => 'Ratu Gurih Seafood Market & Resto',
        'tag' => 'Seafood',
        'area' => 'Makassar',
        'when' => 'Siang–malam',
        'desc' => 'Ratu Gurih Seafood Market & Resto memadukan konsep pasar seafood dan restoran: pilih hasil laut segar, lalu diolah sesuai selera. Menunya mencakup ikan, kepiting, udang, cumi, dan kerang dengan beragam bumbu. Cocok untuk makan keluarga dengan pilihan yang lebih leluasa.',
        'facilities' => ['Makan di Tempat', 'Pilih Seafood', 'Keluarga'],
        'photo' => 'assets/kuliner/kuliner8.jpg',
        'alt' => 'Aneka seafood di Ratu Gurih Seafood Market & Resto',
        'maps' => 'Ratu Gurih Seafood Market & Resto Makassar Jl. Lamaddukelleng No.9, Losari, Kec. Ujung Pandang, Kota Makassar, Sulawesi Selatan 90112, Indonesia',
    ],
    [
        'slug' => 'sop-konro-bawakaraeng',
        'name' => 'Sop Konro Bawakaraeng',
        'tag' => 'Sop Konro',
        'area' => 'Jl. Bawakaraeng, Gunung Sari, Rappocini',
        'when' => 'Pagi–malam',
        'desc' => 'Sop Konro Bawakaraeng dikenal dengan iga sapi yang empuk dan kuah konro pekat beraroma kluwak. Selain sop, tersedia juga iga bakar yang menjadi favorit pelanggan. Tempat yang pas untuk mencicipi konro dalam porsi besar bersama keluarga.',
        'facilities' => ['Makan di Tempat', 'Iga Bakar', 'Keluarga'],
        'photo' => 'assets/kuliner/kuliner9.jpg',
        'alt' => 'Iga bakar dan sop konro di Sop Konro Bawakaraeng',
        'maps' => 'Sop Konro Bawakaraeng Makassar',
    ],
    [
        'slug' => 'pisang-epe-losari',
        'name' => 'Pisang Epe Losari',
        'tag' => 'Jajanan Sore',
        'area' => 'Pantai Losari, Jl. Penghibur',
        'when' => 'Sore–malam',
        'desc' => 'Pisang Epe Losari adalah jajanan khas Makassar yang wajib dicoba saat sore hari. Pisang kepok dibakar lalu dipipihkan dan disiram gula merah cair, dengan pilihan topping durian. Paling nikmat disantap hangat sambil menikmati sunset di Pantai Losari.',
        'facilities' => ['Jajanan Sore', 'Bawa Pulang', 'Topping Durian'],
        'photo' => 'assets/kuliner/kuliner10.jpg',
        'alt' => 'Pisang epe dengan siraman gula merah di Pantai Losari',
        'maps' => 'Pisang Epe Losari Makassar',
    ],
    [
        'slug' => 'es-pisang-ijo-lengkang',
        'name' => 'Es Pisang Ijo Lengkang',
        'tag' => 'Es Tradisional',
        'area' => 'Makassar',
        'when' => 'Siang–malam',
        'desc' => 'Es Pisang Ijo Lengkang menyajikan pisang dibalut adonan pandan, disiram kuah santan, sirup, dan es serut. Rasanya manis, gurih, dan menyegarkan — cocok sebagai pencuci mulut setelah menikmati makanan berat khas Makassar. Salah satu es pisang ijo legendaris di kota.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Es Serut'],
        'photo' => 'assets/kuliner/kuliner11.jpg',
        'alt' => 'Es pisang ijo khas Makassar di Es Pisang Ijo Lengkang',
        'maps' => 'Es Pisang Ijo Lengkang Makassar',
        'mapQuery' => 'Pisang Ijo Lengkang Lansirang Bravo Kembar Makassar',
        'mapZoom' => 14,
        'mapTitle' => 'Peta tiga lokasi pisang ijo pilihan di Makassar',
        'mapNote' => 'Pisang Ijo Lansirang · Warung Bravo · Es Teler Kembar',
    ],
    [
        'slug' => 'mie-titi',
        'name' => 'Mie Titi',
        'tag' => 'Mie Kering',
        'area' => 'Ruko Ruby, Jl. Boulevard, Panakkukang',
        'when' => 'Siang–malam',
        'desc' => 'Mie Titi adalah mie khas Makassar: mie kering yang digoreng garing lalu disiram kuah kental berbumbu dengan ayam, telur, dan sayuran. Disajikan bersama sambal untuk rasa gurih dan pedas yang khas. Cabang Ruko Ruby di Jl. Boulevard Panakkukang menjadi salah satu yang paling mudah dijangkau.',
        'facilities' => ['Makan di Tempat', 'Bawa Pulang', 'Cabang Ruko Ruby'],
        'photo' => 'assets/kuliner/kuliner12.jpg',
        'alt' => 'Mie Titi dengan kuah kental khas Makassar di Ruko Ruby Panakkukang',
        'maps' => 'Mie Titi Panakkukang Rubi, Jl. Boulevard Ruko Ruby No.25 Blok 2H, Masale, Panakkukang, Makassar City, South Sulawesi 90245',
        'mapZoom' => 17,
    ],
];

/* Tiga foto asli per tempat: semuanya tampil seukuran foto utama dan membuka lightbox. */
foreach ($culinarySpots as $index => &$spot) {
    $number = $index + 1;
    $prefix = $number === 5 ? 'Kuliner5' : 'kuliner' . $number;
    $spot['photos'] = [
        [
            'src' => $spot['photo'],
            'alt' => $spot['alt'],
            'title' => $spot['name'],
        ],
    ];
    foreach ([1, 2] as $variant) {
        $spot['photos'][] = [
            'src' => 'assets/kuliner/' . $prefix . '(' . $variant . ').jpg',
            'alt' => $spot['name'] . ' - foto ' . ($variant + 1),
            'title' => $spot['name'],
        ];
    }
}
unset($spot);

$culinarySchema = [
    '@type' => 'ItemList',
    'name' => 'Rekomendasi kuliner khas Makassar',
    'itemListElement' => [],
];
foreach ($culinarySpots as $index => $spot) {
    $culinarySchema['itemListElement'][] = [
        '@type' => 'ListItem',
        'position' => $index + 1,
        'item' => [
            '@type' => 'Restaurant',
            'name' => $spot['name'],
            'servesCuisine' => $spot['tag'],
            'url' => seo_url('tour') . '#kuliner',
            'image' => seo_asset_url($spot['photo']),
            'hasMap' => 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($spot['maps']),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $spot['area'],
                'addressLocality' => 'Makassar',
                'addressRegion' => 'Sulawesi Selatan',
                'addressCountry' => 'ID',
            ],
        ],
    ];
}
$seo = seo_page_meta('tour', [
  'title' => 'Tour Wisata, Kuliner & Hotel di Makassar — CV. Simpati Trans',
  'description' => 'Jelajahi Toraja, Tanjung Bira, dan Rammang-Rammang. Lihat galeri wisata, 12 kuliner legendaris, dan pilihan hotel lengkap dengan peta.',
  'path' => 'tour',
  'image' => 'assets/wisata/toraja-1.jpg',
  'image_alt' => 'Tana Toraja, Sulawesi Selatan',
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
      $tourSchema,
      $culinarySchema,
      seo_breadcrumb_node([
        ['name' => 'Beranda', 'url' => seo_url('')],
        ['name' => 'Tour & Hotel', 'url' => seo_url('tour')],
      ]),
    ],
  ]) ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('css/tour.css')) ?>">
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
        <a href="#" aria-label="TikTok"><svg><use href="#i-tt"/></svg></a>
        <a href="#" aria-label="YouTube"><svg><use href="#i-yt"/></svg></a>
      </div>
    </div>
  </div>

  <div class="ticker">
    <div class="ticker-track">
      <span>★ <b>TOUR &amp; HOTEL MAKASSAR</b> — destinasi unggulan Sulawesi Selatan</span>
      <span>★ <b>GALERI FOTO ASLI</b> — 21 foto destinasi wisata pilihan kami</span>
      <span>★ <b>KULINER MAKASSAR</b> — 12 tempat makan legendaris pilihan</span>
      <span>★ <b>REKOMENDASI HOTEL</b> — deskripsi, alamat &amp; Google Maps lengkap</span>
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
        <a href="event">Event &amp; Acara</a>
        <a href="tour" class="active">Tour &amp; Hotel</a>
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
      <nav class="breadcrumb"><a href="./">Beranda</a> <span>/</span> <span>Tour &amp; Hotel</span></nav>
      <h1>Tour Wisata, Kuliner &amp; Hotel di Makassar</h1>
      <p>Rekomendasi destinasi wisata terbaik Makassar &amp; Sulawesi Selatan lengkap dengan galeri foto, ditambah 12 tempat makan legendaris dan pilihan hotel nyaman — lengkap dengan deskripsi, alamat, dan Google Maps-nya.</p>
    </div>
  </section>

  <!-- TAB STICKY -->
  <div class="tour-tabs" id="tourTabs">
    <div class="container tour-tabs-inner">
      <a href="#wisata" class="tab-pill active"><svg><use href="#i-pin"/></svg> Tour Wisata</a>
      <a href="#kuliner" class="tab-pill"><svg><use href="#i-food"/></svg> Tour Kuliner</a>
      <a href="#hotel" class="tab-pill"><svg><use href="#i-bed"/></svg> Hotel</a>
      <span class="tabs-note">9 destinasi · 12 kuliner · 7 hotel</span>
    </div>
  </div>

  <!-- ============ TOUR WISATA ============ -->
  <section class="section" id="wisata" style="scroll-margin-top:130px">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Tour Wisata</span>
        <h2>Destinasi Wisata Terbaik Makassar &amp; Sekitarnya</h2>
        <p>Setiap destinasi kami lengkapi dengan deskripsi dan galeri foto — klik foto untuk melihat ukuran penuh. Semua rute bisa dikustom bersama driver dan guide lokal kami.</p>
        <div class="divider-line"></div>
      </div>

      <div class="dest-grid">

        <!-- 1. PANTAI LOSARI -->
        <article class="dest-card reveal" data-analytics-type="tour" data-analytics-id="pantai-losari" data-analytics-name="Pantai Losari">
          <div class="dest-gallery" data-title="Pantai Losari" data-key="losari">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/losari-1.jpg" alt="Kawasan Pantai Losari Makassar" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Kota Makassar</span>
            <h3>Pantai Losari</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Pusat Kota Makassar</span>
              <span><svg><use href="#i-clock"/></svg> 1 - 2 Jam</span>
              <span><svg><use href="#i-star"/></svg> Sunset 17.30 WITA</span>
            </div>
            <p>Ikon kota Makassar yang membentang di tepi Teluk Makassar. Paling asyik dikunjungi menjelang sore untuk menikmati matahari terbenam, mencicipi pisang epe, dan bersantai di sepanjang dermaga. Jaraknya hanya sekitar 10 menit dari pusat kota sehingga mudah dikombinasikan dengan destinasi lain dalam satu hari.</p>
            <ul class="dest-fac">
              <li>Sunset Terbaik</li>
              <li>Kuliner Pisang Epe</li>
              <li>Tiap Hari</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tour Pantai Losari')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 2. BENTENG ROTTERDAM -->
        <article class="dest-card reveal" data-delay="1" data-analytics-type="tour" data-analytics-id="benteng-rotterdam" data-analytics-name="Benteng Rotterdam">
          <div class="dest-gallery" data-title="Benteng Rotterdam" data-key="rotterdam">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/rotterdam-1.jpg" alt="Gerbang Benteng Rotterdam Makassar" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Kota Makassar</span>
            <h3>Benteng Rotterdam</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Jl. Ujung Pandang No. 1</span>
              <span><svg><use href="#i-clock"/></svg> 1 - 2 Jam</span>
              <span><svg><use href="#i-award"/></svg> Sejarah &amp; Budaya</span>
            </div>
            <p>Benteng peninggalan Belanda abad ke-17 yang masih berdiri kokoh di jantung kota. Di dalamnya terdapat Museum La Galigo, peninggalan Kerajaan Gowa-Tallo, serta pelabuhan Somba Opu lama yang dikelilingi pepohonan rindang. Cocok menjadi awal rute city tour sebelum melanjutkan ke Pantai Losari.</p>
            <ul class="dest-fac">
              <li>Museum La Galigo</li>
              <li>Gratis Masuk</li>
              <li>Dekat Pelabuhan</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tour Benteng Rotterdam')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 3. RAMMANG-RAMMANG -->
        <article class="dest-card reveal" data-analytics-type="tour" data-analytics-id="rammang-rammang" data-analytics-name="Rammang-Rammang">
          <div class="dest-gallery" data-title="Rammang-Rammang" data-key="rammang">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/rammang-1.jpg" alt="Perahu menyusuri Rammang-Rammang" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Kabupaten Maros</span>
            <h3>Rammang-Rammang</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Desa Salenrang, Maros</span>
              <span><svg><use href="#i-clock"/></svg> Setengah Hari</span>
              <span><svg><use href="#i-car"/></svg> &asymp; 60 Menit</span>
            </div>
            <p>Dunia karst terbesar kedua di dunia dengan deretan bukit kapur menjulang, hamparan sawah, dan pemukiman warga yang dijelajahi lewat perahu kecil. Rutenya dimulai dari Desa Salenrang — pengalaman “healing” paling populer di sekitar Makassar dan selalu masuk dalam itinerary favorit wisatawan.</p>
            <ul class="dest-fac">
              <li>Trip Perahu</li>
              <li>Foto Karst</li>
              <li>One Day Tour</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tour Rammang-Rammang')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 4. TANA TORAJA -->
        <article class="dest-card reveal" data-delay="1" data-analytics-type="tour" data-analytics-id="tana-toraja-3h2m" data-analytics-name="Tana Toraja 3 Hari 2 Malam">
          <div class="dest-gallery" data-title="Tana Toraja" data-key="toraja">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/toraja-1.jpg" alt="Rumah tongkonan Kete Kesu Toraja" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Tana Toraja</span>
            <h3>Tana Toraja 3 Hari 2 Malam</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Makale &amp; Rantepao</span>
              <span><svg><use href="#i-clock"/></svg> 3 Hari 2 Malam</span>
              <span><svg><use href="#i-car"/></svg> &asymp; 300 KM</span>
            </div>
            <p>Permata budaya Sulawesi Selatan dengan rumah tongkonan, tebing pemakaman Londa, kampung adat Kete Kesu, hingga Bori’ dengan menhir-menhirnya. Perjalanan dari Makassar memakan waktu sekitar 8 jam, jadi kami siapkan driver berpengalaman, penginapan, dan guide lokal agar perjalanan Anda lancar dan berkesan.</p>
            <ul class="dest-fac">
              <li>Tongkonan</li>
              <li>Londa &amp; Kete Kesu</li>
              <li>Guide Lokal</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin info paket Tana Toraja 3H2M')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 5. TANJUNG BIRA -->
        <article class="dest-card reveal" data-analytics-type="tour" data-analytics-id="tanjung-bira-2h1m" data-analytics-name="Tanjung Bira 2 Hari 1 Malam">
          <div class="dest-gallery" data-title="Tanjung Bira" data-key="bira">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/bira-1.jpg" alt="Air jernih Pantai Tanjung Bira" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Kabupaten Bulukumba</span>
            <h3>Tanjung Bira 2 Hari 1 Malam</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Desa Bira, Bulukumba</span>
              <span><svg><use href="#i-clock"/></svg> 2 Hari 1 Malam</span>
              <span><svg><use href="#i-car"/></svg> &asymp; 5 Jam</span>
            </div>
            <p>Pantai berpasir putih dengan air laut bergradasi jernih, cocok untuk berenang, snorkeling, dan menikmati matahari terbenam. Perjalanan dilengkapi kunjungan ke pembuatan kapal pinisi tradisional di Tanah Beru favorit keluarga yang ingin menikmati laut Sulawesi Selatan tanpa perjalanan terlalu jauh.</p>
            <ul class="dest-fac">
              <li>Pasir Putih</li>
              <li>Snorkeling</li>
              <li>Kapal Pinisi</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin info paket Tanjung Bira')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 6. PULAU SAMALONA -->
        <article class="dest-card reveal" data-delay="1" data-analytics-type="tour" data-analytics-id="pulau-samalona" data-analytics-name="Pulau Samalona">
          <div class="dest-gallery" data-title="Pulau Samalona" data-key="samalona">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/samalona-1.jpg" alt="Pulau Samalona dari udara" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Kepulauan Losari</span>
            <h3>Pulau Samalona</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Di Depan Pantai Losari</span>
              <span><svg><use href="#i-clock"/></svg> Half Day Tour</span>
              <span><svg><use href="#i-boat"/></svg> 15 Menit Perahu</span>
            </div>
            <p>Pulau mungil berpasir putih yang bisa dicapai hanya dengan perahu dari dermaga Makassar. Airnya jernih dengan terumbu karang dangkal di pinggir pantai — pas untuk snorkeling, berfoto, dan bersantai di gubuk tepi laut. Bisa digabungkan dengan city tour Makassar dalam satu hari.</p>
            <ul class="dest-fac">
              <li>Snorkeling</li>
              <li>Cottage Tepi Laut</li>
              <li>Island Hopping</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin info tour Pulau Samalona')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 7. WISATA RELIGI & KULINER -->
        <article class="dest-card reveal" data-analytics-type="tour" data-analytics-id="tour-religi-kuliner" data-analytics-name="Tour Religi & Kuliner Makassar">
          <div class="dest-gallery" data-title="Wisata Religi & Kuliner Makassar" data-key="masjid">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/masjid-1.jpg" alt="Masjid Raya Makassar" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 7 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Rute City Tour</span>
            <h3>Tour Religi &amp; Kuliner Makassar</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Kawasan Pantai Losari</span>
              <span><svg><use href="#i-clock"/></svg> 1 Hari</span>
              <span><svg><use href="#i-user"/></svg> Guide Lokal</span>
            </div>
            <p>Rute satu hari yang dimulai dari Masjid Raya Amirul Mukminin di tepi Pantai Losari, dilanjutkan ke Monumen Mandala, kawasan kuliner Nusantara, hingga sentra oleh-oleh. Ini pilihan paling pas untuk keluarga atau rombongan yang ingin mengenal Makassar dari sisi sejarah, agama, dan kulinernya.</p>
            <ul class="dest-fac">
              <li>Coto &amp; Pallubasa</li>
              <li>Masjid Raya</li>
              <li>Sentra Oleh-oleh</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin info tour religi & kuliner Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 8. MALINO -->
        <article class="dest-card reveal" data-analytics-type="tour" data-analytics-id="malino-highlands" data-analytics-name="Malino Highlands">
          <div class="dest-gallery" data-title="Malino Highlands" data-key="malino">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/malino-1.jpg" alt="Kebun teh di Malino, dataran tinggi Gowa" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Dataran Tinggi Gowa</span>
            <h3>Malino Highlands</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Tinggimoncong, Gowa</span>
              <span><svg><use href="#i-clock"/></svg> 1 Hari</span>
              <span><svg><use href="#i-star"/></svg> Udara Sejuk 18&deg;C-25&deg;C</span>
            </div>
            <p>Resort dataran tinggi sekitar 90 menit dari Makassar, terkenal dengan kebun teh, kebun bunga, dan air terjun yang asri. Udaranya sejuk sepanjang tahun — pas untuk melepas penat dari panas kota. Aktivitas favorit: jalan santai di kebun teh, berfoto di spot bunga, mencicipi kopi dan markisa Malino, hingga berburu air terjun Lembanna.</p>
            <ul class="dest-fac">
              <li>Hutan Pinus Malino</li>
              <li>Air Terjun Lembanna</li>
              <li>Kampung Eropa</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tour Malino')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

        <!-- 9. PULAU SELAYAR / TAKABONERATE -->
        <article class="dest-card reveal" data-analytics-type="tour" data-analytics-id="pulau-selayar" data-analytics-name="Pulau Selayar & Takabonerate">
          <div class="dest-gallery" data-title="Pulau Selayar" data-key="selayar">
            <button class="g-item g-main" type="button" data-i="0">
              <img src="assets/wisata/selayar-1.jpg" alt="Taman Nasional Takabonerate, Kepulauan Selayar" loading="lazy">
              <span class="g-count"><svg><use href="#i-cam"/></svg> 10 Foto</span>
              <span class="g-zoom"><svg><use href="#i-search"/></svg></span>
            </button>
          </div>
          <div class="dest-body">
            <span class="dest-tag">Samudra Pasifik</span>
            <h3>Pulau Selayar &amp; Takabonerate</h3>
            <div class="dest-meta">
              <span><svg><use href="#i-pin"/></svg> Kab. Kepulauan Selayar</span>
              <span><svg><use href="#i-clock"/></svg> 2 Hari 1 Malam</span>
              <span><svg><use href="#i-boat"/></svg> Fast Boat dari Bira</span>
            </div>
            <p>Gugusan pulau di ujung selatan Sulawesi dengan Taman Nasional Takabonerate — taman laut terbesar ketiga di Indonesia, terkenal dengan atol dan taman bawah lautnya yang eksotis. Perjalanan dimulai dari Pelabuhan Bira, Bulukumba, dilanjutkan speedboat menuju Pulau Tinabo dan sekitarnya. Surga snorkeling, diving, dan peselancar yang masih alami.</p>
            <ul class="dest-fac">
              <li>Snorkeling &amp; Diving</li>
              <li>Taman Laut Takabonerate</li>
              <li>Pulau Tinabo</li>
            </ul>
            <div class="dest-foot">
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin info tour Pulau Selayar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Paket</a>
              <button class="btn btn-outline" type="button" data-open-gallery><svg><use href="#i-cam"/></svg> Lihat Galeri</button>
            </div>
          </div>
        </article>

      </div>

      <div class="tour-note reveal">
        <div>
          <h3>Ingin destinasi lain atau itinerary custom?</h3>
          <p>Kami susunkan rute sesuai tanggal, jumlah peserta, dan budget Anda — mulai dari city tour setengah hari hingga live-in Toraja. Konsultasi gratis, respon cepat via WhatsApp.</p>
        </div>
        <a class="btn btn-white" href="<?= e(wa_link('Halo Simpati Trans, saya ingin custom itinerary tour')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Konsultasi Itinerary</a>
      </div>
    </div>
  </section>

  <!-- ============ KULINER ============ -->
  <section class="section kuliner-section" id="kuliner" style="scroll-margin-top:130px">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Kuliner Makassar</span>
        <h2>12 Tempat Makan Legendaris di Makassar</h2>
        <p>Dari coto dan pallubasa hingga mie, seafood, serta es pisang ijo — ini rekomendasi tempat makan pilihan kami. Setiap kartu dilengkapi deskripsi singkat, galeri tiga foto, dan peta lokasi yang bisa langsung digeser. Beberapa tempat memiliki cabang, jadi ikuti titik lokasi terbaru di Google Maps.</p>
        <div class="divider-line"></div>
      </div>

      <div class="kuliner-grid">
        <?php foreach ($culinarySpots as $spot): ?>
          <?php
            $mapUrl = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($spot['maps']);
            $mapQuery = $spot['mapQuery'] ?? $spot['maps'];
            $mapZoom = isset($spot['mapZoom']) ? (int) $spot['mapZoom'] : 16;
            $mapTitle = $spot['mapTitle'] ?? ('Peta lokasi ' . $spot['name']);
            $mapEmbed = 'https://www.google.com/maps?q=' . rawurlencode($mapQuery) . '&output=embed&z=' . $mapZoom . '&hl=id';
          ?>
          <article class="kuliner-card reveal" data-gallery="<?= e(json_encode($spot['photos'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>" data-analytics-type="kuliner" data-analytics-id="<?= e($spot['slug']) ?>" data-analytics-name="<?= e($spot['name']) ?>">
            <div class="kuliner-gallery">
              <?php foreach ($spot['photos'] as $photoIndex => $photo): ?>
                <div class="kuliner-media <?= $photoIndex === 0 ? 'kuliner-media-main' : 'kuliner-media-extra' ?>">
                  <button type="button" class="kuliner-main" data-start="<?= (int) $photoIndex ?>" aria-label="Perbesar foto <?= (int) $photoIndex + 1 ?>: <?= e($spot['name']) ?>">
                    <img src="<?= e(asset_url($photo['src'])) ?>" alt="<?= e($photo['alt']) ?>" loading="lazy" decoding="async">
                    <span class="kuliner-zoom" aria-hidden="true"><svg><use href="#i-search"/></svg></span>
                  </button>
                  <?php if ($photoIndex === 0): ?>
                    <span class="kuliner-badge"><?= e($spot['tag']) ?></span>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="kuliner-body">
              <h3><?= e($spot['name']) ?></h3>
              <div class="kuliner-meta">
                <span><svg><use href="#i-pin"/></svg> <?= e($spot['area']) ?></span>
                <span><svg><use href="#i-clock"/></svg> <?= e($spot['when']) ?></span>
              </div>
              <p><?= e($spot['desc']) ?></p>
              <ul class="kuliner-fac">
                <?php foreach ($spot['facilities'] as $facility): ?>
                  <li><?= e($facility) ?></li>
                <?php endforeach; ?>
              </ul>
              <div class="kuliner-map">
                <iframe src="<?= e($mapEmbed) ?>" title="<?= e($mapTitle) ?>" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"></iframe>
              </div>
              <?php if (!empty($spot['mapNote'])): ?>
                <p class="kuliner-map-note"><svg><use href="#i-pin"/></svg> <?= e($spot['mapNote']) ?></p>
              <?php endif; ?>
              <div class="kuliner-foot">
                <a class="kuliner-map-link" href="<?= e($mapUrl) ?>" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka rute</a>
                <a class="btn btn-wa btn-sm" href="<?= e(wa_link('Halo Simpati Trans, saya ingin info kuliner ' . $spot['name'])) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div class="tour-note reveal">
        <div>
          <h3>Mau itinerary kuliner setengah hari?</h3>
          <p>Kami bisa menyusun rute makan pagi hingga jajanan malam sesuai selera dan lokasi hotel Anda — sekaligus mengatur armada dan driver agar perjalanan lebih praktis.</p>
        </div>
        <a class="btn btn-white" href="<?= e(wa_link('Halo Simpati Trans, saya ingin itinerary kuliner Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Rancang Kuliner</a>
      </div>
    </div>
  </section>

  <!-- ============ HOTEL ============ -->
  <section class="section soft" id="hotel" style="scroll-margin-top:130px">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Hotel &amp; Penginapan</span>
        <h2>Rekomendasi Hotel di Makassar</h2>
        <p>Tujuh hotel favorit tamu kami &mdash; lengkap dengan deskripsi fasilitas, alamat lengkap, dan Google Maps yang bisa langsung dibuka untuk melihat rute dari lokasi Anda.</p>
        <div class="divider-line"></div>
      </div>

      <div class="hotel-list">

        <!-- HOTEL 1 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="claro-makassar" data-analytics-name="CLARO Makassar Hotel & Convention">
          <div class="hotel-media">
            <img src="assets/hotel/claro.jpg" alt="CLARO Makassar Hotel &amp; Convention" loading="lazy">
            <span class="hm-label">CLARO Makassar</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>CLARO Makassar Hotel &amp; Convention</h3>
                <span class="hotel-kind">Hotel Bintang 4 &amp; Convention Center</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=CLARO%20Makassar%20Jl.%20A.P.%20Pettarani%20No.%203%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4</a>
            </div>
            <p class="hotel-desc">Hotel bintang 4 terbesar di Makassar dengan 585 kamar dan suite, berdiri di jantung kawasan bisnis Pettarani. Dilengkapi kolam renang outdoor, pusat kebugaran, spa, beberapa restoran seperti Legend Restaurant dan Sunachi Suki, serta ballroom terluas di kota — paling pas untuk perjalanan keluarga, bisnis, maupun acara rombongan.</p>
            <ul class="hotel-fas">
              <li>585 Kamar &amp; Suite</li>
              <li>Kolam Renang &amp; Spa</li>
              <li>Ballroom &amp; Meeting</li>
              <li>Restoran &amp; Bar</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. A.P. Pettarani No. 3, Makassar, Sulawesi Selatan 90222, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-phone"/></svg></span>
                <span><small>Reservasi</small><b>(0411) 833 888</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Jarak ke Pantai Losari</small><b>± 15 menit berkendara</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=CLARO%20Makassar%20Jl.%20A.P.%20Pettarani%20No.%203%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel CLARO Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=CLARO%20Makassar%20Jl.%20A.P.%20Pettarani%20No.%203%20Makassar%20Sulawesi%20Selatan&amp;output=embed&amp;z=15" title="Peta lokasi CLARO Makassar" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
        </article>

        <!-- HOTEL 2 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="aston-makassar" data-analytics-name="ASTON Makassar Hotel & Convention Center">
          <div class="hotel-media">
            <img src="assets/hotel/aston.jpg" alt="Kolam renang ASTON Makassar Hotel &amp; Convention Center" loading="lazy">
            <span class="hm-label">ASTON Makassar</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>ASTON Makassar Hotel &amp; Convention Center</h3>
                <span class="hotel-kind">Hotel Bintang 4 &amp; Convention Center</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=ASTON%20Makassar%20Hotel%20Convention%20Center%20Jl.%20Sultan%20Hasanuddin%20No.%2010%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4</a>
            </div>
            <p class="hotel-desc">Berlokasi strategis di Jl. Sultan Hasanuddin, hanya beberapa ratus meter dari Masjid Raya Makassar dan kawasan Pantai Losari. Mempunyai ballroom dan ruang rapat yang lengkap, sehingga cocok untuk tamu bisnis, wedding, maupun keluarga yang ingin cepat mengakses pusat kota, Benteng Rotterdam, dan kawasan kuliner Makassar.</p>
            <ul class="hotel-fas">
              <li>Convention &amp; Ballroom</li>
              <li>Dekat Masjid Raya</li>
              <li>Dekat Pantai Losari</li>
              <li>Pusat Kota Makassar</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. Sultan Hasanuddin No. 10, Baru, Wajo, Makassar, Sulawesi Selatan 90115, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-star"/></svg></span>
                <span><small>Kelas Hotel</small><b>Hotel Bintang 4 · Meeting &amp; Wedding Venue</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Lokasi</small><b>Satu deret dengan Masjid Raya &amp; Hotel Santika</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=ASTON%20Makassar%20Hotel%20Convention%20Center%20Jl.%20Sultan%20Hasanuddin%20No.%2010%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel ASTON Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=ASTON%20Makassar%20Hotel%20Convention%20Center%20Jl.%20Sultan%20Hasanuddin%20No.%2010%20Makassar&amp;output=embed&amp;z=15" title="Peta lokasi ASTON Makassar" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
        </article>

        <!-- HOTEL 3 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="hotel-santika-makassar" data-analytics-name="Hotel Santika Makassar">
          <div class="hotel-media">
            <img src="assets/hotel/santika.jpg" alt="Hotel Santika Makassar" loading="lazy">
            <span class="hm-label">Hotel Santika Makassar</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>Hotel Santika Makassar</h3>
                <span class="hotel-kind">Hotel Bintang 4 di Kawasan Pantai Losari</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=Hotel%20Santika%20Makassar%20Jl.%20Sultan%20Hasanuddin%20No.%2040%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4</a>
            </div>
            <p class="hotel-desc">Hotel bertingkat 11 dengan 119 kamar yang menghadap kota dan laut, berjarak sekitar 300 meter dari Pantai Losari. Fasilitasnya lengkap: spa dengan jacuzzi, sauna, pusat kebugaran, bar lounge, serta sarapan dengan menu khas Makassar seperti coto di lantai atas — favorit tamu yang menginap hanya 1–2 malam.</p>
            <ul class="hotel-fas">
              <li>119 Kamar · 11 Lantai</li>
              <li>Spa, Jacuzzi &amp; Sauna</li>
              <li>Pusat Kebugaran</li>
              <li>0,3 km ke Pantai Losari</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. Sultan Hasanuddin No. 40, Kelurahan Baru, Kecamatan Wajo, Pantai Losari, Makassar, Sulawesi Selatan 90115, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-star"/></svg></span>
                <span><small>Kelas Hotel</small><b>Hotel Bintang 4 · 119 Kamar</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Lokasi</small><b>± 300 m ke Pantai Losari, ± 1,6 km ke Benteng Rotterdam</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=Hotel%20Santika%20Makassar%20Jl.%20Sultan%20Hasanuddin%20No.%2040%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel Santika Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=Hotel%20Santika%20Makassar%20Jl.%20Sultan%20Hasanuddin%20No.%2040%20Makassar&amp;output=embed&amp;z=15" title="Peta lokasi Hotel Santika Makassar" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
        </article>

        <!-- HOTEL 4 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="gammara-makassar" data-analytics-name="Gammara Hotel Makassar">
          <div class="hotel-media">
            <img src="assets/hotel/gammara hotel.jpg" alt="Gammara Hotel Makassar" loading="lazy">
            <span class="hm-label">Gammara Hotel</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>Gammara Hotel Makassar</h3>
                <span class="hotel-kind">Hotel Bintang 4 · Metro Tanjung Bunga</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=Gammara%20Hotel%20Makassar%20Jl.%20H.M.%20Daeng%20Patompo%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4</a>
            </div>
            <p class="hotel-desc">Hotel modern di kawasan Metro Tanjung Bunga dengan kolam renang, spa, dan pusat kebugaran. Kamar-kamarnya menghadap kota, dan hotel ini juga punya bar 24 jam — nyaman untuk tamu yang datang dengan penerbangan malam. Lokasinya sekitar 2,6 km dari Benteng Rotterdam dan dekat dengan kawasan Pantai Losari.</p>
            <ul class="hotel-fas">
              <li>Kolam Renang &amp; Spa</li>
              <li>Bar 24 Jam</li>
              <li>Pusat Kebugaran</li>
              <li>2,6 km ke Benteng Rotterdam</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. H.M. Daeng Patompo, Kelurahan Tanjung Bunga, Kecamatan Panakkukang, Metro Tanjung Bunga, Makassar, Sulawesi Selatan, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-star"/></svg></span>
                <span><small>Kelas Hotel</small><b>Hotel Bintang 4 · Kolam Renang &amp; Spa</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Lokasi</small><b>± 10 menit ke Pantai Losari &amp; pusat kota</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=Gammara%20Hotel%20Makassar%20Jl.%20H.M.%20Daeng%20Patompo%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel Gammara Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=Gammara%20Hotel%20Makassar%20Jl.%20H.M.%20Daeng%20Patompo%20Makassar&amp;output=embed&amp;z=15" title="Peta lokasi Gammara Hotel Makassar" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
        </article>

        <!-- HOTEL 5 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="best-western-makassar" data-analytics-name="Best Western Plus Makassar Beach">
          <div class="hotel-media">
            <img src="assets/hotel/best-western.jpg" alt="Best Western Plus Makassar Beach" loading="lazy">
            <span class="hm-label">Best Western Plus</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>Best Western Plus Makassar Beach</h3>
                <span class="hotel-kind">Hotel Bintang 4 · City Center</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=Best%20Western%20Plus%20Makassar%20Beach%20Jl.%20Botolempangan%20No.%2067%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4</a>
            </div>
            <p class="hotel-desc">Hotel internasional di pusat kota dengan 162 kamar, kolam renang indoor, pusat kebugaran, spa, dan sarapan harian yang sudah termasuk. Letaknya hanya sekitar 1 km dari Pantai Losari dan beberapa menit jalan kaki ke kawasan kuliner serta Monumen Mandala — pilihan praktis untuk tamu bisnis maupun keluarga.</p>
            <ul class="hotel-fas">
              <li>162 Kamar</li>
              <li>Kolam Renang Indoor</li>
              <li>Pusat Kebugaran &amp; Spa</li>
              <li>Sarapan Harian</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. Botolempangan No. 67, Makassar, Sulawesi Selatan 90113, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-phone"/></svg></span>
                <span><small>Reservasi</small><b>(0411) 363 6888</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Jarak ke Pantai Losari</small><b>± 1 km · ± 12 menit jalan kaki</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=Best%20Western%20Plus%20Makassar%20Beach%20Jl.%20Botolempangan%20No.%2067%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel Best Western Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=Best%20Western%20Plus%20Makassar%20Beach%20Jl.%20Botolempangan%20No.%2067%20Makassar&amp;output=embed&amp;z=15" title="Peta lokasi Best Western Plus Makassar Beach" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
        </article>

        <!-- HOTEL 6 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="novotel-makassar" data-analytics-name="Novotel Makassar Grand Shayla">
          <div class="hotel-media">
            <img src="assets/hotel/novotel.jpg" alt="Novotel Makassar Grand Shayla" loading="lazy">
            <span class="hm-label">Novotel Grand Shayla</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>Novotel Makassar Grand Shayla</h3>
                <span class="hotel-kind">Hotel Bintang 4 · Jantung Kota Makassar</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=Novotel%20Makassar%20Grand%20Shayla%20Jl.%20Somba%20Opu%20No.%20235%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4,6</a>
            </div>
            <p class="hotel-desc">Hotel internasional jaringan Novotel (Accor) di pusat kota Makassar, hanya beberapa menit ke Pantai Losari, Masjid Raya, dan kawasan kuliner Jl. Somba Opu. Kamarnya modern dengan sentuhan khas Makassar, dilengkapi kolam renang outdoor, pusat kebugaran, spa, serta restoran all-day dining &mdash; nyaman untuk tamu bisnis, keluarga, maupun transit singkat.</p>
            <ul class="hotel-fas">
              <li>Kolam Renang Outdoor</li>
              <li>Pusat Kebugaran &amp; Spa</li>
              <li>Restoran All-Day Dining</li>
              <li>Meeting &amp; Ballroom</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. Somba Opu No. 235, Makassar, Sulawesi Selatan 90111, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-star"/></svg></span>
                <span><small>Kelas Hotel</small><b>Hotel Bintang 4 · Jaringan Novotel (Accor)</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Jarak ke Pantai Losari</small><b>&plusmn; 5 menit berkendara</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=Novotel%20Makassar%20Grand%20Shayla%20Jl.%20Somba%20Opu%20No.%20235%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel Novotel Makassar Grand Shayla')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=Novotel%20Makassar%20Grand%20Shayla%20Jl.%20Somba%20Opu%20No.%20235%20Makassar&amp;output=embed&amp;z=15" title="Peta lokasi Novotel Makassar Grand Shayla" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
        </article>

        <!-- HOTEL 7 -->
        <article class="hotel-card reveal" data-analytics-type="hotel" data-analytics-id="dprimahotel-pattimura" data-analytics-name="d'primahotel Pattimura Makassar">
          <div class="hotel-media">
            <img src="assets/hotel/dprima.jpg" alt="d&apos;primahotel Pattimura Makassar" loading="lazy">
            <span class="hm-label">d&apos;primahotel Pattimura</span>
          </div>
          <div class="hotel-info">
            <div class="hotel-top">
              <div>
                <h3>d&apos;primahotel Pattimura Makassar</h3>
                <span class="hotel-kind">Hotel Bintang 4,5 Modern di Jl. Pattimura</span>
              </div>
              <a class="hotel-star" href="https://www.google.com/maps/search/?api=1&amp;query=d%27primahotel%20Pattimura%20Makassar%20Jl.%20Pattimura%20No.%2046%20Makassar" target="_blank" rel="noopener" title="Lihat rating &amp; ulasan di Google Maps"><svg><use href="#i-star"/></svg> Bintang 4,5</a>
            </div>
            <p class="hotel-desc">Hotel budget-modern dari jaringan d&apos;primahotel, berlokasi di Jl. Pattimura dekat pusat pemerintahan maupun kawasan bisnis Makassar. Kamarnya mungil tapi bersih dan fungsional dengan AC, TV kabel, air panas, serta Wi-Fi gratis. Pilihan hemat yang tetap nyaman untuk tamu dinas, backpacker, maupun menginap singkat.</p>
            <ul class="hotel-fas">
              <li>Kamar Bersih &amp; AC</li>
              <li>Wi-Fi Gratis</li>
              <li>Dekat Pusat Kota</li>
              <li>Harga Terjangkau</li>
            </ul>
            <div class="hotel-rows">
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-pin"/></svg></span>
                <span><small>Alamat Lengkap</small><b>Jl. Pattimura No. 46, Makassar, Sulawesi Selatan 90111, Indonesia</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-star"/></svg></span>
                <span><small>Kelas Hotel</small><b>Hotel Bintang 4,5 · Budget Modern</b></span>
              </div>
              <div class="h-row">
                <span class="h-ico"><svg><use href="#i-clock"/></svg></span>
                <span><small>Jarak ke Pantai Losari</small><b>&plusmn; 10 menit berkendara</b></span>
              </div>
            </div>
            <div class="hotel-foot">
              <a class="btn btn-primary" href="https://www.google.com/maps/search/?api=1&amp;query=d%27primahotel%20Pattimura%20Makassar%20Jl.%20Pattimura%20No.%2046%20Makassar" target="_blank" rel="noopener"><svg><use href="#i-pin"/></svg> Buka di Google Maps</a>
              <a class="btn btn-wa" href="<?= e(wa_link('Halo Simpati Trans, saya ingin tanya hotel d\'primahotel Pattimura Makassar')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Tanya Ketersediaan</a>
            </div>
          </div>
          <div class="hotel-map">
            <iframe src="https://www.google.com/maps?q=d%27primahotel%20Pattimura%20Makassar%20Jl.%20Pattimura%20No.%2046%20Makassar&amp;output=embed&amp;z=15" title="Peta lokasi d'primahotel Pattimura Makassar" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
            <span class="map-label">Google Maps</span>
          </div>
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
          <h2>Siap Melayani Perjalanan Anda 24 Jam</h2>
          <p>Tanya itinerary tour, ketersediaan hotel, hingga paket sewa mobil + driver. Tim CV. Simpati Trans Makassar siap membantu — respon cepat via WhatsApp, telepon, maupun email.</p>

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
            <a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin konsultasi paket tour & hotel')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Chat Langsung</a>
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
            <li><span class="li-ico"><svg><use href="#i-car"/></svg></span> <a href="rental">Antar Jemput Bandara</a></li>
            <li><span class="li-ico"><svg><use href="#i-bed"/></svg></span> <a href="#hotel">Rekomendasi Hotel</a></li>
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

  <a class="float-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin tanya paket tour & hotel')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg><use href="#i-wa"/></svg></a>
  <button class="float-top" aria-label="Ke atas"><svg><use href="#i-chevL" style="transform:rotate(90deg);transform-origin:center"/></svg></button>

  <!-- LIGHTBOX GALERI -->
  <div class="lightbox" id="lightbox" aria-hidden="true" role="dialog" aria-label="Galeri foto destinasi">
    <button class="lb-btn lb-close" type="button" aria-label="Tutup galeri"><svg><use href="#i-x"/></svg></button>
    <button class="lb-btn lb-prev" type="button" aria-label="Foto sebelumnya"><svg><use href="#i-chevL"/></svg></button>
    <figure class="lb-stage">
      <img id="lbImg" alt="">
      <figcaption class="lb-cap"><b id="lbTitle"></b> <span class="lb-count" id="lbCount"></span></figcaption>
    </figure>
    <button class="lb-btn lb-next" type="button" aria-label="Foto berikutnya"><svg><use href="#i-chevR"/></svg></button>
  </div>

  <script src="<?= e(asset_url('js/main.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n-dict.js')) ?>"></script>
  <script src="<?= e(asset_url('js/i18n.js')) ?>"></script>
  <script src="<?= e(asset_url('js/tour.js')) ?>"></script>
  <script src="<?= e(asset_url('js/analytics-tracker.js')) ?>" defer></script>
</body>
</html>