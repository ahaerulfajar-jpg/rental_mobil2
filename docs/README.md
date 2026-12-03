# Dokumentasi Internal — CV. Simpati Trans

Folder ini berisi dokumentasi teknis untuk pengembang dan operator.
Tidak dapat diakses lewat browser (`docs/.htaccess` menolak semua request).

| Dokumen | Untuk siapa | Isi |
|---|---|---|
| [../README.md](../README.md) | Semua | Gambaran proyek, instalasi, perintah, peta folder |
| [ARSITEKTUR.md](ARSITEKTUR.md) | Pengembang | Alur request, lapisan kode, API, peran admin, penanganan error |
| [DATABASE.md](DATABASE.md) | Pengembang/operator | Daftar tabel, relasi, siklus data, backup |
| [OPERASIONAL.md](OPERASIONAL.md) | Operator | Backup/restore, log, deploy, troubleshooting, pemeliharaan rutin |
| [KODE-STANDAR.md](KODE-STANDAR.md) | Pengembang | Gaya kode, escape, SQL, CSRF, aset, checklist perubahan |
| [FASE-2-OPTIMASI.md](FASE-2-OPTIMASI.md) | Pengembang | Optimasi gambar, kompresi/cache, aksesibilitas |
| [FASE-3-MAINTAINABILITY.md](FASE-3-MAINTAINABILITY.md) | Pengembang | Cache busting, health check, perapian dokumentasi |

## Aturan singkat

1. Baca `KODE-STANDAR.md` sebelum mengubah kode.
2. Jalankan `php tools/check-health.php --lint` sebelum dan sesudah perubahan.
3. Backup database sebelum perubahan skema/data penting:
   `php tools/backup-db.php`.
4. Jangan menaruh kredensial di kode; gunakan `config/local.php`.
5. `storage/` hanya untuk data runtime (log, backup, gambar asli) — jangan
   dijadikan tempat file yang perlu diakses publik.
