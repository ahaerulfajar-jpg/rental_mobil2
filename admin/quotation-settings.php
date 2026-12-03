<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role(['admin']);

$pdo = admin_db();
$error = '';
$fields = [
    'company_name' => ['Nama Perusahaan', 'text'],
    'alamat' => ['Alamat Perusahaan', 'textarea'],
    'company_npwp' => ['NPWP', 'text'],
    'company_phone' => ['Nomor Telepon pada Dokumen', 'text'],
    'email' => ['Email Perusahaan', 'email'],
    'company_website' => ['Website', 'text'],
    'wa_number' => ['Nomor WhatsApp (format 628...)', 'text'],
    'bank_name' => ['Nama Bank', 'text'],
    'bank_account_name' => ['Nama Pemilik Rekening', 'text'],
    'bank_account_number' => ['Nomor Rekening', 'text'],
    'quotation_prefix' => ['Awalan Nomor Penawaran', 'text'],
    'quotation_validity_days' => ['Masa Berlaku Default (hari)', 'number'],
    'quotation_terms' => ['Syarat dan Ketentuan Default', 'textarea'],
    'quotation_footer' => ['Catatan Penutup Dokumen', 'textarea']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $email = trim((string)($_POST['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Format email perusahaan tidak valid.');
        $validity = (int)($_POST['quotation_validity_days'] ?? 7);
        if ($validity < 1 || $validity > 365) throw new RuntimeException('Masa berlaku penawaran harus antara 1 sampai 365 hari.');
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($_POST['quotation_prefix'] ?? 'QUO')));
        if ($prefix === '' || strlen($prefix) > 10) throw new RuntimeException('Awalan nomor penawaran harus terdiri dari 1–10 karakter alfanumerik.');

        $pdo->beginTransaction();
        $stmt = $pdo->prepare('INSERT INTO rental_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        foreach ($fields as $key => $meta) {
            $value = trim((string)($_POST[$key] ?? ''));
            if ($key === 'quotation_validity_days') $value = (string)$validity;
            if ($key === 'quotation_prefix') $value = $prefix;
            $stmt->execute([$key, $value]);
        }
        $pdo->commit();
        admin_log('update', 'quotation_settings', null, null, ['company_name' => trim((string)($_POST['company_name'] ?? '')), 'quotation_prefix' => $prefix]);
        admin_flash('success', 'Identitas perusahaan dan pengaturan dokumen penawaran berhasil disimpan.');
        redirect(admin_url('quotation-settings.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$defaults = [
    'company_name' => 'CV SIMPATI TRANS RENT TOUR & TRAVEL',
    'alamat' => 'Jl. Meranti 1B No 1 RT.005/RW.009 Paropo, Panakkukang, Kota Makassar - Sulawesi Selatan',
    'company_npwp' => '930722962805000',
    'company_phone' => '+62 81242265207',
    'email' => 'simpatitrans2@gmail.com',
    'company_website' => '',
    'wa_number' => '6281242265207',
    'bank_name' => 'BANK BRI',
    'bank_account_name' => 'SYAMSUDDIN',
    'bank_account_number' => '507301019986530',
    'quotation_prefix' => 'QUO',
    'quotation_validity_days' => '7',
    'quotation_terms' => "1. Harga dapat berubah apabila terdapat perubahan rute, durasi, atau kebutuhan layanan.\n2. Ketersediaan kendaraan dikonfirmasi kembali oleh petugas sebelum kesepakatan.\n3. Pemesanan dianggap disepakati setelah ada konfirmasi langsung melalui WhatsApp.",
    'quotation_footer' => 'Terima kasih atas kesempatan dan kepercayaan yang diberikan kepada CV. Simpati Trans.'
];

admin_header('Pengaturan Dokumen', 'quotation_settings');
?>
<style>.alert-info{background:#eef6ff;color:#174d80;border:1px solid #cfe3f8;padding:12px 14px;border-radius:10px;margin-bottom:18px;font-size:12px;font-weight:600;display:flex;gap:9px;align-items:center}.alert-info svg{width:16px;flex:0 0 auto}</style>
<div class="page-head">
    <div>
        <h2>Pengaturan Dokumen Penawaran</h2>
        <p>Identitas, logo, informasi rekening, dan ketentuan yang akan ditampilkan pada dokumen quotation.</p>
    </div>
    <a class="btn btn-secondary" href="<?= h(admin_url('quotations.php')) ?>"><i data-lucide="arrow-left"></i> Kembali ke Penawaran</a>
</div>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<div class="alert alert-info"><i data-lucide="info"></i> Logo dokumen menggunakan file <b>assets/logo-quotation-reference.jpg</b> yang diambil dari invoice referensi. Aset logo website yang sudah ada tidak diubah. Identitas awal di bawah mengikuti invoice referensi dan dapat Anda sesuaikan.</div>
<form method="post">
    <?= csrf_field() ?>
    <section class="card">
        <h3 class="card-title">Identitas Perusahaan</h3>
        <div class="form-grid">
            <?php foreach ($fields as $key=>$meta): if (in_array($key, ['bank_name','bank_account_name','bank_account_number','quotation_prefix','quotation_validity_days','quotation_terms','quotation_footer'], true)) continue; ?>
            <div class="field <?= $meta[1] === 'textarea' ? 'full' : '' ?>">
                <label><?= h($meta[0]) ?></label>
                <?php if ($meta[1] === 'textarea'): ?>
                    <textarea name="<?= h($key) ?>" rows="3"><?= h(get_setting($key, $defaults[$key] ?? '')) ?></textarea>
                <?php else: ?>
                    <input type="<?= h($meta[1]) ?>" name="<?= h($key) ?>" value="<?= h(get_setting($key, $defaults[$key] ?? '')) ?>">
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="card">
        <h3 class="card-title">Informasi Pembayaran (Opsional pada Penawaran)</h3>
        <p class="form-hint">Informasi rekening ditampilkan sebagai informasi perusahaan. Dokumen quotation tetap bukan invoice dan bukan bukti pembayaran.</p>
        <div class="form-grid">
            <?php foreach (['bank_name','bank_account_name','bank_account_number'] as $key): ?>
            <div class="field">
                <label><?= h($fields[$key][0]) ?></label>
                <input name="<?= h($key) ?>" value="<?= h(get_setting($key, $defaults[$key] ?? '')) ?>">
            </div>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="card">
        <h3 class="card-title">Format dan Ketentuan Penawaran</h3>
        <div class="form-grid">
            <div class="field">
                <label><?= h($fields['quotation_prefix'][0]) ?></label>
                <input name="quotation_prefix" maxlength="10" required value="<?= h(get_setting('quotation_prefix', $defaults['quotation_prefix'])) ?>">
                <small>Contoh nomor: QUO-20261107-A1B2.</small>
            </div>
            <div class="field">
                <label><?= h($fields['quotation_validity_days'][0]) ?></label>
                <input type="number" name="quotation_validity_days" min="1" max="365" required value="<?= h(get_setting('quotation_validity_days', $defaults['quotation_validity_days'])) ?>">
            </div>
            <div class="field full">
                <label><?= h($fields['quotation_terms'][0]) ?></label>
                <textarea name="quotation_terms" rows="6"><?= h(get_setting('quotation_terms', $defaults['quotation_terms'])) ?></textarea>
            </div>
            <div class="field full">
                <label><?= h($fields['quotation_footer'][0]) ?></label>
                <textarea name="quotation_footer" rows="2"><?= h(get_setting('quotation_footer', $defaults['quotation_footer'])) ?></textarea>
            </div>
        </div>
    </section>
    <div class="form-actions" style="display:flex;justify-content:flex-end;margin-bottom:24px">
        <button class="btn btn-primary" type="submit"><i data-lucide="save"></i> Simpan Pengaturan Dokumen</button>
    </div>
</form>
<?php admin_footer(); ?>
