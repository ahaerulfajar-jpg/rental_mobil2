<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'super_admin'
]);
$pdo = admin_db();
$retentionDays = 30;
$lastPurge = '';
try {
    $stmt = $pdo->prepare('SELECT setting_value FROM rental_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute(['activity_last_purge_at']);
    $lastPurge = (string)$stmt->fetchColumn();
} catch (Throwable $e) {
    $lastPurge = '';
}
$rows = $pdo->query('SELECT l.*,u.name AS user_name FROM rental_activity_logs l LEFT JOIN rental_admin_users u ON u.id=l.user_id ORDER BY l.created_at DESC LIMIT 250')->fetchAll();
admin_header('Riwayat Aktivitas', 'activity');
?>
<div class="page-head">
    <div>
        <h2>Audit aktivitas admin</h2>
        <p>Menampilkan maksimal 250 aktivitas terakhir. Riwayat selain login/logout otomatis dihapus setelah <?= (int)$retentionDays ?> hari.</p>
    </div>
</div>
<div class="alert alert-warning">
    <i data-lucide="clock"></i>
    <span>
        Retensi <?= (int)$retentionDays ?> hari berlaku untuk seluruh aktivitas, kecuali log login/logout yang disimpan permanen.
        <?= $lastPurge !== '' ? 'Pembersihan terakhir: ' . h(admin_date($lastPurge, true)) . '.' : 'Pembersihan otomatis akan berjalan saat halaman admin dibuka.' ?>
    </span>
</div>
<section class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Pengguna</th>
                    <th>Aksi</th>
                    <th>Modul</th>
                    <th>ID Data</th>
                    <th>IP</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="6" class="empty-state">Belum ada aktivitas.</td>
                </tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><?= h(admin_date($r['created_at'], true)) ?></td>
                    <td><?= h($r['user_name'] ?? 'Sistem') ?></td>
                    <td><?= h(ucwords(str_replace('_', ' ', $r['action']))) ?></td>
                    <td><?= h($r['module']) ?></td>
                    <td><?= h($r['record_id'] ?? '-') ?></td>
                    <td><?= h($r['ip_address'] ?? '-') ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
