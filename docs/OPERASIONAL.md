# Panduan Operasional

Untuk operator dan pengelola teknis website **CV. Simpati Trans**.
Berisi rutinitas, backup, deploy, dan penanganan masalah umum.

Semua perintah dijalankan dari root proyek
(`C:\xampp\htdocs\rental mobil`) dengan PHP XAMPP.

---

## 1. Menjalankan aplikasi

1. Buka **XAMPP Control Panel**.
2. Start **Apache** dan **MySQL**.
3. Buka <http://localhost/rental%20mobil/>.
4. Panel admin: <http://localhost/rental%20mobil/admin/login.php>.

Bila Apache gagal start, periksa port 80/443 dipakai aplikasi lain
(Skype, IIS, service lain) atau jalankan XAMPP sebagai administrator.

---

## 2. Rutinitas pemeliharaan

### Harian

- Periksa permintaan baru di menu **Pemesanan** / **Penawaran Harga**.
- Verifikasi pembayaran yang masuk (`Pembayaran` → status
  `menunggu_verifikasi`).
- Pastikan tidak ada pesan error di `storage/logs/php-error.log`.

### Mingguan

```powershell
C:\xampp\php\php.exe tools\check-health.php
C:\xampp\php\php.exe tools\backup-db.php
```

- Unduh/salin satu backup terbaru ke lokasi lain (bukan hanya folder
  `storage/backups/` di server yang sama).
- Cek ruang disk; folder `assets/uploads/` bertambah seiring unggahan.

### Bulanan

```powershell
C:\xampp\php\php.exe tools\check-health.php --lint
C:\xampp\php\php.exe tools\prune-activity-logs.php --dry-run
C:\xampp\php\php.exe tools\prune-analytics.php --dry-run
```

- Tinjau akun admin (`Pengguna Admin`), nonaktifkan yang tidak dipakai.
- Tinjau `storage/backups/` (hanya 14 file terbaru disimpan otomatis).
- Periksa ukuran `storage/logs/`; kosongkan bila sudah sangat besar
  setelah isinya dicatat.

---

## 3. Backup & restore

### Backup

```powershell
C:\xampp\php\php.exe tools\backup-db.php
```

Hasil: `storage/backups/simpati_trans-YYYYmmdd-HHMMSS.sql`.
Skrip menyimpan **14 file terbaru** dan menghapus sisanya.

Yang **tidak** masuk backup database: file unggahan
(`assets/uploads/`), gambar asli (`storage/image-originals/`), dan
`config/local.php`. Salin folder-folder itu terpisah secara berkala.

### Restore

```powershell
# 1. Backup kondisi sekarang dulu
C:\xampp\php\php.exe tools\backup-db.php

# 2. Restore
C:\xampp\mysql\bin\mysql.exe -u root simpati_trans < storage\backups\simpati_trans-YYYYmmdd-HHMMSS.sql

# 3. Verifikasi
C:\xampp\php\php.exe tools\check-health.php
```

Setelah restore: login admin, buka satu halaman publik, dan cek satu
penawaran/pemesanan untuk memastikan data kembali utuh.

---

## 4. Log

| File | Isi |
|---|---|
| `storage/logs/php-error.log` | Error/warning PHP dan error fatal |
| `storage/logs/app.log` | Kejadian aplikasi (rate limit gagal, dsb.) |

Aturan:

- Jangan menghapus log saat sedang menelusuri masalah; salin dulu.
- Log tidak dapat diakses lewat browser (`storage/.htaccess` → 403).
- Bila `php-error.log` terus bertambah, cari pesan yang berulang dan
  perbaiki akar masalahnya, bukan hanya menghapus file.

---

## 5. Health check

```powershell
C:\xampp\php\php.exe tools\check-health.php
C:\xampp\php\php.exe tools\check-health.php --lint
```

Yang diperiksa: versi PHP, ekstensi wajib, `config/local.php`, `APP_KEY`,
folder yang harus bisa ditulis, proteksi folder internal, koneksi database
dan tabel inti, jumlah admin/armada, aset CSS/JS yang dipanggil
`asset_url()`, serta ukuran log dan encoding file (BOM/mojibake).

