/* =========================================================
   CV. SIMPATI TRANS MAKASSAR — Language Switcher (i18n.js)
   Fitur ganti bahasa Indonesia <-> English tanpa reload.
   Cara kerja:
   - Mengganti isi elemen ber-atribut [data-i18n] (kunci -> teks).
   - Mengganti atribut [data-i18n-attr] (mis. placeholder/alt/title).
   - Menyimpan pilihan di localStorage (kunci: "simpati-lang").
   ========================================================= */
(function () {
  "use strict";

  var STORAGE_KEY = "simpati-lang";
  var DEFAULT_LANG = "id";

  /* ---------------- Kamus terjemahan ----------------
     Kunci unik -> { id, en }. Untuk [data-i18n="key"]. */
  var DICT = {
    /* ---- Navbar ---- */
    "nav.home": { id: "Beranda", en: "Home" },
    "nav.about": { id: "Galeri", en: "Gallery" },
    "nav.rental": { id: "Rental Mobil", en: "Car Rental" },
    "nav.event": { id: "Event & Acara", en: "Events" },
    "nav.tour": { id: "Tour & Hotel", en: "Tours & Hotels" },
    "nav.article": { id: "Artikel", en: "Articles" },
    "nav.contact": { id: "Kontak", en: "Contact" },
    "nav.booking": { id: "Booking WA", en: "Book on WA" },

    /* ---- Footer ---- */
    "footer.address": { id: "Alamat", en: "Address" },
    "footer.services": { id: "Layanan", en: "Services" },
    "footer.contactUs": { id: "Hubungi Kami", en: "Contact Us" },
    "footer.rights": {
      id: "CV. Simpati Trans Makassar. All Rights Reserved.",
      en: "CV. Simpati Trans Makassar. All Rights Reserved."
    },
    "footer.tagline": {
      id: "Rental mobil murah di Makassar & tour terpercaya. Armada prima, driver berpengalaman, harga transparan.",
      en: "Affordable car rental in Makassar & trusted tours. Prime fleet, experienced drivers, transparent pricing."
    },
    "footer.acct": { id: "No. rek : 221901000558561", en: "Acct No. : 221901000558561" },
    "footer.acctName": { id: "An. CV. Simpati Trans", en: "A/N CV. Simpati Trans" },

    /* ---- Layanan (footer) ---- */
    "svc.driver": { id: "Rental Mobil + Driver", en: "Car Rental + Driver" },
    "svc.selfdrive": { id: "Rental Lepas Kunci", en: "Self-Drive Rental" },
    "svc.tour": { id: "Paket Wisata & Tour", en: "Tour & Travel Packages" },
    "svc.airport": { id: "Antar Jemput Bandara", en: "Airport Transfer" },
    "svc.hotel": { id: "Rekomendasi Hotel", en: "Hotel Recommendations" },
    "svc.corporate": { id: "Corporate & Event", en: "Corporate & Events" },
    "svc.event": { id: "Event & Acara", en: "Events" },

    /* ---- Tombol umum ---- */
    "btn.book": { id: "Sewa", en: "Rent" },
    "btn.bookWa": { id: "Booking via WhatsApp", en: "Book via WhatsApp" },
    "btn.readMore": { id: "Baca Selengkapnya", en: "Read More" },
    "btn.viewFleet": { id: "Lihat Armada", en: "View Fleet" },
    "btn.viewDetail": { id: "Lihat Detail", en: "View Detail" },
    "btn.viewGallery": { id: "Lihat Galeri", en: "View Gallery" },
    "btn.askPackage": { id: "Tanya Paket", en: "Ask for Package" },
    "btn.allArticles": { id: "Lihat Semua Artikel", en: "See All Articles" },
    "btn.rentNow": { id: "Rent Now", en: "Rent Now" },
    "btn.chatNow": { id: "Chat Langsung", en: "Chat Now" },
    "btn.freeConsult": { id: "Konsultasi Gratis", en: "Free Consultation" },
    "btn.rentCar": { id: "Sewa Mobil", en: "Rent a Car" },
    "btn.share": { id: "Bagikan artikel ini:", en: "Share this article:" },
    "btn.readAlso": { id: "Baca Juga", en: "Read Also" },
    "btn.relatedArticles": { id: "Artikel Terkait", en: "Related Articles" }
  };

  /* ---------------- Kamus frasa (auto) ----------------
     Frasa Indonesia -> Inggris. Dipakai untuk mengganti
     text node utuh yang belum punya [data-i18n]. */
  var PHRASES = {
    "Beranda": "Home",
    "Tentang Kami": "About Us",
    "Rental Mobil": "Car Rental",
    "Event & Acara": "Events",
    "Tour & Hotel": "Tours & Hotels",
    "Artikel": "Articles",
    "Kontak": "Contact",
    "Booking WA": "Book on WA",
    "Hubungi Kami": "Contact Us",
    "Alamat": "Address",
    "Layanan": "Services",
    "Rental Mobil + Driver": "Car Rental + Driver",
    "Rental Lepas Kunci": "Self-Drive Rental",
    "Lepas Kunci": "Self-Drive",
    "Paket Wisata & Tour": "Tour & Travel Packages",
    "Paket Wisata": "Tour Packages",
    "Antar Jemput Bandara": "Airport Transfer",
    "Rekomendasi Hotel": "Hotel Recommendations",
    "Corporate & Event": "Corporate & Events",
    "Sewa": "Rent",
    "Booking via WhatsApp": "Book via WhatsApp",
    "Baca Selengkapnya": "Read More",
    "Lihat Armada": "View Fleet",
    "Lihat Detail": "View Detail",
    "Lihat Galeri": "View Gallery",
    "Tanya Paket": "Ask for Package",
    "Lihat Semua Artikel": "See All Articles",
    "Chat Langsung": "Chat Now",
    "Konsultasi Gratis": "Free Consultation",
    "Sewa Mobil": "Rent a Car",
    "Bagikan artikel ini:": "Share this article:",
    "Baca Juga": "Read Also",
    "Artikel Terkait": "Related Articles",
    "Tips Perjalanan": "Travel Tips",
    "Destinasi Populer": "Popular Destinations",
    "Tahun Pengalaman": "Years of Experience",
    "Rating Pelanggan": "Customer Rating",
    "Pilihan Armada": "Fleet Options",
    "Perjalanan Selesai": "Trips Completed",
    "Puas & Aman": "Satisfied & Safe",
    "Jam Operasional": "Operating Hours",
    "Alamat Kantor": "Office Address",
    "Email Resmi": "Official Email",
    "Rekening Pembayaran": "Payment Account",
    "WhatsApp": "WhatsApp",
    "Telepon": "Phone",
    "Email": "Email",
    "Telephone : 0812 4226 5207": "Phone : 0812 4226 5207",
    "Whatsapp : 0812 4226 5207": "WhatsApp : 0812 4226 5207",
    "Hub : 0812 4226 5207": "Call : 0812 4226 5207",
    "Butuh Sewa Mobil di Makassar?": "Need a Car Rental in Makassar?",
    "Tim CV. Simpati Trans": "The CV. Simpati Trans Team",

    /* ---- Label & judul umum ---- */
    "Layanan Kami": "Our Services",
    "Keunggulan Kami": "Our Advantages",
    "Visi Kami": "Our Vision",
    "Misi Kami": "Our Mission",
    "Kontak Kami": "Contact Us",
    "Kontak Perusahaan": "Company Contact",
    "Armada Tersedia": "Available Fleet",
    "Armada Prima": "Prime Fleet",
    "WISATA SULSEL": "SOUTH SULAWESI TOURS",
    "ARTIKEL & TIPS": "ARTICLES & TIPS",
    "BOOKING WA 24 JAM": "BOOKING WA 24 HOURS",
    "Tour Wisata & Hotel": "Tour & Hotels",
    "Artikel & Tips Perjalanan": "Articles & Travel Tips",
    "Klien & Partner Terpercaya Kami": "Our Trusted Clients & Partners",
    "Kepuasan Pelanggan adalah Prioritas Utama Kami": "Customer Satisfaction is Our Top Priority",
    "Solusi Transportasi & Wisata Terbaik Anda di Makassar": "Your Best Transportation & Travel Solution in Makassar",
    "Butuh Penawaran atau Ada Pertanyaan?": "Need a Quote or Have a Question?",
    "Apa yang Bisa Kami Bantu?": "How Can We Help You?",
    "Cara Sewa Mobil": "How to Rent a Car",
    "Rental Mobil Makassar": "Car Rental Makassar",
    "Tour Wisata": "Tour Packages",
    "Wisata & Tour": "Tours & Travel",
    "Harga Terbaik": "Best Price",
    "Harga transparan": "Transparent pricing",
    "Harga transparan tanpa biaya tersembunyi": "Transparent pricing with no hidden fees",
    "Harga khusus jangka panjang": "Special long-term rates",
    "Driver profesional": "Professional drivers",
    "Kelas Hotel": "Hotel Class",
    "Hotel & Penginapan": "Hotels & Accommodation",
    "Sewa Bulanan": "Monthly Rental",
    "Harian, mingguan & paket bundling": "Daily, weekly & bundled packages",
    "Wisata, luar kota, rombongan": "Tours, out of town, groups",
    "Dinas, wisata, acara keluarga": "Business, tours, family trips",
    "Antar-jemput bandara 24 jam": "24-hour airport transfer",
    "Paket tour keluarga & rombongan": "Family & group tour packages",
    "Kenapa Paket Wisata Bareng Simpati Trans?": "Why Book a Tour Package with Simpati Trans?",
    "Kenapa Pakai Layanan Antar Jemput?": "Why Use Our Airport Transfer?",
    "Kondisi armada siap beroperasi kapanpun dan kemanapun tujuan Anda.": "Our fleet is ready to operate anytime, anywhere you go.",
    "Kenyamanan dan kebersihan adalah prioritas utama layanan kami.": "Comfort and cleanliness are the top priority of our service.",
    "Sewa mobil di CV. Simpati Trans hanya butuh 3 langkah untuk bisa langsung jalan.": "Renting a car at CV. Simpati Trans takes only 3 steps to get you on the road.",
    "Dapatkan layanan terbaik Simpati Trans cukup dari gadget Anda.": "Get the best Simpati Trans service right from your gadget.",
    "Ikuti 7 tips praktis ini supaya perjalanan Anda lancar, aman, dan tetap hemat.": "Follow these 7 practical tips so your trip stays smooth, safe, and affordable.",
    "Syarat, tips memilih, dan alasan lepas kunci bisa jadi pilihan paling hemat.": "Requirements, choosing tips, and why self-drive can be the most economical choice.",
    "Panduan tarif, waktu tempuh, dan tips agar tidak terlambat dari bandara.": "A guide to fares, travel time, and tips so you are never late from the airport.",
    "Beberapa pertanyaan yang sering ditanyakan pelanggan kami.": "Some questions our customers ask most often.",
    "9 destinasi wisata 7 rekomendasi hotel": "9 tourist destinations, 7 hotel recommendations",
    "Bandingkan paket": "Compare packages",
    "Lihat paket": "View package",
    "Hubungi": "Contact",
    "Pesan Sekarang": "Order Now",
    "Pesan": "Order",
    "Kirim": "Send",
    "Kirim Pesan": "Send Message",
    "Nama": "Name",
    "Nama Lengkap": "Full Name",
    "Pesan Anda": "Your Message",
    "Subjek": "Subject",
    "Alamat Lengkap": "Full Address",
    "Senin - Minggu": "Monday - Sunday",
    "Buka di Google Maps": "Open in Google Maps",
    "Google Maps": "Google Maps",
    "Tanya Ketersediaan": "Check Availability",
    "Kalkulasi": "Calculate",
    "Detail": "Detail",
    "Fasilitas": "Facilities",
    "Fasilitas Lengkap": "Complete Facilities",
    "Kapasitas": "Capacity",
    "Mulai dari": "Starting from",
    "per hari": "per day",
    "Hari": "Day",
    "Hari ini": "Today",
    "Artikel Lainnya": "More Articles",
    "Semua Artikel": "All Articles",
    "Kategori": "Category",
    "Tanggal": "Date",
    "Penulis": "Author",
    "Sewa via WhatsApp": "Rent via WhatsApp",
    "Selengkapnya": "More",
    "Butuh Bantuan?": "Need Help?",
    "Rental Mobil Lepas Kunci": "Self-Drive Car Rental",
    "Sewa Mobil Lepas Kunci": "Self-Drive Car Rental",
    "Tour Religi & Kuliner Makassar": "Makassar Religious & Culinary Tour",
    "Wisata pantai & diving": "Beach & diving tours",
    "Hotel Bintang 4 & Convention Center": "4-Star Hotel & Convention Center",
    "/ 12 Jam": "/ 12 Hours",
    "/ 24 Jam": "/ 24 Hours",
    "/ hari": "/ day",
    "/ Hari": "/ Day",
    "12 Jam": "12 Hours",
    "24 Jam": "24 Hours",
    "6 Seat": "6 Seats",
    "Asuransi": "Insurance",
    "BBM": "Fuel",
    "Driver": "Driver",
    "Mobil": "Car",
    "Pilih Bahasa": "Choose Language",

    /* ---- Label tambahan ---- */
    "Promo": "Promo",
    "Terlaris": "Best Seller",
    "Favorite": "Favorite",
    "Premium": "Premium",
    "VIP": "VIP",
    "Semua": "All",
    "Durasi": "Duration",
    "Durasi (Hari)": "Duration (Days)",
    "Lokasi": "Location",
    "Keterangan": "Notes",
    "Aspek": "Aspect",
    "Rute": "Route",
    "Destinasi": "Destination",
    "Keunggulan": "Advantages",
    "Reservasi": "Reservation",
    "Perusahaan Klien": "Client Companies",
    "Pelanggan Puas": "Satisfied Customers",
    "Our Clients": "Our Clients",
    "Testimoni Pelanggan": "Customer Testimonials",
    "Cocok Untuk": "Suitable For",
    "Jarak dari Makassar": "Distance from Makassar",
    "Jarak ke Pantai Losari": "Distance to Losari Beach",
    "Pusat Kota Makassar": "Makassar City Center",
    "Pusat Kebugaran": "Fitness Center",
    "Pusat Kebugaran & Spa": "Fitness Center & Spa",
    "Kolam Renang & Spa": "Swimming Pool & Spa",
    "Full AC": "Full AC",
    "Guide lokal": "Local guide",
    "Snorkeling": "Snorkeling",
    "Nyaman": "Comfortable",
    "Nyaman & Bersih": "Comfortable & Clean",
    "Aman & Terpercaya": "Safe & Trusted",
    "Hemat waktu": "Saves time",
    "Pilihan Terlengkap": "Most Complete Choice",
    "Siap Melayani Perjalanan Anda 24 Jam": "Ready to Serve Your Trip 24 Hours",
    "BOOKING 24 JAM": "BOOKING 24 HOURS",
    "Bintang 4": "4-Star",
    "Sep": "Sep",
    "Agu": "Aug",
    "Okt": "Oct",
    "Jan": "Jan",
    "Feb": "Feb",
    "Mar": "Mar",
    "Apr": "Apr",
    "Mei": "May",
    "Jun": "Jun",
    "Jul": "Jul",
    "Nov": "Nov",
    "Des": "Dec"
  };

  /* ---------------- Kamus atribut (auto) ----------------
     Nilai atribut Indonesia -> Inggris. Dipakai untuk
     [placeholder], [alt], [title], [aria-label]. */
  var ATTR_ATTRS = ["placeholder", "alt", "title", "aria-label"];
  var ATTR_PHRASES = {
    "Pilih bahasa / Language": "Choose language / Language",
    "Bahasa Indonesia": "Indonesian",
    "English": "English",
    "Menu": "Menu",
    "Bagikan ke WhatsApp": "Share to WhatsApp",
    "Bagikan ke Facebook": "Share to Facebook",
    "Salin tautan": "Copy link",
    "Bank BRI": "Bank BRI",
    "WhatsApp": "WhatsApp",
    "Ke atas": "Back to top",
    "Cari artikel. (mis. Toraja, lepas kunci, bandara)": "Search articles. (e.g. Toraja, self-drive, airport)",
    "Cari artikel": "Search articles",
    "Instagram": "Instagram",
    "Facebook": "Facebook",
    "X": "X",
    "YouTube": "YouTube",
    "TikTok": "TikTok",
    "Sebelumnya": "Previous",
    "Berikutnya": "Next",
    "Foto sebelumnya": "Previous photo",
    "Foto berikutnya": "Next photo",
    "Tutup galeri": "Close gallery",
    "Galeri foto destinasi": "Destination photo gallery",
    "Contoh: Andi Pratama": "Example: John Doe",
    "Contoh: 0812xxxxxxx": "Example: 0812xxxxxxx",
    "Contoh: 12, 24": "Example: 12, 24",
    "Ceritakan kebutuhan perjalanan Anda - rute, jumlah penumpang, durasi, dsb.": "Tell us your travel needs - route, number of passengers, duration, etc.",
    "Cari nama mobil... (Avanza, Innova, HiAce)": "Search car name... (Avanza, Innova, HiAce)",
    "Peta lokasi kantor CV. Simpati Trans Makassar": "Office location map of CV. Simpati Trans Makassar",
    "Lihat rating & ulasan di Google Maps": "View rating & reviews on Google Maps",
    "Peta lokasi CLARO Makassar": "Location map of CLARO Makassar",
    "Peta lokasi ASTON Makassar": "Location map of ASTON Makassar",
    "Peta lokasi Hotel Santika Makassar": "Location map of Hotel Santika Makassar",
    "Peta lokasi Gammara Hotel Makassar": "Location map of Gammara Hotel Makassar",
    "Peta lokasi Best Western Plus Makassar Beach": "Location map of Best Western Plus Makassar Beach",
    "Peta lokasi Novotel Makassar Grand Shayla": "Location map of Novotel Makassar Grand Shayla",
    "Peta lokasi d'primahotel Pattimura Makassar": "Location map of d'primahotel Pattimura Makassar",
    "CV. Simpati Trans": "CV. Simpati Trans",
    "CV. Simpati Trans Makassar": "CV. Simpati Trans Makassar",
    "Banner Simpati Trans - destinasi unggulan & armada": "Simpati Trans banner - featured destinations & fleet",
    "Banner Simpati Trans - jembatan, patung & pantai": "Simpati Trans banner - bridge, statue & beach",
    "Banner Simpati Trans - gereja, goa & pantai": "Simpati Trans banner - church, cave & beach",
    "Promo rental mobil & tour CV. Simpati Trans Makassar": "Car rental & tour promo CV. Simpati Trans Makassar",
    "Logo klien CV. Simpati Trans": "CV. Simpati Trans client logo",
    "Pemandangan Tana Toraja - destinasi unggulan Simpati Trans": "Tana Toraja scenery - a featured destination of Simpati Trans",
    "Kawasan Pantai Losari Makassar": "Losari Beach area, Makassar",
    "Gerbang Benteng Rotterdam Makassar": "Rotterdam Fort gate, Makassar",
    "Perahu menyusuri Rammang-Rammang": "Boat along Rammang-Rammang",
    "Rumah tongkonan Kete Kesu Toraja": "Tongkonan house of Kete Kesu, Toraja",
    "Air jernih Pantai Tanjung Bira": "Clear water of Tanjung Bira Beach",
    "Pulau Samalona dari udara": "Samalona Island from above",
    "Masjid Raya Makassar": "Makassar Grand Mosque",
    "Kebun teh di Malino, dataran tinggi Gowa": "Tea plantation in Malino, Gowa highlands",
    "Taman Nasional Takabonerate, Kepulauan Selayar": "Takabonerate National Park, Selayar Islands",
    "Kolam renang ASTON Makassar Hotel & Convention Center": "Swimming pool of ASTON Makassar Hotel & Convention Center",
    "Pantai Losari": "Losari Beach",
    "Benteng Rotterdam": "Rotterdam Fort",
    "Rammang-Rammang": "Rammang-Rammang",
    "Tana Toraja": "Tana Toraja",
    "Tanjung Bira": "Tanjung Bira",
    "Pulau Samalona": "Samalona Island",
    "Wisata Religi & Kuliner Makassar": "Makassar Religious & Culinary Tour",
    "Malino Highlands": "Malino Highlands",
    "Pulau Selayar": "Selayar Island"
  };

  function translateAttr(val) {
    if (val == null) return val;
    var trimmed = val.trim();
    var hit = ATTR_PHRASES[trimmed];
    if (hit == null && ATTR_NORM_INDEX == null) {
      ATTR_NORM_INDEX = {};
      for (var k in ATTR_PHRASES) {
        var nk = normKey(k);
        if (!(nk in ATTR_NORM_INDEX)) ATTR_NORM_INDEX[nk] = ATTR_PHRASES[k];
      }
    }
    if (hit == null && ATTR_NORM_INDEX != null) hit = ATTR_NORM_INDEX[normKey(trimmed)];
    return hit != null ? val.replace(trimmed, hit) : val;
  }
  var ATTR_NORM_INDEX = null;

  /* ---------------- Kamus eksternal ----------------
     js/i18n-dict.js mendaftarkan terjemahan tambahan lewat
     window.__SIMPA­TI_I18N_EXTRA = { phrases: {...}, attrs: {...} }.
     Di-merge ke kamus di atas agar i18n.js tetap ringkas. */
  (function mergeExtra() {
    var ex = window.__SIMPATI_I18N_EXTRA;
    if (!ex) return;
    if (ex.phrases) { for (var k in ex.phrases) if (!(k in PHRASES)) PHRASES[k] = ex.phrases[k]; }
    if (ex.attrs) { for (var a in ex.attrs) if (!(a in ATTR_PHRASES)) ATTR_PHRASES[a] = ex.attrs[a]; }
  })();

  var currentLang = DEFAULT_LANG;

  function getStored() {
    try { return localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
  }
  function setStored(lang) {
    try { localStorage.setItem(STORAGE_KEY, lang); } catch (e) {}
  }
  function setCookie(lang) {
    try {
      document.cookie = "simpati_lang=" + encodeURIComponent(lang) + ";path=/;max-age=31536000;SameSite=Lax";
    } catch (e) {}
  }
  function clearGoogleCookie() {
    try {
      document.cookie = "googtrans=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT";
      document.cookie = "googtrans=;path=/;domain=" + location.hostname + ";expires=Thu, 01 Jan 1970 00:00:00 GMT";
    } catch (e) {}
  }

  /* --- Terjemahkan atribut (placeholder/alt/title/aria-label) --- */
  function applyAttrs(lang) {
    var els = document.querySelectorAll("[placeholder], [alt], [title], [aria-label]");
    Array.prototype.forEach.call(els, function (el) {
      ATTR_ATTRS.forEach(function (a) {
        if (!el.hasAttribute(a)) return;
        if (!el.__i18nAttrOrig) el.__i18nAttrOrig = {};
        if (el.__i18nAttrOrig[a] == null) el.__i18nAttrOrig[a] = el.getAttribute(a);
        var orig = el.__i18nAttrOrig[a];
        el.setAttribute(a, lang === "en" ? translateAttr(orig) : orig);
      });
    });
  }

  /* --- Terapkan DICT ke elemen ber-[data-i18n] --- */
  function applyDataI18n(lang) {
    document.querySelectorAll("[data-i18n]").forEach(function (el) {
      if (el.__i18nOrig == null) el.__i18nOrig = el.textContent;
      var key = el.getAttribute("data-i18n");
      if (DICT[key]) el.textContent = (lang === "en" && DICT[key].en != null) ? DICT[key].en : el.__i18nOrig;
    });
    document.querySelectorAll("[data-i18n-attr]").forEach(function (el) {
      // format: data-i18n-attr="placeholder:key,alt:key2"
      el.getAttribute("data-i18n-attr").split(",").forEach(function (pair) {
        var parts = pair.split(":");
        if (parts.length !== 2) return;
        var attr = parts[0].trim(), key = parts[1].trim();
        if (!DICT[key]) return;
        if (!el.__i18nAttrOrig) el.__i18nAttrOrig = {};
        if (el.__i18nAttrOrig[attr] == null) el.__i18nAttrOrig[attr] = el.getAttribute(attr);
        el.setAttribute(attr, (lang === "en" && DICT[key].en != null) ? DICT[key].en : el.__i18nAttrOrig[attr]);
      });
    });
  }

  /* --- Normalisasi untuk pencocokan: seragamkan dashes, kutip, spasi --- */
  function normKey(s) {
    return s
      .replace(/[\u2010-\u2015\u2212\uFE58\uFE63\uFF0D]/g, "-") // semua jenis dash -> -
      .replace(/[\u2018\u2019\u201A\u201B\u2032\uFF07]/g, "'")  // kutip tunggal
      .replace(/[\u201C\u201D\u201E\u201F\u2033\uFF02]/g, '"')  // kutip ganda
      .replace(/[\u00A0\u2007\u202F\u2009\u200A\u2002\u2003]/g, " ") // spasi khusus
      .replace(/\s+/g, " ")
      .trim();
  }

  /* Indeks ternormalisasi: normKey(frasa ID) -> terjemahan EN */
  var NORM_INDEX = null;
  function buildNormIndex() {
    NORM_INDEX = {};
    for (var k in PHRASES) {
      var nk = normKey(k);
      if (!(nk in NORM_INDEX)) NORM_INDEX[nk] = PHRASES[k];
    }
  }

  /* Cari terjemahan: coba persis dulu, lalu via normalisasi. */
  function lookupPhrase(trimmed) {
    if (PHRASES[trimmed] != null) return PHRASES[trimmed];
    if (NORM_INDEX == null) buildNormIndex();
    var nk = normKey(trimmed);
    return NORM_INDEX[nk] != null ? NORM_INDEX[nk] : null;
  }

  /* --- Navbar: terjemahan tetap & seragam ---
     Google Translate sering menerjemahkan menu secara tidak konsisten
     ("Home page", "Events & Events"). Menu memakai kamus sendiri dan
     ditandai notranslate agar tidak diterjemahkan ulang oleh widget. */
  function applyNavbar(lang) {
    var nav = document.querySelector(".nav-menu");
    if (nav) {
      if (lang === "en") {
        nav.classList.add("notranslate");
        nav.setAttribute("translate", "no");
      } else {
        nav.classList.remove("notranslate");
        nav.removeAttribute("translate");
      }
    }
    var links = document.querySelectorAll(".nav-menu a");
    Array.prototype.forEach.call(links, function (el) {
      if (el.__i18nNavOrig == null) el.__i18nNavOrig = el.textContent.trim();
      if (lang !== "en") {
        el.textContent = el.__i18nNavOrig;
        return;
      }
      var hit = lookupPhrase(el.__i18nNavOrig);
      el.textContent = hit != null ? hit : el.__i18nNavOrig;
    });
  }

  /* --- Ganti frasa pada seluruh text node (tanpa merusak tag) ---
     Nilai asli tiap text node disimpan agar bisa dikembalikan ke ID. */
  function applyPhrases(lang) {
    var walker = document.createTreeWalker(
      document.body,
      NodeFilter.SHOW_TEXT,
      {
        acceptNode: function (node) {
          if (!node.nodeValue || !node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
          var p = node.parentNode;
          if (!p) return NodeFilter.FILTER_REJECT;
          var tag = p.nodeName;
          if (tag === "SCRIPT" || tag === "STYLE" || tag === "NOSCRIPT") return NodeFilter.FILTER_REJECT;
          return NodeFilter.FILTER_ACCEPT;
        }
      },
      false
    );
    var node;
    while ((node = walker.nextNode())) {
      // Simpan teks asli sekali saja (saat pertama diproses).
      if (node.__i18nOrig == null) node.__i18nOrig = node.nodeValue;
      var raw = node.__i18nOrig;
      var trimmed = raw.trim();
      if (lang === "en") {
        var hit = lookupPhrase(trimmed);
        node.nodeValue = hit != null ? raw.replace(trimmed, hit) : raw;
      } else {
        node.nodeValue = raw;
      }
    }
  }

  /* --- Atur status tombol pil --- */
  function updateToggle(lang) {
    document.querySelectorAll(".lang-switch").forEach(function (box) {
      box.querySelectorAll("[data-lang]").forEach(function (b) {
        b.classList.toggle("active", b.getAttribute("data-lang") === lang);
        b.setAttribute("aria-pressed", b.getAttribute("data-lang") === lang ? "true" : "false");
      });
    });
    document.documentElement.setAttribute("lang", lang);
  }

  /* =========================================================
     MODE TERJEMAHAN OTOMATIS
     - widget : Google Translate Widget, tanpa API key. Seluruh
                konten (termasuk artikel/konten admin baru) ikut
                diterjemahkan di browser pengunjung.
     - off    : hanya kamus statis lama yang dipakai.
     ========================================================= */
  var widgetState = {
    started: false,
    ready: false,
    failed: false,
    polling: false,
    timer: null,
    refreshTimer: null
  };

  function applyDictionary(lang) {
    applyDataI18n(lang);
    applyPhrases(lang);
    applyAttrs(lang);
  }

  function injectWidgetStyle() {
    if (document.getElementById("simpati-translate-style")) return;
    var style = document.createElement("style");
    style.id = "simpati-translate-style";
    style.textContent = [
      "#google_translate_element{position:absolute!important;left:-9999px!important;top:0!important;width:1px;height:1px;overflow:hidden!important}",
      "iframe.goog-te-banner-frame,.goog-te-banner-frame.skiptranslate,.goog-te-banner-frame{display:none!important}",
      "body > iframe.skiptranslate,#\\:1\\.container{display:none!important;height:0!important;visibility:hidden!important}",
      "body{top:0!important}",
      ".goog-tooltip,.goog-tooltip:hover,#goog-gt-tt{display:none!important}",
      ".goog-text-highlight{background:transparent!important;box-shadow:none!important}"
    ].join("");
    document.head.appendChild(style);
  }

  /* Jika widget gagal dimuat, kamus statis tetap membuat UI berbahasa
     Inggris. Konten dari database dibiarkan tampil apa adanya. */
  function widgetFallback() {
    if (widgetState.ready) return;
    widgetState.failed = true;
    if (widgetState.timer) {
      clearTimeout(widgetState.timer);
      widgetState.timer = null;
    }
    document.documentElement.classList.add("simpati-translate-fallback");
    applyDictionary("en");
  }

  function widgetTranslate() {
    var combo = document.querySelector(".goog-te-combo");
    if (!combo) return false;

    // Tunggu sampai opsi English benar-benar tersedia.
    var hasEnglish = false;
    for (var i = 0; i < combo.options.length; i++) {
      if (combo.options[i].value === "en") { hasEnglish = true; break; }
    }
    if (!hasEnglish) return false;

    widgetState.ready = true;
    widgetState.failed = false;
    if (widgetState.timer) {
      clearTimeout(widgetState.timer);
      widgetState.timer = null;
    }
    document.documentElement.classList.remove("simpati-translate-fallback");
    document.documentElement.classList.add("simpati-translate-ready");
    combo.value = "en";
    combo.dispatchEvent(new Event("change", { bubbles: true }));
    return true;
  }

  function widgetWait(attempt) {
    if (widgetState.ready) return;
    // Tetap dicoba walau fallback sudah aktif: widget bisa saja baru
    // selesai dimuat setelah batas waktu (koneksi lambat).
    if (widgetTranslate()) return;
    if (attempt >= 40) {
      if (!widgetState.failed) widgetFallback();
      return;
    }
    widgetState.polling = true;
    setTimeout(function () {
      widgetState.polling = false;
      widgetWait(attempt + 1);
    }, 250);
  }

  /* Dipakai setelah ada konten yang dirender ulang oleh JavaScript.
     Di-debounce agar beberapa pembaruan beruntun hanya memicu satu
     penerjemahan ulang. */
  function widgetRefresh() {
    if (currentLang !== "en" || !widgetState.started) return;
    if (widgetState.refreshTimer) clearTimeout(widgetState.refreshTimer);
    widgetState.refreshTimer = setTimeout(function () {
      widgetState.refreshTimer = null;
      if (currentLang !== "en" || !widgetState.started) return;
      if (widgetState.ready) {
        widgetTranslate();
      } else if (!widgetState.polling) {
        widgetWait(0);
      }
    }, 250);
  }

  function initWidgetTranslation() {
    if (widgetState.started) return;
    widgetState.started = true;
    injectWidgetStyle();
    clearGoogleCookie();

    var host = document.createElement("div");
    host.id = "google_translate_element";
    host.setAttribute("aria-hidden", "true");
    document.body.appendChild(host);

    window.googleTranslateElementInit = function () {
      try {
        new window.google.translate.TranslateElement({
          pageLanguage: "id",
          includedLanguages: "en",
          autoDisplay: false,
          multilanguage: false
        }, "google_translate_element");
      } catch (err) {
        widgetFallback();
        return;
      }
      widgetWait(0);
    };

    var script = document.createElement("script");
    script.src = "https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit";
    script.async = true;
    script.onerror = widgetFallback;
    document.body.appendChild(script);

    widgetState.timer = setTimeout(function () {
      if (!widgetState.ready) widgetFallback();
    }, 10000);
  }

  /* Pindah bahasa lewat URL agar konten server & status tombol konsisten.
     Halaman dimuat ulang; pilihan disimpan di cookie + localStorage. */
  function goToLang(lang) {
    lang = lang === "en" ? "en" : "id";
    if (lang === currentLang) {
      if (lang === "en") widgetRefresh();
      return;
    }
    setStored(lang);
    setCookie(lang);
    var url = new URL(window.location.href);
    if (lang === "en") url.searchParams.set("lang", "en");
    else url.searchParams.delete("lang");
    window.location.assign(url.toString());
  }

  function init() {
    var pageLang = (document.documentElement.getAttribute("lang") || "").toLowerCase() === "en" ? "en" : "id";
    var mode = document.documentElement.getAttribute("data-translation-mode") || "widget";

    currentLang = pageLang;
    setStored(pageLang);
    setCookie(pageLang);
    updateToggle(pageLang);

    if (pageLang === "en") {
      // Navbar selalu memakai kamus agar terjemahannya konsisten,
      // lalu ditandai notranslate sebelum widget dimuat.
      applyNavbar("en");
      if (mode === "widget") initWidgetTranslation();
      else applyDictionary("en");
    } else {
      // Pastikan cookie Google Translate tidak membuat halaman ID ikut
      // diterjemahkan saat pengunjung kembali.
      clearGoogleCookie();
    }

    document.querySelectorAll(".lang-switch [data-lang]").forEach(function (b) {
      b.addEventListener("click", function (e) {
        e.preventDefault();
        goToLang(b.getAttribute("data-lang"));
      });
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }

  window.SimpatiI18n = {
    setLang: goToLang,
    refresh: widgetRefresh,
    getLang: function () { return currentLang; }
  };
})();