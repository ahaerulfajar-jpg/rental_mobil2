# Fase 2 — Optimasi Kinerja & Kualitas Pengalaman

Dokumen ini mencatat pekerjaan Fase 2 pada website **CV. Simpati Trans**
(`http://localhost/rental mobil/`). Fase 2 berfokus pada karakteristik
ISO/IEC 25010 **Performance Efficiency** (efisiensi kinerja) dan
**Usability/Accessibility** (kemudahan penggunaan), tanpa mengubah alur
bisnis yang sudah berjalan.

Ruang lingkup: halaman publik (`index.php`, `rental.php`, `tentang.php`,
`kontak.php`, `tour.php`, `event.php`, `artikel.php`, `artikel-detail.php`).
Halaman admin tidak diubah pada fase ini.

---

## 1. Ringkasan hasil

| Ukuran | Sebelum Fase 2 | Sesudah Fase 2 | Perubahan |
|---|---|---|---|
| Total ukuran folder `assets/` | ± 95 MB | **29,5 MB** (gambar) / 29,9 MB (semua file) | −68 % |
| Transfer halaman beranda `index.php` | ± 9,7 MB | **± 2,3 MB** | −76 % |
| Transfer `event.php` | ± 3,0 MB | **± 1,8 MB** | −40 % |
| Transfer `rental.php` | ± 2,8 MB | **± 1,8–3,0 MB** (tergantung viewport) | −0…35 % |
| Transfer `tentang.php` | belum diukur | **± 0,86 MB** | — |
| CSS `style.css` (gzip) | tanpa kompresi | **10.901 B** | gzip aktif |
| JS `i18n-dict.js` (gzip) | 85.903 B | **28.744 B** | −67 % |
| Pelanggaran axe-core (8 halaman × 3 viewport) | ada | **0 violation** | bersih |
| Overflow horizontal 360–1440 px | 10 px di 1024/1100 | **0 px** | beres |
| Tautan internal rusak | — | **0 dari 101 URL** | semua 200 |

Contoh gambar terbesar yang berhasil dikecilkan:

| File | Sebelum | Sesudah |
|---|---|---|
| `assets/wisata/malino-3.jpg` | 2.990 KB | 259 KB |
| `assets/uploads/articles/4b28…jpg` (cover artikel) | 2.450 KB | 154 KB |
| `assets/mobil/bus.png` | 2.173 KB | 300 KB |
| `assets/mobil/xpander.png` | 956 KB | 313 KB |
| `assets/instansi pemerintah.png` | 1.024 KB | 159 KB (JPEG) |
| `assets/event makassar.png` | 546 KB | 283 KB (JPEG) |
| `assets/outing-kantor.jpg` | 800 KB | 317 KB |
| `assets/konvoi.jpg` | 376 KB | 234 KB |

---

## 2. Perubahan yang dilakukan

### 2.1 Optimasi gambar

Skrip: `tools/optimize-images.ps1` (PowerShell + `System.Drawing`, karena
GD/Imagick tidak tersedia di XAMPP ini).

Cara kerja:

- Hanya memproses `.jpg`, `.jpeg`, dan `.png` di bawah `assets/`.
- Gambar diperkecil bila sisi terpanjang melebihi target, lalu JPEG
  dikompres ulang pada kualitas **82**.
- File asli **selalu** disalin dulu ke `storage/image-originals/` (struktur
  folder dipertahankan) sebelum ditimpa.
- Hanya menimpa file jika hasil baru **lebih kecil**; jika tidak, file
  dilewati.
- PNG yang sudah cukup kecil tidak diubah agar transparansi dan ketajaman
  tetap terjaga.

Target sisi terpanjang:

| Lokasi | Target |
|---|---|
| `assets/wisata/` | 1600 px |
| `assets/uploads/` (gambar artikel) | 1200 px |
| `assets/mobil/` | 900 px |
| Banner hero `BANNNNER *.png` | 1920 px |
| Aset lain di `assets/` | 1200 px |

Catatan penting:

- **Banner hero tetap PNG** (`BANNNNER 1/2/3.png`) karena memiliki
  transparansi asli (nilai alpha minimum = 0). Mengubahnya ke JPEG akan
  memunculkan kotak putih.
- `event makassar.png` dan `instansi pemerintah.png` **tidak** transparan,
  sehingga dikonversi ke JPEG dan referensinya di `event.php` diperbarui.
- Sebelas file `.jpg` di `assets/wisata/` sebenarnya berisi data **WebP**
  (header `RIFF`), sehingga tidak bisa dibaca `System.Drawing`. Ukurannya
  sudah kecil (< 200 KB) dan tetap tampil normal di browser, jadi
  dibiarkan apa adanya.

