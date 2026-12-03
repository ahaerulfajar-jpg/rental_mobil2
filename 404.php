<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/error-page.php';

app_render_error_page(
  404,
  'Halaman Tidak Ditemukan',
  'Tautan yang Anda buka mungkin sudah berubah atau tidak tersedia. Silakan kembali ke beranda untuk melanjutkan.'
);
