<?php
/**
 * Contoh konfigurasi lokal CV. Simpati Trans.
 *
 * Cara pakai:
 *   1. Salin file ini menjadi config/local.php
 *   2. Sesuaikan kredensial database dan APP_KEY
 *   3. Jangan commit config/local.php ke repository publik
 *
 * File ini hanya berisi definisi konstanta; tidak menampilkan apa pun
 * saat diakses langsung.
 */

/* ---------- Database ---------- */
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'simpati_trans');
define('DB_USER', 'root');
define('DB_PASS', '');

/* Kunci acak untuk hashing identifier rate limit (64 karakter hex).
   Buat baru dengan: php -r "echo bin2hex(random_bytes(32));" */
define('APP_KEY', 'ganti-dengan-64-karakter-hex-acak');

/* ---------- Opsional ---------- */

/* Paksa base URL bila auto-detect tidak sesuai (mis. di balik proxy).
   Contoh: define('BASE_URL', '/rental mobil/'); */
// define('BASE_URL', '/rental mobil/');

/* Aktifkan hanya bila aplikasi berada di belakang reverse proxy
   tepercaya (Cloudflare/Nginx) yang mengirim X-Forwarded-Proto. */
// define('TRUST_PROXY', true);

/* Setelah SSL aktif di hosting, paksa semua halaman ke HTTPS.
   Ditangani di PHP agar tetap jalan walaupun mod_rewrite tidak ada. */
// define('FORCE_HTTPS', true);

/* Zona waktu untuk log, invoice, dan tanggal admin. Default: Asia/Makassar. */
// define('APP_TIMEZONE', 'Asia/Makassar');

/* Path mysqldump bila tidak tersedia di PATH (mis. VPS/XAMPP). */
// define('MYSQLDUMP_BIN', '/usr/bin/mysqldump');

/* Identitas situs (opsional). */
// define('SITE_NAME', 'CV. Simpati Trans Makassar');
// define('WA_NUMBER', '6281242265207');