### 2.2 Kompresi & cache aset

Apache (`C:\xampp\apache\conf\httpd.conf`, backup:
`httpd.conf.bak-fase2`) mengaktifkan modul:

- `mod_deflate`
- `mod_expires`
- `mod_filter` (dibutuhkan `AddOutputFilterByType`)

Aturan di `.htaccess`:

- **gzip** untuk HTML, CSS, JS (`application/javascript`, `text/javascript`,
  `application/x-javascript`), JSON, XML, SVG.
- File yang sudah terkompresi (gambar, zip, mp4, font) tidak dikompres lagi.
- **Cache** CSS/JS 7 hari, gambar/font 30 hari.
- HTML dinamis tetap `no-store, no-cache, must-revalidate` agar perubahan
  konten langsung terlihat.

Verifikasi header:

```
index.php        → 200, Content-Encoding: gzip, Cache-Control: no-store
css/style.css    → 200, gzip, Content-Length: 10901, max-age=604800
js/i18n-dict.js  → 200, gzip, Content-Length: 28744, max-age=604800
assets/*.jpg     → 200, max-age=2592000
```

> **Catatan operasional:** cache busting sudah ditangani otomatis lewat
> `asset_url()` (lihat Fase 3): setiap tag `<link>`/`<script>` memakai
> `?v=<filemtime>`, sehingga perubahan `css/style.css` atau file JS langsung
> terpakai tanpa menunggu cache 7 hari dan tanpa mengganti nama file.

### 2.3 Aksesibilitas

- Daftar centang di beranda (`index.php`, dua tempat) diubah dari `<div>`
  berisi `<li>` menjadi `<ul class="check-list">`; CSS diberi
  `padding: 0; list-style: none;`.
- Input "Catatan" di `rental.php` diberi `<label for="catatan">` dan `id`.
- `#searchCar` diberi `aria-label="Cari nama mobil"`.
- Semua gambar konten mendapat `loading="lazy"` dan `decoding="async"`;
  logo cukup `decoding="async"`.
- Gambar hero artikel (`artikel-detail.php`) memakai `fetchpriority="high"`.
- Sanitasi HTML artikel (`includes/functions.php`) kini:
  - mengizinkan atribut `decoding`;
  - menambahkan `alt=""` bila editor lupa mengisi alt;
  - menambahkan `loading="lazy"` dan `decoding="async"` pada setiap `<img>`.

### 2.4 Perbaikan layout responsif

- `.check-list` tetap dua kolom di desktop, satu kolom di mobile.
- `html { overflow-x: hidden; overflow-x: clip; }` ditambahkan agar animasi
  `.reveal.right` (`translateX(50px)`) tidak menimbulkan scroll horizontal
  di lebar 1024/1100 px. Fallback `hidden` dipakai untuk browser lama.
- Elemen `<img id="lbImg">` di `tour.php` tidak lagi memakai `src=""`
  (menghindari permintaan gambar kosong dan ikon rusak sebelum lightbox
  dibuka).

---

## 3. Cara menjalankan ulang optimasi gambar

Prasyarat: PowerShell 5.1 (bawaan Windows) dan akses tulis ke folder
proyek.

```powershell
# 1. Lihat rencana tanpa mengubah file
powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1 -DryRun

# 2. Jalankan optimasi
powershell -ExecutionPolicy Bypass -File tools\optimize-images.ps1
```

Laporan ditampilkan di konsol dengan kolom: file, ukuran sebelum (KB),
dimensi lama, dimensi baru, dan status (`hemat …`, `dilewati`, atau
`GAGAL`).

Skrip aman dijalankan berulang: gambar yang sudah kecil akan dilewati.

### Restore gambar asli

Semua original ada di `storage/image-originals/` dengan struktur folder
yang sama seperti `assets/`.

```powershell
# Restore satu file
Copy-Item "storage\image-originals\assets\wisata\malino-3.jpg" `
          "assets\wisata\malino-3.jpg" -Force

