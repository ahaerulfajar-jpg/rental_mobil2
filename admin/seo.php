<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'konten'
]);
$pdo = admin_db();
$error = '';

$globalKeys = [
    'seo_gsc_verification' => 'Kode Verifikasi Google Search Console',
    'seo_bing_verification' => 'Kode Verifikasi Bing Webmaster Tools',
    'gtm_id' => 'Google Tag Manager ID',
    'seo_default_og_image' => 'Gambar OG Default',
    'seo_canonical_domain' => 'Domain Kanonis',
];

$pages = [
    'beranda' => 'Beranda',
    'rental' => 'Rental Mobil',
    'event' => 'Event & Acara',
    'tour' => 'Tour & Hotel',
    'galeri' => 'Galeri',
    'artikel' => 'Artikel',
    'kontak' => 'Kontak',
    'kebijakan-privasi.php' => 'Kebijakan Privasi',
    'syarat-ketentuan.php' => 'Syarat & Ketentuan',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $domain = trim($_POST['seo_canonical_domain'] ?? '');
        if ($domain !== '') {
            $domain = preg_replace('~^https?://~i', '', $domain);
            $domain = rtrim((string)$domain, '/');
            if ($domain === '' || preg_match('~\s~', $domain) || !preg_match('~^[a-z0-9.-]+(?::\d+)?$~i', $domain)) {
                throw new RuntimeException('Domain kanonis tidak valid. Contoh: simpatitrans.com');
            }
        }

        $gtmId = strtoupper(trim((string)($_POST['gtm_id'] ?? '')));
        if ($gtmId !== '' && !preg_match('/^GTM-[A-Z0-9]{4,12}$/', $gtmId)) {
            throw new RuntimeException('Format Google Tag Manager ID tidak valid. Contoh: GTM-KZSDP4ZT.');
        }

        $pdo->beginTransaction();

        $stmtSetting = $pdo->prepare('INSERT INTO rental_settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        foreach ($globalKeys as $key => $label) {
            $value = trim($_POST[$key] ?? '');
            if ($key === 'seo_canonical_domain') $value = $domain;
            if ($key === 'gtm_id') $value = $gtmId;
            $stmtSetting->execute([$key, $value]);
        }

        $stmtPage = $pdo->prepare('INSERT INTO rental_seo_pages(page_key,meta_title,meta_description,canonical,og_image,noindex,updated_at)
            VALUES(?,?,?,?,?,?,NOW())
            ON DUPLICATE KEY UPDATE
              meta_title=VALUES(meta_title),
              meta_description=VALUES(meta_description),
              canonical=VALUES(canonical),
              og_image=VALUES(og_image),
              noindex=VALUES(noindex),
              updated_at=NOW()');

        foreach (array_keys($pages) as $key) {
            $stmtPage->execute([
                $key,
                trim($_POST['meta_title'][$key] ?? '') ?: null,
                trim($_POST['meta_description'][$key] ?? '') ?: null,
                trim($_POST['canonical'][$key] ?? '') ?: null,
                trim($_POST['og_image'][$key] ?? '') ?: null,
                isset($_POST['noindex'][$key]) ? 1 : 0,
            ]);
        }

        $pdo->commit();
        admin_log('update', 'seo', null);
        admin_flash('success', 'Pengaturan SEO berhasil disimpan.');
        redirect(admin_url('seo.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}

$settings = [];
foreach ($pdo->query('SELECT setting_key,setting_value FROM rental_settings')->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$overrides = [];
foreach ($pdo->query('SELECT * FROM rental_seo_pages')->fetchAll() as $row) {
    $overrides[$row['page_key']] = $row;
}

admin_header('SEO Website', 'seo');
?>
<div class="page-head">
    <div>
        <h2>Pengaturan SEO website</h2>
        <p>Meta title, deskripsi, canonical, dan gambar preview di halaman statis. Kolom kosong akan memakai nilai bawaan dari kode.</p>
    </div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<section class="card">
    <h3 class="card-title">Pengaturan Global</h3>
    <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
            <?php foreach ($globalKeys as $key => $label): ?>
            <div class="field full">
                <label><?= h($label) ?></label>
                <input name="<?= h($key) ?>" value="<?= h($settings[$key] ?? ($key === 'gtm_id' ? 'GTM-KZSDP4ZT' : '')) ?>"<?= $key === 'seo_canonical_domain' ? ' placeholder="simpatitrans.com"' : '' ?>>
                <?php if ($key === 'seo_gsc_verification'): ?>
                <small class="muted">Isi dengan token dari Google Search Console → Pengaturan Verifikasi → Meta tag HTML.</small>
                <?php elseif ($key === 'seo_bing_verification'): ?>
                <small class="muted">Isi dengan kode dari Bing Webmaster Tools → HTML meta tag (tanpa tag &lt;meta&gt;).</small>
                <?php elseif ($key === 'gtm_id'): ?>
                <small class="muted">Container ID dari GTM → Admin → Install Google Tag Manager. Kosongkan untuk menonaktifkan pelacakan.</small>
                <?php elseif ($key === 'seo_default_og_image'): ?>
                <small class="muted">Path relatif dari root website, misalnya <code>assets/ikon makassar lanscape.jpg</code>.</small>
                <?php else: ?>
                <small class="muted">Kosongkan saat masih di localhost. Saat produksi isi domain tanpa <code>http://</code>, misalnya <code>simpatitrans.com</code>. Aktifkan juga redirect HTTPS di <code>.htaccess</code>.</small>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>

        <h3 class="card-title" style="margin-top:26px">Meta per Halaman</h3>
        <div class="form-grid">
            <?php foreach ($pages as $key => $label): ?>
                <?php $row = $overrides[$key] ?? []; ?>
                <div class="field full" style="border-top:1px solid rgba(255,255,255,.08);padding-top:14px">
                    <strong><?= h($label) ?></strong>
                    <small class="muted">Kunci: <?= h($key) ?></small>
                    <label>Meta Title</label>
                    <input name="meta_title[<?= h($key) ?>]" maxlength="200" value="<?= h($row['meta_title'] ?? '') ?>">
                    <label>Meta Description</label>
                    <input name="meta_description[<?= h($key) ?>]" maxlength="255" value="<?= h($row['meta_description'] ?? '') ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label>Canonical (opsional)</label>
                            <input name="canonical[<?= h($key) ?>]" value="<?= h($row['canonical'] ?? '') ?>" placeholder="Kosongkan untuk URL halaman">
                        </div>
                        <div class="field">
                            <label>OG Image (opsional)</label>
                            <input name="og_image[<?= h($key) ?>]" value="<?= h($row['og_image'] ?? '') ?>" placeholder="assets/gambar.jpg">
                        </div>
                    </div>
                    <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                        <input type="checkbox" name="noindex[<?= h($key) ?>]" value="1"<?= !empty($row['noindex']) ? ' checked' : '' ?>>
                        noindex,follow halaman ini
                    </label>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">Simpan Pengaturan SEO</button>
        </div>
    </form>
</section>
<?php admin_footer(); ?>
