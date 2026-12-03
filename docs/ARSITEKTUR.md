# Arsitektur Aplikasi

Dokumen ini menjelaskan bagaimana website **CV. Simpati Trans** disusun:
dari request HTTP sampai data di database. Tujuannya agar pengembang baru
bisa menemukan tempat yang tepat untuk mengubah sesuatu.

---

## 1. Gambaran besar

Aplikasi ini adalah **PHP native** tanpa framework dan tanpa build step.
Semua halaman adalah skrip PHP yang dijalankan Apache, memakai PDO untuk
mengakses MySQL.

```
Browser
   │
   ├─ halaman publik (index.php, rental.php, …)
   ├─ panel admin   (admin/*.php)
   └─ endpoint JSON (api/*.php)
          │
          ▼
   config/app.php        bootstrap: config lokal, BASE_URL, session,
          │              header keamanan, error handler, helper URL
          ├─ includes/logger.php      tulis log ke storage/logs
          ├─ config/database.php      koneksi PDO + halaman 503
          ├─ includes/functions.php   helper bersama (rupiah, e, dll.)
          └─ includes/rate-limit.php  batas request endpoint publik
          │
          ▼
   MySQL: database simpati_trans (24 tabel, prefix rental_)
```

Tidak ada autoloader. Setiap file memuat dependensinya sendiri dengan
`require_once` dan `__DIR__`, sehingga aman dipanggil dari folder mana pun.

---

## 2. Lapisan kode

| Lapisan | Lokasi | Tanggung jawab |
|---|---|---|
| Bootstrap | `config/app.php` | Konstanta, base URL, session, header keamanan, shutdown handler |
| Koneksi | `config/database.php` | `getDB()` singleton PDO; gagal koneksi → halaman 503 |
| Helper publik | `includes/functions.php` | `e()`, `rupiah()`, `wa_link()`, `get_setting()`, `get_armada()`, sanitasi artikel |
| Helper admin | `admin/_init.php` | Login, peran, CSRF, flash, upload, log aktivitas, helper unit booking |
| Layout admin | `admin/_layout.php` | `admin_header()` / `admin_footer()`, menu per peran |
| Layout artikel | `includes/article-chrome.php` | Head/header/footer khusus halaman artikel |
| Endpoint publik | `api/contact.php`, `api/analytics-track.php` | Validasi, rate limit, simpan data, balas JSON |
| Halaman publik | root `*.php` | Query data, render HTML, muat CSS/JS |
| Halaman admin | `admin/*.php` | CRUD tiap modul |
| Alat CLI | `tools/*.php` | Backup, migrasi, health check, optimasi gambar |

### Halaman publik

`index.php`, `rental.php`, `galeri.php`, `event.php`, `tour.php`,
`artikel.php`, `artikel-detail.php`, `kontak.php`.

Setiap halaman publik menulis `<head>` dan header-nya sendiri (bukan lewat
`includes/header.php`, yang merupakan file warisan/tidak dipakai). Halaman
artikel memakai `includes/article-chrome.php` agar head, navigasi, dan
footer artikel konsisten.

Pola umum halaman publik:

```php
<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';

$data = get_armada();            // query
?>
<!DOCTYPE html>
<html lang="..."> … <?= e($nilai) ?> … </html>
<script src="<?= e(asset_url('js/main.js')) ?>"></script>
```

### Panel admin

`admin/login.php` → `admin/_init.php` memeriksa sesi → `admin/_layout.php`
merender kerangka (sidebar + topbar). Setiap modul memanggil
`admin_require_role([...])` di awal file agar peran yang tidak berhak
langsung ditolak, bukan hanya disembunyikan dari menu.

Modul dan peran yang diizinkan:

| Modul | File | Peran |
|---|---|---|
| Dashboard | `index.php` | semua |
| Model mobil | `vehicles.php` | `admin`, `operasional`, `super_admin` |
| Unit mobil | `vehicle-units.php` | `admin`, `operasional`, `super_admin` |
| Kategori mobil | `categories.php` | `admin`, `operasional`, `super_admin` |
| Penawaran harga | `quotations.php`, `quotation-form.php` | `admin`, `keuangan`, `super_admin` |
| Pemesanan | `bookings.php` | `admin`, `keuangan`, `operasional`, `super_admin` |
| Jadwal rental | `schedule.php` | `admin`, `keuangan`, `operasional`, `super_admin` |
| Pembayaran | `payments.php` | `admin`, `keuangan`, `super_admin` |
| Pengeluaran | `expenses.php` | `admin`, `keuangan`, `super_admin` |
| Perawatan | `maintenance.php` | `admin`, `operasional`, `super_admin` |
| FAQ & testimoni | `content.php` | `admin`, `konten`, `super_admin` |
| Artikel / kategori | `articles.php`, `article-categories.php` | `admin`, `konten`, `super_admin` |
| Analitik | `analytics.php` | `admin`, `super_admin` |
| Laporan | `reports.php` | `admin`, `keuangan`, `super_admin` |
| Pengaturan dokumen | `quotation-settings.php` | `admin`, `super_admin` |
| Pengaturan website | `settings.php` | `admin`, `konten`, `super_admin` |
| Pengguna admin | `users.php` | `super_admin` |
| Riwayat aktivitas | `activity.php` | `super_admin` |
| Cetak penawaran / kwitansi | `quotation-print.php`, `payment-receipt.php` | `admin`, `keuangan`, `super_admin` |

