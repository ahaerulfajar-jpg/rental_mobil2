# Standar Kode & Checklist Perubahan

Panduan singkat agar kode tetap konsisten dan aman. Proyek ini tidak
memakai framework, jadi konvensi berikut adalah pengganti aturan otomatis.

---

## 1. Gaya PHP

- PHP 8.x, tanpa framework, tanpa Composer.
- Indentasi **4 spasi**; kurung kurawal gaya `function foo() { … }`
  (mengikuti kode yang ada, bukan PSR-12 ketat).
- Nama fungsi: `snake_case` (`get_armada`, `admin_log`).
- Nama variabel: `$snake_case`; konstanta: `UPPER_SNAKE`.
- Satu file = satu tanggung jawab utama (halaman, endpoint, atau helper).
- Selalu `require_once` dengan `__DIR__`, jangan path relatif terhadap CWD.
- Simpan semua file sebagai **UTF-8 tanpa BOM**. Jangan menyalin teks dari
  aplikasi yang memakai Windows-1252/ANSI, karena karakter seperti `—`,
  `★`, `·`, `©` akan berubah menjadi `â€”`, `â˜…`, `Â·`, `Â©`.
- Jangan menambah dependency eksternal tanpa kebutuhan mendesak.

Struktur awal file halaman:

```php
<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/functions.php';
```

Struktur awal file admin:

```php
<?php
require_once __DIR__ . '/_init.php';
admin_require_role(['admin']);
```

---

## 2. Escape output (wajib)

| Konteks | Fungsi |
|---|---|
| HTML halaman publik | `e($value)` |
| HTML panel admin | `h($value)` |
| JSON | `json_encode(..., JSON_UNESCAPED_UNICODE)` |
| Atribut | tetap pakai `e()`/`h()` di dalam tanda kutip |

```php
<h2><?= e($article['title']) ?></h2>
<a href="<?= e($url) ?>">
```

HTML dari editor artikel **wajib** dibersihkan:

```php
$html = sanitize_article_html($_POST['content'] ?? '');
```

Jangan pernah mencetak `$_GET`, `$_POST`, atau data DB tanpa escape.

---

## 3. Database

- Selalu prepared statement; jangan menyusun SQL dari input.

```php
$stmt = $pdo->prepare('SELECT * FROM rental_vehicles WHERE id = ?');
$stmt->execute([$id]);
```

- Untuk daftar `IN (...)`, buat placeholder dinamis, jangan menyisipkan
  nilai langsung.
- Transaksi (`beginTransaction`/`commit`/`rollBack`) untuk operasi yang
  mengubah beberapa tabel sekaligus (booking + unit + pembayaran).
- Simpan uang sebagai angka; format hanya saat tampil (`rupiah()`).
- Jangan mengandalkan `lastInsertId()` lintas koneksi berbeda.

---

## 4. Form & CSRF

Semua form admin:

```php
<form method="post">
  <?= csrf_field() ?>
  …
</form>
```

