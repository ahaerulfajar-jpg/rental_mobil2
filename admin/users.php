<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'super_admin'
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
            $email = strtolower(trim($_POST['email'] ?? ''));
            $role = $_POST['role'] ?? 'admin';
            $status = $_POST['status'] ?? 'aktif';
            $password = $_POST['password'] ?? '';

            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Nama dan email harus valid.');
            }

            if (!in_array($role, ['super_admin', 'admin', 'operasional', 'keuangan', 'konten'], true)) {
                $role = 'admin';
            }

            if (!in_array($status, ['aktif', 'nonaktif'], true)) {
                $status = 'aktif';
            }

            if ($id > 0) {
                $pdo->beginTransaction();

                $existingQuery = $pdo->prepare('SELECT id, role, status FROM rental_admin_users WHERE id = ? FOR UPDATE');
                $existingQuery->execute([$id]);
                $existingUser = $existingQuery->fetch();

                if (!$existingUser) {
                    throw new RuntimeException('Akun admin yang akan diubah tidak ditemukan.');
                }

                if (
                    $id === (int)$_SESSION['admin_id'] &&
                    ($role !== 'super_admin' || $status !== 'aktif')
                ) {
                    throw new RuntimeException('Akun Super Admin yang sedang digunakan tidak dapat diturunkan role atau dinonaktifkan.');
                }

                if (
                    $existingUser['role'] === 'super_admin' &&
                    $existingUser['status'] === 'aktif' &&
                    ($role !== 'super_admin' || $status !== 'aktif')
                ) {
                    $otherSuperAdmins = $pdo->prepare("SELECT COUNT(*) FROM rental_admin_users WHERE role = 'super_admin' AND status = 'aktif' AND id <> ?");
                    $otherSuperAdmins->execute([$id]);

                    if ((int)$otherSuperAdmins->fetchColumn() === 0) {
                        throw new RuntimeException('Minimal harus ada satu akun Super Admin yang aktif.');
                    }
                }

                $duplicateEmail = $pdo->prepare('SELECT COUNT(*) FROM rental_admin_users WHERE email = ? AND id <> ?');
                $duplicateEmail->execute([$email, $id]);

                if ((int)$duplicateEmail->fetchColumn() > 0) {
                    throw new RuntimeException('Email tersebut sudah digunakan oleh akun admin lain.');
                }

                if ($password !== '') {
                    if (strlen($password) < 10) {
                        throw new RuntimeException('Kata sandi minimal 10 karakter.');
                    }

                    $pdo->prepare('UPDATE rental_admin_users SET name = ?, email = ?, role = ?, status = ?, password_hash = ? WHERE id = ?')->execute([
                        $name,
                        $email,
                        $role,
                        $status,
                        password_hash($password, PASSWORD_DEFAULT),
                        $id
                    ]);
                } else {
                    $pdo->prepare('UPDATE rental_admin_users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?')->execute([
                        $name,
                        $email,
                        $role,
                        $status,
                        $id
                    ]);
                }

                $pdo->commit();
                admin_log('update', 'users', $id, null, [
                    'email' => $email,
                    'role' => $role,
                    'status' => $status
                ]);
            } else {
                if (strlen($password) < 10) {
                    throw new RuntimeException('Kata sandi awal minimal 10 karakter.');
                }

                $duplicateEmail = $pdo->prepare('SELECT COUNT(*) FROM rental_admin_users WHERE email = ?');
                $duplicateEmail->execute([$email]);

                if ((int)$duplicateEmail->fetchColumn() > 0) {
                    throw new RuntimeException('Email tersebut sudah digunakan oleh akun admin lain.');
                }

                $pdo->prepare('INSERT INTO rental_admin_users(name, email, password_hash, role, status) VALUES(?, ?, ?, ?, ?)')->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT),
                    $role,
                    $status
                ]);

                admin_log('create', 'users', (int)$pdo->lastInsertId(), null, [
                    'email' => $email,
                    'role' => $role
                ]);
            }

            admin_flash('success', 'Akun admin berhasil disimpan.');
            redirect(admin_url('users.php'));
        }

        if ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);

            if ($id === (int)$_SESSION['admin_id']) {
                throw new RuntimeException('Anda tidak dapat menonaktifkan akun yang sedang digunakan.');
            }

            $pdo->beginTransaction();

            $userQuery = $pdo->prepare('SELECT id, role, status FROM rental_admin_users WHERE id = ? FOR UPDATE');
            $userQuery->execute([$id]);
            $targetUser = $userQuery->fetch();

            if (!$targetUser) {
                throw new RuntimeException('Akun admin tidak ditemukan.');
            }

            if ($targetUser['role'] === 'super_admin' && $targetUser['status'] === 'aktif') {
                $otherSuperAdmins = $pdo->prepare("SELECT COUNT(*) FROM rental_admin_users WHERE role = 'super_admin' AND status = 'aktif' AND id <> ?");
                $otherSuperAdmins->execute([$id]);

                if ((int)$otherSuperAdmins->fetchColumn() === 0) {
                    throw new RuntimeException('Minimal harus ada satu akun Super Admin yang aktif.');
                }
            }

            $pdo->prepare("UPDATE rental_admin_users SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id = ?")->execute([$id]);
            $pdo->commit();

            admin_log('toggle_status', 'users', $id);
            admin_flash('success', 'Status akun diperbarui.');
            redirect(admin_url('users.php'));
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = $e->getMessage();
    }
}

