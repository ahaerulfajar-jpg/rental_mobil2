<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'operasional'
]);
$pdo = admin_db();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $unitId = (int)($_POST['vehicle_unit_id'] ?? 0);
            $type = trim($_POST['service_type'] ?? '');
            $start = str_replace('T', ' ', trim($_POST['start_at'] ?? ''));
            $end = str_replace('T', ' ', trim($_POST['end_at'] ?? '')) ?: null;
            if (strlen($start) === 16) $start .= ':00';
            if ($end && strlen($end) === 16) $end .= ':00';
            if (!$unitId || $type === '' || !$start) {
                throw new RuntimeException('Unit/plat, jenis perawatan, dan tanggal mulai wajib diisi.');
            }

            $unitData = admin_vehicle_unit($unitId);
            if (!$unitData) throw new RuntimeException('Unit fisik tidak ditemukan.');
            $vehicle = (int)$unitData['vehicle_id'];

            $startTimestamp = strtotime($start);
            $endTimestamp = $end ? strtotime($end) : null;

            if ($startTimestamp === false || ($end && $endTimestamp === false)) {
                throw new RuntimeException('Format tanggal perawatan tidak valid.');
            }

            if ($end && $endTimestamp <= $startTimestamp) {
                throw new RuntimeException('Tanggal selesai perawatan harus setelah tanggal mulai.');
            }

            $status = in_array($_POST['status'] ?? 'dijadwalkan', [
                'dijadwalkan',
                'proses',
                'selesai',
                'dibatalkan'
            ], true) ? $_POST['status'] : 'dijadwalkan';
            $data = [
                $vehicle,
                $unitId,
                $type,
                trim($_POST['workshop'] ?? ''),
                $start,
                $end,
                (int)($_POST['odometer'] ?? 0) ?: null,
                max(0, (int)($_POST['cost'] ?? 0)),
                trim($_POST['description'] ?? ''),
                trim($_POST['next_service_at'] ?? '') ?: null,
                $status
            ];
            $code = admin_code('SRV');
            $pdo->beginTransaction();

            $pdo->prepare('INSERT INTO rental_maintenance(maintenance_code,vehicle_id,vehicle_unit_id,service_type,workshop,start_at,end_at,odometer,cost,description,next_service_at,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute(array_merge([
                $code
            ], $data, [
                $_SESSION['admin_id']
            ]));
            $id = (int)$pdo->lastInsertId();
            admin_sync_unit_maintenance($unitId);

            $pdo->commit();
            admin_log('create', 'maintenance', $id, null, [
                'code' => $code,
                'status' => $status,
                'vehicle_unit_id' => $unitId
            ]);
            admin_flash('success', 'Catatan perawatan unit ' . $unitData['plate_number'] . ' berhasil ditambahkan. Status unit disesuaikan otomatis.');
            redirect(admin_url('maintenance.php'));
        }
        if ($action === 'status') {
            $id = (int)($_POST['id'] ?? 0);
            $status = $_POST['status'] ?? '';
            $validStatuses = [
                'dijadwalkan',
                'proses',
                'selesai',
                'dibatalkan'
            ];

            if (!in_array($status, $validStatuses, true)) {
                throw new RuntimeException('Status tidak valid.');
            }

            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT vehicle_id, vehicle_unit_id FROM rental_maintenance WHERE id = ? FOR UPDATE');
            $q->execute([$id]);
            $record = $q->fetch();

            if (!$record) {
                throw new RuntimeException('Catatan perawatan tidak ditemukan.');
            }

            $pdo->prepare("UPDATE rental_maintenance SET status = ?, end_at = IF(? = 'selesai', COALESCE(end_at, NOW()), end_at) WHERE id = ?")->execute([
                $status,
                $status,
                $id
            ]);

            if (!empty($record['vehicle_unit_id'])) {
                admin_sync_unit_maintenance((int)$record['vehicle_unit_id']);
            } else {
                admin_sync_vehicle_maintenance((int)$record['vehicle_id']);
            }

            $pdo->commit();
            admin_log('change_status', 'maintenance', $id, null, [
                'status' => $status
            ]);
            admin_flash('success', 'Status perawatan diperbarui. Status unit disesuaikan otomatis.');
            redirect(admin_url('maintenance.php'));
        }

    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$units = admin_vehicle_units(0, true);
