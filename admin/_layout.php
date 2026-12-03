<?php
function admin_header($title, $active = 'dashboard', $headExtra = '') {
    $flash = admin_take_flash();
    $name = $_SESSION['admin_name'] ?? 'Administrator';
    $role = $_SESSION['admin_role'] ?? 'admin';
    $menus = [
        ['label' => 'Ringkasan', 'items' => [
            ['dashboard', 'Dashboard', 'layout-dashboard', 'index.php']
        ]],
        [
            'label' => 'Master Data',
            'items' => [
                ['vehicles', 'Model Mobil', 'car-front', 'vehicles.php'],
                ['vehicle_units', 'Unit', 'car', 'vehicle-units.php'],
                [
                    'categories',
                    'Kategori Mobil',
                    'tags',
                    'categories.php'
                ]
            ]
        ],
        [
            'label' => 'Operasional Rental',
            'items' => [
                ['quotations', 'Penawaran Harga', 'file-text', 'quotations.php'],
                [
                    'bookings',
                    'Pemesanan',
                    'calendar-check',
                    'bookings.php'
                ],
                [
                    'schedule',
                    'Jadwal Rental',
                    'calendar-days',
                    'schedule.php'
                ],
                [
                    'payments',
                    'Pembayaran',
                    'wallet',
                    'payments.php'
                ],
                [
                    'expenses',
                    'Pengeluaran',
                    'receipt',
                    'expenses.php'
                ],
                [
                    'maintenance',
                    'Perawatan Mobil',
                    'wrench',
                    'maintenance.php'
                ]
            ]
        ],
        [
            'label' => 'Konten Website',
            'items' => [
                ['content', 'FAQ & Testimoni', 'panels-top-left', 'content.php'],
                ['articles', 'Artikel', 'newspaper', 'articles.php'],
                ['article_categories', 'Kategori Artikel', 'tags', 'article-categories.php']
            ]
        ],
        [
            'label' => 'Laporan & Pengaturan',
            'items' => [
                ['analytics', 'Website Analytics', 'chart-no-axes-combined', 'analytics.php'],
                ['reports', 'Laporan', 'chart-no-axes-combined', 'reports.php'],
                ['quotation_settings', 'Pengaturan Dokumen', 'file-cog', 'quotation-settings.php'],
                ['seo', 'SEO Website', 'search', 'seo.php'],
                [
                    'settings',
                    'Pengaturan Website',
                    'sliders-horizontal',
                    'settings.php'
                ],
                [
                    'users',
                    'Pengguna Admin',
                    'user-cog',
                    'users.php'
                ],
                [
                    'activity',
                    'Riwayat Aktivitas',
                    'history',
                    'activity.php'
                ]
            ]
        ]
    ];
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <title><?= h($title) ?> | Admin Simpati Trans</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="<?= h(asset_url('admin/admin.css')) ?>">
        <?= $headExtra ?>
    </head>
    <body class="admin-body">
        <div class="admin-shell">
            <aside class="admin-sidebar" id="adminSidebar">
                <a class="admin-brand" href="<?= h(admin_url('index.php')) ?>"><img src="<?= h(base_url('assets/logo-white.png')) ?>" alt="CV. Simpati Trans"><small>ADMIN MANAGEMENT</small></a>
                <div class="sidebar-caption">NAVIGASI</div>
                <nav class="admin-nav">
                    <?php foreach ($menus as $group): ?>
                    <div class="nav-group-label"><?= h($group['label']) ?></div>
                    <?php foreach ($group['items'] as $item): ?>
                    <?php
                    $allowed = true;

                    if ($role === 'operasional' && !in_array($item[0], [
                        'dashboard',
                        'vehicles',
                        'vehicle_units',
                        'categories',
                        'bookings',
                        'schedule',
                        'maintenance'
                    ], true)) {
                        $allowed = false;
                    }

                    if ($role === 'keuangan' && !in_array($item[0], [
                        'dashboard',
                        'bookings',
                        'quotations',
                        'schedule',
                        'payments',
                        'expenses',
                        'reports'
                    ], true)) {
                        $allowed = false;
                    }

                    if ($role === 'konten' && !in_array($item[0], [
                        'dashboard',
                        'content',
                        'articles',
                        'article_categories',
                        'seo',
                        'settings'
                    ], true)) {
                        $allowed = false;
                    }

                    if ($role !== 'super_admin' && $item[0] === 'users') {
                        $allowed = false;
                    }

                    if ($item[0] === 'analytics' && !in_array($role, ['admin', 'super_admin'], true)) {
                        $allowed = false;
                    }

                    if (!$allowed) {
                        continue;
                    }
                    ?>
                    <a class="nav-link <?= $active === $item[0] ? 'active' : '' ?>" href="<?= h(admin_url($item[3])) ?>"><i data-lucide="<?= h($item[2]) ?>"></i><span><?= h($item[1]) ?></span></a>
                    <?php endforeach; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="sidebar-bottom">
                    <a class="nav-link" href="<?= h(base_url('index.php')) ?>" target="_blank"><i data-lucide="external-link"></i><span>Lihat Website</span></a>
                    <form method="post" action="<?= h(admin_url('logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button class="nav-link logout-link" type="submit"><i data-lucide="log-out"></i><span>Keluar</span></button>
                    </form>
                </div>
            </aside>
            <div class="admin-main-wrap">
                <header class="admin-topbar">
                    <button class="mobile-menu" id="mobileMenu" type="button" aria-label="Buka menu"><i data-lucide="menu"></i></button>
                    <div>
                        <div class="topbar-eyebrow">CV. SIMPATI TRANS MAKASSAR</div>
                        <h1><?= h($title) ?></h1>
                    </div>
                    <div class="admin-user"><span class="avatar"><?= h(strtoupper(substr($name, 0, 1))) ?></span><span><b><?= h($name) ?></b><small><?= h(ucwords(str_replace('_', ' ', $role))) ?></small></span></div>
                </header>
                <main class="admin-content">
                    <?php if ($flash): ?>
                    <div class="alert alert-<?= h($flash['type']) ?>"><i data-lucide="<?= $flash['type'] === 'success' ? 'check-circle-2' : 'alert-circle' ?>"></i><?= h($flash['message']) ?></div>
                    <?php endif; ?>
                    <?php
}
function admin_footer($scripts = '') {
?>
                </main>
                <footer class="admin-footer">© <?= date('Y') ?> CV. Simpati Trans Makassar. Sistem Manajemen Internal.</footer>
            </div>
        </div>
        <script src="<?= h(asset_url('assets/js/lucide.min.js')) ?>"></script>
        <script>
        (function () {
            var sidebar = document.getElementById('adminSidebar');
            var menuButton = document.getElementById('mobileMenu');

            if (window.lucide) { lucide.createIcons(); }

            if (menuButton) {
                menuButton.addEventListener('click', function () {
                    if (sidebar) { sidebar.classList.toggle('open'); }
                });
            }

            /* Pertahankan posisi scroll sidebar saat berpindah halaman admin. */
            var storageKey = 'admin_sidebar_scroll_' + <?= json_encode($_SESSION['admin_role'] ?? '', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
            try {
                var saved = sessionStorage.getItem(storageKey);
                var restore = function () {
                    if (saved !== null && sidebar) {
                        sidebar.scrollTop = parseInt(saved, 10) || 0;
                    }
                };
                restore();
                /* Font yang termuat belakangan bisa menggeser tinggi menu. */
                window.addEventListener('load', function () {
                    if (sidebar && sidebar.scrollTop === 0) { restore(); }
                });
                if (sidebar) {
                    sidebar.addEventListener('scroll', function () {
                        sessionStorage.setItem(storageKey, String(sidebar.scrollTop));
                    }, { passive: true });
                }
            } catch (e) {
                /* Storage bisa diblokir; navigasi admin tetap berjalan normal. */
            }
        })();
        </script>
        <?= $scripts ?>
    </body>
</html>
<?php
}
