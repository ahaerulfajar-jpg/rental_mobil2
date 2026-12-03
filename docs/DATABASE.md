# Basis Data

Database: **MySQL/MariaDB**, nama `simpati_trans`, charset `utf8mb4`.
Semua tabel memakai prefix `rental_`. Total 24 tabel.

Dokumen ini menjelaskan isi tabel, relasi penting, dan siklus data supaya
perubahan skema tidak merusak alur bisnis.

---

## 1. Kelompok tabel

### Master data

| Tabel | Isi | Catatan |
|---|---|---|
| `rental_admin_users` | Akun admin | `role`: `super_admin`, `admin`, `operasional`, `keuangan`, `konten`; `status`: `aktif`/`nonaktif` |
| `rental_categories` | Kategori mobil | `status`: `aktif`/`nonaktif` |
| `rental_vehicles` | Model mobil yang ditawarkan | Harga di `price` + `price_period`/`period_hours`; `status` publikasi; `operational_status`; `fuel_included` (0/1) menandai harga sudah termasuk BBM; `facilities` (`TEXT`, legacy) dipertahankan untuk data lama, tidak diinput dari admin |
| `rental_vehicle_units` | Unit fisik per model | Plat, rangka, mesin; `status`: `tersedia`/`perawatan`/`nonaktif` |
| `rental_customers` | Data pelanggan | Identitas (KTP/SIM) + file |
| `rental_settings` | Pengaturan situs & dokumen | Key-value; daftar key di bagian 5 |

Satu model (`rental_vehicles`) bisa punya banyak unit
(`rental_vehicle_units`). Harga ada di level model; plat dan kondisi ada di
level unit. Kolom `facilities` bersifat legacy/read-only dan tidak lagi
ditampilkan di kartu mobil.

### Konten website

| Tabel | Isi |
|---|---|
| `rental_articles` | Artikel (judul, slug, isi, cover, status `draf`/`terbit`, views) |
| `rental_article_categories` | Kategori artikel |
| `rental_faqs` | FAQ beranda |
| `rental_testimonials` | Testimoni pelanggan |
| `rental_banners` | Banner (disiapkan; saat ini hero memakai gambar statis) |

### Alur penjualan & operasional

| Tabel | Isi |
|---|---|
| `rental_inquiries` | Permintaan masuk dari form publik / input admin |
| `rental_quotations` | Penawaran harga (header) |
| `rental_quotation_items` | Baris kendaraan dalam penawaran |
| `rental_bookings` | Pemesanan yang sudah dikonfirmasi |
| `rental_booking_units` | Unit yang dialokasikan ke pemesanan |
| `rental_booking_unit_requirements` | Kebutuhan jumlah unit per model (dari penawaran) |
| `rental_payments` | Pembayaran (DP, pelunasan, tambahan, refund) |
| `rental_expenses` | Pengeluaran operasional |
| `rental_maintenance` | Perawatan kendaraan |
| `rental_transactions` | Serah terima & pengembalian unit |
| `rental_transaction_photos` | Foto bukti serah terima / pengembalian / kerusakan |

### Analitik & jejak audit

| Tabel | Isi |
|---|---|
| `rental_analytics_events` | Event kunjungan (`page_view`, klik WA, dsb.) tanpa IP mentah |
| `rental_activity_logs` | Riwayat aktivitas admin; `old_values`/`new_values` berisi JSON |
| `rental_rate_limits` | Bucket rate limit endpoint publik (hash IP+UA) |

---

## 2. Relasi utama

```
rental_categories 1─n rental_vehicles 1─n rental_vehicle_units
rental_customers  1─n rental_inquiries 1─n rental_bookings
rental_quotations 1─n rental_quotation_items
rental_quotations 1─1 rental_bookings        (lewat bookings.quotation_id)
rental_bookings   1─n rental_booking_units ─n rental_vehicle_units
rental_bookings   1─n rental_booking_unit_requirements
rental_bookings   1─n rental_payments
rental_bookings   1─n rental_expenses
rental_bookings   1─1 rental_transactions    (per serah terima)
rental_transactions 1─n rental_transaction_photos
rental_admin_users 1─n rental_activity_logs
```

Foreign key aktif untuk relasi di atas (kecuali `rental_bookings.quotation_id`
yang dihubungkan di level aplikasi). Penghapusan data master yang masih
dipakai transaksi akan ditolak database — ini disengaja agar riwayat tidak
hilang.

---

## 3. Status & arti

| Tabel | Kolom | Nilai |
|---|---|---|
| `rental_inquiries` | `status` | `baru`, `diproses`, `menunggu_jawaban`, `berhasil`, `tidak_jadi` |
| `rental_quotations` | `status` | `draft`, `sent`, `accepted`, `rejected`, `expired`, `cancelled` |
| `rental_bookings` | `status` | `menunggu_konfirmasi`, `dikonfirmasi`, `berlangsung`, `ditolak`, `dibatalkan`, `selesai` |
| `rental_payments` | `status` | `menunggu_verifikasi`, `terverifikasi`, `ditolak`, `dikembalikan` |
| `rental_payments` | `payment_type` | `dp`, `pelunasan`, `tambahan`, `refund` |
| `rental_payments` | `method` | `transfer`, `tunai`, `qris`, `lainnya` |
| `rental_transactions` | `status` | `berlangsung`, `dikembalikan`, `selesai` |
| `rental_transaction_photos` | `phase` | `serah_terima`, `pengembalian`, `kerusakan` |
| `rental_vehicle_units` | `status` | `tersedia`, `perawatan`, `nonaktif` |
| `rental_maintenance` | `status` | `dijadwalkan`, `proses`, `selesai`, `dibatalkan` |
| `rental_articles` | `status` | `draf`, `terbit` |

