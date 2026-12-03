<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';

admin_require_role(['admin']);
date_default_timezone_set('Asia/Makassar');

$today = date('Y-m-d');
$defaultFrom = date('Y-m-01');
$from = (string)($_GET['from'] ?? $defaultFrom);
$to = (string)($_GET['to'] ?? $today);
$datePattern = '/^\d{4}-\d{2}-\d{2}$/';
if (!preg_match($datePattern, $from) || strtotime($from) === false) $from = $defaultFrom;
if (!preg_match($datePattern, $to) || strtotime($to) === false) $to = $today;
if ($from > $to) { $swap = $from; $from = $to; $to = $swap; }
if ((strtotime($to) - strtotime($from)) > 365 * 86400) $from = date('Y-m-d', strtotime($to . ' -365 days'));
$startAt = $from . ' 00:00:00';
$endAt = date('Y-m-d', strtotime($to . ' +1 day')) . ' 00:00:00';
$rangeParams = [$startAt, $endAt];

$analyticsReady = true;
$errorMessage = '';
$kpi = ['visitors' => 0, 'pageviews' => 0, 'sessions' => 0, 'whatsapp' => 0, 'conversion' => 0];
$topPages = $topVehicles = $topTours = $topHotels = $waPages = $waItems = $sources = $dailyRows = [];
try {
    $pdo = admin_db();
    $stmt = $pdo->prepare("SELECT
        COUNT(DISTINCT CASE WHEN event_type='page_view' THEN visitor_key END) AS visitors,
        SUM(CASE WHEN event_type='page_view' THEN 1 ELSE 0 END) AS pageviews,
        COUNT(DISTINCT CASE WHEN event_type='page_view' THEN session_key END) AS sessions,
        SUM(CASE WHEN event_type='whatsapp_click' THEN 1 ELSE 0 END) AS whatsapp
        FROM rental_analytics_events WHERE created_at >= ? AND created_at < ?");
    $stmt->execute($rangeParams);
    $row = $stmt->fetch() ?: [];
    foreach ($kpi as $key => $value) if (isset($row[$key])) $kpi[$key] = (int)$row[$key];
    $kpi['conversion'] = $kpi['sessions'] > 0 ? round(($kpi['whatsapp'] / $kpi['sessions']) * 100, 1) : 0;

    $stmt = $pdo->prepare("SELECT page_key, COALESCE(NULLIF(page_title,''), page_key) AS label, COUNT(*) AS total
        FROM rental_analytics_events WHERE event_type='page_view' AND created_at >= ? AND created_at < ?
        GROUP BY page_key, label ORDER BY total DESC LIMIT 8");
    $stmt->execute($rangeParams); $topPages = $stmt->fetchAll();

    $fetchTopItems = function ($type) use ($pdo, $rangeParams) {
        $stmt = $pdo->prepare("SELECT content_id, COALESCE(NULLIF(content_name,''), content_id) AS label, COUNT(*) AS total
            FROM rental_analytics_events WHERE event_type='item_view' AND content_type=? AND created_at >= ? AND created_at < ?
            GROUP BY content_id, label ORDER BY total DESC LIMIT 8");
        $stmt->execute(array_merge([$type], $rangeParams));
        return $stmt->fetchAll();
    };
    $topVehicles = $fetchTopItems('vehicle');
    $topTours = $fetchTopItems('tour');
    $topHotels = $fetchTopItems('hotel');

    $stmt = $pdo->prepare("SELECT page_key, COUNT(*) AS total FROM rental_analytics_events
        WHERE event_type='whatsapp_click' AND created_at >= ? AND created_at < ?
        GROUP BY page_key ORDER BY total DESC LIMIT 8");
    $stmt->execute($rangeParams); $waPages = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT content_type, COALESCE(NULLIF(content_name,''), content_id, page_key) AS label, COUNT(*) AS total
        FROM rental_analytics_events WHERE event_type='whatsapp_click' AND created_at >= ? AND created_at < ?
        GROUP BY content_type, label ORDER BY total DESC LIMIT 8");
    $stmt->execute($rangeParams); $waItems = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COALESCE(NULLIF(traffic_source,''),'Direct') AS label,
        COUNT(DISTINCT session_key) AS total
        FROM rental_analytics_events WHERE event_type='page_view' AND created_at >= ? AND created_at < ?
        GROUP BY label ORDER BY total DESC LIMIT 10");
    $stmt->execute($rangeParams); $sources = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT DATE(created_at) AS day,
        SUM(CASE WHEN event_type='page_view' THEN 1 ELSE 0 END) AS pageviews,
        SUM(CASE WHEN event_type='whatsapp_click' THEN 1 ELSE 0 END) AS whatsapp
        FROM rental_analytics_events WHERE created_at >= ? AND created_at < ?
        GROUP BY DATE(created_at) ORDER BY day ASC");
    $stmt->execute($rangeParams); $dailyRows = $stmt->fetchAll();
} catch (Throwable $e) {
    $analyticsReady = false;
    $errorMessage = 'Tabel analytics belum tersedia atau database belum dapat membaca data. Import file tools/migrations/20261108_create_analytics.sql terlebih dahulu.';
    error_log('Analytics dashboard: ' . $e->getMessage());
}

function analytics_bar_list($rows, $emptyText = 'Belum ada data pada periode ini.') {
    if (!$rows) return '<div class="an-empty">' . h($emptyText) . '</div>';
    $max = max(1, max(array_map(static function ($r) { return (int)$r['total']; }, $rows)));
    $html = '<div class="an-bars">';
    foreach ($rows as $index => $row) {
        $label = (string)($row['label'] ?? $row['page_key'] ?? '-');
        $value = (int)$row['total'];
        $width = max(1, round(($value / $max) * 100, 1));
        $html .= '<div class="an-bar-row"><div class="an-bar-head"><span title="' . h($label) . '">' . h($label) . '</span><b>' . number_format($value, 0, ',', '.') . '</b></div><div class="an-bar-track"><span style="width:' . $width . '%"></span></div></div>';
    }
    return $html . '</div>';
}
function analytics_trend_svg($rows) {
    $width = 900; $height = 270; $left = 48; $right = 18; $top = 18; $bottom = 48;
    $plotW = $width - $left - $right; $plotH = $height - $top - $bottom;
    $max = 1;
    foreach ($rows as $r) $max = max($max, (int)$r['pageviews'], (int)$r['whatsapp']);
    $max = (int)(ceil($max / 5) * 5); if ($max < 5) $max = 5;
    $count = max(1, count($rows));
    $pointsA = $pointsB = [];
    foreach ($rows as $i => $r) {
        $x = $left + ($count === 1 ? $plotW / 2 : ($i / ($count - 1)) * $plotW);
        $yA = $top + $plotH - ((int)$r['pageviews'] / $max) * $plotH;
        $yB = $top + $plotH - ((int)$r['whatsapp'] / $max) * $plotH;
        $pointsA[] = round($x, 1) . ',' . round($yA, 1);
        $pointsB[] = round($x, 1) . ',' . round($yB, 1);
    }
    $svg = '<svg class="an-trend-svg" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Grafik tren pengunjung dan klik WhatsApp">';
    for ($i = 0; $i <= 4; $i++) {
        $y = $top + ($plotH / 4) * $i; $v = (int)round($max - ($max / 4) * $i);
        $svg .= '<line x1="' . $left . '" y1="' . round($y,1) . '" x2="' . ($width-$right) . '" y2="' . round($y,1) . '" stroke="#e8edf4" stroke-width="1" />';
        $svg .= '<text x="' . ($left-10) . '" y="' . (round($y,1)+4) . '" text-anchor="end" fill="#7b8798" font-size="11">' . $v . '</text>';
    }
    if ($rows) {
        $svg .= '<polyline points="' . implode(' ', $pointsA) . '" fill="none" stroke="#176bb5" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />';
        $svg .= '<polyline points="' . implode(' ', $pointsB) . '" fill="none" stroke="#16a37a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />';
        $step = max(1, (int)ceil($count / 7));
        foreach ($rows as $i => $r) {
            if ($i % $step !== 0 && $i !== $count - 1) continue;
            $x = $left + ($count === 1 ? $plotW / 2 : ($i / ($count - 1)) * $plotW);
            $label = date('d M', strtotime($r['day']));
            $svg .= '<text x="' . round($x,1) . '" y="' . ($height-18) . '" text-anchor="middle" fill="#7b8798" font-size="10">' . h($label) . '</text>';
        }
    } else {
        $svg .= '<text x="' . ($width/2) . '" y="' . ($height/2) . '" text-anchor="middle" fill="#8a94a4" font-size="14">Belum ada data untuk ditampilkan</text>';
    }
    return $svg . '</svg>';
}

$trend = [];
$dailyMap = [];
foreach ($dailyRows as $r) $dailyMap[$r['day']] = $r;
$cursor = strtotime($from); $last = strtotime($to);
while ($cursor <= $last) {
    $day = date('Y-m-d', $cursor);
    $trend[] = $dailyMap[$day] ?? ['day' => $day, 'pageviews' => 0, 'whatsapp' => 0];
    $cursor = strtotime('+1 day', $cursor);
}
$sourceTotal = array_sum(array_map(static function ($r) { return (int)$r['total']; }, $sources));
$palette = ['#176bb5','#16a37a','#f0a43a','#805ad5','#e05b73','#36a6b8','#73839a','#b77a43','#4b8b6b','#8b75b7'];
$sourceStops = []; $sourceLegend = '';
if ($sourceTotal > 0) {
    $offset = 0;
    foreach ($sources as $i => $source) {
        $percent = ((int)$source['total'] / $sourceTotal) * 100;
        $end = $offset + $percent;
        $sourceStops[] = $palette[$i % count($palette)] . ' ' . round($offset,2) . '% ' . round($end,2) . '%';
        $sourceLegend .= '<div class="an-source-row"><span class="an-source-dot" style="background:' . $palette[$i % count($palette)] . '"></span><span>' . h($source['label']) . '</span><b>' . number_format((int)$source['total'],0,',','.') . '</b><small>' . round($percent,1) . '%</small></div>';
        $offset = $end;
    }
}
$sourceGradient = $sourceStops ? 'conic-gradient(' . implode(',', $sourceStops) . ')' : 'conic-gradient(#e8edf4 0 100%)';
$headExtra = '<link rel="stylesheet" href="' . h(base_url('admin/analytics.css')) . '">';
admin_header('Website Performance & Marketing Analytics', 'analytics', $headExtra);
?>
<div class="an-page">
    <section class="an-intro">
        <div><span class="an-eyebrow">MARKETING INTELLIGENCE</span><h2>Website Performance &amp; Marketing Analytics</h2><p>Pantau perilaku pengunjung, minat terhadap armada dan layanan, serta efektivitas tombol WhatsApp.</p></div>
        <form class="an-filter" method="get">
            <label>Dari tanggal<input type="date" name="from" value="<?= h($from) ?>"></label>
            <label>Sampai tanggal<input type="date" name="to" value="<?= h($to) ?>"></label>
            <button type="submit"><i data-lucide="filter"></i> Terapkan</button>
            <a href="<?= h(admin_url('analytics.php')) ?>">Bulan ini</a>
        </form>
    </section>
    <?php if (!$analyticsReady): ?>
        <div class="an-alert"><i data-lucide="database"></i><div><b>Analytics belum diaktifkan</b><p><?= h($errorMessage) ?></p><code>tools/migrations/20261108_create_analytics.sql</code></div></div>
    <?php endif; ?>
    <section class="an-kpis">
        <article class="an-kpi"><div class="an-kpi-icon blue"><i data-lucide="users"></i></div><span>Pengunjung unik</span><strong><?= number_format($kpi['visitors'],0,',','.') ?></strong><small>Browser unik pada periode terpilih</small></article>
        <article class="an-kpi"><div class="an-kpi-icon cyan"><i data-lucide="eye"></i></div><span>Page views</span><strong><?= number_format($kpi['pageviews'],0,',','.') ?></strong><small>Total halaman dimuat</small></article>
        <article class="an-kpi"><div class="an-kpi-icon green"><i data-lucide="message-circle"></i></div><span>Klik WhatsApp</span><strong><?= number_format($kpi['whatsapp'],0,',','.') ?></strong><small>Interaksi menuju WhatsApp</small></article>
        <article class="an-kpi"><div class="an-kpi-icon purple"><i data-lucide="activity"></i></div><span>Sesi pengunjung</span><strong><?= number_format($kpi['sessions'],0,',','.') ?></strong><small>Perkiraan sesi browser</small></article>
        <article class="an-kpi"><div class="an-kpi-icon orange"><i data-lucide="trending-up"></i></div><span>Rasio klik WhatsApp</span><strong><?= number_format($kpi['conversion'],1,',','.') ?>%</strong><small>Klik WhatsApp dibanding sesi</small></article>
    </section>

    <section class="an-card an-trend-card">
        <div class="an-card-head"><div><h3>Tren Pengunjung &amp; Klik WhatsApp</h3><p>Pergerakan aktivitas website berdasarkan tanggal.</p></div><div class="an-legend"><span><i class="blue"></i> Page views</span><span><i class="green"></i> Klik WhatsApp</span></div></div>
        <?= analytics_trend_svg($trend) ?>
    </section>

    <section class="an-two-col">
        <div class="an-card"><div class="an-card-head"><div><h3>Halaman Paling Banyak Dikunjungi</h3><p>Urutan halaman berdasarkan page views.</p></div></div><?= analytics_bar_list($topPages) ?></div>
        <div class="an-card"><div class="an-card-head"><div><h3>Sumber Pengunjung</h3><p>Jumlah sesi berdasarkan sumber kunjungan.</p></div></div>
            <?php if ($sourceTotal > 0): ?><div class="an-source-layout"><div class="an-donut" style="background:<?= h($sourceGradient) ?>"><div><b><?= number_format($sourceTotal,0,',','.') ?></b><span>Sesi</span></div></div><div class="an-source-legend"><?= $sourceLegend ?></div></div><?php else: ?><div class="an-empty">Belum ada data sumber pengunjung.</div><?php endif; ?>
        </div>
    </section>

    <section class="an-three-col">
        <div class="an-card"><div class="an-card-head"><div><h3>Kendaraan Paling Banyak Dilihat</h3><p>Impresi kartu kendaraan.</p></div><i data-lucide="car-front"></i></div><?= analytics_bar_list($topVehicles, 'Belum ada kendaraan yang terlihat pengunjung.') ?></div>
        <div class="an-card"><div class="an-card-head"><div><h3>Paket Wisata Paling Diminati</h3><p>Impresi kartu destinasi / paket.</p></div><i data-lucide="map-pinned"></i></div><?= analytics_bar_list($topTours, 'Belum ada paket wisata yang terlihat pengunjung.') ?></div>
        <div class="an-card"><div class="an-card-head"><div><h3>Hotel Paling Diminati</h3><p>Impresi kartu hotel.</p></div><i data-lucide="hotel"></i></div><?= analytics_bar_list($topHotels, 'Belum ada hotel yang terlihat pengunjung.') ?></div>
    </section>

    <section class="an-two-col">
        <div class="an-card"><div class="an-card-head"><div><h3>Klik WhatsApp Berdasarkan Halaman</h3><p>Menunjukkan halaman yang mendorong konsultasi.</p></div></div><?= analytics_bar_list($waPages, 'Belum ada klik WhatsApp pada periode ini.') ?></div>
        <div class="an-card"><div class="an-card-head"><div><h3>Klik WhatsApp Berdasarkan Produk / Layanan</h3><p>Kendaraan, paket wisata, hotel, atau tombol umum.</p></div></div><?= analytics_bar_list($waItems, 'Belum ada klik WhatsApp berdasarkan produk.') ?></div>
    </section>
    <div class="an-footnote"><i data-lucide="info"></i><span>Pengukuran kendaraan, paket wisata, dan hotel dihitung ketika kartu terlihat di layar pengunjung (minimal 50% area kartu). Klik WhatsApp dicatat saat pengunjung menekan tautan WhatsApp. Data mulai terkumpul setelah tracker dipasang; kunjungan sebelum tanggal aktivasi tidak dapat dipulihkan.</span></div>
</div>
<?php admin_footer('<script>if(window.lucide){lucide.createIcons()}</script>'); ?>
