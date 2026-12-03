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
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $price = (int)($_POST['price'] ?? 0);
            if ($name === '' || $price < 0) throw new RuntimeException('Nama mobil dan harga wajib diisi dengan benar.');
            $existing = null;
            if ($id) {
                $q = $pdo->prepare('SELECT * FROM rental_vehicles WHERE id=?');
                $q->execute([
                    $id
                ]);
                $existing = $q->fetch();
                if (!$existing) throw new RuntimeException('Data kendaraan tidak ditemukan.');
            }
            $removeImage = ($_POST['remove_image'] ?? '0') === '1';
            $uploadedImage = admin_upload('image', 'armada');

            if ($uploadedImage) {
                $image = $uploadedImage;
            } elseif ($removeImage) {
                $image = null;
            } else {
                $image = $existing['image_path'] ?? null;
            }

            $code = trim($_POST['code'] ?? '') ?: ($existing['code'] ?? admin_code('ARM'));
            $status = in_array($_POST['status'] ?? 'aktif', [
                'aktif',
                'nonaktif'
            ], true) ? $_POST['status'] : 'aktif';
            $fuelIncluded = ($_POST['fuel_included'] ?? '0') === '1' ? 1 : 0;
            $data = [
                $code,
                $name,
                trim($_POST['brand'] ?? ''),
                trim($_POST['model'] ?? ''),
                (int)($_POST['category_id'] ?? 0) ?: null,
                trim($_POST['transmission'] ?? ''),
                trim($_POST['fuel_type'] ?? ''),
                (int)($_POST['capacity'] ?? 0) ?: null,
                $price,
                'Hari',
                24,
                trim($_POST['service_types'] ?? 'driver'),
                $existing['facilities'] ?? '',
                $fuelIncluded,
                trim($_POST['description'] ?? ''),
                $image,
                trim($_POST['label'] ?? ''),
                $status,
                (int)($_POST['sort_order'] ?? 0)
            ];
            if ($id) {
                $sql = 'UPDATE rental_vehicles SET code=?,name=?,brand=?,model=?,category_id=?,transmission=?,fuel_type=?,capacity=?,price=?,price_period=?,period_hours=?,service_types=?,facilities=?,fuel_included=?,description=?,image_path=?,label=?,status=?,sort_order=? WHERE id=?';
                $pdo->prepare($sql)->execute(array_merge($data, [
                    $id
                ]));
                admin_log('update', 'vehicles', $id, $existing, [
                    'name' => $name,
                    'price' => $price,
                    'status' => $status,
                    'fuel_included' => $fuelIncluded
                ]);
                if (!empty($existing['image_path']) && $image !== $existing['image_path']) {
                    admin_delete_upload($existing['image_path']);
                }
                admin_sync_vehicle_operational_status($id);
                admin_flash('success', 'Data model mobil berhasil diperbarui.');
                redirect(admin_url('vehicles.php'));
            } else {
                $sql = 'INSERT INTO rental_vehicles (code,name,brand,model,category_id,transmission,fuel_type,capacity,price,price_period,period_hours,service_types,facilities,fuel_included,description,image_path,label,status,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
                $pdo->prepare($sql)->execute($data);
                $newId = (int)$pdo->lastInsertId();
                admin_log('create', 'vehicles', $newId, null, [
                    'name' => $name,
                    'price' => $price
                ]);
                admin_flash('success', 'Model mobil berhasil ditambahkan. Lengkapi unit fisik pertama pada halaman Unit & Plat.');
                redirect(admin_url('vehicle-units.php?new=1&vehicle_id=' . $newId));
            }
        }
        if ($action === 'archive') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->prepare("UPDATE rental_vehicles SET status='nonaktif' WHERE id=?")->execute([
                $id
            ]);
            admin_log('archive', 'vehicles', $id);
            admin_flash('success', 'Model mobil berhasil diarsipkan.');
            redirect(admin_url('vehicles.php'));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_vehicles WHERE id=?');
    $q->execute([
        (int)$_GET['edit']
    ]);
    $editing = $q->fetch();
}
$categories = $pdo->query("SELECT id,name FROM rental_categories WHERE status='aktif' ORDER BY name")->fetchAll();
$vehicles = $pdo->query('SELECT v.*,c.name AS category_name FROM rental_vehicles v LEFT JOIN rental_categories c ON c.id=v.category_id ORDER BY v.sort_order,v.id DESC')->fetchAll();
$unitCounts = admin_unit_counts();
$currentImage = $editing['image_path'] ?? '';
$showForm = isset($_GET['new']) || $editing;
admin_header('Model Mobil', 'vehicles');
?>
<div class="page-head">
    <div>
        <h2>Manajemen model armada</h2>
        <p>Atur informasi, harga, foto, dan publikasi model. Data nomor polisi, rangka, mesin, warna, serta tahun diatur per unit fisik.</p>
    </div>
    <a class="btn btn-primary" href="<?= h(admin_url('vehicles.php?new=1')) ?>"><i data-lucide="plus"></i> Tambah Model</a>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<?php if ($showForm): ?>
