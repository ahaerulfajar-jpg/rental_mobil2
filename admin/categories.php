<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'operasional'
]);
$pdo = admin_db();
$error = '';
$editing = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $slug = slugify($name);
            if ($name === '') throw new RuntimeException('Nama kategori wajib diisi.');
            $desc = trim($_POST['description'] ?? '');
            $status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';
            if ($id) {
                $pdo->prepare('UPDATE rental_categories SET name=?,slug=?,description=?,status=? WHERE id=?')->execute([
                    $name,
                    $slug,
                    $desc,
                    $status,
                    $id
                ]);
                admin_log('update', 'categories', $id, null, [
                    'name' => $name
                ]);
            } else {
                $pdo->prepare('INSERT INTO rental_categories(name,slug,description,status) VALUES(?,?,?,?)')->execute([
                    $name,
                    $slug,
                    $desc,
                    $status
                ]);
                admin_log('create', 'categories', (int)$pdo->lastInsertId(), null, [
                    'name' => $name
                ]);
            }
            admin_flash('success', 'Kategori berhasil disimpan.');
            redirect(admin_url('categories.php'));
        }
        if ($action === 'delete') {
            $id = (int)$_POST['id'];
            $used = $pdo->prepare('SELECT COUNT(*) FROM rental_vehicles WHERE category_id=?');
            $used->execute([
                $id
            ]);
            if ((int)$used->fetchColumn() > 0) throw new RuntimeException('Kategori masih digunakan oleh kendaraan. Nonaktifkan kategori atau pindahkan kendaraan terlebih dahulu.');
            $pdo->prepare('DELETE FROM rental_categories WHERE id=?')->execute([
                $id
            ]);
            admin_log('delete', 'categories', $id);
            admin_flash('success', 'Kategori dihapus.');
            redirect(admin_url('categories.php'));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_categories WHERE id=?');
    $q->execute([
        (int)$_GET['edit']
    ]);
    $editing = $q->fetch();
}
$rows = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM rental_vehicles v WHERE v.category_id=c.id) AS vehicle_count FROM rental_categories c ORDER BY c.name')->fetchAll();
admin_header('Kategori Mobil', 'categories');
?>
<div class="page-head">
    <div>
        <h2>Kategori kendaraan</h2>
        <p>Kelompokkan armada berdasarkan jenis kendaraan.</p>
    </div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<div class="two-col">
    <section class="card">
        <h3 class="card-title"><?= $editing ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
            <div class="field">
                <label>Nama Kategori *</label>
                <input name="name" required value="<?= h($editing['name'] ?? '') ?>" placeholder="MPV, SUV, Minibus">
            </div>
            <div class="field" style="margin-top:13px">
                <label>Deskripsi</label>
                <textarea name="description"><?= h($editing['description'] ?? '') ?></textarea>
            </div>
            <div class="field" style="margin-top:13px">
                <label>Status</label>
                <select name="status">
                    <option value="aktif"<?= admin_option('aktif', $editing['status'] ?? 'aktif') ?>>Aktif</option>
                    <option value="nonaktif"<?= admin_option('nonaktif', $editing['status'] ?? '') ?>>Nonaktif</option>
                </select>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= h(admin_url('categories.php')) ?>">Reset</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </section>
    <section class="card">
        <h3 class="card-title">Daftar Kategori</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Unit</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= h($r['name']) ?></b><br><small class="muted"><?= h($r['slug']) ?></small></td>
                        <td><?= (int)$r['vehicle_count'] ?></td>
                        <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                        <td>
                            <div class="inline-form">
                                <a class="btn btn-secondary btn-small" href="<?= h(admin_url('categories.php?edit=' . $r['id'])) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus kategori ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-danger btn-small">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php admin_footer(); ?>
