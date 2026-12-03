<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'keuangan'
]);
$pdo = admin_db();
$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');

$isValidDate = static function ($value) {
    if (!is_string($value)) {
        return false;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value;
};

if (!$isValidDate($start)) {
    $start = date('Y-m-01');
}

if (!$isValidDate($end)) {
    $end = date('Y-m-d');
}

if ($start > $end) {
    [$start, $end] = [$end, $start];
}

$from = $start . ' 00:00:00';
$to = $end . ' 23:59:59';

// Kas yang benar-benar sudah diterima dan diverifikasi.
$q = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE status='terverifikasi' AND payment_type<>'refund' AND payment_date BETWEEN ? AND ?");
$q->execute([
    $from,
    $to
]);
$revenue = (int)$q->fetchColumn();

$q = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM rental_expenses WHERE expense_date BETWEEN ? AND ?');
$q->execute([
    $start,
    $end
]);
$expenses = (int)$q->fetchColumn();

$q = $pdo->prepare("SELECT COUNT(*) FROM rental_bookings WHERE status IN ('dikonfirmasi','berlangsung','selesai') AND start_at BETWEEN ? AND ?");
$q->execute([
    $from,
    $to
]);
$bookingCount = (int)$q->fetchColumn();

// Nilai penawaran yang sudah disetujui pada periode ini.
$q = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM rental_quotations WHERE status='accepted' AND DATE(COALESCE(accepted_at, quotation_date)) BETWEEN ? AND ?");
$q->execute([
    $start,
    $end
]);
$approvedValue = (int)$q->fetchColumn();

// Nilai kontrak yang lahir dari penawaran yang disetujui.
$q = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(total_amount),0) AS value FROM rental_bookings WHERE quotation_id IS NOT NULL AND DATE(created_at) BETWEEN ? AND ?");
$q->execute([
    $start,
    $end
]);
$contractStats = $q->fetch() ?: ['total' => 0, 'value' => 0];
$contractCount = (int)$contractStats['total'];
$contractValue = (int)$contractStats['value'];

// Piutang berjalan: total kontrak aktif dikurangi pembayaran terverifikasi.
$receivables = (int)$pdo->query("SELECT COALESCE(SUM(GREATEST(b.total_amount - COALESCE(p.paid,0), 0)),0)
    FROM rental_bookings b
    LEFT JOIN (
        SELECT booking_id, SUM(amount) AS paid
        FROM rental_payments
        WHERE status='terverifikasi' AND payment_type<>'refund'
        GROUP BY booking_id
    ) p ON p.booking_id = b.id
    WHERE b.status IN ('menunggu_konfirmasi','dikonfirmasi','berlangsung','selesai')")->fetchColumn();

$q = $pdo->prepare("SELECT v.name,COUNT(*) AS total FROM rental_booking_units bu JOIN rental_bookings b ON b.id=bu.booking_id JOIN rental_vehicles v ON v.id=bu.vehicle_id WHERE b.status IN ('dikonfirmasi','berlangsung','selesai') AND b.start_at BETWEEN ? AND ? GROUP BY v.id,v.name ORDER BY total DESC LIMIT 8");
$q->execute([
    $from,
    $to
]);
$topVehicles = $q->fetchAll();

$q = $pdo->prepare("SELECT p.payment_code,p.payment_date,p.amount,p.method,p.payment_type,b.booking_code,c.name AS customer_name FROM rental_payments p JOIN rental_bookings b ON b.id=p.booking_id JOIN rental_customers c ON c.id=b.customer_id WHERE p.status='terverifikasi' AND p.payment_type<>'refund' AND p.payment_date BETWEEN ? AND ? ORDER BY p.payment_date DESC");
$q->execute([
    $from,
    $to
]);
$payments = $q->fetchAll();

$periodLabel = admin_date($start) . ' – ' . admin_date($end);
$companyName = get_setting('company_name', 'CV. Simpati Trans Makassar');
$paymentTypeLabels = [
    'dp' => 'DP',
    'pelunasan' => 'Pelunasan',
    'tambahan' => 'Tambahan',
    'refund' => 'Refund'
];
admin_header('Laporan', 'reports');
?>
<div class="page-head">
    <div>
        <h2>Laporan rental dan keuangan</h2>
        <p>Periode <b><?= h($periodLabel) ?></b> · Ringkasan pembayaran terverifikasi, nilai kontrak, biaya operasional, dan aktivitas pemesanan.</p>
    </div>
</div>

<div class="print-only report-print-head">
    <div>
        <h1>Laporan Rental &amp; Keuangan</h1>
        <p>Periode <?= h($periodLabel) ?></p>
    </div>
    <div class="report-print-brand"><?= h($companyName) ?><br><span style="font-weight:600;color:#5a6678">Dicetak <?= h(admin_date(date('Y-m-d H:i:s'), true)) ?></span></div>
</div>

<section class="card no-print">
    <form method="get" class="search-row">
        <label>Mulai
            <input type="date" name="start" value="<?= h($start) ?>">
        </label>
        <label>Sampai
            <input type="date" name="end" value="<?= h($end) ?>">
        </label>
        <div class="search-actions">
            <button class="btn btn-primary" type="submit">Terapkan Filter</button>
            <button class="btn btn-secondary" type="button" onclick="window.print()">Cetak</button>
        </div>
    </form>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">Kas diterima (terverifikasi)</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($revenue)) ?></div>
        <div class="stat-note">Pembayaran yang sudah diverifikasi pada periode ini.</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Pengeluaran</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($expenses)) ?></div>
        <div class="stat-note">Biaya operasional yang tercatat pada periode ini.</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Selisih operasional</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($revenue - $expenses)) ?></div>
        <div class="stat-note">Kas diterima dikurangi pengeluaran tercatat.</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Pemesanan terkonfirmasi / selesai</div>
        <div class="stat-value"><?= number_format($bookingCount) ?></div>
        <div class="stat-note">Berdasarkan tanggal mulai sewa pada periode ini.</div>
    </div>