<section class="card">
    <h3 class="card-title"><?= $editing ? 'Edit Model Mobil' : 'Tambah Model Mobil' ?></h3>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
        <div class="form-grid">
            <div class="field">
                <label>Kode Unit</label>
                <input name="code" value="<?= h($editing['code'] ?? '') ?>" placeholder="Kosongkan untuk dibuat otomatis">
            </div>
            <div class="field">
                <label>Nama Mobil *</label>
                <input name="name" required value="<?= h($editing['name'] ?? '') ?>" placeholder="Toyota Avanza">
            </div>
            <div class="field">
                <label>Merek</label>
                <input name="brand" value="<?= h($editing['brand'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Model / Tipe</label>
                <input name="model" value="<?= h($editing['model'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Kategori</label>
                <select name="category_id">
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>"<?= admin_option($cat['id'], $editing['category_id'] ?? '') ?>><?= h($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Transmisi</label>
                <select name="transmission">
                    <option value="">Pilih</option>
                    <?php foreach ([ 'Manual', 'Otomatis', 'CVT' ] as $v): ?>
                    <option<?= admin_option($v, $editing['transmission'] ?? '') ?>><?= h($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Bahan Bakar</label>
                <select name="fuel_type">
                    <option value="">Pilih</option>
                    <?php foreach ([ 'Bensin', 'Diesel', 'Hybrid', 'Listrik' ] as $v): ?>
                    <option<?= admin_option($v, $editing['fuel_type'] ?? '') ?>><?= h($v) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Kapasitas Penumpang</label>
                <input type="number" name="capacity" min="1" max="60" value="<?= h($editing['capacity'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Harga Sewa per Hari (Rp) *</label>
                <input type="number" name="price" min="0" required value="<?= h($editing['price'] ?? '0') ?>">
                <small>Tarif untuk pemakaian 24 jam (1 hari). Kelebihan jam dibulatkan ke atas.</small>
            </div>
            <div class="field">
                <label>Layanan</label>
                <input name="service_types" value="<?= h($editing['service_types'] ?? 'driver') ?>" placeholder="driver,lepas-kunci">
                <small>Pisahkan dengan koma. Contoh: driver,lepas-kunci.</small>
            </div>
            <div class="field">
                <label>Label / Badge</label>
                <input name="label" value="<?= h($editing['label'] ?? '') ?>" placeholder="Terlaris, Premium, VIP">
            </div>
            <div class="field">
                <label>Status Publikasi</label>
                <select name="status">
                    <option value="aktif"<?= admin_option('aktif', $editing['status'] ?? 'aktif') ?>>Aktif</option>
                    <option value="nonaktif"<?= admin_option('nonaktif', $editing['status'] ?? '') ?>>Nonaktif</option>
                </select>
            </div>
            <div class="field">
                <label>Urutan Tampil</label>
                <input type="number" name="sort_order" value="<?= h($editing['sort_order'] ?? '0') ?>">
            </div>
            <div class="field full">
                <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                    <input type="checkbox" name="fuel_included" value="1" style="width:auto"<?= !empty($editing['fuel_included']) ? ' checked' : '' ?>>
                    BBM Termasuk
                </label>
                <small>Centang bila harga sewa mobil ini sudah termasuk BBM. Badge &quot;BBM Termasuk&quot; hanya muncul pada mobil yang dicentang.</small>
            </div>
            <div class="field full">
                <label>Deskripsi</label>
                <textarea name="description"><?= h($editing['description'] ?? '') ?></textarea>
            </div>
            <div class="field full">
                <label>Foto Mobil</label>
                <input type="hidden" name="remove_image" id="removeImageInput" value="0">
                <div class="image-field">
                    <div class="image-preview<?= $currentImage ? ' has-image' : '' ?>" id="imageDrop" tabindex="0" role="button" aria-label="Pratinjau foto mobil. Klik atau tarik gambar ke sini.">
                        <img id="imagePreview" src="<?= $currentImage ? h(base_url($currentImage)) : '' ?>" alt="Pratinjau foto mobil">
                        <span class="image-preview-empty">Belum ada foto<br>Klik atau tarik gambar ke sini</span>
                    </div>
                    <div class="image-actions">
                        <input type="file" name="image" id="imageFile" accept="image/jpeg,image/png,image/webp" hidden>
                        <button type="button" class="btn btn-secondary" data-pick-device><i data-lucide="upload"></i> Pilih dari Perangkat</button>
                        <button type="button" class="btn btn-danger btn-small" id="imageClear"><i data-lucide="trash-2"></i> Hapus Foto</button>
                        <small>JPG, PNG, atau WEBP. Maksimal 5 MB. Gambar bisa dipilih langsung dari perangkat/laptop atau ditarik &amp; dilepas ke kotak pratinjau.<?= $currentImage ? ' Foto saat ini: ' . h($currentImage) : '' ?></small>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('vehicles.php')) ?>">Batal</a>
            <button class="btn btn-primary" type="submit">Simpan Model</button>
        </div>
    </form>