Saat memproses POST:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    // validasi input
}
```

Aturan tambahan:

- Validasi di server; validasi HTML hanya untuk kenyamanan.
- Gunakan `admin_flash('success', '...')` lalu `redirect()` setelah sukses
  (pola POST → Redirect → GET) agar refresh tidak mengirim ulang data.
- Untuk aksi hapus, gunakan POST + CSRF, bukan link GET.

---

## 5. Upload file

Gunakan helper admin, jangan `move_uploaded_file()` langsung:

```php
$upload = admin_upload('foto', 'transaksi');  // nama field, subfolder
if (!$upload['ok']) { /* tampilkan pesan */ }
```

- Nama file diacak; ekstensi dan MIME diperiksa; ukuran dibatasi.
- Simpan **path relatif** di database, bukan URL lengkap.
- Hapus file lama dengan `admin_delete_upload()` saat mengganti gambar.
- Folder tujuan harus berada di `assets/uploads/` (bisa diakses publik).
  Jangan menyimpan unggahan di `storage/`.

---

## 6. Aset CSS/JS

Selalu lewat `asset_url()`:

```php
<link rel="stylesheet" href="<?= e(asset_url('css/style.css')) ?>">
<script src="<?= e(asset_url('js/main.js')) ?>"></script>
```

Alasannya: `asset_url()` menambahkan `?v=<filemtime>` sehingga perubahan
file langsung terpakai meski browser menyimpan cache 7/30 hari.

Aturan:

- Jangan menulis `css/style.css` tanpa `asset_url()`.
- Jangan menambah angka versi manual (`?v=1.2`); cukup simpan file.
- Aset pihak ketiga (Google Fonts, Quill) boleh memakai URL CDN apa adanya.
- CSS baru: taruh di `css/`, impor hanya di halaman yang membutuhkan.
- JS baru: taruh di `js/`, bungkus dengan IIFE dan `'use strict'` bila
  berdiri sendiri.

---

## 7. JavaScript

- Tidak ada bundler; tulis JS yang bisa dijalankan browser langsung.
- Gunakan `document.getElementById` / `querySelector` dan **cek null**
  sebelum memakai elemen (halaman berbeda memuat skrip berbeda).
- Jangan menaruh logika bisnis sensitif di JS (harga final, stok,
  verifikasi pembayaran) — semuanya harus divalidasi di server.
- Untuk permintaan ke endpoint publik, tangani `fetch` gagal dan status
  non-2xx; tampilkan pesan yang ramah, bukan error mentah.
- Hindari `alert()` untuk hal yang bisa ditampilkan inline; `alert()`
  hanya untuk validasi singkat yang sudah ada.

---

## 8. CSS

- Variabel warna/jarak didefinisikan di `css/style.css` (`--red`,
  `--navy`, `--line`, `--radius-lg`, …). Gunakan variabel, jangan
  mengulang nilai hex baru.
- Kelas memakai `kebab-case`; state memakai `is-`/`has-`.
- Jangan memakai `!important` kecuali menimpa gaya pihak ketiga.
- Perhatikan `overflow-x`: sudah ada `overflow-x: clip` global untuk
  menahan elemen dekoratif; jangan menambah elemen yang keluar viewport
  tanpa alasan.
- Uji di lebar 360, 390, 768, 1024, dan 1440 px.

---

## 9. Error & log

- Jangan menampilkan `$e->getMessage()` ke pengunjung.
- Catat kejadian penting dengan `app_log($message, $context)`; jangan
  mencatat kata sandi, token, atau data pribadi lengkap.
- Endpoint JSON: balas `{ok:false, message:"..."}` dengan status yang
  tepat (400/403/422/429), bukan halaman HTML.
- Gunakan `Throwable` saat menangkap error agar `Error` ikut tertangani.

---

## 10. Penamaan & penempatan file

| Jenis | Lokasi | Contoh |
|---|---|---|
| Halaman publik | root | `rental.php` |
| Endpoint JSON | `api/` | `api/contact.php` |
| Modul admin | `admin/` | `admin/bookings.php` |
| Helper bersama | `includes/` | `includes/functions.php` |
| Bootstrap/konfigurasi | `config/` | `config/app.php` |
| Alat CLI | `tools/` | `tools/backup-db.php` |
| Dokumentasi | `docs/` | `docs/DATABASE.md` |
| Data runtime | `storage/` | `storage/logs/`, `storage/backups/` |

Jangan menaruh file yang perlu diakses browser di `config/`, `includes/`,
`tools/`, `storage/`, atau `docs/` — folder itu diblokir Apache.

### Badge BBM armada & ikon

- Badge "BBM Termasuk" berasal dari kolom `fuel_included` (checkbox di
  `admin/vehicles.php`), bukan dari teks fasilitas. Badge hanya tampil bila
  checkbox dicentang.
- Kolom `rental_vehicles.facilities` (`TEXT`, teks dipisah koma) adalah data
  legacy. Dipertahankan untuk kompatibilitas, tetapi tidak lagi diinput dari
  admin maupun ditampilkan di kartu mobil.
- Kartu mobil hanya menampilkan info inti: jumlah kursi (`capacity`), layanan
  `driver` / `lepas-kunci` (`service_types`), dan badge BBM. Gunakan
  `render_vehicle_fuel_badge($vehicle)` untuk badge tersebut.
- Semua simbol SVG publik ada di satu sprite `includes/icons.php`. Halaman
  publik cukup `require __DIR__ . '/includes/icons.php';`; tambahkan ikon
  baru di file itu, jangan menduplikasi blok sprite per halaman.

---

## 11. Checklist sebelum menyerahkan perubahan

1. `php -l` pada file yang diubah (atau `tools/check-health.php --lint`).
2. Halaman terkait dibuka di browser: tidak ada error, layout utuh.
3. Data dari DB/URL sudah di-escape.
4. Query memakai prepared statement.
5. Form POST memakai `csrf_field()` + `verify_csrf()`.
6. Aset baru dirujuk lewat `asset_url()`.
7. Uji lebar 390 px dan 1440 px.
8. Jalankan `C:\xampp\php\php.exe tools\check-health.php`.
9. Backup database bila menyentuh skema/data penting.
10. Perbarui dokumentasi terkait (`docs/`).

---

## 12. Yang harus dihindari

- `var_dump`, `print_r`, `console.log` yang tertinggal di kode produksi.
- Query dengan input yang ditempel langsung ke string SQL.
- Menyimpan kredensial di file yang ikut terunggah ke web/repository.
- Mengedit `includes/header.php` / `includes/footer.php` — keduanya file
  warisan dan tidak dipakai halaman mana pun.
- Menyimpan file dengan **BOM** atau mencampur encoding (gejala: `â€”`,
  `â˜…`, `Â·`). Jalankan `tools/check-health.php` untuk mendeteksinya.
- Mengubah `assets/` secara massal tanpa `tools/optimize-images.ps1`
  (gambar asli tersimpan di `storage/image-originals/`).
- Menghapus data master yang sudah dipakai transaksi; nonaktifkan saja.