</div>

<div class="stats-grid" style="margin-top:-4px">
    <div class="stat-card">
        <div class="stat-top">Nilai penawaran disetujui</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($approvedValue)) ?></div>
        <div class="stat-note">Total penawaran yang disetujui pada periode ini.</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Nilai kontrak</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($contractValue)) ?></div>
        <div class="stat-note">Booking yang lahir dari penawaran pada periode ini.</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Piutang berjalan</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($receivables)) ?></div>
        <div class="stat-note">Sisa tagihan seluruh kontrak aktif per hari ini.</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Rata-rata nilai kontrak</div>
        <div class="stat-value stat-value-md"><?= h(admin_rupiah($contractCount > 0 ? (int)round($contractValue / $contractCount) : 0)) ?></div>
        <div class="stat-note">Nilai kontrak dibagi jumlah kontrak pada periode ini.</div>
    </div>
</div>

<div class="dashboard-grid">
    <section class="card">
        <h3 class="card-title">Unit paling sering dipesan</h3>
        <div class="table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Kendaraan</th>
                        <th>Jumlah pemesanan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$topVehicles): ?>
                    <tr>
                        <td colspan="2" class="empty-state">Belum ada data pada periode ini.</td>
                    </tr>
                    <?php else: foreach ($topVehicles as $v): ?>
                    <tr>
                        <td><?= h($v['name']) ?></td>
                        <td><?= (int)$v['total'] ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="card">
        <h3 class="card-title">Pembayaran terverifikasi</h3>
        <div class="table-wrap">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Referensi</th>
                        <th>Jenis</th>
                        <th>Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$payments): ?>
                    <tr>
                        <td colspan="4" class="empty-state">Belum ada pembayaran pada periode ini.</td>
                    </tr>
                    <?php else: foreach (array_slice($payments, 0, 12) as $p): ?>
                    <tr>
                        <td><?= h(admin_date($p['payment_date'])) ?></td>
                        <td><?= h($p['booking_code']) ?><br><small class="muted"><?= h($p['customer_name']) ?></small></td>
                        <td><?= h($paymentTypeLabels[$p['payment_type']] ?? strtoupper($p['payment_type'])) ?><br><small class="muted"><?= h(strtoupper($p['method'])) ?></small></td>
                        <td><?= h(admin_rupiah($p['amount'])) ?></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($payments) > 12): ?>
        <p class="muted" style="margin:12px 0 0;font-size:11px">Menampilkan 12 dari <?= count($payments) ?> pembayaran terverifikasi. Unduh atau cetak laporan untuk arsip lengkap.</p>
        <?php endif; ?>
    </section>
</div>
<?php admin_footer(); ?>
