# CV. Simpati Trans — Website Rental Mobil & Tour

Website profil sekaligus sistem operasional rental mobil untuk
**CV. Simpati Trans Makassar**. Terdiri dari halaman publik (tanpa login)
dan panel admin untuk mengelola armada, penawaran, pemesanan, pembayaran,
konten, dan laporan.

Dokumen ini adalah pintu masuk untuk pengembang/operator. Detail teknis ada
di folder [`docs/`](docs/README.md).

---

## Teknologi

| Bagian | Dipakai |
|---|---|
| Bahasa | PHP 8.x native (tanpa framework), PDO |
| Database | MySQL / MariaDB (`simpati_trans`) |
| Web server | Apache 2.4 (XAMPP), `mod_rewrite`, `mod_deflate`, `mod_expires`, `mod_filter`, `mod_headers` |
| Frontend | HTML, CSS, JavaScript vanilla (tanpa build step) |
| Gambar | PNG/JPEG/WebP, dioptimasi lewat PowerShell + `System.Drawing` |

Tidak ada dependency Composer/npm. Semua aset disajikan langsung.

---

## Mulai cepat (XAMPP di Windows)

1. Letakkan folder proyek di `C:\xampp\htdocs\rental mobil`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Siapkan database:
   - cara cepat: import dump di `storage/backups/*.sql`
     ```powershell
     C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS simpati_trans CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
     C:\xampp\mysql\bin\mysql.exe -u root simpati_trans < storage\backups\simpati_trans-YYYYmmdd-HHMMSS.sql
     ```
   - atau impor dump dari server lama, lalu jalankan migrasi di `tools/`
     (lihat [`docs/OPERASIONAL.md`](docs/OPERASIONAL.md)).
4. Salin konfigurasi:
   ```powershell
   Copy-Item config\local.example.php config\local.php
   ```
   Isi kredensial database dan `APP_KEY` acak:
   ```powershell
   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
   ```
5. Buka <http://localhost/rental%20mobil/>.
6. Panel admin: <http://localhost/rental%20mobil/admin/login.php>.
   Bila belum ada akun admin, buka `admin/setup.php` sekali, lalu hapus/klaim
   aksesnya.

> `BASE_URL` dideteksi otomatis, jadi aplikasi tetap jalan bila dipindah ke
> root domain atau subfolder lain. Bila berada di balik reverse proxy, atur
> `BASE_URL`/`TRUST_PROXY` di `config/local.php`.

---

## Halaman & endpoint utama

### Publik

| URL | Fungsi |
|---|---|
| `/index.php` | Beranda: hero, layanan, armada, paket tour, testimoni |
| `/rental.php` | Daftar armada + filter + kalkulator estimasi harga |
| `/galeri.php` | Galeri foto wisatawan (5 destinasi, filter) |
| `/event.php` | Layanan event & acara |
| `/tour.php` | Paket tour + galeri |
| `/artikel.php` | Daftar artikel (kategori, pencarian, halaman) |
| `/artikel-detail.php?slug=…` | Detail artikel |
| `/kontak.php` | Form kontak/permintaan penawaran + peta |

Endpoint publik (JSON):

| Endpoint | Fungsi | Batas |
|---|---|---|
| `POST /api/contact.php` | Simpan permintaan pelanggan | 5 permintaan / 10 menit per IP+UA |
| `POST /api/analytics-track.php` | Catat event kunjungan | 120 permintaan / menit per IP+UA |

### Admin

`/admin/login.php` → dashboard. Menu mengikuti peran:

| Peran | Akses utama |
|---|---|
| `super_admin` | Semua modul, termasuk pengguna admin |
| `admin` | Semua modul operasional + analitik + pengaturan |
| `operasional` | Armada, unit, kategori, pemesanan, jadwal, perawatan |
| `keuangan` | Pemesanan, penawaran, pembayaran, pengeluaran, laporan |
| `konten` | FAQ/testimoni, artikel, kategori artikel, pengaturan |

Modul: dashboard, model mobil, unit, kategori, penawaran harga, pemesanan,
jadwal, pembayaran, pengeluaran, perawatan, FAQ & testimoni, artikel,
kategori artikel, analitik, laporan, pengaturan dokumen, **SEO website**,
pengaturan website, pengguna admin, riwayat aktivitas.

---

## Perintah penting

Jalankan dari root proyek dengan PHP XAMPP:

```powershell
# Periksa kesehatan aplikasi (konfigurasi, DB, folder, aset)
C:\xampp\php\php.exe tools\check-health.php

# Sertakan lint seluruh file PHP
C:\xampp\php\php.exe tools\check-health.php --lint

# Backup database (menyimpan 14 backup terbaru)
C:\xampp\php\php.exe tools\backup-db.php

# Bersihkan riwayat aktivitas > 30 hari (login/logout dikecualikan)
C:\xampp\php\php.exe tools\prune-activity-logs.php

# Bersihkan event analitik > 365 hari (opsional, pakai --dry-run dulu)
C:\xampp\php\php.exe tools\prune-analytics.php --dry-run

# Optimasi gambar (dry-run dulu)
powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1 -DryRun
powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1

# Migrasi + seed konten SEO (idempoten, aman diulang)
C:\xampp\php\php.exe tools\migrate-seo.php
C:\xampp\php\php.exe tools\seed-seo-articles.php

# Audit SEO (title, canonical, OG, JSON-LD, H1, alt, sitemap, robots)
C:\xampp\php\php.exe tools\check-seo.php
```

