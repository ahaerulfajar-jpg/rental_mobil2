# Panduan naik ke hosting

Checklist ini khusus untuk memindahkan aplikasi dari XAMPP ke shared hosting /
VPS. Untuk rutinitas harian, lihat [`OPERASIONAL.md`](OPERASIONAL.md).

---

## 1. Kebutuhan server

| Item | Minimum |
|---|---|
| PHP | 8.0 atau lebih baru |
| Ekstensi | `pdo_mysql`, `json`, `mbstring`, `openssl`, `fileinfo` |
| Database | MySQL 5.7+ / MariaDB 10.3+, charset `utf8mb4` |
| Web server | Apache/LiteSpeed dengan `.htaccess` aktif (`AllowOverride All`) |

Cek lokal sebelum upload:

```bash
php tools/check-health.php --lint
```

---

## 2. Siapkan paket bersih

```bash
php tools/prepare-deploy.php
```

Perintah ini membuat folder `dist/` berisi file siap upload. Sengaja **tidak**
ikut: `config/local.php` (kredensial lokal), `storage/backups/` (dump DB lama),
`storage/logs/`, file `*.sql`, dan `Untitled.png`.

> Jangan meng-upload folder `storage/backups/` ke hosting. Isinya dump database
> lengkap dan berpotensi dibaca publik bila proteksi `.htaccess` tidak aktif.

---

## 3. Database

1. Buat database di hosting dengan charset `utf8mb4` / collation
   `utf8mb4_unicode_ci`.
2. Impor dump terbaru dari `storage/backups/simpati_trans-*.sql` lewat
   phpMyAdmin atau `mysql` CLI.
3. Pastikan tabel `rental_admin_users` sudah berisi akun admin. Kalau kosong,
   buka `/admin/setup.php` **sekali** untuk membuat Super Admin, lalu jangan
   dipakai lagi (halaman ini otomatis redirect bila admin sudah ada).
4. Jalankan sekali migrasi kolom testimoni bila dump database masih lama:

   ```bash
   php tools/migrate-testimonials-trust.php
   ```

5. Jalankan sekali migrasi galeri foto perjalanan testimoni:

   ```bash
   php tools/migrate-testimonial-photos.php
   ```

   Kedua skrip aman diulang. Foto lama di kolom `photo` dipindahkan ke tabel
   `rental_testimonial_photos` (maksimal 6 foto per testimoni); kolom lama
   dipertahankan sebagai legacy tetapi dikosongkan setelah dipindahkan.

   Testimoni lama **tidak** otomatis ditandai terverifikasi; isi sumber, detail
   perjalanan, foto, dan status verifikasi manual lewat menu
   **Konten → Testimoni** setelah website aktif.

---

## 4. Konfigurasi

Edit `dist/config/local.php` sebelum upload:

```php
define('DB_HOST', 'localhost');      // sesuai hosting
define('DB_NAME', 'nama_database');
define('DB_USER', 'user_database');
define('DB_PASS', 'password_database');

define('APP_KEY', '...');            // buat baru: php -r "echo bin2hex(random_bytes(32));"

define('TRUST_PROXY', true);         // aktifkan bila pakai Cloudflare / reverse proxy
define('FORCE_HTTPS', true);         // aktifkan setelah SSL terpasang
```

Catatan:

- `BASE_URL` terdeteksi otomatis. Set manual hanya bila deteksi salah
  (misalnya aplikasi di belakang proxy dengan path alias).
- `FORCE_HTTPS` ditangani di PHP, jadi tetap bekerja walaupun mod_rewrite
  tidak tersedia. Jangan aktifkan bila SSL belum terpasang.
- Bila hosting memakai **Nginx**, `.htaccess` tidak dibaca. Tambahkan aturan
  manual: blok akses ke `/config/`, `/includes/`, `/storage/`, `/tools/`,
  `/docs/`, dan `/admin/_*.php`; serta `try_files $uri $uri/ /404.php`.

---

## 5. Izin folder

Berikan izin tulis (`0755`, atau `0775` bila group web server sesuai) pada:

```
storage/logs/
storage/backups/
storage/image-originals/
assets/uploads/
assets/uploads/armada/
assets/uploads/articles/
assets/uploads/konten/
assets/uploads/transaksi/
assets/uploads/umum/
```

Tidak perlu `0777`.

---

## 6. Domain & SEO

1. Login admin → menu **SEO** → isi **Domain Kanonis** dengan domain asli
   (tanpa `http://`), mis. `simpatitrans.com`.
2. Isi kode verifikasi Google Search Console / Bing bila perlu.
3. Cek `/robots.txt` dan `/sitemap.xml` — keduanya dinamis dan memakai domain
   yang sedang aktif.

---

## 7. Uji setelah upload

Buka dan pastikan tidak ada halaman 500/503:

| URL | Yang dicek |
|---|---|
| `/` | Beranda, CSS & gambar termuat |
| `/rental.php` | Kartu armada, filter, badge BBM |
| `/artikel.php` | Koneksi DB & artikel tampil |
| `/kontak.php` | Form kirim (rate limit aktif) |
| `/robots.txt`, `/sitemap.xml` | Domain di dalamnya sudah benar |
| `/admin/login.php` | Login admin berhasil |

Periksa juga:

- canonical memakai `https://` dan domain produksi;
- browser tidak memberi peringatan *mixed content*;
- upload foto di admin berhasil;
- `storage/logs/php-error.log` tidak bertambah setelah uji coba.

---

## 8. Masalah umum

| Gejala | Penyebab & solusi |
|---|---|
| Halaman 503 "Layanan sedang tidak tersedia" | Kredensial di `local.php` salah / MySQL belum jalan |
| CSS kosong | `asset_url()` salah base URL atau file tidak ikut ter-upload |
| Upload gagal | Folder `assets/uploads/` belum writable, atau ekstensi `fileinfo` mati |
| Canonical masih `http://` | Aktifkan `TRUST_PROXY` bila di balik proxy, lalu `FORCE_HTTPS` |
| File `.sql` bisa dibuka dari browser | `.htaccess` tidak aktif → pindahkan backup keluar web root / atur Nginx |
| Tanggal berbeda dari WITA | Set `APP_TIMEZONE` di `local.php` (default `Asia/Makassar`) |
