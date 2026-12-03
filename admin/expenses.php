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
            $category = trim($_POST['category'] ?? '');
            $date = trim($_POST['expense_date'] ?? date('Y-m-d'));
            $amount = (int)($_POST['amount'] ?? 0);
            if ($category === '' || $amount <= 0) {
                throw new RuntimeException('Kategori dan nominal pengeluaran wajib diisi.');
            }

            $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if (!$dateObject || $dateObject->format('Y-m-d') !== $date) {
                throw new RuntimeException('Tanggal pengeluaran tidak valid.');
            }

            $proof = admin_upload('proof', 'pembayaran');
            $code = admin_code('EXP');
            $pdo->prepare('INSERT INTO rental_expenses(expense_code,category,vehicle_id,expense_date,amount,description,proof_path,created_by) VALUES(?,?,?,?,?,?,?,?)')->execute([
                $code,
                $category,
                (int)($_POST['vehicle_id'] ?? 0) ?: null,
                $date,
                $amount,
                trim($_POST['description'] ?? ''),
                $proof,
                $_SESSION['admin_id']
            ]);
            $id = (int)$pdo->lastInsertId();
            admin_log('create', 'expenses', $id, null, [
                'amount' => $amount,
                'category' => $category
            ]);
            admin_flash('success', 'Pengeluaran berhasil dicatat.');
            redirect(admin_url('expenses.php'));
        }
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $expenseQuery = $pdo->prepare('SELECT proof_path FROM rental_expenses WHERE id = ?');
            $expenseQuery->execute([$id]);
            $expense = $expenseQuery->fetch();

            if (!$expense) {
                throw new RuntimeException('Data pengeluaran tidak ditemukan.');
            }

            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM rental_expenses WHERE id = ?')->execute([$id]);
            $pdo->commit();

            if (!empty($expense['proof_path'])) {
                admin_delete_upload($expense['proof_path']);
            }

            admin_log('delete', 'expenses', $id);
            admin_flash('success', 'Pengeluaran dihapus.');
            redirect(admin_url('expenses.php'));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$vehicles = $pdo->query('SELECT id,name FROM rental_vehicles ORDER BY name')->fetchAll();
$rows = $pdo->query('SELECT e.*,v.name AS vehicle_name FROM rental_expenses e LEFT JOIN rental_vehicles v ON v.id=e.vehicle_id ORDER BY e.expense_date DESC,e.id DESC')->fetchAll();
$total = $pdo->query('SELECT COALESCE(SUM(amount),0) FROM rental_expenses')->fetchColumn();
admin_header('Pengeluaran Operasional', 'expenses');
?>
<div class="page-head">
    <div>
        <h2>Pengeluaran operasional</h2>
        <p>Catat biaya servis, pencucian, parkir, tol, dan kebutuhan operasional lain.</p>
    </div>
    <div class="badge badge-warning">Total tercatat: <?= h(admin_rupiah($total)) ?></div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<section class="card">
    <h3 class="card-title">Tambah Pengeluaran</h3>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="form-grid">
            <div class="field">
                <label>Kategori *</label>
                <select name="category" required>
                    <?php foreach ([ 'Perawatan Kendaraan', 'Cuci Mobil', 'BBM Operasional', 'Parkir dan Tol', 'Administrasi', 'Gaji / Honor', 'Lainnya' ] as $c): ?>
                    <option><?= h($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Tanggal *</label>
                <input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="field">
                <label>Nominal (Rp) *</label>
                <input type="number" name="amount" min="1" required>
            </div>
            <div class="field">
                <label>Unit Mobil (opsional)</label>
                <select name="vehicle_id">
                    <option value="">Tidak terkait unit tertentu</option>
                    <?php foreach ($vehicles as $v): ?>
                    <option value="<?= (int)$v['id'] ?>"><?= h($v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label>Keterangan</label>
                <textarea name="description"></textarea>
            </div>
            <div class="field full">
                <label>Bukti Pengeluaran</label>
                <input type="file" name="proof" accept="image/jpeg,image/png,image/webp">
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">Simpan Pengeluaran</button>
        </div>
    </form>
</section>
<section class="card">
    <h3 class="card-title">Riwayat Pengeluaran</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Unit</th>
                    <th>Nominal</th>
                    <th>Bukti</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="7" class="empty-state">Belum ada pengeluaran.</td>
                </tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= h($r['expense_code']) ?></b></td>
                    <td><?= h(admin_date($r['expense_date'])) ?></td>
                    <td><?= h($r['category']) ?><br><small class="muted"><?= h($r['description']) ?></small></td>
                    <td><?= h($r['vehicle_name'] ?? '-') ?></td>
                    <td><b><?= h(admin_rupiah($r['amount'])) ?></b></td>
                    <td><?= $r['proof_path'] ? '<a target="_blank" href="' . h(base_url($r['proof_path'])) . '">Lihat</a>' : '-' ?></td>
                    <td>
                        <form method="post" onsubmit="return confirm('Hapus pengeluaran ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-danger btn-small">Hapus</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