Migrasi satu kali ada di `tools/migrate-*.php` (sudah diterapkan pada
database saat ini; aman dijalankan ulang karena memeriksa tabel/kolom).

---

## Peta folder

```
.
├─ index.php, rental.php, …      halaman publik (root)
├─ 404.php, 500.php, 503.php     halaman error ramah
├─ admin/                        panel admin (login, modul, layout)
├─ api/                          endpoint JSON publik
├─ assets/                       gambar, logo, unggahan artikel
├─ config/                       bootstrap, database, konfigurasi lokal
├─ css/                          stylesheet global + per halaman
├─ docs/                         dokumentasi internal (tidak diakses web)
├─ includes/                     fungsi bersama, partial, rate limit, logger
├─ js/                           skrip frontend
├─ storage/                      log, backup DB, gambar asli (diblokir web)
└─ tools/                        skrip CLI (backup, migrasi, health check)
```

---

## SEO

Sistem SEO terpadu sudah aktif:

- `includes/seo.php`: canonical, Open Graph, Twitter Card, verifikasi GSC/Bing,
  meta robots, BreadcrumbList, FAQPage, dan `WebSite`/`LocalBusiness` schema.
- `robots.php` dan `sitemap.xml` dinamis; artikel ber-`noindex` otomatis keluar
  dari sitemap.
- `admin/seo.php`: kode verifikasi, domain kanonis, OG image default, serta
  override meta title/description/canonical per halaman statis.
- `admin/articles.php`: `focus_keyword` dan `noindex` per artikel.
- `tools/check-seo.php`: audit cepat semua halaman publik.

Catatan: tidak memakai `hreflang` atau URL `/en/` karena tombol EN adalah
terjemahan JavaScript di URL yang sama. Redirect HTTPS/www ada sebagai contoh
yang dinonaktifkan di `.htaccess`; aktifkan hanya di produksi dan isi domain
kanonis di menu admin SEO.

---

## Konvensi singkat

- **Escape output** dengan `e()` (publik) atau `h()` (admin) setiap kali
  mencetak data dari DB/URL.
- **Query** selalu memakai prepared statement; jangan menyusun SQL dari
  input pengguna.
- **Form admin** wajib menyertakan `csrf_field()` dan memanggil
  `verify_csrf()` saat POST.
- **Aset CSS/JS** dirujuk dengan `asset_url('css/...')` agar versi cache
  otomatis berubah saat file diubah.
- **Jangan** mengakses `config/`, `includes/`, `tools/`, `storage/`,
  `docs/` lewat browser (sudah ditolak Apache).

Detail lengkap: [`docs/KODE-STANDAR.md`](docs/KODE-STANDAR.md).

---

## Keamanan & privasi

- `config/local.php` berisi kredensial; jangan dibagikan/di-commit.
- Rate limit endpoint publik disimpan sebagai hash di `rental_rate_limits`
  (IP mentah tidak disimpan).
- Error teknis hanya masuk `storage/logs/`; pengunjung melihat halaman
  404/500/503 yang ramah.
- Header keamanan (nosniff, X-Frame-Options, Referrer-Policy,
  Permissions-Policy, CSP Report-Only, HSTS saat HTTPS) dikirim dari
  `config/app.php`.

---

## Dokumentasi

| Dokumen | Isi |
|---|---|
| [`docs/README.md`](docs/README.md) | Indeks dokumentasi |
| [`docs/ARSITEKTUR.md`](docs/ARSITEKTUR.md) | Alur request, lapisan kode, peran admin |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Tabel, relasi, siklus data |
| [`docs/OPERASIONAL.md`](docs/OPERASIONAL.md) | Backup/restore, log, deploy, troubleshooting |
| [`docs/HOSTING.md`](docs/HOSTING.md) | Checklist naik ke hosting & konfigurasi produksi |
| [`docs/KODE-STANDAR.md`](docs/KODE-STANDAR.md) | Gaya kode & checklist perubahan |
| [`docs/FASE-2-OPTIMASI.md`](docs/FASE-2-OPTIMASI.md) | Optimasi kinerja & aksesibilitas |
| [`docs/FASE-3-MAINTAINABILITY.md`](docs/FASE-3-MAINTAINABILITY.md) | Perapian maintainability & dokumentasi |

---

## Catatan

- Proyek ini **belum memakai version control**. Sangat disarankan
  `git init` + remote privat agar perubahan bisa dilacak dan dikembalikan.
- ISO/IEC 25010 dipakai sebagai kerangka kualitas (performance, usability,
  reliability, security, maintainability). Ini bukan klaim sertifikasi.
- Lisensi/kepemilikan: internal CV. Simpati Trans.
