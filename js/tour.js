/* ============================================================
   SIMPATI TRANS — Tour & Hotel
   Progress bar + parallax hero + scrollspy tab + lightbox galeri
   Kartu destinasi hanya menampilkan 1 thumbnail; semua foto
   dibuka di lightbox (navigasi panah / swipe).
   ============================================================ */
(function () {
  'use strict';

  /* ---------- Scroll progress bar + parallax hero ---------- */
  var prog = document.getElementById('scrollProg');
  var heroBg = document.querySelector('.page-hero-bg');

  function onScroll() {
    var st = window.scrollY || document.documentElement.scrollTop;
    var h = document.documentElement.scrollHeight - window.innerHeight;
    if (prog) prog.style.width = (h > 0 ? (st / h) * 100 : 0) + '%';
    if (heroBg && st < 1000) {
      heroBg.style.transform = 'scale(1.08) translateY(' + st * 0.18 + 'px)';
    }
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  /* ---------- Scrollspy tab (Tour Wisata / Kuliner / Hotel) ---------- */
  var tabPills = document.querySelectorAll('.tab-pill');
  var tabSections = [];

  tabPills.forEach(function (pill) {
    var href = pill.getAttribute('href') || '';
    if (href.charAt(0) !== '#') return;
    var section = document.querySelector(href);
    if (section) tabSections.push({ tab: href, el: section });
  });

  function setActiveTab(target) {
    tabPills.forEach(function (t) {
      t.classList.toggle('active', t.getAttribute('href') === target);
    });
  }

  function spyTabs() {
    if (!tabSections.length) return;
    var pos = window.scrollY + 220;
    var current = tabSections[0].tab;
    tabSections.forEach(function (item) {
      var top = item.el.getBoundingClientRect().top + window.scrollY;
      if (pos >= top) current = item.tab;
    });
    setActiveTab(current);
  }
  window.addEventListener('scroll', spyTabs, { passive: true });
  spyTabs();

  tabPills.forEach(function (pill) {
    pill.addEventListener('click', function (e) {
      var href = pill.getAttribute('href') || '';
      if (href.charAt(0) !== '#') return;
      var target = document.querySelector(href);
      if (!target) return;
      e.preventDefault();
      var top = target.getBoundingClientRect().top + window.scrollY - 135;
      window.scrollTo({ top: top, behavior: 'smooth' });
      setActiveTab(href);
    });
  });

  /* ---------- Data galeri lengkap per destinasi ---------- */
  var GALERI = {
    losari: [
      'Kawasan Pantai Losari Makassar',
      'Sunset di Pantai Losari',
      'Pantai Losari dan garis pantai Makassar',
      'Kawasan Pantai Losari',
      'Aktivitas warga di Pantai Losari',
      'Dermaga Pantai Losari',
      'Pemandangan sore di Pantai Losari',
      'Suasana Pantai Losari',
      'Kawasan Pantai Losari dari sisi barat',
      'Sunset indah di Pantai Losari'
    ],
    rotterdam: [
      'Gerbang Benteng Rotterdam Makassar',
      'Halaman dalam Benteng Rotterdam',
      'Bangunan bersejarah Benteng Rotterdam',
      'Benteng Rotterdam dari sisi timur',
      'Sudut Benteng Rotterdam Makassar',
      'Benteng Fort Rotterdam dari udara',
      'Fort Rotterdam di pusat kota Makassar',
      'Benteng Rotterdam di sore hari',
      'Halaman bersejarah Fort Rotterdam',
      'Gerbang tua Fort Rotterdam (foto arsip)'
    ],
    rammang: [
      'Perahu menyusuri Rammang-Rammang',
      'Lanskap karst Rammang-Rammang',
      'Bukit karst dan sawah Rammang-Rammang',
      'Kawasan karst Rammang-Rammang',
      'Area karst Rammang-Rammang',
      'Obyek wisata Rammang-Rammang',
      'Rakit tradisional di Rammang-Rammang',
      'Pemandangan Rammang-Rammang',
      'Hutan karst Rammang-rammang',
      'Bukit karst Rammang Rammang'
    ],
    toraja: [
      'Rumah tongkonan Kete Kesu Toraja',
      'Deretan tongkonan di Kete Kesu',
      'Ukiran depan tongkonan Toraja',
      'Tongkonan di Kete Kesu',
      'Deretan tongkonan Kete Kesu Toraja',
      'Rumah tongkonan bercat di Palawa',
      'Gua pemakaman Londa',
      'Tebing pemakaman Londa Toraja',
      'Gua liang lahat Londa',
      'Arca tau-tau di Lemo Toraja'
    ],
    bira: [
      'Air jernih Pantai Tanjung Bira',
      'Hamparan pasir putih Tanjung Bira',
      'Berenang di Tanjung Bira',
      'Pantai Bira Sulawesi Selatan',
      'Pesisir barat Pantai Bira',
      'Pesisir timur Pantai Bira',
      'Sunset di Pantai Bira',
      'Matahari terbenam Pantai Bira',
      'Hamparan pasir Tanjung Bira',
      'Perahu tradisional di Tanjung Bira'
    ],
    samalona: [
      'Pulau Samalona dari udara',
      'Pesisir Pulau Samalona',
      'Air jernih di sekitar Pulau Samalona',
      'Pulau Samalona Makassar',
      'Panorama Pulau Samalona',
      'Pesisir Pulau Samalona',
      'Keindahan Pulau Samalona',
      'Snorkeling di Pulau Samalona',
      'Paddle board di Pulau Samalona',
      'Terumbu karang dan biota di Samalona'
    ],
    masjid: [
      'Masjid Raya Makassar',
      'Bagian dalam Masjid Raya Makassar',
      'Menara Masjid Raya Makassar',
      'Masjid Raya Makassar dari luar',
      'Menara Masjid Raya Amirul Mukminin',
      'Lantai dasar Masjid Raya Makassar',
      'Kawasan Masjid Raya Makassar'
    ],
    malino: [
      'Kebun teh di Malino, dataran tinggi Gowa',
      'Air terjun di kawasan Malino',
      'Kebun sayur Malino di pagi hari',
      'Kota Malino dari ketinggian',
      'Air terjun Lembanna Malino',
      'Pedagang markisa khas Malino',
      'Coto Makassar di warung Malino',
      'Monumen bersejarah di Malino',
      'Pemandangan jalan kota Malino',
      'Kopi susu hangat khas Malino'
    ],
    selayar: [
      'Taman Nasional Takabonerate, Kepulauan Selayar',
      'Pulau Tinabo di Taman Nasional Takabonerate',
      'Pemandangan laut Takabonerate dari udara',
      'Perahu nelayan di Pulau Selayar',
      'Desa nelayan Apatana, Selayar',
      'Apatata, ujung selatan Selayar',
      'Penginapan tepi pantai di Selayar',
      'Pantai alami Pulau Pasi, Selayar',
      'Pulau Belangbelang di Takabonerate',
      'Biota laut Taman Nasional Takabonerate'
    ]
  };

  function galeriFor(key, title) {
    var names = GALERI[key] || [];
    return names.map(function (alt, i) {
      return { src: 'assets/wisata/' + key + '-' + (i + 1) + '.jpg', alt: alt, title: title };
    });
  }

  /* ---------- Lightbox Galeri ---------- */
  var lb = document.getElementById('lightbox');
  if (!lb) return;

  var lbImg = document.getElementById('lbImg');
  var lbTitle = document.getElementById('lbTitle');
  var lbCount = document.getElementById('lbCount');

  var gallery = [];
  var idx = 0;

  function render() {
    var item = gallery[idx];
    if (!item) return;
    lbImg.src = item.src;
    lbImg.alt = item.alt || '';
    lbTitle.textContent = item.title || '';
    lbCount.textContent = (idx + 1) + ' / ' + gallery.length;
    if (window.SimpatiI18n && typeof window.SimpatiI18n.refresh === 'function') {
      window.SimpatiI18n.refresh();
    }
  }

  function open(list, start) {
    gallery = list;
    idx = start || 0;
    render();
    lb.classList.add('open');
    lb.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function close() {
    lb.classList.remove('open');
    lb.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  function step(dir) {
    if (gallery.length < 2) return;
    idx = (idx + dir + gallery.length) % gallery.length;
    render();
  }

  function cardGallery(card) {
    var holder = card.querySelector('.dest-gallery');
    if (!holder) return [];
    var key = holder.getAttribute('data-key') || '';
    var title = holder.getAttribute('data-title') || '';
    return galeriFor(key, title);
  }

  // Klik thumbnail
  document.querySelectorAll('.dest-gallery .g-item').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var card = btn.closest('.dest-card');
      if (!card) return;
      open(cardGallery(card), 0);
    });
  });

  // Tombol "Lihat Galeri"
  document.querySelectorAll('[data-open-gallery]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var card = btn.closest('.dest-card');
      if (!card) return;
      open(cardGallery(card), 0);
    });
  });

  // Galeri kuliner: setiap foto asli membuka lightbox pada indeksnya sendiri
  document.querySelectorAll('.kuliner-card').forEach(function (card) {
    var buttons = card.querySelectorAll('.kuliner-main');
    if (!buttons.length) return;

    var photos = [];
    try {
      photos = JSON.parse(card.getAttribute('data-gallery') || '[]');
    } catch (err) {
      photos = [];
    }
    if (!photos.length) return;

    buttons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var start = parseInt(btn.getAttribute('data-start'), 10) || 0;
        if (!photos[start]) start = 0;
        open(photos, start);
      });
    });
  });

  lb.querySelector('.lb-close').addEventListener('click', close);
  lb.querySelector('.lb-prev').addEventListener('click', function (e) { e.stopPropagation(); step(-1); });
  lb.querySelector('.lb-next').addEventListener('click', function (e) { e.stopPropagation(); step(1); });
  lb.addEventListener('click', function (e) { if (e.target === lb) close(); });

  // Sembunyikan tombol navigasi bila hanya 1 foto
  var prevBtn = lb.querySelector('.lb-prev');
  var nextBtn = lb.querySelector('.lb-next');
  var origRender = render;
  render = function () {
    origRender();
    var multi = gallery.length > 1;
    prevBtn.style.display = multi ? '' : 'none';
    nextBtn.style.display = multi ? '' : 'none';
  };

  document.addEventListener('keydown', function (e) {
    if (!lb.classList.contains('open')) return;
    if (e.key === 'Escape') close();
    else if (e.key === 'ArrowLeft') step(-1);
    else if (e.key === 'ArrowRight') step(1);
  });

  // Swipe sederhana di mobile
  var touchX = null;
  lb.addEventListener('touchstart', function (e) {
    touchX = e.changedTouches[0].clientX;
  }, { passive: true });
  lb.addEventListener('touchend', function (e) {
    if (touchX === null) return;
    var dx = e.changedTouches[0].clientX - touchX;
    if (Math.abs(dx) > 50) step(dx < 0 ? 1 : -1);
    touchX = null;
  }, { passive: true });
})();
