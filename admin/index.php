<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_login();
$pdo = admin_db();
$stats = [
    'vehicles' => (int)$pdo->query("SELECT COUNT(*) FROM rental_vehicle_units u JOIN rental_vehicles v ON v.id=u.vehicle_id WHERE v.status='aktif' AND u.status<>'nonaktif'")->fetchColumn(),
    'available' => (int)$pdo->query("SELECT COUNT(*) FROM rental_vehicle_units u JOIN rental_vehicles v ON v.id=u.vehicle_id WHERE v.status='aktif' AND u.status='tersedia' AND NOT EXISTS (SELECT 1 FROM rental_booking_units bu JOIN rental_bookings b ON b.id=bu.booking_id WHERE bu.vehicle_unit_id=u.id AND b.status IN ('dikonfirmasi','berlangsung') AND b.start_at<=NOW() AND b.end_at>NOW())")->fetchColumn(),
    'bookings' => (int)$pdo->query("SELECT COUNT(*) FROM rental_bookings WHERE MONTH(created_at)=MONTH(CURRENT_DATE()) AND YEAR(created_at)=YEAR(CURRENT_DATE())")->fetchColumn(),
    'active_rentals' => (int)$pdo->query("SELECT COUNT(*) FROM rental_transactions WHERE status='berlangsung'")->fetchColumn(),
    'pending_payments' => (int)$pdo->query("SELECT COUNT(*) FROM rental_payments WHERE status='menunggu_verifikasi'")->fetchColumn(),
    'revenue' => (int)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE status='terverifikasi' AND payment_type<>'refund' AND MONTH(payment_date)=MONTH(CURRENT_DATE()) AND YEAR(payment_date)=YEAR(CURRENT_DATE())")->fetchColumn()
];
$recent = $pdo->query("SELECT b.id,b.booking_code,b.start_at,b.end_at,b.total_amount,b.status,c.name AS customer_name FROM rental_bookings b JOIN rental_customers c ON c.id=b.customer_id ORDER BY b.created_at DESC LIMIT 8")->fetchAll();
$recentUnits = admin_booking_units_grouped(array_column($recent, 'id'));
$returns = $pdo->query("SELECT t.id,t.actual_start_at,b.end_at,b.booking_code,c.name AS customer_name,
        v.name AS vehicle_name,u.plate_number AS unit_plate
    FROM rental_transactions t
    JOIN rental_bookings b ON b.id=t.booking_id
    JOIN rental_customers c ON c.id=b.customer_id
    LEFT JOIN rental_vehicle_units u ON u.id=COALESCE(t.vehicle_unit_id,b.vehicle_unit_id)
    LEFT JOIN rental_vehicles v ON v.id=COALESCE(u.vehicle_id,b.vehicle_id)
    WHERE t.status='berlangsung' ORDER BY b.end_at ASC LIMIT 6")->fetchAll();
admin_header('Dashboard', 'dashboard');
?>
<div class="page-head">
    <div>
        <h2>Ringkasan operasional</h2>
        <p>Ikhtisar kondisi armada dan aktivitas rental bulan ini.</p>
    </div>
    <a class="btn btn-primary" href="<?= h(admin_url('bookings.php?new=1')) ?>"><i data-lucide="plus"></i> Buat Pemesanan</a>
</div>
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-top">Total unit aktif <span class="stat-icon"><i data-lucide="car-front"></i></span></div>
        <div class="stat-value"><?= number_format($stats['vehicles']) ?></div>
        <div class="stat-note">Unit terdaftar dalam sistem</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Mobil tersedia <span class="stat-icon"><i data-lucide="check-circle"></i></span></div>
        <div class="stat-value"><?= number_format($stats['available']) ?></div>
        <div class="stat-note">Siap diproses untuk penyewaan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Pemesanan bulan ini <span class="stat-icon"><i data-lucide="calendar-check"></i></span></div>
        <div class="stat-value"><?= number_format($stats['bookings']) ?></div>
        <div class="stat-note">Semua status pemesanan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Rental berlangsung <span class="stat-icon"><i data-lucide="key-round"></i></span></div>
        <div class="stat-value"><?= number_format($stats['active_rentals']) ?></div>
        <div class="stat-note">Kendaraan sedang digunakan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Menunggu verifikasi <span class="stat-icon"><i data-lucide="wallet"></i></span></div>
        <div class="stat-value"><?= number_format($stats['pending_payments']) ?></div>
        <div class="stat-note">Pembayaran perlu diperiksa</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Pendapatan bulan ini <span class="stat-icon"><i data-lucide="banknote"></i></span></div>
        <div class="stat-value" style="font-size:20px"><?= h(admin_rupiah($stats['revenue'])) ?></div>
        <div class="stat-note">Pembayaran terverifikasi</div>
    </div>
</div>
<div class="dashboard-grid">
    <section class="card">
        <h3 class="card-title">Pemesanan terbaru</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Pelanggan</th>
                        <th>Mobil</th>
                        <th>Jadwal</th>
                        <th>Total</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$recent): ?>
                    <tr>
                        <td colspan="6" class="empty-state">Belum ada pemesanan.</td>
                    </tr>
                    <?php else: foreach ($recent as $row):
                        $rowUnits = $recentUnits[(int)$row['id']] ?? [];
                    ?>
                    <tr>
                        <td><b><?= h($row['booking_code']) ?></b></td>
                        <td><?= h($row['customer_name']) ?></td>
                        <td>
                            <?php if (!$rowUnits): ?>
                            <span class="muted">Model belum dipilih</span>
                            <?php else: ?>
                            <?php foreach ($rowUnits as $unitIndex => $rowUnit): ?>
                            <span><?= h($rowUnit['vehicle_name']) ?><br><small class="muted"><?= h($rowUnit['plate_number']) ?></small></span><?php if ($unitIndex < count($rowUnits) - 1): ?><br><?php endif; ?>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </td>
                        <td><?= h(admin_date($row['start_at'])) ?> - <?= h(admin_date($row['end_at'])) ?></td>
                        <td><?= h(admin_rupiah($row['total_amount'])) ?></td>
                        <td><span class="badge badge-<?= h(admin_status_class($row['status'])) ?>"><?= h(admin_status_label($row['status'])) ?></span></td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="card">
        <h3 class="card-title">Jadwal pengembalian aktif</h3>
        <?php if (!$returns): ?>
        <div class="empty-state">
            <i data-lucide="calendar-check"></i>
            <p>Tidak ada pengembalian yang sedang menunggu.</p>
        </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pelanggan / Mobil</th>
                        <th>Jadwal kembali</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($returns as $row): ?>
                    <tr>
                        <td><b><?= h($row['customer_name']) ?></b><br><span class="muted"><?= h($row['vehicle_name']) ?><?= $row['unit_plate'] ? ' · ' . h($row['unit_plate']) : '' ?></span><br><small><?= h($row['booking_code']) ?></small></td>
                        <td><?= h(admin_date($row['end_at'], true)) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</div>
<?php admin_footer(); ?>