Kode keluar `1` bila ada status **FAIL**, sehingga bisa dipakai di skrip
deploy:

```powershell
C:\xampp\php\php.exe tools\check-health.php --lint
if ($LASTEXITCODE -ne 0) { Write-Error "Health check gagal" }
```

---

## 6. Deploy / memindahkan aplikasi

Aplikasi tidak terikat path tertentu; `BASE_URL` dideteksi otomatis.

Langkah pindah server:

1. Backup database di server lama.
2. Salin seluruh folder proyek (termasuk `assets/uploads/` dan
   `storage/image-originals/`).
3. Salin `config/local.php` (atau buat baru dari
   `config/local.example.php`).
4. Impor database di server baru.
5. Pastikan folder `storage/logs`, `storage/backups`,
   `storage/image-originals`, `assets/uploads` bisa ditulis web server.
6. Jalankan `php tools/check-health.php` di server baru.
7. Uji: beranda, satu halaman armada, form kontak, login admin, dan cetak
   penawaran.

Bila berada di balik reverse proxy, set `BASE_URL` dan `TRUST_PROXY` di
`config/local.php` agar URL dan IP klien benar.

---

## 7. Akun & keamanan

- **Akun pertama**: buka `admin/setup.php` sekali bila belum ada admin,
  lalu segera login dan ganti kata sandi. Batasi akses ke file setup.
- **Peran**: berikan akses minimum yang diperlukan
  (`operasional`, `keuangan`, `konten`, `admin`, `super_admin`).
- **Kata sandi**: minimal 8 karakter, unik, disimpan sebagai hash oleh
  aplikasi.
- **`APP_KEY`**: nilai acak 64 karakter hex di `config/local.php`; dipakai
  untuk hash identifier rate limit. Ganti hanya bila bersedia
  mereset bucket rate limit.
- **`config/local.php`**: jangan dibagikan, jangan diunggah ke repository
  publik, dan jangan taruh di folder yang dapat diakses web.

---

## 8. Troubleshooting

| Gejala | Kemungkinan penyebab | Tindakan |
|---|---|---|
| Halaman 503 | MySQL mati / kredensial salah | Start MySQL; cek `DB_*` di `config/local.php`; lihat log |
| Halaman 500 | Error PHP | Lihat `storage/logs/php-error.log`; jalankan `--lint` |
| Semua halaman 404 | `mod_rewrite` mati / `.htaccess` tidak terbaca | Aktifkan `mod_rewrite`, cek `AllowOverride All` |
| CSS/JS tidak berubah setelah diedit | Browser cache | Pastikan halaman memakai `asset_url()`; hard refresh sekali |
| Form kontak selalu 429 | Rate limit (5/10 menit) | Tunggu 10 menit atau kosongkan bucket `contact` di `rental_rate_limits` |
| Form kontak 403 | Request lintas origin | Pastikan form dibuka dari domain yang sama |
| Upload gagal | Ukuran/tipe tidak diizinkan atau folder tidak writable | Cek pesan; pastikan `assets/uploads/` writable |
| Login admin berhasil lalu logout sendiri | Cookie sesi ditolak / waktu server | Cek `session.save_path`, jam server, dan HTTPS |
| Gambar tidak tampil | Path salah atau file hilang | Cek `assets/`; jalankan health check |
| Halaman admin kosong | Aset `admin.css` tidak termuat | Cek `asset_url('admin/admin.css')` dan header 200 |

---

## 9. Data yang tidak boleh dihapus

- Folder `storage/image-originals/` — sumber gambar asli untuk restore.
- `config/local.php` — kredensial; tanpa ini aplikasi memakai default.
- Tabel `rental_settings` — pengaturan situs dan format dokumen.
- Baris `rental_activity_logs` dengan `module='auth'` — jejak login.

---

## 10. Optimasi gambar

```powershell
# Lihat rencana tanpa mengubah file
powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1 -DryRun

# Jalankan (gambar asli disimpan di storage/image-originals/)
powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1
```

Catatan: beberapa file `.jpg` di `assets/wisata/` sebenarnya berformat
WebP. Ini tidak mengganggu browser; jangan mengubah ekstensinya tanpa
menguji tampilan.