if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_admin_users WHERE id=?');
    $q->execute([
        (int)$_GET['edit']
    ]);
    $editing = $q->fetch();
}
$rows = $pdo->query('SELECT id,name,email,role,status,last_login_at,created_at FROM rental_admin_users ORDER BY created_at DESC')->fetchAll();
admin_header('Pengguna Admin', 'users');
?>
<div class="page-head">
    <div>
        <h2>Manajemen pengguna</h2>
        <p>Buat akun admin dan batasi akses sesuai tanggung jawab staf.</p>
    </div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<div class="two-col">
    <section class="card">
        <h3 class="card-title"><?= $editing ? 'Edit Akun' : 'Tambah Akun Admin' ?></h3>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
            <div class="field">
                <label>Nama *</label>
                <input name="name" required value="<?= h($editing['name'] ?? '') ?>">
            </div>
            <div class="field" style="margin-top:12px">
                <label>Email *</label>
                <input type="email" name="email" required value="<?= h($editing['email'] ?? '') ?>">
            </div>
            <div class="field" style="margin-top:12px">
                <label>Kata Sandi <?= $editing ? '(kosongkan jika tidak diubah)' : '*' ?></label>
                <input type="password" name="password" <?= $editing ? '' : 'required' ?> minlength="10" autocomplete="new-password">
            </div>
            <div class="field" style="margin-top:12px">
                <label>Role</label>
                <select name="role">
                    <?php foreach ([ 'super_admin' => 'Super Admin', 'admin' => 'Admin', 'operasional' => 'Admin Operasional', 'keuangan' => 'Admin Keuangan', 'konten' => 'Admin Konten' ] as $k => $v): ?>
                    <option value="<?= h($k) ?>"<?= admin_option($k, $editing['role'] ?? 'admin') ?>><?= h($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="margin-top:12px">
                <label>Status</label>
                <select name="status">
                    <option value="aktif"<?= admin_option('aktif', $editing['status'] ?? 'aktif') ?>>Aktif</option>
                    <option value="nonaktif"<?= admin_option('nonaktif', $editing['status'] ?? '') ?>>Nonaktif</option>
                </select>
            </div>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= h(admin_url('users.php')) ?>">Reset</a>
                <button class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </section>
    <section class="card">
        <h3 class="card-title">Daftar Pengguna</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pengguna</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Login Terakhir</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><b><?= h($r['name']) ?></b><br><small class="muted"><?= h($r['email']) ?></small></td>
                        <td><?= h(ucwords(str_replace('_', ' ', $r['role']))) ?></td>
                        <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                        <td><?= h(admin_date($r['last_login_at'], true)) ?></td>
                        <td>
                            <div class="inline-form">
                                <a class="btn btn-secondary btn-small" href="<?= h(admin_url('users.php?edit=' . $r['id'])) ?>">Edit</a>
                                <?php if ((int)$r['id'] !== (int)$_SESSION['admin_id']): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-danger btn-small"><?= $r['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                                </form>
                                <?php endif; ?>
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