</section>
<script>
(function () {
    "use strict";

    var fileInput = document.getElementById("imageFile");
    var removeInput = document.getElementById("removeImageInput");
    var drop = document.getElementById("imageDrop");
    var preview = document.getElementById("imagePreview");

    function setPreview(url, hasImage) {
        if (!preview || !drop) return;
        if (url) {
            preview.src = url;
            drop.classList.add("has-image");
        } else {
            preview.removeAttribute("src");
            drop.classList.remove("has-image");
        }
    }

    if (fileInput) {
        document.querySelectorAll("[data-pick-device]").forEach(function (btn) {
            btn.addEventListener("click", function () { fileInput.click(); });
        });

        fileInput.addEventListener("change", function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file) return;
            if (removeInput) removeInput.value = "0";
            setPreview(URL.createObjectURL(file), true);
        });
    }

    if (drop && fileInput) {
        ["dragenter", "dragover"].forEach(function (evt) {
            drop.addEventListener(evt, function (e) {
                e.preventDefault();
                drop.classList.add("is-dragover");
            });
        });
        ["dragleave", "drop"].forEach(function (evt) {
            drop.addEventListener(evt, function (e) {
                e.preventDefault();
                drop.classList.remove("is-dragover");
            });
        });
        drop.addEventListener("drop", function (e) {
            if (!e.dataTransfer || !e.dataTransfer.files.length) return;
            fileInput.files = e.dataTransfer.files;
            fileInput.dispatchEvent(new Event("change"));
        });
        drop.addEventListener("click", function () { fileInput.click(); });
        drop.addEventListener("keydown", function (e) {
            if (e.key === "Enter" || e.key === " ") {
                e.preventDefault();
                fileInput.click();
            }
        });
    }

    var clearBtn = document.getElementById("imageClear");
    if (clearBtn) {
        clearBtn.addEventListener("click", function () {
            if (fileInput) fileInput.value = "";
            if (removeInput) removeInput.value = "1";
            setPreview("", false);
        });
    }
})();
</script>
<?php endif; ?>
<section class="card">
    <div class="page-head">
        <div>
            <h3 class="card-title" style="margin:0">Daftar Model Mobil</h3>
            <p><?= count($vehicles) ?> model tercatat.</p>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Model</th>
                    <th>Kategori</th>
                    <th>Harga</th>
                    <th>Unit</th>
                    <th>Operasional</th>
                    <th>Publikasi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$vehicles): ?>
                <tr>
                    <td colspan="7" class="empty-state">Belum ada data kendaraan.</td>
                </tr>
                <?php else: foreach ($vehicles as $v): $stats = $unitCounts[(int)$v['id']] ?? null; $unitTotal = (int)($stats['total'] ?? 0); $unitAvailable = (int)($stats['available'] ?? 0); ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px">
                            <img class="thumb" src="<?= h(base_url($v['image_path'] ?: 'assets/logo.png')) ?>" alt="">
                            <div><b><?= h($v['name']) ?></b><br><small class="muted"><?= h($v['code']) ?></small></div>
                        </div>
                    </td>
                    <td><?= h($v['category_name'] ?? '-') ?></td>
                    <td><b><?= h(admin_rupiah($v['price'])) ?></b><br><small class="muted">/ <?= h(vehicle_price_label($v)) ?></small></td>
                    <td>
                        <?php if ($unitTotal > 0): ?>
                        <b><?= number_format($unitAvailable) ?> tersedia</b><br><small class="muted">dari <?= number_format($unitTotal) ?> unit</small>
                        <?php else: ?>
                        <span class="badge badge-warning">Belum ada unit</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= h(admin_status_class($v['operational_status'])) ?>"><?= h(admin_status_label($v['operational_status'])) ?></span></td>
                    <td><span class="badge badge-<?= h(admin_status_class($v['status'])) ?>"><?= h(admin_status_label($v['status'])) ?></span></td>
                    <td>
                        <div class="inline-form">
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('vehicles.php?edit=' . $v['id'])) ?>">Edit</a>
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('vehicle-units.php?vehicle_id=' . $v['id'])) ?>">Kelola Unit</a>
                            <?php if ($v['status'] === 'aktif'): ?>
                            <form method="post" onsubmit="return confirm('Arsipkan model ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="archive">
                                <input type="hidden" name="id" value="<?= (int)$v['id'] ?>">
                                <button class="btn btn-danger btn-small" type="submit">Arsip</button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php admin_footer(); ?>
