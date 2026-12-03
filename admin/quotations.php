<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role(['admin', 'keuangan']);

$pdo = admin_db();
$error = '';

$toSqlDateTime = static function ($value) {
    $value = trim((string)$value);
    if ($value === '') return null;
    $value = str_replace('T', ' ', $value);
    if (strlen($value) === 16) $value .= ':00';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
    return ($date && $date->format('Y-m-d H:i:s') === $value) ? $value : null;
};

$quotationStatusLabels = [
    'draft' => 'Draft',
    'sent' => 'Terkirim',
    'accepted' => 'Disetujui',
    'rejected' => 'Ditolak',
    'expired' => 'Kedaluwarsa',
    'cancelled' => 'Dibatalkan'
];
$quotationStatusClasses = [
    'draft' => 'badge-muted',
    'sent' => 'badge-warning',
    'accepted' => 'badge-success',
    'rejected' => 'badge-danger',
    'expired' => 'badge-muted',
    'cancelled' => 'badge-danger'
];

// Penawaran yang melewati tanggal berlaku otomatis ditandai kedaluwarsa.
$pdo->exec("UPDATE rental_quotations SET status='expired' WHERE status IN ('draft','sent') AND valid_until IS NOT NULL AND valid_until < CURDATE()");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);

        if ($action === 'status') {
            $status = $_POST['status'] ?? '';
            $allowed = ['draft', 'sent', 'rejected', 'expired'];
            if (!$id || !in_array($status, $allowed, true)) {
                throw new RuntimeException('Perubahan status penawaran tidak valid.');
            }
            $check = $pdo->prepare('SELECT quotation_code, status FROM rental_quotations WHERE id=? LIMIT 1');
            $check->execute([$id]);
            $old = $check->fetch();
            if (!$old) throw new RuntimeException('Penawaran tidak ditemukan.');
            if (in_array($old['status'], ['accepted', 'cancelled'], true)) {
                throw new RuntimeException('Penawaran yang sudah disetujui atau dibatalkan tidak dapat diubah statusnya.');
            }
            $pdo->prepare('UPDATE rental_quotations SET status=? WHERE id=?')->execute([$status, $id]);
            admin_log('change_status', 'quotations', $id, ['status' => $old['status']], ['status' => $status]);
            admin_flash('success', 'Status penawaran ' . $old['quotation_code'] . ' berhasil diperbarui.');
            redirect(admin_url('quotations.php'));
        }

        if ($action === 'approve') {
            $start = $toSqlDateTime($_POST['start_at'] ?? '');
            $end = $toSqlDateTime($_POST['end_at'] ?? '');
            $pickup = trim((string)($_POST['pickup_location'] ?? ''));
            $return = trim((string)($_POST['return_location'] ?? ''));

            if (!$id) throw new RuntimeException('Penawaran tidak valid.');
            if (!$start || !$end) throw new RuntimeException('Tanggal dan jam mulai/selesai sewa wajib diisi.');
            if (strtotime($end) <= strtotime($start)) throw new RuntimeException('Jadwal selesai harus setelah jadwal mulai.');

            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT * FROM rental_quotations WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            $quotation = $q->fetch();
            if (!$quotation) throw new RuntimeException('Penawaran tidak ditemukan.');
            if (in_array($quotation['status'], ['cancelled', 'rejected'], true)) {
                throw new RuntimeException('Penawaran ini sudah dibatalkan atau ditolak.');
            }
            if (!empty($quotation['booking_id'])) {
                throw new RuntimeException('Penawaran ini sudah memiliki booking. Buka menu Pemesanan untuk melihatnya.');
            }

            $customerId = (int)($quotation['customer_id'] ?? 0);
            if ($customerId > 0) {
                $checkCustomer = $pdo->prepare('SELECT id FROM rental_customers WHERE id=? LIMIT 1');
                $checkCustomer->execute([$customerId]);
                if (!$checkCustomer->fetchColumn()) $customerId = 0;
            }

            $phone = trim((string)($quotation['customer_phone'] ?? ''));
            $phoneDigits = preg_replace('/\D+/', '', $phone);
            if ($customerId <= 0 && $phoneDigits !== '') {
                $findCustomer = $pdo->prepare("SELECT id FROM rental_customers WHERE REPLACE(REPLACE(REPLACE(phone,' ',''),'-',''),'+','') LIKE ? ORDER BY id ASC LIMIT 1");
                $findCustomer->execute(['%' . $phoneDigits]);
                $customerId = (int)$findCustomer->fetchColumn();
            }

            if ($customerId <= 0) {
                if ($phoneDigits === '') {
                    throw new RuntimeException('Nomor WhatsApp pelanggan belum diisi pada penawaran. Lengkapi data pelanggan terlebih dahulu.');
                }
                $insertCustomer = $pdo->prepare('INSERT INTO rental_customers(name,phone,email,address,notes) VALUES(?,?,?,?,?)');
                $insertCustomer->execute([
                    $quotation['customer_name'],
                    $phone !== '' ? $phone : $phoneDigits,
                    $quotation['customer_email'] ?: null,
                    $quotation['customer_address'] ?: null,
                    'Dibuat otomatis dari penawaran ' . $quotation['quotation_code']
                ]);
                $customerId = (int)$pdo->lastInsertId();
            }

            // Nilai kontrak mengikuti total penawaran. Model dan jumlah unit
            // mengikuti item penawaran; unit/plat dipilih pada menu Pemesanan.
            $discount = max(0, (int)$quotation['discount_amount']);
            $additional = max(0, (int)$quotation['additional_amount']);
            $total = max(0, (int)$quotation['total_amount']);
            $subtotal = max(0, $total + $discount - $additional);
            $duration = max(1, (int)ceil((strtotime($end) - strtotime($start)) / 86400));
            $price = (int)round($subtotal / $duration);

            $bookingCode = admin_code('BOOK');
            $bookingNotes = 'Dibuat otomatis dari penawaran ' . $quotation['quotation_code']
                . '. Model dan jumlah unit mengikuti penawaran; unit/plat dipilih pada menu Pemesanan.';
            $pdo->prepare('INSERT INTO rental_bookings(booking_code,inquiry_id,quotation_id,customer_id,vehicle_id,vehicle_unit_id,start_at,end_at,pickup_location,return_location,price_snapshot,duration_units,subtotal,discount_amount,additional_amount,total_amount,notes,status,created_by) VALUES(?,?,?,?,NULL,NULL,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    $bookingCode,
                    null,
                    $id,
                    $customerId,
                    $start,
                    $end,
                    $pickup !== '' ? $pickup : ($quotation['pickup_location'] ?: null),
                    $return !== '' ? $return : ($quotation['return_location'] ?: null),
                    $price,
                    $duration,
                    $subtotal,
                    $discount,
                    $additional,
                    $total,
                    $bookingNotes,
                    'menunggu_konfirmasi',
                    $_SESSION['admin_id'] ?? null
                ]);
            $bookingId = (int)$pdo->lastInsertId();

            // Simpan kebutuhan model/unit dari item penawaran.
            $requirementQuery = $pdo->prepare("SELECT vehicle_id, GREATEST(1, ROUND(SUM(quantity))) AS quantity
                FROM rental_quotation_items
                WHERE quotation_id = ? AND vehicle_id IS NOT NULL
                GROUP BY vehicle_id");
            $requirementQuery->execute([$id]);
            $insertRequirement = $pdo->prepare("INSERT INTO rental_booking_unit_requirements (booking_id, vehicle_id, quantity)
                VALUES (?,?,?)
                ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)");
            foreach ($requirementQuery->fetchAll() as $requirement) {
                $insertRequirement->execute([
                    $bookingId,
                    (int)$requirement['vehicle_id'],
                    max(1, (int)$requirement['quantity'])
                ]);
            }

            $acceptedAt = $quotation['accepted_at'] ?: date('Y-m-d H:i:s');
            $pdo->prepare("UPDATE rental_quotations SET status='accepted', accepted_at=?, accepted_by=?, booking_id=?, start_at=?, end_at=?, pickup_location=?, return_location=? WHERE id=?")
                ->execute([
                    $acceptedAt,
                    $_SESSION['admin_id'] ?? null,
                    $bookingId,
                    $start,
                    $end,
                    $pickup !== '' ? $pickup : ($quotation['pickup_location'] ?: null),
                    $return !== '' ? $return : ($quotation['return_location'] ?: null),
                    $id
                ]);

            $pdo->commit();

            admin_log('approve', 'quotations', $id, ['status' => $quotation['status']], [
                'status' => 'accepted',
                'booking_id' => $bookingId,
                'start_at' => $start,
                'end_at' => $end,
                'total_amount' => $total
            ]);
            admin_flash('success', 'Penawaran ' . $quotation['quotation_code'] . ' disetujui. Booking ' . $bookingCode . ' dibuat dengan model dan jumlah unit sesuai penawaran. Silakan pilih unit/plat yang tersedia di halaman Pemesanan.');
            redirect(admin_url('bookings.php?edit=' . $bookingId));
        }

        if ($action === 'cancel') {
            if (!$id) throw new RuntimeException('Penawaran tidak valid.');
            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT * FROM rental_quotations WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            $quotation = $q->fetch();
            if (!$quotation) throw new RuntimeException('Penawaran tidak ditemukan.');
            if ($quotation['status'] !== 'accepted') {
                throw new RuntimeException('Hanya penawaran yang sudah disetujui yang dapat dibatalkan.');
            }

            $bookingId = (int)($quotation['booking_id'] ?? 0);
            if ($bookingId <= 0) {
                $findBooking = $pdo->prepare('SELECT id FROM rental_bookings WHERE quotation_id=? LIMIT 1');
                $findBooking->execute([$id]);
                $bookingId = (int)$findBooking->fetchColumn();
            }

            if ($bookingId > 0) {
                $b = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=? FOR UPDATE');
                $b->execute([$bookingId]);
                $booking = $b->fetch();
                if ($booking) {
                    if (in_array($booking['status'], ['selesai'], true)) {
                        throw new RuntimeException('Booking terkait sudah selesai dan tidak dapat dibatalkan.');
                    }
                    $paid = $pdo->prepare("SELECT COUNT(*) FROM rental_payments WHERE booking_id=? AND status='terverifikasi'");
                    $paid->execute([$bookingId]);
                    if ((int)$paid->fetchColumn() > 0) {
                        throw new RuntimeException('Booking terkait sudah memiliki pembayaran terverifikasi. Batalkan pembayaran terlebih dahulu.');
                    }
                    $pdo->prepare("UPDATE rental_bookings SET status='dibatalkan' WHERE id=?")->execute([$bookingId]);
                }
            }

            $pdo->prepare("UPDATE rental_quotations SET status='cancelled' WHERE id=?")->execute([$id]);
            $pdo->commit();

            admin_log('cancel', 'quotations', $id, ['status' => 'accepted'], ['status' => 'cancelled', 'booking_id' => $bookingId]);
            admin_flash('success', 'Penawaran ' . $quotation['quotation_code'] . ' dibatalkan' . ($bookingId ? ' beserta booking terkait' : '') . '.');
            redirect(admin_url('quotations.php'));
        }

        if ($action === 'delete') {
            if (!$id) throw new RuntimeException('Penawaran tidak valid.');
            $check = $pdo->prepare('SELECT quotation_code, status FROM rental_quotations WHERE id=? LIMIT 1');
            $check->execute([$id]);
            $old = $check->fetch();
            if (!$old) throw new RuntimeException('Penawaran tidak ditemukan.');
            if ($old['status'] !== 'draft') {
                throw new RuntimeException('Hanya penawaran berstatus draft yang dapat dihapus.');
            }
            $pdo->prepare('DELETE FROM rental_quotations WHERE id=?')->execute([$id]);
            admin_log('delete', 'quotations', $id, $old, null);
            admin_flash('success', 'Penawaran ' . $old['quotation_code'] . ' berhasil dihapus.');
            redirect(admin_url('quotations.php'));
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$allowedFilters = ['draft', 'sent', 'accepted', 'rejected', 'expired', 'cancelled'];
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(quotation_code LIKE ? OR customer_name LIKE ? OR customer_company LIKE ? OR subject LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if (in_array($statusFilter, $allowedFilters, true)) {
    $where[] = 'status = ?';
    $params[] = $statusFilter;
}
$sql = 'SELECT q.*, (SELECT COUNT(*) FROM rental_quotation_items qi WHERE qi.quotation_id=q.id) AS item_count FROM rental_quotations q';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY q.created_at DESC, q.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$stats = $pdo->query("SELECT COUNT(*) AS total, SUM(status='draft') AS drafts, SUM(status='sent') AS sent, SUM(status='accepted') AS accepted, COALESCE(SUM(CASE WHEN status='accepted' THEN total_amount ELSE 0 END),0) AS accepted_value FROM rental_quotations")->fetch();

admin_header('Penawaran Harga', 'quotations');
?>
<style>
.alert-info{background:#eef6ff;color:#174d80;border:1px solid #cfe3f8;padding:12px 14px;border-radius:10px;margin-bottom:18px;font-size:12px;font-weight:600;display:flex;gap:9px;align-items:center}.alert-info svg{width:16px;flex:0 0 auto}
.approve-dialog{border:0;border-radius:16px;padding:0;width:min(520px,calc(100vw - 28px));box-shadow:0 25px 80px rgba(7,31,73,.28)}
.approve-dialog::backdrop{background:rgba(7,31,73,.45)}
.approve-panel{padding:22px}
.approve-panel h3{margin:0 0 4px;font-size:16px;color:var(--navy)}
.approve-panel .sub{margin:0 0 16px;font-size:12px;color:var(--muted)}
.approve-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.approve-grid .full{grid-column:1/-1}
.approve-grid label{display:flex;flex-direction:column;gap:5px;font-size:11px;font-weight:700;color:var(--muted)}
.approve-grid input,.approve-grid select{border:1px solid var(--line);border-radius:9px;padding:9px 11px;font-size:12px;background:#fff;width:100%}
.approve-note{font-size:11px;color:var(--muted);line-height:1.5;margin:14px 0 0}
.approve-actions{display:flex;justify-content:flex-end;gap:8px;margin-top:18px}
@media (max-width:600px){.approve-grid{grid-template-columns:1fr}}
</style>
<div class="page-head">
    <div>
        <h2>Penawaran &amp; Persetujuan</h2>
        <p>Buat penawaran, catat persetujuan pelanggan dari WhatsApp, lalu tugaskan unit berdasarkan jadwal yang disepakati.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a class="btn btn-secondary" href="<?= h(admin_url('quotation-settings.php')) ?>"><i data-lucide="settings"></i> Pengaturan Dokumen</a>
        <a class="btn btn-primary" href="<?= h(admin_url('quotation-form.php')) ?>"><i data-lucide="plus"></i> Buat Penawaran</a>
    </div>
</div>

<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card"><div class="stat-top">Total Penawaran</div><div class="stat-value"><?= (int)($stats['total'] ?? 0) ?></div></div>
    <div class="stat-card"><div class="stat-top">Draft</div><div class="stat-value"><?= (int)($stats['drafts'] ?? 0) ?></div></div>
    <div class="stat-card"><div class="stat-top">Terkirim</div><div class="stat-value"><?= (int)($stats['sent'] ?? 0) ?></div></div>
    <div class="stat-card"><div class="stat-top">Disetujui</div><div class="stat-value"><?= (int)($stats['accepted'] ?? 0) ?></div></div>
    <div class="stat-card"><div class="stat-top">Nilai Penawaran Disetujui</div><div class="stat-value stat-value-md"><?= h(admin_rupiah($stats['accepted_value'] ?? 0)) ?></div></div>
</div>

<section class="card">
    <div class="card-head" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <h3 class="card-title">Daftar Penawaran</h3>
        <form method="get" style="display:flex;gap:8px;flex-wrap:wrap">
            <input type="search" name="q" value="<?= h($search) ?>" placeholder="Cari nomor / pelanggan / layanan" style="min-width:220px">
            <select name="status">
                <option value="">Semua Status</option>
                <?php foreach ($quotationStatusLabels as $value => $label): ?>
                <option value="<?= h($value) ?>"<?= admin_option($value, $statusFilter) ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-secondary" type="submit">Filter</button>
            <a class="btn btn-secondary" href="<?= h(admin_url('quotations.php')) ?>">Reset</a>
        </form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No. Penawaran</th>
                    <th>Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Jadwal Sewa</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="empty-state">Belum ada penawaran. Klik “Buat Penawaran” untuk membuat dokumen pertama.</td></tr>
            <?php else: foreach ($rows as $row):
                $canApprove = in_array($row['status'], ['draft', 'sent', 'expired'], true) || ($row['status'] === 'accepted' && empty($row['booking_id']));
                $hasBooking = !empty($row['booking_id']);
            ?>
                <tr>
                    <td><b><?= h($row['quotation_code']) ?></b><br><small class="muted"><?= h($row['subject'] ?: 'Penawaran layanan') ?></small></td>
                    <td><?= h($row['customer_name']) ?><?php if (!empty($row['customer_company'])): ?><br><small class="muted"><?= h($row['customer_company']) ?></small><?php endif; ?></td>
                    <td><?= h(admin_date($row['quotation_date'])) ?><br><small class="muted">s/d <?= h(admin_date($row['valid_until'])) ?></small></td>
                    <td>
                        <?php if (!empty($row['start_at']) && !empty($row['end_at'])): ?>
                        <?= h(admin_date($row['start_at'], true)) ?><br><small class="muted">s/d <?= h(admin_date($row['end_at'], true)) ?></small>
                        <?php else: ?>
                        <span class="muted">Belum diisi</span>
                        <?php endif; ?>
                    </td>
                    <td><b><?= h(admin_rupiah($row['total_amount'])) ?></b><br><small class="muted"><?= (int)$row['item_count'] ?> item</small></td>
                    <td>
                        <span class="badge <?= h($quotationStatusClasses[$row['status']] ?? 'badge-muted') ?>"><?= h($quotationStatusLabels[$row['status']] ?? $row['status']) ?></span>
                        <?php if ($hasBooking): ?><br><small class="muted">Booking dibuat</small><?php endif; ?>
                    </td>
                    <td>
                        <div style="display:flex;gap:5px;flex-wrap:wrap;align-items:center">
                            <?php if (!in_array($row['status'], ['accepted', 'cancelled'], true)): ?>
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('quotation-form.php?edit=' . (int)$row['id'])) ?>" title="Edit"><i data-lucide="pencil"></i></a>
                            <?php endif; ?>
                            <a class="btn btn-primary btn-small" href="<?= h(admin_url('quotation-print.php?id=' . (int)$row['id'])) ?>" target="_blank" rel="noopener" title="Cetak / PDF"><i data-lucide="printer"></i></a>
                            <?php if ($canApprove): ?>
                                <button class="btn btn-success btn-small js-approve" type="button"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-code="<?= h($row['quotation_code']) ?>"
                                    data-date="<?= h($row['quotation_date']) ?>"
                                    data-pickup="<?= h($row['pickup_location'] ?? '') ?>"
                                    data-return="<?= h($row['return_location'] ?? '') ?>">Setujui</button>
                            <?php endif; ?>
                            <?php if ($hasBooking): ?>
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('bookings.php?edit=' . (int)$row['booking_id'])) ?>">Lihat Booking</a>
                            <?php endif; ?>
                            <?php if ($row['status'] === 'draft'): ?>
                            <form method="post" style="display:inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="status" value="sent">
                                <button class="btn btn-secondary btn-small" type="submit" title="Tandai terkirim">Kirim</button>
                            </form>
                            <form method="post" style="display:inline" onsubmit="return confirm('Hapus penawaran draft ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="btn btn-danger btn-small" type="submit" title="Hapus"><i data-lucide="trash-2"></i></button>
                            </form>
                            <?php endif; ?>
                            <?php if (in_array($row['status'], ['draft', 'sent', 'expired'], true)): ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Tandai penawaran ini ditolak?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <input type="hidden" name="status" value="rejected">
                                <button class="btn btn-danger btn-small" type="submit">Tolak</button>
                            </form>
                            <?php endif; ?>
                            <?php if ($row['status'] === 'accepted'): ?>
                            <form method="post" style="display:inline" onsubmit="return confirm('Batalkan penawaran ini beserta booking terkait?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="btn btn-danger btn-small" type="submit">Batalkan</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="alert alert-info" style="margin-top:16px"><i data-lucide="info"></i> Persetujuan dilakukan manual setelah pelanggan mengonfirmasi melalui WhatsApp. Saat disetujui, sistem mencatat jadwal, membuat booking tanpa item kendaraan, dan mencatat nilai kontrak/piutang sesuai total penawaran. Satu atau beberapa unit/plat dipilih di menu Pemesanan. Kas baru dihitung setelah pembayaran diverifikasi.</div>

<dialog class="approve-dialog" id="approveDialog">
    <form method="post" class="approve-panel" id="approveForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="approve">
        <input type="hidden" name="id" id="approveId">
        <h3>Setujui Penawaran</h3>
        <p class="sub" id="approveSub">Isi jadwal sewa yang telah disepakati melalui WhatsApp.</p>
        <div class="approve-grid">
            <label>Mulai sewa
                <input type="datetime-local" name="start_at" id="approveStart" required>
            </label>
            <label>Selesai sewa
                <input type="datetime-local" name="end_at" id="approveEnd" required>
            </label>
            <label>Lokasi jemput
                <input name="pickup_location" id="approvePickup" maxlength="255" placeholder="Contoh: Bandara Sultan Hasanuddin">
            </label>
            <label>Lokasi kembali
                <input name="return_location" id="approveReturn" maxlength="255" placeholder="Contoh: Hotel Four Points">
            </label>
        </div>
        <p class="approve-note">Tidak perlu memilih item kendaraan di sini. Sistem membuat booking dengan nilai kontrak sesuai total penawaran, lalu satu atau beberapa unit/plat dipilih pada halaman Pemesanan.</p>
        <div class="approve-actions">
            <button class="btn btn-secondary" type="button" id="approveClose">Batal</button>
            <button class="btn btn-success" type="submit">Setujui &amp; Buat Booking</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    var dialog = document.getElementById('approveDialog');
    if (!dialog || typeof dialog.showModal !== 'function') return;

    var form = document.getElementById('approveForm');
    var idInput = document.getElementById('approveId');
    var codeLabel = document.getElementById('approveSub');
    var startInput = document.getElementById('approveStart');
    var endInput = document.getElementById('approveEnd');
    var pickupInput = document.getElementById('approvePickup');
    var returnInput = document.getElementById('approveReturn');
    var closeButton = document.getElementById('approveClose');

    function pad(value) { return String(value).padStart(2, '0'); }

    function toLocalInput(date) {
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate()) + 'T' + pad(date.getHours()) + ':' + pad(date.getMinutes());
    }

    function openDialog(button) {
        idInput.value = button.dataset.id || '';
        codeLabel.textContent = 'Penawaran ' + (button.dataset.code || '') + ' · isi jadwal sewa yang telah disepakati melalui WhatsApp.';
        pickupInput.value = button.dataset.pickup || '';
        returnInput.value = button.dataset.return || '';

        var start = new Date((button.dataset.date || '') + 'T08:00:00');
        if (isNaN(start.getTime())) start = new Date();
        start.setHours(8, 0, 0, 0);
        startInput.value = toLocalInput(start);
        endInput.value = toLocalInput(new Date(start.getTime() + 86400000));

        dialog.showModal();
    }

    document.querySelectorAll('.js-approve').forEach(function (button) {
        button.addEventListener('click', function () { openDialog(button); });
    });

    if (closeButton) closeButton.addEventListener('click', function () { dialog.close(); });
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
    });
})();
</script>
<?php admin_footer(); ?>
