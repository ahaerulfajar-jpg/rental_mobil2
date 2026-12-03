<?php
require_once __DIR__ . '/_init.php';
if (!empty($_SESSION['admin_id'])) redirect(admin_url('index.php'));
$error = '';
$flash = admin_take_flash();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $blockedUntil = (int)($_SESSION['login_blocked_until'] ?? 0);
    if ($blockedUntil > time()) {
        $error = 'Terlalu banyak percobaan. Coba kembali beberapa menit lagi.';
    } else {
        $stmt = admin_db()->prepare('SELECT * FROM rental_admin_users WHERE email = ? AND status = \'aktif\' LIMIT 1');
        $stmt->execute([
            $email
        ]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$user['id'];
            $_SESSION['admin_name'] = $user['name'];
            $_SESSION['admin_email'] = $user['email'];
            $_SESSION['admin_role'] = $user['role'];
            unset($_SESSION['login_attempts'], $_SESSION['login_blocked_until']);
            admin_db()->prepare('UPDATE rental_admin_users SET last_login_at = NOW() WHERE id = ?')->execute([
                $user['id']
            ]);
            admin_log('login', 'auth', $user['id']);
            redirect(admin_url('index.php'));
        }
        $_SESSION['login_attempts'] = (int)($_SESSION['login_attempts'] ?? 0) + 1;
        if ($_SESSION['login_attempts'] >= 6) {
            $_SESSION['login_blocked_until'] = time() + 300;
            $_SESSION['login_attempts'] = 0;
        }
        $error = 'Email atau kata sandi tidak sesuai.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <title>Login Admin | Simpati Trans</title>
        <link rel="stylesheet" href="<?= h(asset_url('admin/admin.css')) ?>">
    </head>
    <body class="login-page">
        <div class="login-card">
            <div class="login-brand">
                <img src="<?= h(base_url('assets/logo.png')) ?>" alt="Simpati Trans">
                <h1>Admin Dashboard</h1>
                <p>CV. Simpati Trans Makassar</p>
            </div>
            <?php if ($flash): ?>
            <div class="alert alert-<?= h($flash['type']) ?>"><?= h($flash['message']) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
            <div class="alert alert-error"><?= h($error) ?></div>
            <?php endif; ?>
            <form method="post">
                <?= csrf_field() ?>
                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" required autocomplete="username" value="<?= h($_POST['email'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Kata sandi</label>
                    <input type="password" name="password" required autocomplete="current-password">
                </div>
                <button class="btn btn-primary" type="submit">Masuk ke Dashboard</button>
            </form>
            <p class="login-note">Akses hanya untuk staf yang memiliki akun admin.</p>
        </div>
    </body>
</html>