# Restore seluruh gambar
robocopy "storage\image-originals\assets" "assets" /E
```

`storage/` diblokir dari akses web (lihat `storage/.htaccess`), jadi
original tidak bisa diunduh pengunjung.

---

## 4. Verifikasi yang sudah dilakukan

Uji otomatis memakai Chrome headless + CDP (skrip di folder sementara
`%TEMP%\opencode\`), axe-core, dan `curl`.

- **axe-core**: 8 halaman publik × viewport 1440/1024/390 → **0 violation**
  (termasuk aturan `listitem` dan `label`).
- **Overflow horizontal**: 0 px pada 360, 390, 768, 1024, 1440.
- **Tautan internal**: 101 URL → semua `200`.
- **Gambar**: tidak ada gambar rusak setelah halaman di-scroll. Gambar di
  slider wisata beranda (`index.php`) memang baru dimuat saat digeser
  horizontal karena `loading="lazy"`; semuanya termuat normal (1600 px)
  ketika masuk viewport.
- **Referensi CSS**: semua `url()` gambar di `css/*.css` → `200` (satu
  kecocokan `url(%23n)` adalah filter di dalam data URI SVG, bukan file).
- **Kalkulator harga** `rental.php`: pilih armada + 3 hari →
  `Rp 1.200.000` dan tautan WhatsApp terisi.
- **Menu mobile**: klik burger → `aria-expanded="true"`,
  `.nav-menu` terlihat penuh di viewport, body terkunci; `Escape` dan klik
  ulang menutup menu.
- **FAQ**: item pertama terbuka secara default; klik item kedua membuka
  item tersebut dan menutup yang lain; klik lagi menutupnya.
- **Filter/pencarian armada**: pencarian "avanza" → 1 kartu; filter SUV →
  2 kartu.
- **Form kontak** (`api/contact.php`): valid → `200` + 1 baris DB; tanpa
  nama → `422`; honeypot → `200` tanpa baris; cross-origin → `403`;
  permintaan ke-6 dalam 10 menit → `429`.
- **Analytics** (`api/analytics-track.php`): valid → `200`; cross-origin →
  `403`.
- **Admin**: 12 halaman utama (dengan sesi uji) → `200`.
- **JavaScript**: tidak ada error di 8 halaman × 2 viewport.
- **PHP lint**: 61 file PHP → 0 error.
- **Struktur HTML**: 8 halaman publik → tidak ada tag tidak tertutup; semua
  `<li>` berada di dalam `<ul>`; 0 `<img>` tanpa `alt`; semua input punya
  label/`aria-label` (kecuali honeypot yang memang `aria-hidden`).
- **Folder internal**: `config/`, `includes/`, `tools/`, `storage/`, dan
  `.htaccess` → `403`; halaman publik dan admin tetap `200`.
- Data uji (customer, event analytics, rate limit) dan log sudah
  dibersihkan setelah pengujian.

---

## 5. Berkas yang berubah

| Berkas | Perubahan |
|---|---|
| `tools/optimize-images.ps1` | Perbaikan bug handle GDI+, penimpaan aman, target ukuran, laporan status |
| `.htaccess` | Aturan `mod_deflate` dan `mod_expires` |
| `C:\xampp\apache\conf\httpd.conf` | Aktifkan `deflate_module`, `expires_module`, `filter_module` (backup `httpd.conf.bak-fase2`) |
| `css/style.css` | `.check-list` (list-style), `overflow-x: clip`, media query |
| `index.php` | `<ul class="check-list">`, `loading="lazy"` + `decoding="async"` |
| `rental.php` | Label "Catatan", `aria-label` pencarian, logo `decoding` |
| `event.php` | Referensi gambar JPEG hasil konversi |
| `tour.php` | `<img id="lbImg">` tanpa `src=""` |
| `artikel-detail.php` | `fetchpriority="high"` pada gambar hero |
| `includes/functions.php` | Sanitasi `<img>`: `alt`, `loading`, `decoding` |
| `includes/.htaccess` | Tolak akses HTTP langsung ke partial/fungsi internal |
| `docs/.htaccess` | Dokumentasi internal tidak diakses lewat browser |
| `tentang.php`, `kontak.php`, `artikel.php`, `includes/article-chrome.php` | `decoding="async"` pada logo |
| `assets/**` | 62+ gambar diperkecil/dikonversi |
| `storage/image-originals/**` | Backup 73 file asli |

---

## 6. Hal yang belum dikerjakan (kandidat lanjutan)

1. ~~**Cache busting** otomatis untuk CSS/JS~~ — **selesai di Fase 3**
   lewat `asset_url()` (`?v=<filemtime>`).
2. Konversi aset besar ke **WebP/AVIF** + `<picture>` untuk penghematan
   lebih lanjut (butuh encoder; saat ini tidak tersedia).
3. `srcset`/`sizes` responsif agar ponsel tidak mengunduh gambar 1600 px.
4. Pemisahan CSS kritis (critical CSS) dan penundaan JS non-esensial.
5. ~~Dokumentasi Fase 1 (hardening) dan Fase 3 (maintainability)~~ —
   **selesai**: `README.md` dan `docs/` (arsitektur, database, operasional,
   standar kode, catatan Fase 3).
