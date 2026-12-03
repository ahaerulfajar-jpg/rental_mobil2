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
            $vehicleId = (int)($_POST['vehicle_id'] ?? 0);
            $plate = strtoupper(trim($_POST['plate_number'] ?? ''));
            $unitCode = strtoupper(trim($_POST['unit_code'] ?? ''));
            $chassis = strtoupper(trim($_POST['chassis_number'] ?? ''));
            $engine = strtoupper(trim($_POST['engine_number'] ?? ''));
            $color = trim($_POST['color'] ?? '');
            $year = (int)($_POST['production_year'] ?? 0) ?: null;
            $status = $_POST['status'] ?? 'tersedia';
            if (!in_array($status, ['tersedia', 'perawatan', 'nonaktif'], true)) {
                $status = 'tersedia';
            }

            if (!$vehicleId) throw new RuntimeException('Model mobil wajib dipilih.');
            $checkVehicle = $pdo->prepare('SELECT name FROM rental_vehicles WHERE id = ?');
            $checkVehicle->execute([$vehicleId]);
            if (!$checkVehicle->fetchColumn()) throw new RuntimeException('Model mobil tidak ditemukan.');
            if ($plate === '') throw new RuntimeException('Nomor polisi wajib diisi.');
            if (strlen($plate) > 20) throw new RuntimeException('Nomor polisi maksimal 20 karakter.');
            if ($year !== null && ($year < 1990 || $year > 2100)) throw new RuntimeException('Tahun produksi tidak valid.');

            $dup = $pdo->prepare('SELECT id FROM rental_vehicle_units WHERE plate_number = ? AND id <> ? LIMIT 1');
            $dup->execute([$plate, $id]);
            if ($dup->fetchColumn()) throw new RuntimeException('Nomor polisi sudah dipakai unit lain.');

            foreach ([
                'chassis_number' => $chassis,
                'engine_number' => $engine
            ] as $column => $value) {
                if ($value === '') continue;
                if (strlen($value) > 60) throw new RuntimeException(($column === 'chassis_number' ? 'Nomor rangka' : 'Nomor mesin') . ' maksimal 60 karakter.');
                $dup = $pdo->prepare('SELECT id FROM rental_vehicle_units WHERE ' . $column . ' = ? AND id <> ? LIMIT 1');
                $dup->execute([$value, $id]);
                if ($dup->fetchColumn()) throw new RuntimeException(($column === 'chassis_number' ? 'Nomor rangka' : 'Nomor mesin') . ' sudah dipakai unit lain.');
            }

            if ($unitCode === '') {
                $unitCode = admin_next_unit_code($vehicleId);
            } else {
                $dup = $pdo->prepare('SELECT id FROM rental_vehicle_units WHERE unit_code = ? AND id <> ? LIMIT 1');
                $dup->execute([$unitCode, $id]);
                if ($dup->fetchColumn()) throw new RuntimeException('Kode unit sudah dipakai unit lain.');
            }

            $data = [
                $vehicleId,
                $unitCode,
                $plate,
                $chassis !== '' ? $chassis : null,
                $engine !== '' ? $engine : null,
                $color !== '' ? $color : null,
                $year,
                $status
            ];

            if ($id) {
                $q = $pdo->prepare('SELECT * FROM rental_vehicle_units WHERE id = ?');
                $q->execute([$id]);
                $old = $q->fetch();
                if (!$old) throw new RuntimeException('Unit tidak ditemukan.');
                $pdo->prepare('UPDATE rental_vehicle_units SET vehicle_id=?, unit_code=?, plate_number=?, chassis_number=?, engine_number=?, color=?, production_year=?, status=? WHERE id=?')->execute(array_merge($data, [$id]));
                admin_log('update', 'vehicle_units', $id, $old, [
                    'plate_number' => $plate,
                    'status' => $status
                ]);
                admin_sync_unit_maintenance($id);
                admin_sync_vehicle_operational_status($vehicleId);
                if ((int)$old['vehicle_id'] !== $vehicleId) {
                    admin_sync_vehicle_operational_status((int)$old['vehicle_id']);
                }
                admin_flash('success', 'Data unit ' . $plate . ' berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO rental_vehicle_units (vehicle_id, unit_code, plate_number, chassis_number, engine_number, color, production_year, status) VALUES (?,?,?,?,?,?,?,?)')->execute($data);
                $id = (int)$pdo->lastInsertId();
                admin_log('create', 'vehicle_units', $id, null, [
                    'plate_number' => $plate,
                    'vehicle_id' => $vehicleId
                ]);
                admin_sync_unit_maintenance($id);
                admin_sync_vehicle_operational_status($vehicleId);
                admin_flash('success', 'Unit ' . $plate . ' berhasil ditambahkan.');
            }

            redirect(admin_url('vehicle-units.php?vehicle_id=' . $vehicleId));
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $q = $pdo->prepare('SELECT * FROM rental_vehicle_units WHERE id = ?');
            $q->execute([$id]);
            $unit = $q->fetch();
            if (!$unit) throw new RuntimeException('Unit tidak ditemukan.');

            if (admin_unit_has_history($id)) {
                $pdo->prepare("UPDATE rental_vehicle_units SET status = 'nonaktif' WHERE id = ?")->execute([$id]);
                admin_log('deactivate', 'vehicle_units', $id, ['status' => $unit['status']], ['status' => 'nonaktif']);
                admin_sync_vehicle_operational_status((int)$unit['vehicle_id']);
                admin_flash('warning', 'Unit ' . $unit['plate_number'] . ' tidak dihapus karena sudah memiliki riwayat booking/perawatan. Unit dinonaktifkan.');
            } else {
                $pdo->prepare('DELETE FROM rental_vehicle_units WHERE id = ?')->execute([$id]);
                admin_log('delete', 'vehicle_units', $id, $unit, null);
                admin_sync_vehicle_operational_status((int)$unit['vehicle_id']);
                admin_flash('success', 'Unit ' . $unit['plate_number'] . ' berhasil dihapus.');
            }

            redirect(admin_url('vehicle-units.php?vehicle_id=' . (int)$unit['vehicle_id']));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_vehicle_units WHERE id = ?');
    $q->execute([(int)$_GET['edit']]);
    $editing = $q->fetch();
}

