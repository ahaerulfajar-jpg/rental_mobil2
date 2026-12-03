<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/error-page.php';

app_log('Halaman 500 ditampilkan', ['uri' => $_SERVER['REQUEST_URI'] ?? '']);

app_render_error_page(
  500,
  'Terjadi Kesalahan',
  'Maaf, terjadi kendala teknis saat memproses permintaan Anda. Tim kami sudah menerima catatan masalah ini.'
);
