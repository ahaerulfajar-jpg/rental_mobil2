<?php
/**
 * Seed 8 artikel pilar SEO nasional CV. Simpati Trans.
 *
 * Jalankan: C:\xampp\php\php.exe tools\seed-seo-articles.php
 * Aman dijalankan ulang: artikel dengan slug yang sama dilewati.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip seed hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

$articles = [
    [
        'category' => 'lepas-kunci',
        'slug' => 'panduan-sewa-mobil-lepas-kunci-perjalanan-jauh',
        'title' => 'Panduan Sewa Mobil Lepas Kunci untuk Perjalanan Jauh',
        'meta_title' => 'Sewa Mobil Lepas Kunci: Panduan Perjalanan Jauh',
        'meta_description' => 'Panduan sewa mobil lepas kunci untuk perjalanan jauh: syarat, tips pemeriksaan armada, estimasi biaya, dan cara booking aman.',
        'focus_keyword' => 'sewa mobil lepas kunci perjalanan jauh',
        'content' => <<<'HTML'
<p>Perjalanan jauh terasa lebih bebas ketika Anda bisa mengatur sendiri berangkat, berhenti, dan pulang. Karena itu, <strong>sewa mobil lepas kunci</strong> menjadi pilihan banyak wisatawan. Kunci kepuasannya ada pada persiapan yang matang, bukan sekadar harga termurah.</p>

<h2>Mengapa memilih lepas kunci untuk perjalanan jauh?</h2>
<p>Dengan lepas kunci, Anda tidak bergantung pada jadwal driver dan bisa menyesuaikan itinerary di jalan. Opsi ini cocok untuk perjalanan antarkota, liburan keluarga, dan perjalanan bisnis yang butuh fleksibilitas. Jika Anda belum pernah menyetir di luar kota, pertimbangkan juga <a href="rental.php">paket dengan driver</a> untuk perjalanan pertama.</p>

<h2>Syarat sewa mobil lepas kunci</h2>
<p>Umumnya penyedia rental meminta KTP dan SIM yang masih berlaku, usia minimal tertentu, serta kartu kredit atau deposit sebagai jaminan. Pastikan nama pada SIM dan KTP sama, lalu tanyakan kebijakan deposit sejak awal agar tidak ada kejutan saat pengambilan mobil. Panduan lebih lengkap ada di artikel <a href="artikel-detail.php?slug=sewa-mobil-lepas-kunci">syarat sewa mobil lepas kunci</a>.</p>

<h2>Pemeriksaan armada sebelum berangkat</h2>
<ul>
  <li>Foto seluruh body mobil dari berbagai sudut sebagai bukti kondisi awal.</li>
  <li>Cek ban, wiper, lampu, dan tingkat oli atau cairan yang terlihat.</li>
  <li>Nyalakan AC dan pastikan pendinginan bekerja sebelum meninggalkan lokasi rental.</li>
  <li>Cek dokumen kendaraan, asuransi, dan nomor darurat yang bisa dihubungi.</li>
</ul>

<h2>Tips perjalanan jauh agar aman</h2>
<p>Istirahat setiap 2–3 jam, hindari menyetir setelah makan besar, dan siapkan rute alternatif bila ada penutupan jalan. Untuk perjalanan panjang di Sulawesi Selatan, baca juga <a href="artikel-detail.php?slug=tips-sewa-mobil">tips sewa mobil pertama kali</a> dan sesuaikan pilihan armada dengan medan yang akan dilalui.</p>

<h2>Estimasi biaya dan cara booking</h2>
<p>Biaya sewa biasanya bergantung pada durasi, tipe mobil, dan apakah mobil dikembalikan di lokasi yang sama. Bandingkan beberapa penawaran, lalu pastikan harga sudah mencakup asuransi, BBM, dan biaya pengemudi bila ada. Anda bisa melihat pilihan armada di halaman <a href="rental.php">rental mobil</a> atau menghubungi tim melalui <a href="kontak.php">halaman kontak</a> untuk penawaran tertulis.</p>

<h2>Pertanyaan Umum</h2>
<h3>Apakah SIM A cukup untuk sewa mobil lepas kunci?</h3>
<p>Untuk mobil penumpang umumnya SIM A masih berlaku digunakan, tetapi kebijakan tiap penyedia bisa berbeda. Selalu konfirmasikan jenis SIM yang diterima sebelum membayar.</p>
<h3>Berapa besar deposit yang biasanya diminta?</h3>
<p>Deposit berbeda-beda sesuai tipe mobil dan durasi sewa. Nilainya biasanya dikembalikan setelah mobil diperiksa dan dinyatakan tidak ada kerusakan baru.</p>
<h3>Apakah BBM termasuk dalam harga sewa?</h3>
<p>Tergantung paket. Ada yang menyertakan BBM untuk area tertentu dan ada pula yang mengembalikan mobil dengan kondisi BBM sama seperti saat pengambilan. Pastikan detail ini tertulis sebelum berangkat.</p>
HTML,
    ],
    [
        'category' => 'paket-wisata',
        'slug' => 'rute-makassar-toraja-waktu-biaya-tips',
        'title' => 'Rute Makassar–Toraja: Waktu, Biaya, dan Tips Perjalanan',
        'meta_title' => 'Rute Makassar Toraja: Waktu, Biaya & Tips',
        'meta_description' => 'Rute Makassar–Toraja lengkap: estimasi waktu tempuh, jalur terbaik, biaya tol dan BBM, serta tips sewa mobil untuk perjalanan aman.',
        'focus_keyword' => 'rute Makassar Toraja',
        'content' => <<<'HTML'
<p>Makassar ke Tana Toraja adalah salah satu perjalanan darat paling populer di Sulawesi Selatan. Selain panorama yang berubah dari kota ke pegunungan, rute ini menyimpan banyak titik menarik yang sayang untuk dilewatkan.</p>

<h2>Jalur dan estimasi waktu tempuh</h2>
<p>Rute umum ditempuh melalui jalur Makassar – Bulukumba/Soppeng – Enrekang – Rantepao. Lama perjalanan sangat bergantung pada kondisi jalan dan frekuensi istirahat, jadi siapkan waktu lebih dari sekadar estimasi jarak. Berangkat pagi membantu Anda tiba sebelum matahari terbenam dan menikmati udara pegunungan.</p>

<h2>Estimasi biaya perjalanan</h2>
<p>Anggaran yang perlu disiapkan meliputi sewa kendaraan, BBM, tol, parkir, penginapan, tiket objek wisata, dan makan. Untuk perjalanan rombongan, biaya per orang biasanya lebih efisien dengan satu mobil besar atau <a href="rental.php">armada dengan driver</a>. Sebagai gambaran awal, baca juga artikel <a href="artikel-detail.php?slug=estimasi-biaya-tour-sulawesi-selatan">estimasi biaya tour Sulawesi Selatan</a>.</p>

<h2>Itinerary singkat 3 hari 2 malam</h2>
<ul>
  <li><strong>Hari 1:</strong> Makassar – Enrekang – Rantepao, dengan berhenti di titik panorama dan mencicipi kuliner lokal.</li>
  <li><strong>Hari 2:</strong> Wisata Toraja: Londa, Kete Kesu, dan desa adat lainnya.</li>
  <li><strong>Hari 3:</strong> Pasar Rantepao, return ke Makassar dengan istirahat cukup di jalan.</li>
</ul>

<h2>Tips menyetir rute Toraja</h2>
<p>Kondisi jalan bisa menanjak dan menyempit di beberapa bagian. Pastikan rem dan ban dalam kondisi baik, bawa air minum, dan hindari perjalanan malam di ruas yang belum familiar. Jika ragu, gunakan jasa driver berpengalaman yang tersedia di <a href="rental.php">layanan rental mobil</a>.</p>

<h2>Pertanyaan Umum</h2>
<h3>Berapa lama perjalanan Makassar ke Toraja?</h3>
<p>Waktu tempuh dipengaruhi kondisi jalan, cuaca, dan jumlah istirahat. Perencanaan yang aman memberi ruang lebih lapang dari sekadar hitungan jarak.</p>
<h3>Apakah perlu mobil khusus untuk ke Toraja?</h3>
<p>Mobil penumpang biasa umumnya mencukupi untuk rute utama. Untuk rombongan besar atauakses ke desa yang lebih dalam, pilih armada yang lebih bertenaga dan konsultasikan medannya.</p>
<h3>Kapan waktu terbaik berkunjung?</h3>
<p>Musim kemarau biasanya lebih nyaman untuk perjalanan darat, tetapi Toraja punya daya tarik tersendiri di setiap musim. Cek cuaca dan kondisi jalan sebelum berangkat.</p>
HTML,
    ],
    [
        'category' => 'paket-wisata',
        'slug' => 'itinerary-tanjung-bira-2-hari-dari-makassar',
        'title' => 'Itinerary Tanjung Bira 2 Hari dari Makassar',
        'meta_title' => 'Itinerary Tanjung Bira 2 Hari dari Makassar',
        'meta_description' => 'Itinerary Tanjung Bira 2 hari dari Makassar: rute, waktu tempuh, titik foto, kuliner, dan tips sewa mobil agar liburan lebih praktis.',
        'focus_keyword' => 'itinerary Tanjung Bira 2 hari',
        'content' => <<<'HTML'
<p>Pasir putih dan air laut yang jernih membuat Tanjung Bira menjadi tujuan favorit untuk liburan singkat dari Makassar. Dengan itinerary 2 hari 1 malam, Anda sudah cukup menikmati pantai, kuliner, dan beberapa titik foto ikonik.</p>

<h2>Hari pertama: Makassar menuju Bira</h2>
<p>Berangkat lebih awal agar perjalanan terasa santai. Di sepanjang jalur Bulukumba, Anda bisa berhenti untuk makan siang dan mengisi BBM. Sesampainya di Bira, pilih penginapan yang dekat pantai agar bisa menikmati senja tanpa terburu-buru.</p>

<h2>Hari kedua: pantai, foto, dan pulang</h2>
<p>Manfaatkan pagi hari untuk berenang atau berjalan di pasir sebelum cuaca terlalu panas. Kunjungi titik foto populer, lalu siapkan waktu untuk kembali ke Makassar dengan istirahat di tengah jalan. Rencana ini bisa disesuaikan bila Anda ingin menambahkan kunjungan ke <a href="tour.php">destinasi wisata lain di Sulawesi Selatan</a>.</p>

<h2>Tips transportasi dan packing</h2>
<ul>
  <li>Sewa kendaraan yang nyaman untuk perjalanan darat dan menyimpan perlengkapan pantai.</li>
  <li>Bawa sunscreen, topi, kacamata hitam, dan pakaian ganti.</li>
  <li>Siapkan uang tunai kecil untuk parkir, makan, dan aktivitas di pantai.</li>
  <li>Lihat dokumentasi perjalanan di halaman <a href="galeri.php">galeri wisatawan</a> sebagai referensi.</li>
</ul>

<h2>Kuliner yang bisa dicoba</h2>
<p>Di sekitar Bulukumba dan Bira, Anda bisa menemukan hidangan laut segar serta kuliner khas Sulawesi Selatan. Untuk referensi lebih luas, baca panduan <a href="artikel-detail.php?slug=kuliner-legendaris-makassar-panduan-wisata">kuliner legendaris Makassar</a>.</p>

<h2>Pertanyaan Umum</h2>
<h3>Apakah Tanjung Bira cocok untuk liburan keluarga?</h3>
<p>Ya. Pantainya relatif landai dan banyak penginapan yang menyediakan fasilitas keluarga. Pastikan tetap mengawasi anak-anak saat berada di air.</p>
<h3>Berapa hari ideal untuk ke Tanjung Bira?</h3>
<p>Dua hari satu malam sudah cukup untuk perjalanan singkat. Jika ingin lebih santai dan menambahkan destinasi sekitar, siapkan tiga hari dua malam.</p>
<h3>Apakah perlu sewa mobil atau bisa ikut tour?</h3>
<p>Keduanya bisa. Sewa mobil memberi fleksibilitas, sementara paket tour lebih praktis karena transportasi dan itinerary sudah diatur. Bandingkan kebutuhan rombongan Anda di halaman <a href="tour.php">paket wisata</a>.</p>
HTML,
    ],
    [
        'category' => 'tips-perjalanan',
        'slug' => 'kuliner-legendaris-makassar-panduan-wisata',
        'title' => 'Kuliner Legendaris Makassar: Panduan Wisata Kuliner',
        'meta_title' => 'Kuliner Legendaris Makassar: Panduan Lengkap',
        'meta_description' => 'Panduan kuliner legendaris Makassar: Coto Makassar, Pallubasa, Konro, Pisang Epe, hingga Es PalluButung beserta tips memilih tempat.',
        'focus_keyword' => 'kuliner legendaris Makassar',
        'content' => <<<'HTML'
<p>Makassar bukan hanya kota pelabuhan dan pintu masuk wisata Sulawesi Selatan. Kota ini juga surga kuliner dengan cita rasa kuat, rempah melimpah, dan hidangan yang sudah diwariskan turun-temurun.</p>

<h2>Coto Makassar dan Pallubasa</h2>
<p>Coto Makassar adalah sup daging khas dengan kuah kaya rempah, biasanya dinikmati dengan ketupat. Pallubasa punya kesan yang mirip namun dengan olahan daging dan bumbu yang berbeda. Keduanya cocok dijadikan sarapan atau makan siang sebelum menjelajah kota.</p>

<h2>Konro, Sop Saudara, dan Pisang Epe</h2>
<p>Konro dikenal dengan kuah gelap dan rempah yang dalam. Sop Saudara menawarkan versi sup yang ringan namun tetap berbumbu. Untuk pencuci mulut, Pisang Epe dengan taburan gula aren dan kelapa adalah pilihan klasik yang mudah ditemukan di kawasan pantai.</p>

<h2>Es PalluButung dan minuman lokal lain</h2>
<p>Es PalluButung perpaduan pisang, jelly, dan kuah manis yang menyegarkan. Saat cuaca panas, minuman ini menjadi pelengkap yang pas setelah makan berat. Cari tempat yang ramai pengunjung lokal sebagai pertimbangan kualitas.</p>

<h2>Tips wisata kuliner di Makassar</h2>
<ul>
  <li>Datang di luar jam makan siang bila ingin antrean lebih pendek.</li>
  <li>Tanya porsi dan harga sebelum memesan, terutama untuk hidangan berbobot.</li>
  <li>Gunakan transportasi yang mudah berpindah antarwarung, misalnya dengan <a href="rental.php">sewa mobil harian</a>.</li>
  <li>Gabungkan kuliner dengan kunjungan ke objek wisata di halaman <a href="tour.php#kuliner">tour dan kuliner</a>.</li>
</ul>

<h2>Pertanyaan Umum</h2>
<h3>Mana yang harus dicoba pertama kali di Makassar?</h3>
<p>Coto Makassar atau Pallubasa adalah pilihan aman untuk pengenalan awal. Setelah itu, lanjutkan ke Konro dan Pisang Epe untuk variasi rasa.</p>
<h3>Apakah kuliner Makassar cocok untuk anak-anak?</h3>
<p>Banyak hidangan bisa disesuaikan tingkat pedasnya. Sebelum memesan, tanyakan level bumbu dan minta versi ringan bila perlu.</p>
<h3>Berapa waktu yang ideal untuk wisata kuliner di Makassar?</h3>
<p>Satu hari penuh cukup untuk mencicipi beberapa hidangan ikonik. Jika ingin menyusuri lebih banyak warung legendaris, siapkan dua hari dan bagi wilayah kunjungannya.</p>
HTML,
    ],
    [
        'category' => 'paket-wisata',
        'slug' => 'estimasi-biaya-tour-sulawesi-selatan',
        'title' => 'Estimasi Biaya Tour Sulawesi Selatan: Toraja, Bira, Rammang-Rammang',
        'meta_title' => 'Biaya Tour Sulawesi Selatan: Toraja & Bira',
        'meta_description' => 'Estimasi biaya tour Sulawesi Selatan untuk Toraja, Tanjung Bira, dan Rammang-Rammang: transportasi, penginapan, tiket, dan makan.',
        'focus_keyword' => 'biaya tour Sulawesi Selatan',
        'content' => <<<'HTML'
<p>Menyusun anggaran adalah langkah pertama sebelum berangkat. Biaya tour Sulawesi Selatan sangat bergantung pada jumlah peserta, durasi, tipe penginapan, dan apakah Anda memakai kendaraan sendiri atau bersama driver.</p>

<h2>Komponen biaya yang perlu dihitung</h2>
<ul>
  <li><strong>Transportasi:</strong> sewa mobil, BBM, tol, parkir, dan driver bila dipakai.</li>
  <li><strong>Penginapan:</strong> harga per malam dikali jumlah malam dan jumlah kamar.</li>
  <li><strong>Tiket dan aktivitas:</strong> masuk objek wisata, perahu, atau paket khusus.</li>
  <li><strong>Makan dan minum:</strong> tentukan anggaran harian per orang.</li>
  <li><strong>Dana cadangan:</strong> siapkan porsi untuk kebutuhan tak terduga.</li>
</ul>

<h2>Gambaran biaya per destinasi</h2>
<p>Toraja umumnya membutuhkan lebih banyak waktu dan penginapan, sementara Tanjung Bira menambah biaya transportasi dan aktivitas pantai. Rammang-Rammang bisa dijadikan kunjungan singkat dari Makassar sehingga relatif lebih hemat. Untuk rute dan detail tiap destinasi, lihat halaman <a href="tour.php">paket tour Sulawesi Selatan</a>.</p>

<h2>Hemat tanpa mengorbankan kenyamanan</h2>
<p>Perjalanan rombongan biasanya lebih efisien dengan satu armada besar. Anda juga bisa menggabungkan beberapa destinasi dalam satu itinerary agar biaya transportasi terbagi. Konsultasikan pilihan armada di <a href="rental.php">halaman rental mobil</a> atau hubungi tim melalui <a href="kontak.php">kontak</a> untuk penawaran yang disesuaikan.</p>

<h2>Contoh pembagian anggaran rombongan</h2>
<p>Bagi biaya transportasi dan penginapan secara proporsional, lalu pisahkan biaya makan per orang. Cara ini memudahkan transparansi dan menghindari kesalahpahaman di perjalanan. Rincian rute juga bisa dibaca di artikel <a href="artikel-detail.php?slug=rute-makassar-toraja-waktu-biaya-tips">rute Makassar–Toraja</a>.</p>

<h2>Pertanyaan Umum</h2>
<h3>Apakah biaya tour sudah termasuk tiket masuk?</h3>
<p>Tergantung paket. Selalu minta daftar tertulis mengenai apa saja yang termasuk dan tidak termasuk sebelum membayar.</p>
<h3>Mana yang lebih murah, sewa mobil atau ikut tour?</h3>
<p>Untuk rombongan, sewa mobil sering lebih efisien. Untuk satu atau dua orang dengan itinerary padat, paket tour bisa lebih praktis. Bandingkan total biaya, bukan hanya harga harian.</p>
<h3>Berapa dana cadangan yang sebaiknya disiapkan?</h3>
<p>Siapkan porsi kecil dari total anggaran untuk kebutuhan tak terduga seperti tambahan BBM, parkir, atau perubahan jadwal.</p>
HTML,
    ],
    [
        'category' => 'lepas-kunci',
        'slug' => 'cara-memilih-rental-mobil-dengan-driver',
        'title' => 'Cara Memilih Rental Mobil dengan Driver yang Tepat',
        'meta_title' => 'Cara Memilih Rental Mobil dengan Driver',
        'meta_description' => 'Tips memilih rental mobil dengan driver: cek lisensi, pengalaman, kondisi armada, transparansi harga, dan kesepakatan sebelum berangkat.',
        'focus_keyword' => 'rental mobil dengan driver',
        'content' => <<<'HTML'
<p>Menggunakan driver membuat perjalanan lebih rileks, terutama bila Anda tidak ingin fokus menyetir di jalan yang belum familiar. Namun, kenyamanan ini hanya terasa bila Anda memilih layanan yang tepat.</p>

<h2>Pastikan identitas dan lisensi jelas</h2>
<p>Tanyakan nama driver, nomor kontak, dan pengalaman menyetir rute yang Anda tuju. Penyedia rental yang profesional biasanya dapat menjelaskan siapa yang akan mendampingi perjalanan tanpa keraguan.</p>

<h2>Periksa kondisi armada</h2>
<p>Lihat langsung mobil yang akan digunakan. Perhatikan kebersihan kabin, kondisi ban, AC, dan kelengkapan dokumen. Jika memungkinkan, lakukan tes singkat sebelum berangkat agar tidak menemui kendala di jalan.</p>

<h2>Transparansi harga dan kesepakatan</h2>
<p>Minta rincian harga yang mencakup durasi, area layanan, BBM, parkir, tol, dan kemungkinan biaya tambahan. Semua kesepakatan sebaiknya tertulis, termasuk titik penjemputan dan pengembalian. Panduan umum juga tersedia di artikel <a href="artikel-detail.php?slug=tips-sewa-mobil">tips sewa mobil</a>.</p>

<h2>Komunikasi selama perjalanan</h2>
<p>Sampaikan preferensi Anda sejak awal, seperti kecepatan menyetir, titik istirahat, atau tempat makan yang ingin dikunjungi. Driver yang baik akan mendengarkan dan tetap mengutamakan keselamatan.</p>

<h2>Pertanyaan Umum</h2>
<h3>Apakah driver sudah termasuk dalam harga sewa?</h3>
<p>Tergantung paket. Ada harga untuk lepas kunci dan ada pula paket dengan driver. Pastikan Anda membandingkan dua opsi tersebut di halaman <a href="rental.php">rental mobil</a>.</p>
<h3>Bisakah meminta driver yang sama untuk beberapa hari?</h3>
<p>Biasanya bisa dengan penjadwalan lebih awal. Sampaikan kebutuhan ini saat memesan agar penyedia dapat menyiapkan ketersediaannya.</p>
<h3>Bagaimana jika itinerary berubah di tengah jalan?</h3>
<p>Diskusikan perubahan dengan driver dan pihak rental, terutama bila berdampak pada durasi atau biaya tambahan. Kesepakatan awal yang jelas memudahkan proses ini.</p>
HTML,
    ],
    [
        'category' => 'paket-wisata',
        'slug' => 'makassar-rammang-rammang-one-day-tour',
        'title' => 'Makassar–Rammang-Rammang One Day Tour: Rute dan Tips',
        'meta_title' => 'Rammang-Rammang One Day Tour dari Makassar',
        'meta_description' => 'Rammang-Rammang one day tour dari Makassar: rute, jam terbaik, biaya perahu, apa yang dibawa, dan tips foto di deretan karst.',
        'focus_keyword' => 'Rammang-Rammang one day tour',
        'content' => <<<'HTML'
<p>Rammang-Rammang menawarkan pemandangan bukit karst, sawah, dan sungai yang mudah dijangkau dari Makassar. Karena itu, destinasi ini cocok untuk perjalanan satu hari tanpa menginap.</p>

<h2>Rute dari Makassar</h2>
<p>Perjalanan dimulai dari Makassar menuju area Maros, lalu dilanjutkan ke titik awal perahu. Sesampainya di lokasi, Anda biasanya akan menggunakan perahu kecil untuk menyusuri sungai di antara formasi karst. Rute daratnya relatif singkat sehingga bisa dilakukan pagi sampai sore.</p>

<h2>Jam terbaik dan durasi kunjungan</h2>
<p>Pagi sampai siang hari umumnya lebih nyaman untuk foto karena cahaya lebih lembut dan suhu belum terlalu panas. Jika ingin menikmati suasana senja di area paddy field, sesuaikan jadwal keberangkatan dan pastikan perjalanan pulang masih terang.</p>

<h2>Yang perlu disiapkan</h2>
<ul>
  <li>Pakaian nyaman dan sepatu yang aman untuk jalan di area persawahan.</li>
  <li>Topi, sunscreen, dan air minum.</li>
  <li>Uang tunai untuk tiket, perahu, atau konsumsi lokal.</li>
  <li>Kamera atau ponsel dengan baterai cukup untuk banyak foto.</li>
</ul>

<h2>Menggabungkan dengan destinasi lain</h2>
<p>Jika masih ada waktu, kunjungan singkat bisa digabung dengan destinasi lain di sekitar Makassar. Lihat pilihan di halaman <a href="tour.php">tour dan wisata</a> atau baca artikel <a href="artikel-detail.php?slug=wisata-malino">wisata Malino</a> untuk inspirasi perjalanan berikutnya. Dokumentasi foto juga tersedia di <a href="galeri.php">galeri wisatawan</a>.</p>

<h2>Pertanyaan Umum</h2>
<h3>Apakah Rammang-Rammang bisa dilakukan tanpa tour?</h3>
<p>Bisa, tetapi Anda perlu mengatur transportasi, tiket, dan perahu sendiri. Paket tour lebih praktis bila ingin semua diatur dalam satu kesepakatan.</p>
<h3>Apakah perjalanan aman untuk anak-anak?</h3>
<p>Secara umum bisa, tetapi tetap awasi anak saat di perahu dan di area sawah. Pilih waktu dengan cuaca yang bersahabat.</p>
<h3>Apakah tiket perahu termasuk paket?</h3>
<p>Tergantung penyedia. Konfirmasi daftar fasilitas sebelum berangkat agar tidak ada biaya tak terduga.</p>
HTML,
    ],
    [
        'category' => 'paket-wisata',
        'slug' => 'paket-tour-keluarga-sulawesi-selatan',
        'title' => 'Paket Tour Keluarga Sulawesi Selatan: Itinerary Ramah Anak',
        'meta_title' => 'Paket Tour Keluarga Sulawesi Selatan',
        'meta_description' => 'Paket tour keluarga Sulawesi Selatan dengan itinerary ramah anak: Makassar, Rammang-Rammang, Bira, dan Toraja tanpa jadwal mepet.',
        'focus_keyword' => 'paket tour keluarga Sulawesi Selatan',
        'content' => <<<'HTML'
<p>Liburan keluarga terasa menyenangkan ketika jadwal tidak terlalu padat. Paket tour keluarga Sulawesi Selatan sebaiknya menyisipkan waktu istirahat, makan teratur, dan aktivitas yang bisa dinikmati semua usia.</p>

<h2>Prinsip itinerary ramah anak</h2>
<p>Batasi perpindahan lokasi dalam satu hari, pilih penginapan yang nyaman, dan hindari perjalanan malam yang melelahkan. Sisipkan aktivitas ringan seperti jalan santai di pantai atau mengunjungi pasar tradisional agar anak tetap tertarik.</p>

<h2>Kombinasi destinasi yang pas</h2>
<p>Makassar bisa menjadi titik awal, dilanjutkan ke Rammang-Rammang untuk pemandangan alam, Tanjung Bira untuk pantai, dan Tana Toraja untuk pengalaman budaya. Jarak antar destinasi cukup jauh, jadi pilih durasi yang realistis. Rincian tiap rute bisa dibaca di artikel <a href="artikel-detail.php?slug=rute-makassar-toraja-waktu-biaya-tips">rute Makassar–Toraja</a> dan <a href="artikel-detail.php?slug=itinerary-tanjung-bira-2-hari-dari-makassar">itinerary Tanjung Bira</a>.</p>

<h2>Transportasi yang sesuai</h2>
<p>Untuk keluarga dengan anak kecil, mobil dengan kabin luas dan AC yang baik menjadi prioritas. Jika orang tua ingin tetap bisa beristirahat, pertimbangkan <a href="rental.php">rental mobil dengan driver</a> daripada menyetir sendiri sepanjang perjalanan.</p>

<h2>Makan dan kebutuhan khusus</h2>
<p>Sampaikan kebutuhan diet atau alergi sejak pemesanan. Kuliner Makassar seperti Coto, Pallubasa, dan Konro bisa disesuaikan tingkat pedasnya, sehingga tetap bisa dinikmati keluarga. Lihat referensi di panduan <a href="artikel-detail.php?slug=kuliner-legendaris-makassar-panduan-wisata">kuliner legendaris Makassar</a>.</p>

<h2>Pertanyaan Umum</h2>
<h3>Berapa hari ideal untuk tour keluarga?</h3>
<p>Tiga sampai lima hari memberi ruang istirahat yang cukup. Durasi ini lebih nyaman daripada memaksakan banyak destinasi dalam waktu singkat.</p>
<h3>Apakah anak kecil bisa ikut perjalanan ke Toraja?</h3>
<p>Bisa, dengan persiapan pakaian yang sesuai dan jadwal perjalanan yang tidak mepet. Konsultasikan kondisi jalan dan cuaca sebelum berangkat.</p>
<h3>Bagaimana cara mendapatkan penawaran yang sesuai?</h3>
<p>Sampaikan jumlah peserta, usia anak, tanggal perjalanan, dan destinasi yang diinginkan melalui <a href="kontak.php">halaman kontak</a> atau halaman <a href="tour.php">paket wisata</a>.</p>
HTML,
    ],
];

$catStmt = $pdo->query("SELECT id,slug FROM rental_article_categories WHERE status='aktif'");
$categories = [];
foreach ($catStmt->fetchAll() as $row) {
    $categories[$row['slug']] = (int)$row['id'];
}

$insert = $pdo->prepare('INSERT INTO rental_articles
    (title,slug,excerpt,content,category_id,cover_image,author,status,is_featured,meta_title,meta_description,focus_keyword,noindex,published_at,created_at)
    VALUES (?,?,?,?,?,NULL,?,?,0,?,?,?,0,?,NOW())');

$exists = $pdo->prepare('SELECT id FROM rental_articles WHERE slug=? LIMIT 1');
$added = 0;
$skipped = 0;

foreach ($articles as $index => $article) {
    $exists->execute([$article['slug']]);
    if ($exists->fetchColumn()) {
        $skipped++;
        echo "- LEWATI (sudah ada): {$article['slug']}\n";
        continue;
    }

    $categoryId = $categories[$article['category']] ?? ($categories['tips-perjalanan'] ?? null);
    $excerpt = trim(preg_replace('/\s+/u', ' ', strip_tags($article['content'])));
    $excerpt = mb_substr($excerpt, 0, 190);

    $insert->execute([
        $article['title'],
        $article['slug'],
        $excerpt,
        $article['content'],
        $categoryId,
        'Tim CV. Simpati Trans',
        'terbit',
        $article['meta_title'],
        $article['meta_description'],
        $article['focus_keyword'],
        date('Y-m-d H:i:s', strtotime('-' . ($index * 6 + 2) . ' days')),
    ]);
    $added++;
    echo "+ DITAMBAH: {$article['slug']}\n";
}

echo "\nSelesai. Ditambah: {$added}, dilewati: {$skipped}.\n";