$vehicles = $pdo->query('SELECT id, code, name FROM rental_vehicles ORDER BY name ASC')->fetchAll();
$filterVehicle = (int)($_GET['vehicle_id'] ?? 0);
$filterStatus = $_GET['status'] ?? '';
if (!in_array($filterStatus, ['tersedia', 'perawatan', 'nonaktif'], true)) $filterStatus = '';
$search = trim($_GET['q'] ?? '');

$where = [];
$params = [];
if ($filterVehicle > 0) {
    $where[] = 'u.vehicle_id = ?';
    $params[] = $filterVehicle;
}
if ($filterStatus !== '') {
    $where[] = 'u.status = ?';
    $params[] = $filterStatus;
}
if ($search !== '') {
    $where[] = '(u.plate_number LIKE ? OR u.unit_code LIKE ? OR u.chassis_number LIKE ? OR u.engine_number LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql = 'SELECT u.*, v.name AS vehicle_name, v.code AS vehicle_code,
    (SELECT COUNT(*) FROM rental_booking_units bu WHERE bu.vehicle_unit_id = u.id) AS booking_count,
    (SELECT COUNT(*) FROM rental_maintenance m WHERE m.vehicle_unit_id = u.id) AS maintenance_count
    FROM rental_vehicle_units u
    JOIN rental_vehicles v ON v.id = u.vehicle_id';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY v.name ASC, u.plate_number ASC';
$q = $pdo->prepare($sql);
$q->execute($params);
$rows = $q->fetchAll();

$totalQ = $pdo->query("SELECT COUNT(*) AS total, COALESCE(SUM(status='tersedia'),0) AS available, COALESCE(SUM(status='perawatan'),0) AS maintenance, COALESCE(SUM(status='nonaktif'),0) AS inactive FROM rental_vehicle_units")->fetch();
$showForm = isset($_GET['new']) || $editing;
$formVehicleId = (int)($editing['vehicle_id'] ?? ($_GET['vehicle_id'] ?? 0));
admin_header('Unit & Plat', 'vehicle_units');
?>
<div class="page-head">
    <div>
        <h2>Unit fisik kendaraan</h2>
        <p>Kelola nomor polisi, nomor rangka, nomor mesin, warna, dan tahun setiap unit. Satu model bisa memiliki banyak unit.</p>
    </div>
    <a class="btn btn-primary" href="<?= h(admin_url('vehicle-units.php?new=1' . ($filterVehicle ? '&vehicle_id=' . $filterVehicle : ''))) ?>"><i data-lucide="plus"></i> Tambah Unit</a>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<div class="stats-grid" style="grid-template-columns:repeat(4,minmax(0,1fr));margin-bottom:18px">
    <div class="stat-card">
        <div class="stat-top">Total unit <span class="stat-icon"><i data-lucide="car"></i></span></div>
        <div class="stat-value"><?= number_format((int)$totalQ['total']) ?></div>
        <div class="stat-note">Seluruh unit fisik terdaftar</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Tersedia <span class="stat-icon"><i data-lucide="check-circle"></i></span></div>
        <div class="stat-value"><?= number_format((int)$totalQ['available']) ?></div>
        <div class="stat-note">Siap disewakan</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Perawatan <span class="stat-icon"><i data-lucide="wrench"></i></span></div>
        <div class="stat-value"><?= number_format((int)$totalQ['maintenance']) ?></div>
        <div class="stat-note">Sedang / akan diservis</div>
    </div>
    <div class="stat-card">
        <div class="stat-top">Nonaktif <span class="stat-icon"><i data-lucide="ban"></i></span></div>
        <div class="stat-value"><?= number_format((int)$totalQ['inactive']) ?></div>
        <div class="stat-note">Tidak dioperasikan</div>
    </div>
</div>
<?php if ($showForm): ?>
<section class="card">
    <h3 class="card-title"><?= $editing ? 'Edit Unit Fisik' : 'Tambah Unit Fisik' ?></h3>
    <?php if (!$vehicles): ?>
    <div class="alert alert-warning">Belum ada model mobil. Tambahkan model terlebih dahulu melalui menu <b>Model Mobil</b>.</div>
    <?php else: ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
        <div class="form-grid">
            <div class="field">
                <label>Model Mobil *</label>
                <select name="vehicle_id" required>
                    <option value="">Pilih model</option>
                    <?php foreach ($vehicles as $v): ?>
                    <option value="<?= (int)$v['id'] ?>"<?= admin_option($v['id'], $formVehicleId) ?>><?= h($v['name'] . ' · ' . $v['code']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Kode Unit</label>
                <input name="unit_code" value="<?= h($editing['unit_code'] ?? '') ?>" placeholder="Kosongkan untuk dibuat otomatis">
                <small>Contoh: AVZ-001-U01. Harus unik.</small>
            </div>
            <div class="field">
                <label>Nomor Polisi *</label>
                <input name="plate_number" required maxlength="20" style="text-transform:uppercase" value="<?= h($editing['plate_number'] ?? '') ?>" placeholder="DD 1234 XX">
                <small>Wajib dan harus unik untuk setiap unit.</small>
            </div>
            <div class="field">
                <label>Nomor Rangka</label>
                <input name="chassis_number" maxlength="60" style="text-transform:uppercase" value="<?= h($editing['chassis_number'] ?? '') ?>">
                <small>Opsional, harus unik jika diisi.</small>
            </div>
            <div class="field">
                <label>Nomor Mesin</label>
                <input name="engine_number" maxlength="60" style="text-transform:uppercase" value="<?= h($editing['engine_number'] ?? '') ?>">
                <small>Opsional, harus unik jika diisi.</small>
            </div>
            <div class="field">
                <label>Warna</label>
                <input name="color" maxlength="60" value="<?= h($editing['color'] ?? '') ?>" placeholder="Putih, Hitam, Silver">
            </div>
            <div class="field">
                <label>Tahun Produksi</label>
                <input type="number" name="production_year" min="1990" max="2100" value="<?= h($editing['production_year'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Status Unit</label>
                <select name="status">
                    <?php foreach (['tersedia' => 'Tersedia', 'perawatan' => 'Perawatan', 'nonaktif' => 'Nonaktif'] as $key => $label): ?>
                    <option value="<?= h($key) ?>"<?= admin_option($key, $editing['status'] ?? 'tersedia') ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Status <b>Perawatan</b> juga diatur otomatis dari catatan perawatan aktif. Unit <b>Nonaktif</b> tidak bisa dipesan.</small>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('vehicle-units.php' . ($filterVehicle ? '?vehicle_id=' . $filterVehicle : ''))) ?>">Batal</a>
            <button class="btn btn-primary">Simpan Unit</button>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>
<section class="card">
    <div class="page-head">
        <div>
            <h3 class="card-title" style="margin:0">Daftar Unit &amp; Plat</h3>
            <p><?= count($rows) ?> unit ditampilkan.</p>
        </div>
    </div>
    <form method="get" class="filter-bar" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
        <select class="filter-select" name="vehicle_id">
            <option value="">Semua model</option>
            <?php foreach ($vehicles as $v): ?>
            <option value="<?= (int)$v['id'] ?>"<?= admin_option($v['id'], $filterVehicle) ?>><?= h($v['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="filter-select" name="status">
            <option value="">Semua status</option>
            <?php foreach (['tersedia' => 'Tersedia', 'perawatan' => 'Perawatan', 'nonaktif' => 'Nonaktif'] as $key => $label): ?>
            <option value="<?= h($key) ?>"<?= admin_option($key, $filterStatus) ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
        <input class="filter-select" type="search" name="q" value="<?= h($search) ?>" placeholder="Cari plat / rangka / mesin..." style="min-width:240px">
        <button class="btn btn-secondary btn-small">Filter</button>
        <a class="btn btn-secondary btn-small" href="<?= h(admin_url('vehicle-units.php')) ?>">Reset</a>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Unit / Plat</th>
                    <th>Model</th>
                    <th>Rangka / Mesin</th>
                    <th>Warna / Tahun</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="6" class="empty-state">Belum ada unit fisik. Tambahkan unit pertama untuk model mobil Anda.</td>
                </tr>
                <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td><b><?= h($r['plate_number']) ?></b><br><small class="muted"><?= h($r['unit_code']) ?></small></td>
                    <td><?= h($r['vehicle_name']) ?><br><small class="muted"><?= h($r['vehicle_code']) ?></small></td>
                    <td><small>Rangka: <?= h($r['chassis_number'] ?: '-') ?><br>Mesin: <?= h($r['engine_number'] ?: '-') ?></small></td>
                    <td><?= h($r['color'] ?: '-') ?><br><small class="muted"><?= h($r['production_year'] ?: '-') ?></small></td>
                    <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                    <td>
                        <div class="inline-form">
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('vehicle-units.php?edit=' . $r['id'])) ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('<?= ((int)$r['booking_count'] + (int)$r['maintenance_count']) > 0 ? 'Unit ini memiliki riwayat. Unit akan dinonaktifkan, bukan dihapus. Lanjutkan?' : 'Hapus unit ini?' ?>')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-danger btn-small" type="submit"><?= ((int)$r['booking_count'] + (int)$r['maintenance_count']) > 0 ? 'Nonaktifkan' : 'Hapus' ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