Catatan: `super_admin` selalu lolos pemeriksaan peran
(`admin_require_role()` mengembalikan izin untuk peran ini).

---

## 3. Alur request

### Halaman publik

1. Apache menulis ulang URL yang tidak ada file-nya ke `404.php`
   (`.htaccess`).
2. `config/app.php` memuat `config/local.php` bila ada, menetapkan
   `BASE_URL`, memulai session, mengirim header keamanan, dan mendaftarkan
   shutdown handler untuk error fatal.
3. Halaman memanggil `getDB()` (lewat `includes/functions.php`) dan
   menjalankan query dengan prepared statement.
4. HTML dirender; setiap data dari DB/URL di-escape dengan `e()`.
5. CSS/JS dirujuk lewat `asset_url()` sehingga otomatis diberi `?v=<mtime>`.

### Endpoint JSON

`POST api/contact.php`:

1. Tolak metode selain POST dan request lintas origin.
2. Cek honeypot (`website` harus kosong).
3. Rate limit `contact`: 5 permintaan / 10 menit per hash IP+UA.
4. Validasi nama, WhatsApp, kebutuhan; simpan ke `rental_inquiries`
   (via `create_public_lead()`), balas `{ok:true, code:...}`.

`POST api/analytics-track.php`:

1. Tolak request lintas origin.
2. Rate limit `analytics`: 120 permintaan / menit.
3. Validasi jenis event dan simpan ringkas ke `rental_analytics_events`
   (tanpa IP mentah; identitas disimpan sebagai hash).

Semua endpoint memakai `rate_limit_hit()` dari `includes/rate-limit.php`
dan mengirim header `X-RateLimit-*`.

### Panel admin

1. `admin/_init.php` memulai sesi, memeriksa `$_SESSION['admin_id']`,
   menyinkronkan nama/peran dari DB, dan menyiapkan CSRF token.
2. Modul memanggil `admin_require_role()`.
3. Aksi POST memanggil `verify_csrf()` sebelum mengubah data.
4. Perubahan penting dicatat lewat `admin_log()` ke
   `rental_activity_logs`.

---

## 4. Penanganan error

| Kondisi | Perilaku |
|---|---|
| File/URL tidak ada | `.htaccess` → `404.php` (halaman ramah, `noindex`) |
| Error fatal PHP | Shutdown handler → `500.php`, detail ke log |
| Database tidak bisa dihubungi | `config/database.php` → `503.php`, detail ke log |
| Error non-fatal | `storage/logs/php-error.log`, tidak tampil ke pengunjung |
| Endpoint publik gagal validasi | HTTP 422 + JSON `{ok:false, message}` |
| Rate limit terlampaui | HTTP 429 + `Retry-After` |

Pengunjung tidak pernah melihat pesan koneksi, path file, atau stack trace.

---

## 5. Keamanan yang sudah terpasang

- **Session**: cookie `HttpOnly`, `SameSite=Lax`, `Secure` otomatis saat
  HTTPS; ID diperbarui saat login (`session_regenerate_id(true)`).
- **CSRF**: `csrf_field()` + `verify_csrf()` pada seluruh form admin.
- **SQL injection**: semua query memakai prepared statement.
- **XSS**: output di-escape (`e()` publik, `h()` admin); HTML artikel
  dibersihkan `sanitize_article_html()`.
- **Upload**: nama file diacak, ekstensi/MIME diperiksa, ukuran dibatasi.
- **Header**: `X-Content-Type-Options`, `X-Frame-Options`,
  `Referrer-Policy`, `Permissions-Policy`, CSP Report-Only, HSTS saat HTTPS.
- **Rate limit**: tabel `rental_rate_limits`, identifier berupa hash.
- **Folder internal**: `config/`, `includes/`, `tools/`, `storage/`,
  `docs/` menolak akses web lewat `.htaccess` masing-masing.

---

## 6. Aset frontend & cache

- CSS di `css/`, JS di `js/`, gambar di `assets/`.
- `asset_url('css/style.css')` menghasilkan
  `/rental mobil/css/style.css?v=<filemtime>`, sehingga perubahan file
  langsung terpakai walau browser menyimpan cache 7/30 hari.
- Apache mengaktifkan `mod_deflate` (HTML/CSS/JS/JSON/SVG) dan
  `mod_expires` (aset 7/30 hari, HTML `no-store`) lewat `.htaccess`.
- JavaScript tidak memakai modul/bundler; setiap halaman memuat skrip yang
  dibutuhkan saja.

---

## 7. Keputusan desain yang perlu diketahui

1. **Tanpa framework** — memudahkan deploy di shared hosting/XAMPP, tetapi
   disiplin konvensi (lihat `KODE-STANDAR.md`) harus dijaga manual.
2. **Base URL otomatis** — aplikasi bisa dipindah folder/domain tanpa
   mengubah kode; override lewat `BASE_URL` di `config/local.php` bila
   berada di balik reverse proxy.
3. **Fail-open rate limit** — bila tabel rate limit bermasalah, layanan
   pelanggan tetap jalan dan masalah dicatat ke log.
4. **Partial header/footer publik tidak dipakai** — halaman menulis
   head/header sendiri; `includes/header.php` dan `includes/footer.php`
   hanya arsip. Jangan mengeditnya untuk perubahan tampilan.