Penawaran `draft`/`sent` yang melewati `valid_until` otomatis diubah
menjadi `expired` saat halaman penawaran dibuka.

---

## 4. Siklus data bisnis

```
Form kontak publik
   └─ rental_inquiries (baru)
        └─ Penawaran harga  → rental_quotations + rental_quotation_items
             ├─ ditolak/expired → selesai
             └─ accepted
                  └─ Pemesanan → rental_bookings (+ booking_units,
                                  booking_unit_requirements)
                       ├─ Pembayaran → rental_payments (verifikasi)
                       ├─ Serah terima → rental_transactions (berlangsung)
                       │     └─ foto → rental_transaction_photos
                       └─ Pengembalian → transactions (dikembalikan/selesai)
                            └─ Pengeluaran → rental_expenses
```

Poin penting:

- **Harga disalin saat transaksi** (`price_snapshot`, `line_total`) agar
  perubahan harga model tidak mengubah dokumen lama.
- **Ketersediaan unit** diperiksa saat konfirmasi booking berdasarkan
  rentang `start_at`–`end_at`.
- **Pembayaran** harus diverifikasi admin sebelum dianggap sah.
- **Serah terima** mencatat odometer, bahan bakar, dan foto kondisi; ini
  dasar penyelesaian sengketa kerusakan.
- **Penghapusan** data master sebaiknya lewat status nonaktif, bukan
  `DELETE`, agar riwayat transaksi tetap utuh.

---

## 5. Pengaturan (`rental_settings`)

Key yang dipakai aplikasi:

| Key | Fungsi |
|---|---|
| `company_name`, `company_phone`, `company_website`, `company_npwp` | Identitas di dokumen |
| `alamat`, `email`, `jam_operasional`, `instagram`, `wa_number` | Kontak di halaman publik |
| `bank_name`, `bank_account_number`, `bank_account_name` | Info pembayaran di kwitansi/penawaran |
| `quotation_prefix`, `quotation_terms`, `quotation_footer`, `quotation_validity_days` | Format & isi dokumen penawaran |
| `activity_last_purge_at` | Penanda pembersihan log aktivitas terakhir |

Nilai dibaca lewat `get_setting($key, $default)`; perubahan dilakukan dari
`admin/settings.php` atau `admin/quotation-settings.php`.

---

## 6. Retensi & pembersihan

| Data | Aturan |
|---|---|
| `rental_activity_logs` | Dihapus setelah 30 hari, **kecuali** `module='auth'` (login/logout) yang disimpan permanen |
| `rental_analytics_events` | Tidak dibersihkan otomatis; jalankan `tools/prune-analytics.php` bila perlu (default retensi 365 hari) |
| `rental_rate_limits` | Baris kedaluwarsa dibersihkan otomatis (probabilistik) dan oleh health check |
| Backup database | `storage/backups/`, disimpan 14 file terbaru |

Pembersihan manual:

```powershell
C:\xampp\php\php.exe tools\prune-activity-logs.php --dry-run
C:\xampp\php\php.exe tools\prune-activity-logs.php
```

---

## 7. Perubahan skema

Aturan:

1. Backup dulu: `C:\xampp\php\php.exe tools\backup-db.php`.
2. Buat skrip migrasi di `tools/migrate-*.php`; jangan mengubah data manual
   lewat phpMyAdmin tanpa catatan.
3. Migrasi harus **idempoten**: periksa `SHOW TABLES`/`SHOW COLUMNS` sebelum
   `CREATE`/`ALTER`, sehingga aman dijalankan ulang.
4. Perbarui dokumen ini bila menambah tabel/kolom/status.
5. Jalankan `php tools/check-health.php` setelah migrasi.

Migrasi yang sudah ada:

| Skrip | Untuk |
|---|---|
| `migrate-articles.php` | Tabel & seed artikel |
| `migrate-quotation-approval.php` | Alur penawaran → booking → kwitansi |
| `migrate-multi-unit-booking.php` | Booking banyak unit |
| `migrate-booking-requirements.php` | Kebutuhan unit dari penawaran |
| `migrate-booking-ongoing-status.php` | Status booking `berlangsung` |
| `migrate-transaction-photos.php` | Foto bukti transaksi |
| `migrate-rate-limits.php` | Tabel rate limit |
| `migrate-vehicle-fuel-included.php` | Kolom `fuel_included` + penanda BBM per model |

---

## 8. Backup & restore

```powershell
# Backup (menyimpan 14 file terbaru)
C:\xampp\php\php.exe tools\backup-db.php

# Restore
C:\xampp\mysql\bin\mysql.exe -u root simpati_trans < storage\backups\simpati_trans-YYYYmmdd-HHMMSS.sql
```

Sebelum restore: hentikan akses admin, backup kondisi saat ini, lalu uji
login dan satu halaman publik setelah restore.
