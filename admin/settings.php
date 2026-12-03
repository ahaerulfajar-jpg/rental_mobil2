<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'konten'
]);
$pdo = admin_db();
$error = '';
$keys = [
    'company_name' => 'Nama Perusahaan',
    'wa_number' => 'Nomor WhatsApp (format 628...)',
    'email' => 'Email Perusahaan',
    'alamat' => 'Alamat',
    'jam_operasional' => 'Jam Operasional',
    'instagram' => 'Instagram',
    'google_review_url' => 'Link Ulasan Google (Google Maps / Business Profile)',
    'translation_mode' => 'Terjemahan Otomatis (EN)'
];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $email = trim($_POST['email'] ?? '');

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email perusahaan tidak valid.');
        }

        $reviewUrl = trim((string)($_POST['google_review_url'] ?? ''));
        if ($reviewUrl !== '' && (!preg_match('~^https://~i', $reviewUrl) || !filter_var($reviewUrl, FILTER_VALIDATE_URL))) {
            throw new RuntimeException('Link ulasan Google harus berupa URL https:// yang valid.');
        }

        $pdo->beginTransaction();

        foreach ($keys as $key => $label) {
            $value = trim($_POST[$key] ?? '');
            if ($key === 'translation_mode') {
                $value = in_array($value, ['widget', 'off'], true) ? $value : 'widget';
            }
            $stmt = $pdo->prepare('INSERT INTO rental_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            $stmt->execute([
                $key,
                $value
            ]);
        }
        $pdo->commit();
        admin_log('update', 'settings', null);
        admin_flash('success', 'Pengaturan perusahaan berhasil diperbarui.');
        redirect(admin_url('settings.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}
$settings = [];
foreach ($pdo->query('SELECT setting_key,setting_value FROM rental_settings')->fetchAll() as $row) $settings[$row['setting_key']] = $row['setting_value'];
admin_header('Pengaturan Website', 'settings');
?>
<div class="page-head">
    <div>
        <h2>Profil dan kontak perusahaan</h2>
        <p>Perubahan nomor WhatsApp dan informasi perusahaan digunakan oleh komponen website yang membaca pengaturan database.</p>
    </div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<section class="card">
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <?php foreach ($keys as $key => $label): ?>
            <div class="field <?= in_array($key, ['alamat', 'google_review_url', 'translation_mode'], true) ? 'full' : '' ?>">
                <label><?= h($label) ?></label>
                <?php if ($key === 'alamat'): ?>
                <textarea name="<?= h($key) ?>"><?= h($settings[$key] ?? '') ?></textarea>
                <?php elseif ($key === 'translation_mode'): ?>
                <select name="translation_mode">
                    <option value="widget"<?= admin_option('widget', $settings[$key] ?? 'widget') ?>>Aktif — Google Translate Widget (tanpa API key)</option>
                    <option value="off"<?= admin_option('off', $settings[$key] ?? 'widget') ?>>Nonaktif — hanya kamus statis</option>
                </select>
                <small class="muted">Saat aktif, pengunjung yang memilih bahasa Inggris akan mendapatkan terjemahan otomatis seluruh konten, termasuk artikel dan konten baru, tanpa perlu mengisi versi Inggris di admin.</small>
                <?php else: ?>
                <input name="<?= h($key) ?>" value="<?= h($settings[$key] ?? '') ?>" <?= $key === 'email' ? 'type="email"' : ($key === 'google_review_url' ? 'type="url" placeholder="https://www.google.com/maps/..."' : '') ?>>
                <?php if ($key === 'google_review_url'): ?>
                <small class="muted">Isi dengan tautan ulasan bisnis Anda di Google Maps/Google Business. Kosongkan bila belum punya — tombol CTA tidak akan tampil.</small>
                <?php endif; ?>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">Simpan Pengaturan</button>
        </div>
    </form>
</section>
<?php admin_footer(); ?>
