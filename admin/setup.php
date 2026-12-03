<?php
require_once __DIR__ . '/_init.php';
try {
    $count = (int)admin_db()->query('SELECT COUNT(*) FROM rental_admin_users')->fetchColumn();
} catch (Throwable $e) {
    http_response_code(500);
    exit('Tabel sistem belum tersedia. Pastikan database simpati_trans sudah di-import terlebih dahulu.');
}
if ($count > 0) redirect(admin_url('login.php'));
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirmation'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Nama dan email yang valid wajib diisi.';
    } elseif (strlen($password) < 10) {
        $error = 'Kata sandi minimal 10 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi kata sandi tidak sama.';
    } else {
        $pdo = admin_db();
        $lockName = 'simpati_trans_admin_setup';
        $lockAcquired = false;
        $alreadySetup = false;

        try {
            $lockAcquired = (int)$pdo->query("SELECT GET_LOCK('simpati_trans_admin_setup', 5)")->fetchColumn() === 1;

            if (!$lockAcquired) {
                throw new RuntimeException('Sistem sedang memproses setup admin lain. Silakan coba kembali.');
            }

            $currentCount = (int)$pdo->query('SELECT COUNT(*) FROM rental_admin_users')->fetchColumn();

            if ($currentCount > 0) {
                $alreadySetup = true;
            } else {
                $stmt = $pdo->prepare("INSERT INTO rental_admin_users (name, email, password_hash, role, status) VALUES (?, ?, ?, 'super_admin', 'aktif')");
                $stmt->execute([
                    $name,
                    $email,
                    password_hash($password, PASSWORD_DEFAULT)
                ]);
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        } finally {
            if ($lockAcquired) {
                $releaseLock = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $releaseLock->execute([$lockName]);
            }
        }

        if ($alreadySetup) {
            redirect(admin_url('login.php'));
        }

        if ($error === '') {
            admin_flash('success', 'Akun Super Admin berhasil dibuat. Silakan login.');
            redirect(admin_url('login.php'));
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <title>Setup Admin Simpati Trans</title>
        <link rel="stylesheet" href="<?= h(asset_url('admin/admin.css')) ?>">
    </head>
    <body class="login-page">
        <div class="login-card">
            <div class="login-brand">
                <img src="<?= h(base_url('assets/logo.png')) ?>" alt="Simpati Trans">
                <h1>Setup Super Admin</h1>
                <p>Buat akun administrator pertama untuk sistem rental.</p>
            </div>
            <?php if ($error): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="field">
                    <label>Nama lengkap</label>
                    <input name="name" required value="<?= h($_POST['name'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Email admin</label>
                    <input type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Kata sandi</label>
                    <input type="password" name="password" minlength="10" required autocomplete="new-password">
                </div>
                <div class="field">
                    <label>Ulangi kata sandi</label>
                    <input type="password" name="password_confirmation" minlength="10" required autocomplete="new-password">
                </div>
                <button class="btn btn-primary" type="submit">Buat Akun Super Admin</button>
            </form>
            <p class="login-note">Halaman setup otomatis terkunci setelah akun pertama dibuat.</p>
        </div>
    </body>
</html>
