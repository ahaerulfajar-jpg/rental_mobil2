# Fase 3 — Maintainability & Dokumentasi

Dokumen ini mencatat pekerjaan Fase 3 pada website **CV. Simpati Trans**.
Fokus: **maintainability** (kemudahan merawat), **testability**, dan
**dokumentasi**, tanpa mengubah alur bisnis yang sudah berjalan.

Kerangka: ISO/IEC 25010 (maintainability, testability, analysability) —
dipakai sebagai panduan kualitas, bukan klaim sertifikasi.

---

## 1. Masalah yang ditemukan

Audit dilakukan dengan menelusuri referensi antar file (bukan menebak).

| Temuan | Bukti |
|---|---|
| Cache busting belum ada | Tag `<link>`/`<script>` memakai path polos; cache 7 hari membuat perubahan CSS/JS tidak langsung terlihat |
| Tidak ada pemeriksaan kesehatan terpadu | Konfigurasi, folder tulis, tabel, dan aset hanya dicek manual |
| Dokumentasi tersebar/tidak ada | Hanya ada catatan Fase 2; tidak ada panduan instalasi, arsitektur, database, atau standar kode |
| Partial header/footer publik tidak dipakai | `includes/header.php` dan `includes/footer.php` tidak di-`include` di file mana pun |
| Kode demo tertinggal | `js/main.js` menangani `#kontak-form`, padahal form asli ber-id `kontakForm` |
| Feed Instagram mati | `js/kontak.js` memanggil `api/instagram.php` dan `#igGridDemo`, keduanya tidak ada |
| CSS mati | Aturan `.ig-*` (±150 baris) hanya dipakai blok Instagram yang sudah dihapus |
| Data analitik tumbuh tanpa batas | Tidak ada skrip pembersihan untuk `rental_analytics_events` |

---

## 2. Perubahan yang dilakukan

### 2.1 Cache busting otomatis

Ditambahkan `asset_url($path)` di `config/app.php`:

```php
asset_url('css/style.css');
// → /rental mobil/css/style.css?v=1794499167
```

Nilai `v` diambil dari `filemtime()` sehingga berubah otomatis saat file
diedit. Bila file tidak ditemukan, URL dikembalikan tanpa versi agar
halaman tidak rusak.

Dipakai di:

- semua halaman publik (`index.php`, `rental.php`, `tentang.php`,
  `kontak.php`, `tour.php`, `event.php`);
- halaman artikel (`includes/article-chrome.php`, `artikel.php`,
  `artikel-detail.php`);
- panel admin (`admin/_layout.php`, `admin/login.php`,
  `admin/setup.php`, `admin.css`, `lucide.min.js`);
- partial warisan (agar tidak menyesatkan bila suatu saat dipakai lagi).

Hasil: perubahan CSS/JS langsung terpakai tanpa menunggu cache 7 hari dan
tanpa perlu mengganti nama file.

### 2.2 Health check

`tools/check-health.php` memeriksa:

- versi PHP (minimal 8.0) dan ekstensi `pdo_mysql`, `json`, `mbstring`,
  `openssl`, `fileinfo`;
- keberadaan `config/local.php` dan `APP_KEY` non-fallback;
- folder yang harus bisa ditulis (`storage/logs`, `storage/backups`,
  `storage/image-originals`, `assets/uploads`);
- proteksi `.htaccess` folder internal;
- koneksi database, 24 tabel inti, admin aktif, jumlah armada, rate limit;
- aset yang dipanggil `asset_url()` benar-benar ada;
- ukuran log;
- `--lint`: sintaks seluruh file PHP.

Kode keluar `1` bila ada FAIL, sehingga bisa dipakai pada skrip deploy.

### 2.3 Pembersihan kode mati

| File | Tindakan |
|---|---|
| `js/main.js` | Hapus handler demo `#kontak-form` (tidak ada di HTML) |
| `js/kontak.js` | Hapus blok feed Instagram (`api/instagram.php`, `#igGridDemo`, `#igStatus`); sisakan form kontak yang benar-benar dipakai |
| `css/kontak.css` | Hapus seluruh aturan `.ig-*` dan `@keyframes igPulse` yang tidak lagi dipakai |
| `kontak.php` | Hapus komentar section Instagram kosong dan variabel `$igUrl` yang tidak terpakai |
| `includes/header.php`, `includes/footer.php` | Diberi catatan tegas bahwa keduanya **warisan/tidak dipakai**; bukan lagi tempat untuk mengubah tampilan |

