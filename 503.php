<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/error-page.php';

if (!headers_sent()) {
  header('Retry-After: 60');
}

app_render_error_page(
  503,
  'Layanan Sedang Tidak Tersedia',
  'Kami sedang melakukan pemeliharaan singkat atau menghadapi gangguan sementara. Silakan muat ulang halaman beberapa saat lagi.'
);