$unitGroups = [];
foreach ($units as $unit) {
    $unitGroups[$unit['vehicle_name']][] = $unit;
}
$rows = $pdo->query('SELECT m.*,v.name AS vehicle_name,u.plate_number AS unit_plate FROM rental_maintenance m JOIN rental_vehicles v ON v.id=m.vehicle_id LEFT JOIN rental_vehicle_units u ON u.id=m.vehicle_unit_id ORDER BY m.start_at DESC')->fetchAll();
admin_header('Perawatan Kendaraan', 'maintenance');
?>
<div class="page-head">
    <div>
        <h2>Perawatan kendaraan</h2>
        <p>Catat servis, perbaikan, biaya, dan jadwal servis berikutnya.</p>
    </div>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<section class="card">
    <h3 class="card-title">Tambah Catatan Perawatan</h3>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="form-grid">
            <div class="field">
                <label>Unit / Nomor Polisi *</label>
                <?php if (!$units): ?>
                <input value="Belum ada unit fisik" disabled>
                <small>Tambahkan unit melalui menu <b>Unit &amp; Plat</b> terlebih dahulu.</small>
                <?php else: ?>
                <select name="vehicle_unit_id" required>
                    <option value="">Pilih unit / plat</option>
                    <?php foreach ($unitGroups as $vehicleName => $vehicleUnits): ?>
                    <optgroup label="<?= h($vehicleName) ?>">
                        <?php foreach ($vehicleUnits as $unit): ?>
                        <option value="<?= (int)$unit['id'] ?>"><?= h($unit['plate_number'] . ' · ' . $unit['vehicle_name']) ?><?= $unit['status'] !== 'tersedia' ? ' (' . admin_status_label($unit['status']) . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </optgroup>
                    <?php endforeach; ?>
                </select>
                <small>Perawatan dicatat untuk unit fisik tertentu, bukan untuk seluruh model.</small>
                <?php endif; ?>
            </div>
            <div class="field">
                <label>Jenis Perawatan *</label>
                <input name="service_type" required placeholder="Ganti oli, servis berkala, perbaikan AC">
            </div>
            <div class="field">
                <label>Bengkel</label>
                <input name="workshop">
            </div>
            <div class="field">
                <label>Tanggal Mulai *</label>
                <input type="datetime-local" name="start_at" required value="<?= date('Y-m-d\TH:i') ?>">
            </div>
            <div class="field">
                <label>Estimasi / Tanggal Selesai</label>
                <input type="datetime-local" name="end_at">
            </div>
            <div class="field">
                <label>Kilometer</label>
                <input type="number" min="0" name="odometer">
            </div>
            <div class="field">
                <label>Biaya (Rp)</label>
                <input type="number" min="0" name="cost" value="0">
            </div>
            <div class="field">
                <label>Servis Berikutnya</label>
                <input type="date" name="next_service_at">
            </div>
            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="dijadwalkan">Dijadwalkan</option>
                    <option value="proses">Dalam Proses</option>
                    <option value="selesai">Selesai</option>
                    <option value="dibatalkan">Dibatalkan</option>
                </select>
                <small>Status <b>Dijadwalkan</b> atau <b>Dalam Proses</b> otomatis menandai unit <b>Perawatan</b>: tidak tampil dan tidak bisa dipesan di website sampai status diubah menjadi Selesai/Dibatalkan.</small>
            </div>
            <div class="field full">
                <label>Deskripsi / Catatan</label>
                <textarea name="description"></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button class="btn btn-primary">Simpan Perawatan</button>
        </div>
    </form>
</section>
<section class="card">
    <h3 class="card-title">Riwayat Perawatan</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Kendaraan / Unit</th>
                    <th>Perawatan</th>
                    <th>Tanggal</th>
                    <th>Biaya</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="7" class="empty-state">Belum ada catatan perawatan.</td>
                </tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= h($r['maintenance_code']) ?></b></td>
                    <td><?= h($r['vehicle_name']) ?><br><small class="muted"><?= h($r['unit_plate'] ?: 'Unit belum dipilih') ?></small></td>
                    <td><?= h($r['service_type']) ?><br><small class="muted"><?= h($r['workshop'] ?: '-') ?></small></td>
                    <td><?= h(admin_date($r['start_at'])) ?><?= $r['end_at'] ? ' - ' . h(admin_date($r['end_at'])) : '' ?></td>
                    <td><?= h(admin_rupiah($r['cost'])) ?></td>
                    <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                    <td>
                        <?php if (!in_array($r['status'], [ 'selesai', 'dibatalkan' ], true)): ?>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <select class="filter-select" name="status">
                                <option value="proses"<?= admin_option('proses', $r['status']) ?>>Proses</option>
                                <option value="selesai">Selesai</option>
                                <option value="dibatalkan">Batalkan</option>
                            </select>
                            <button class="btn btn-secondary btn-small">Update</button>
                        </form>
                        <?php else: ?>
                        <span class="muted">-</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
