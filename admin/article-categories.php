<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'konten'
]);
$pdo = admin_db();
$error = '';
$editing = null;

function article_category_unique_slug($pdo, $slug, $ignoreId = 0) {
    $base = $slug !== '' ? $slug : 'kategori';
    $candidate = $base;
    $counter = 2;
    while (true) {
        $stmt = $pdo->prepare('SELECT id FROM rental_article_categories WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$candidate, (int)$ignoreId]);
        if (!$stmt->fetchColumn()) return $candidate;
        $candidate = $base . '-' . $counter;
        $counter++;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            if ($name === '') throw new RuntimeException('Nama kategori wajib diisi.');

            $slug = article_category_unique_slug($pdo, slugify($name), $id);
            $description = trim($_POST['description'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $status = ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif';

            if ($id) {
                $pdo->prepare('UPDATE rental_article_categories SET name=?,slug=?,description=?,sort_order=?,status=? WHERE id=?')
                    ->execute([$name, $slug, $description, $sortOrder, $status, $id]);
                admin_log('update', 'article_categories', $id, null, ['name' => $name]);
            } else {
                $pdo->prepare('INSERT INTO rental_article_categories(name,slug,description,sort_order,status) VALUES(?,?,?,?,?)')
                    ->execute([$name, $slug, $description, $sortOrder, $status]);
                admin_log('create', 'article_categories', (int)$pdo->lastInsertId(), null, ['name' => $name]);
            }

            admin_flash('success', 'Kategori artikel berhasil disimpan.');
            redirect(admin_url('article-categories.php'));
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $used = $pdo->prepare('SELECT COUNT(*) FROM rental_articles WHERE category_id = ?');
            $used->execute([$id]);
            if ((int)$used->fetchColumn() > 0) {
                throw new RuntimeException('Kategori masih digunakan oleh artikel. Nonaktifkan kategori atau pindahkan artikel terlebih dahulu.');
            }
            $pdo->prepare('DELETE FROM rental_article_categories WHERE id = ?')->execute([$id]);
            admin_log('delete', 'article_categories', $id);
            admin_flash('success', 'Kategori artikel dihapus.');
            redirect(admin_url('article-categories.php'));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_article_categories WHERE id = ?');
    $q->execute([(int)$_GET['edit']]);
    $editing = $q->fetch();
}

$rows = $pdo->query('SELECT c.*, (SELECT COUNT(*) FROM rental_articles a WHERE a.category_id = c.id) AS article_count
    FROM rental_article_categories c
    ORDER BY c.sort_order ASC, c.name ASC')->fetchAll();

admin_header('Kategori Artikel', 'article_categories');
?>
<div class="page-head">
    <div>
        <h2>Kategori artikel</h2>
        <p>Kelompokkan artikel agar pengunjung mudah menemukan topik yang diinginkan.</p>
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
                <input name="name" required value="<?= h($editing['name'] ?? '') ?>" placeholder="Rental Mobil, Tips Perjalanan, Promo">
            </div>
            <div class="field" style="margin-top:13px">
                <label>Deskripsi</label>
                <textarea name="description"><?= h($editing['description'] ?? '') ?></textarea>
            </div>
            <div class="form-grid" style="margin-top:13px">
                <div class="field">
                    <label>Urutan</label>
                    <input type="number" name="sort_order" value="<?= h($editing['sort_order'] ?? 0) ?>">
                </div>
                <div class="field">
                    <label>Status</label>
                    <select name="status">
                        <option value="aktif"<?= admin_option('aktif', $editing['status'] ?? 'aktif') ?>>Aktif</option>
                        <option value="nonaktif"<?= admin_option('nonaktif', $editing['status'] ?? '') ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= h(admin_url('article-categories.php')) ?>">Reset</a>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </section>
    <section class="card">
        <h3 class="card-title">Daftar Kategori Artikel</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Artikel</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                    <tr><td colspan="4" class="empty-state">Belum ada kategori.</td></tr>
                    <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= h($r['name']) ?></b><br><small class="muted"><?= h($r['slug']) ?></small></td>
                        <td><?= (int)$r['article_count'] ?></td>
                        <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                        <td>
                            <div class="inline-form">
                                <a class="btn btn-secondary btn-small" href="<?= h(admin_url('article-categories.php?edit=' . $r['id'])) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus kategori ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-danger btn-small">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php admin_footer(); ?>
