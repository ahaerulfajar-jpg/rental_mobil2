<?php
/**
 * Kode pelacakan pihak ketiga (Google Tag Manager) untuk halaman publik.
 *
 * Dipanggil dari dalam <head> (tracking_head) dan tepat setelah <body>
 * (tracking_body_open) pada setiap template halaman publik. ID container
 * diambil dari pengaturan admin (menu SEO) sehingga bisa diganti atau
 * dinonaktifkan tanpa mengubah kode.
 */

require_once __DIR__ . '/functions.php';

if (!function_exists('gtm_container_id')) {
    /**
     * ID container GTM yang valid, atau '' bila tidak diisi / formatnya salah.
     * Default dipakai agar tag langsung aktif sebelum admin mengisi field.
     */
    function gtm_container_id(): string
    {
        $id = strtoupper(trim((string)get_setting('gtm_id', 'GTM-KZSDP4ZT')));
        return preg_match('/^GTM-[A-Z0-9]{4,12}$/', $id) === 1 ? $id : '';
    }
}

if (!function_exists('tracking_head')) {
    /** Cetak snippet Google Tag Manager di dalam <head>. */
    function tracking_head(): void
    {
        $id = gtm_container_id();
        if ($id === '') {
            return;
        }
        ?>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','<?= e($id) ?>');</script>
<!-- End Google Tag Manager -->
        <?php
    }
}

if (!function_exists('tracking_body_open')) {
    /** Cetak fallback <noscript> Google Tag Manager tepat setelah <body>. */
    function tracking_body_open(): void
    {
        $id = gtm_container_id();
        if ($id === '') {
            return;
        }
        ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($id) ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
        <?php
    }
}