Tidak ada perubahan perilaku yang terlihat pengunjung: form kontak, navbar,
slider, pencarian/filter, dan kalkulator tetap berjalan.

### 2.4 Alat pemeliharaan data

`tools/prune-analytics.php` baru: menghapus event analitik lebih lama dari
365 hari (bisa `--days=N` dan `--dry-run`). Melengkapi
`tools/prune-activity-logs.php` yang sudah ada.

### 2.5 Dokumentasi

| Dokumen | Isi |
|---|---|
| `README.md` | Gambaran proyek, teknologi, instalasi, perintah, peta folder, keamanan |
| `docs/README.md` | Indeks dokumentasi & aturan singkat |
| `docs/ARSITEKTUR.md` | Lapisan kode, alur request, peran admin, penanganan error, aset/cache |
| `docs/DATABASE.md` | 24 tabel, relasi, status, siklus data, retensi, migrasi, backup |
| `docs/OPERASIONAL.md` | Rutinitas harian/bulanan, backup/restore, log, deploy, troubleshooting |
| `docs/KODE-STANDAR.md` | Gaya PHP/JS/CSS, escape, SQL, CSRF, upload, checklist perubahan |
| `docs/FASE-3-MAINTAINABILITY.md` | Dokumen ini |

`docs/FASE-2-OPTIMASI.md` diperbarui: catatan cache busting dan daftar
kandidat lanjutan (item yang sudah selesai ditandai).

---

## 3. Verifikasi

Dijalankan setelah seluruh perubahan:

```
php tools/check-health.php --lint
  → 63 file PHP lolos lint, FAIL 0, WARN 0, Status: SEHAT

node --check js/kontak.js && node --check js/main.js
  → OK

Halaman publik  : index, rental, tentang, kontak, tour, event, artikel,
                  artikel-detail → 200
Admin login     : 200
404             : 404 (halaman ramah)
Aset            : /rental mobil/css/style.css?v=1794499167
                  /rental mobil/js/main.js?v=1794574957
```

Uji browser headless (Chrome) pada `index.php`, `kontak.php`, `rental.php`,
`artikel.php`:

- tidak ada error JavaScript di console;
- form kontak (`#kontakForm`) terdeteksi di halaman kontak;
- slider tour dan gambar tetap dimuat;
- tidak ada referensi tersisa ke `api/instagram.php`, `#igGridDemo`,
  atau `.ig-*`.

Data uji: tidak ada baris baru yang ditambahkan ke database pada Fase 3
selain bucket rate limit dari pengujian sebelumnya (sudah dibersihkan).

---

## 4. Dampak

| Aspek | Sebelum | Sesudah |
|---|---|---|
| Mengubah CSS/JS | Pengguna bisa memakai cache 7 hari | Langsung terpakai (`?v=mtime`) |
| Cek kondisi aplikasi | Manual, tersebar | Satu perintah, keluar kode 0/1 |
| Dokumentasi | Hanya catatan Fase 2 | 7 dokumen (instalasi s.d. troubleshooting) |
| Kode mati | 2 handler demo + 1 feed mati + ±150 baris CSS | Dibersihkan |
| Analitik lama | Tumbuh tanpa batas | Bisa dipangkas dengan satu perintah |

---

## 5. Rekomendasi lanjutan (belum dikerjakan)

1. **Version control** — proyek belum memakai git. `git init` + remote
   privat sangat disarankan agar perubahan bisa dilacak/dikembalikan.
2. **Pecah file besar** — `admin/bookings.php` (±1.620 baris) dan
   `admin/_init.php` (±900 baris) layak dipecah per tanggung jawab
   (query, validasi, render) saat ada perubahan besar berikutnya.
3. **Uji otomatis** — minimal smoke test HTTP (status halaman & endpoint)
   dan lint yang dijalankan otomatis, memakai `check-health.php` sebagai
   dasar.
4. **Gambar responsif** — `srcset`/`sizes` dan konversi WebP/AVIF untuk
   menghemat unduhan di ponsel.
5. **Hapus permanen partial warisan** (`includes/header.php`,
   `includes/footer.php`) setelah dipastikan tidak ada rencana memakainya.

---

## 6. Catatan

- Fase ini tidak mengubah skema database.
- Tidak ada dependency baru (tetap PHP native + Apache + MySQL).
- Semua perintah dan langkah operasional ada di
  [`OPERASIONAL.md`](OPERASIONAL.md); aturan menulis kode ada di
  [`KODE-STANDAR.md`](KODE-STANDAR.md).
