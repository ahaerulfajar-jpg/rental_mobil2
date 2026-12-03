<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'keuangan'
]);
$pdo = admin_db();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $booking = (int)($_POST['booking_id'] ?? 0);
            $amount = (int)($_POST['amount'] ?? 0);
            if (!$booking || $amount <= 0) throw new RuntimeException('Pilih pemesanan dan masukkan nominal pembayaran yang benar.');
            $bookingQuery = $pdo->prepare('SELECT total_amount FROM rental_bookings WHERE id=?');
            $bookingQuery->execute([
                $booking
            ]);
            $bookingTotal = $bookingQuery->fetchColumn();
            if ($bookingTotal === false) throw new RuntimeException('Pemesanan tidak ditemukan.');
            $paidQuery = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE booking_id=? AND status='terverifikasi' AND payment_type<>'refund'");
            $paidQuery->execute([
                $booking
            ]);
            $alreadyPaid = (int)$paidQuery->fetchColumn();
            $typeInput = $_POST['payment_type'] ?? 'dp';
            if ($typeInput !== 'refund' && $typeInput !== 'tambahan' && $amount > max(0, (int)$bookingTotal - $alreadyPaid)) throw new RuntimeException('Nominal melebihi sisa tagihan pemesanan. Periksa pembayaran yang sudah terverifikasi.');
            $proof = admin_upload('proof', 'pembayaran');
            $code = admin_code('PAY');
            $date = str_replace('T', ' ', trim($_POST['payment_date'] ?? date('Y-m-d\TH:i')));
            if (strlen($date) === 16) $date .= ':00';

            $paymentDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date);

            if (!$paymentDate || $paymentDate->format('Y-m-d H:i:s') !== $date) {
                throw new RuntimeException('Tanggal pembayaran tidak valid.');
            }

            $method = in_array($_POST['method'] ?? 'transfer', [
                'transfer',
                'tunai',
                'qris',
                'lainnya'
            ], true) ? $_POST['method'] : 'transfer';
            $type = in_array($_POST['payment_type'] ?? 'dp', [
                'dp',
                'pelunasan',
                'tambahan',
                'refund'
            ], true) ? $_POST['payment_type'] : 'dp';
            $pdo->prepare('INSERT INTO rental_payments(payment_code,booking_id,amount,method,payment_type,payment_date,proof_path,notes,status,created_by) VALUES(?,?,?,?,?,?,?,?,\'menunggu_verifikasi\',?)')->execute([
                $code,
                $booking,
                $amount,
                $method,
                $type,
                $date,
                $proof,
                trim($_POST['notes'] ?? ''),
                $_SESSION['admin_id']
            ]);
            $id = (int)$pdo->lastInsertId();
            admin_log('create', 'payments', $id, null, [
                'amount' => $amount,
                'booking_id' => $booking
            ]);
            admin_flash('success', 'Pembayaran dicatat dan menunggu verifikasi.');
            redirect(admin_url('payments.php'));
        }
        if ($action === 'verify') {
            $id = (int)($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? 'terverifikasi';

            if (!in_array($status, ['terverifikasi', 'ditolak', 'dikembalikan'], true)) {
                throw new RuntimeException('Status pembayaran tidak valid.');
            }

            $pdo->beginTransaction();

            $paymentQuery = $pdo->prepare('SELECT * FROM rental_payments WHERE id = ? FOR UPDATE');
            $paymentQuery->execute([$id]);
            $payment = $paymentQuery->fetch();

            if (!$payment) {
                throw new RuntimeException('Data pembayaran tidak ditemukan.');
            }

            if ($payment['status'] !== 'menunggu_verifikasi') {
                throw new RuntimeException('Pembayaran ini sudah diproses sebelumnya.');
            }

            if (
                $status === 'terverifikasi' &&
                !in_array($payment['payment_type'], ['refund', 'tambahan'], true)
            ) {
                $bookingQuery = $pdo->prepare('SELECT total_amount FROM rental_bookings WHERE id = ? FOR UPDATE');
                $bookingQuery->execute([$payment['booking_id']]);
                $bookingTotal = $bookingQuery->fetchColumn();

                if ($bookingTotal === false) {
                    throw new RuntimeException('Pemesanan terkait pembayaran tidak ditemukan.');
                }

                $paidQuery = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM rental_payments WHERE booking_id = ? AND status = 'terverifikasi' AND payment_type <> 'refund' AND id <> ?");
                $paidQuery->execute([
                    $payment['booking_id'],
                    $id
                ]);
                $alreadyPaid = (int)$paidQuery->fetchColumn();
                $remaining = max(0, (int)$bookingTotal - $alreadyPaid);

                if ((int)$payment['amount'] > $remaining) {
                    throw new RuntimeException('Pembayaran tidak dapat diverifikasi karena melebihi sisa tagihan. Periksa transaksi pembayaran terkait.');
                }
            }

            $pdo->prepare('UPDATE rental_payments SET status = ?, verified_by = ?, verified_at = NOW() WHERE id = ?')->execute([
                $status,
                $_SESSION['admin_id'],
                $id
            ]);
            $pdo->commit();

            admin_log('verify', 'payments', $id, [
                'status' => $payment['status']
            ], [
                'status' => $status
            ]);
            admin_flash('success', 'Status pembayaran diperbarui.');
            redirect(admin_url('payments.php'));
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}
$bookings = $pdo->query("SELECT b.id,b.booking_code,b.total_amount,c.name AS customer_name FROM rental_bookings b JOIN rental_customers c ON c.id=b.customer_id ORDER BY b.created_at DESC")->fetchAll();
$rows = $pdo->query('SELECT p.*,b.booking_code,c.name AS customer_name,u.name AS verifier FROM rental_payments p JOIN rental_bookings b ON b.id=p.booking_id JOIN rental_customers c ON c.id=b.customer_id LEFT JOIN rental_admin_users u ON u.id=p.verified_by ORDER BY p.payment_date DESC,p.id DESC')->fetchAll();
$paid = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE status='terverifikasi' AND payment_type<>'refund'")->fetchColumn();
$pending = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE status='menunggu_verifikasi'")->fetchColumn();
admin_header('Pembayaran', 'payments');
?>
<div class="page-head">
    <div>
        <h2>Manajemen pembayaran</h2>
        <p>Catat DP, pelunasan, dan verifikasi bukti pembayaran pelanggan.</p>
    </div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<div class="stats-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
    <div class="stat-card">
        <div class="stat-top">Pembayaran terverifikasi</div>
        <div class="stat-value" style="font-size:22px"><?= h(admin_rupiah($paid)) ?></div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Menunggu verifikasi</div>
        <div class="stat-value" style="font-size:22px"><?= h(admin_rupiah($pending)) ?></div>
    </div>
</div>
<section class="card">
    <h3 class="card-title">Catat Pembayaran</h3>
    <?php if (!$bookings): ?>
    <p class="muted">Belum ada pemesanan untuk ditagihkan.</p>
    <?php else: ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="form-grid">
            <div class="field full">
                <label>Pemesanan *</label>
                <select name="booking_id" required>
                    <option value="">Pilih pemesanan</option>
                    <?php foreach ($bookings as $b): ?>
                    <option value="<?= (int)$b['id'] ?>"><?= h($b['booking_code'] . ' · ' . $b['customer_name'] . ' · ' . admin_rupiah($b['total_amount'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Nominal (Rp) *</label>
                <input type="number" name="amount" min="1" required>
            </div>
            <div class="field">
                <label>Jenis Pembayaran</label>
                <select name="payment_type">
                    <option value="dp">DP</option>
                    <option value="pelunasan">Pelunasan</option>
                    <option value="tambahan">Biaya Tambahan</option>
                    <option value="refund">Refund</option>
                </select>
            </div>
            <div class="field">
                <label>Metode</label>
                <select name="method">
                    <option value="transfer">Transfer Bank</option>
                    <option value="qris">QRIS</option>
                    <option value="tunai">Tunai</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </div>
            <div class="field">
                <label>Tanggal Pembayaran</label>
                <input type="datetime-local" name="payment_date" value="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
            <div class="field full">
                <label>Bukti Pembayaran</label>
                <input type="file" name="proof" accept="image/jpeg,image/png,image/webp">
                <small>Opsional. JPG, PNG, WEBP maksimal 5 MB.</small>
            </div>
            <div class="field full">
                <label>Catatan</label>
                <textarea name="notes"></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">Simpan Pembayaran</button>
        </div>
    </form>
    <?php endif; ?>
</section>
<section class="card">
    <h3 class="card-title">Riwayat Pembayaran</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Pemesanan / Pelanggan</th>
                    <th>Tanggal</th>
                    <th>Metode</th>
                    <th>Nominal</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="7" class="empty-state">Belum ada transaksi pembayaran.</td>
                </tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= h($r['payment_code']) ?></b></td>
                    <td><?= h($r['booking_code']) ?><br><small class="muted"><?= h($r['customer_name']) ?></small></td>
                    <td><?= h(admin_date($r['payment_date'], true)) ?></td>
                    <td><?= h(strtoupper($r['method'])) ?><br><small class="muted"><?= h(strtoupper($r['payment_type'])) ?></small></td>
                    <td>
                        <b><?= h(admin_rupiah($r['amount'])) ?></b>
                        <?php if ($r['proof_path']): ?>
                        <br><a class="muted" target="_blank" href="<?= h(base_url($r['proof_path'])) ?>">Lihat bukti</a>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                    <td>
                        <?php if ($r['status'] === 'menunggu_verifikasi'): ?>
                        <div class="inline-form">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="verify">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="status" value="terverifikasi">
                                <button class="btn btn-success btn-small">Verifikasi</button>
                            </form>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="verify">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="status" value="ditolak">
                                <button class="btn btn-danger btn-small">Tolak</button>
                            </form>
                        </div>
                        <?php else: ?>
                        <small class="muted"><?= h($r['verifier'] ?? '-') ?></small>
                        <?php if ($r['status'] === 'terverifikasi'): ?>
                        <br><a class="btn btn-secondary btn-small" style="margin-top:5px" target="_blank" rel="noopener" href="<?= h(admin_url('payment-receipt.php?id=' . (int)$r['id'])) ?>"><i data-lucide="receipt-text"></i> Kwitansi</a>
                        <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
