<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'konten'
]);
$pdo = admin_db();
$type = $_GET['type'] ?? 'faqs';
if (!in_array($type, [
    'faqs',
    'testimonials'
], true)) $type = 'faqs';

if (!function_exists('admin_testimonial_photo_rows')) {
    /** Ambil foto testimoni dari tabel relasi. Database lama tetap bisa dipakai. */
    function admin_testimonial_photo_rows($pdo, $testimonialId)
    {
        try {
            $stmt = $pdo->prepare('SELECT id, path, sort_order FROM rental_testimonial_photos WHERE testimonial_id=? ORDER BY sort_order ASC, id ASC');
            $stmt->execute([(int)$testimonialId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    }
}

$error = '';
$editing = null;
$definitions = [
    'faqs' => [
        'table' => 'rental_faqs',
        'title' => 'FAQ',
        'fields' => [
            'question',
            'answer',
            'sort_order',
            'status'
        ]
    ],
    'testimonials' => [
        'table' => 'rental_testimonials',
        'title' => 'Testimoni',
        'fields' => [
            'customer_name',
            'content',
            'rating',
            'source',
            'source_url',
            'verified',
            'service_type',
            'trip_detail',
            'trip_date',
            'photo',
            'owner_reply',
            'sort_order',
            'status'
        ]
    ]
];
$def = $definitions[$type];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        $id = (int)($_POST['id'] ?? 0);
        if ($action === 'save') {
            if ($type === 'faqs') {
                $question = trim($_POST['question'] ?? '');
                $answer = trim($_POST['answer'] ?? '');
                if ($question === '' || $answer === '') throw new RuntimeException('Pertanyaan dan jawaban wajib diisi.');
                $data = [
                    $question,
                    $answer,
                    (int)($_POST['sort_order'] ?? 0),
                    ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif'
                ];
                if ($id) $pdo->prepare('UPDATE rental_faqs SET question=?,answer=?,sort_order=?,status=? WHERE id=?')->execute(array_merge($data, [
                    $id
                ]));
                else {
                    $pdo->prepare('INSERT INTO rental_faqs(question,answer,sort_order,status) VALUES(?,?,?,?)')->execute($data);
                    $id = (int)$pdo->lastInsertId();
                }
            } else {
                $customer = trim($_POST['customer_name'] ?? '');
                $content = trim($_POST['content'] ?? '');
                $rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
                if ($customer === '' || $content === '') throw new RuntimeException('Nama pelanggan dan isi testimoni wajib diisi.');

                $source = (string)($_POST['source'] ?? 'internal');
                if (!in_array($source, ['google', 'whatsapp', 'instagram', 'internal'], true)) $source = 'internal';

                $sourceUrl = trim((string)($_POST['source_url'] ?? ''));
                if ($sourceUrl !== '' && (!preg_match('~^https://~i', $sourceUrl) || !filter_var($sourceUrl, FILTER_VALIDATE_URL))) {
                    throw new RuntimeException('Tautan ulasan asli harus berupa URL https:// yang valid.');
                }

                $tripDateRaw = trim((string)($_POST['trip_date'] ?? ''));
                $tripDate = null;
                if ($tripDateRaw !== '') {
                    $parsedDate = DateTime::createFromFormat('!Y-m-d', $tripDateRaw);
                    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $tripDateRaw) {
                        throw new RuntimeException('Tanggal perjalanan tidak valid.');
                    }
                    $tripDate = $tripDateRaw;
                }

                $legacyPhoto = '';
                if ($id) {
                    $photoStmt = $pdo->prepare('SELECT photo FROM rental_testimonials WHERE id=? LIMIT 1');
                    $photoStmt->execute([$id]);
                    $legacyPhoto = (string)$photoStmt->fetchColumn();
                }
                if (!empty($_POST['remove_photo'])) {
                    admin_delete_upload($legacyPhoto);
                    $legacyPhoto = '';
                }

                $existingPhotos = $id ? admin_testimonial_photo_rows($pdo, $id) : [];
                $removeIds = [];
                foreach ((array)($_POST['remove_photos'] ?? []) as $removeId) {
                    $removeIds[(int)$removeId] = true;
                }

                $keptPhotos = [];
                foreach ($existingPhotos as $row) {
                    $photoId = (int)$row['id'];
                    if (isset($removeIds[$photoId])) {
                        admin_delete_upload($row['path']);
                        $pdo->prepare('DELETE FROM rental_testimonial_photos WHERE id=? AND testimonial_id=?')->execute([$photoId, $id]);
                        continue;
                    }
                    $keptPhotos[] = $row;
                }

                $selectedPhotos = 0;
                if (!empty($_FILES['photos']) && is_array($_FILES['photos']['name'] ?? null)) {
                    foreach ($_FILES['photos']['name'] as $name) {
                        if ((string)$name !== '') $selectedPhotos++;
                    }
                }
                if (count($keptPhotos) + $selectedPhotos > 6) {
                    throw new RuntimeException('Maksimal 6 foto perjalanan per testimoni.');
                }

                $slots = max(0, 6 - count($keptPhotos));
                $uploadedPhotos = $slots > 0
                    ? admin_upload_files('photos', 'testimonials', 2097152, $slots)
                    : [];

                $nextSort = 0;
                foreach ($keptPhotos as $row) {
                    $nextSort = max($nextSort, (int)$row['sort_order']);
                }

                $data = [
                    $customer,
                    $content,
                    $rating,
                    $source,
                    $sourceUrl,
                    !empty($_POST['verified']) ? 1 : 0,
                    trim((string)($_POST['service_type'] ?? '')),
                    trim((string)($_POST['trip_detail'] ?? '')),
                    $tripDate,
                    $legacyPhoto,
                    trim((string)($_POST['owner_reply'] ?? '')),
                    (int)($_POST['sort_order'] ?? 0),
                    ($_POST['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif'
                ];
                $columns = 'customer_name=?,content=?,rating=?,source=?,source_url=?,verified=?,service_type=?,trip_detail=?,trip_date=?,photo=?,owner_reply=?,sort_order=?,status=?';
                if ($id) {
                    $pdo->prepare('UPDATE rental_testimonials SET ' . $columns . ' WHERE id=?')->execute(array_merge($data, [
                        $id
                    ]));
                } else {
                    $pdo->prepare('INSERT INTO rental_testimonials(customer_name,content,rating,source,source_url,verified,service_type,trip_detail,trip_date,photo,owner_reply,sort_order,status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($data);
                    $id = (int)$pdo->lastInsertId();
                }

                $insertPhoto = $pdo->prepare('INSERT INTO rental_testimonial_photos(testimonial_id, path, sort_order) VALUES(?,?,?)');
                foreach ($uploadedPhotos as $upload) {
                    $insertPhoto->execute([$id, $upload['path'], ++$nextSort]);
                }

                $sortInput = (array)($_POST['photo_sort'] ?? []);
                $sortPhoto = $pdo->prepare('UPDATE rental_testimonial_photos SET sort_order=? WHERE id=? AND testimonial_id=?');
                foreach ($keptPhotos as $row) {
                    $photoId = (int)$row['id'];
                    $requestedSort = isset($sortInput[$photoId]) ? (int)$sortInput[$photoId] : (int)$row['sort_order'];
                    $sortPhoto->execute([max(0, min(99, $requestedSort)), $photoId, $id]);
                }
            }
            admin_log('save', 'content_' . $type, $id);
            admin_flash('success', 'Konten berhasil disimpan.');
            redirect(admin_url('content.php?type=' . $type));
        }
        if ($action === 'delete') {
            $table = $def['table'];
            if ($type === 'testimonials') {
                foreach (admin_testimonial_photo_rows($pdo, $id) as $row) {
                    admin_delete_upload($row['path']);
                }
                $legacyStmt = $pdo->prepare('SELECT photo FROM rental_testimonials WHERE id=? LIMIT 1');
                $legacyStmt->execute([$id]);
                admin_delete_upload((string)$legacyStmt->fetchColumn());
            }
            $deleteQuery = $pdo->prepare('DELETE FROM ' . $table . ' WHERE id = ?');
            $deleteQuery->execute([$id]);
            admin_log('delete', 'content_' . $type, $id);
            admin_flash('success', 'Konten dihapus.');
            redirect(admin_url('content.php?type=' . $type));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM ' . $def['table'] . ' WHERE id=?');
    $q->execute([
        (int)$_GET['edit']
    ]);
    $editing = $q->fetch();
}
if ($type === 'testimonials') {
    $orderBy = 'sort_order ASC, verified DESC, created_at DESC, id DESC';
} else {
    $orderBy = 'sort_order ASC, id DESC';
}
$rows = $pdo->query('SELECT * FROM ' . $def['table'] . ' ORDER BY ' . $orderBy)->fetchAll();
$photoRows = $editing ? admin_testimonial_photo_rows($pdo, (int)$editing['id']) : [];
admin_header('Konten Website', 'content');
?>
<div class="page-head">
    <div>
        <h2>Manajemen konten</h2>
        <p>Kelola FAQ dan testimoni untuk konten website.</p>
    </div>
</div>
<div class="content-tabs">
    <a class="<?= $type === 'faqs' ? 'active' : '' ?>" href="<?= h(admin_url('content.php?type=faqs')) ?>">FAQ</a><a class="<?= $type === 'testimonials' ? 'active' : '' ?>" href="<?= h(admin_url('content.php?type=testimonials')) ?>">Testimoni</a></div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<div class="two-col">
    <section class="card">
        <h3 class="card-title"><?= $editing ? 'Edit' : 'Tambah' ?> <?= h($def['title']) ?></h3>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
            <?php if ($type === 'faqs'): ?>
            <div class="field">
                <label>Pertanyaan *</label>
                <input name="question" required value="<?= h($editing['question'] ?? '') ?>">
            </div>
            <div class="field" style="margin-top:12px">
                <label>Jawaban *</label>
                <textarea name="answer" required><?= h($editing['answer'] ?? '') ?></textarea>
            </div>
            <div class="form-grid" style="margin-top:12px">
                <div class="field">
                    <label>Urutan</label>
                    <input type="number" name="sort_order" value="<?= h($editing['sort_order'] ?? '0') ?>">
                </div>
                <div class="field">
                    <label>Status</label>
                    <select name="status">
                        <option value="aktif"<?= admin_option('aktif', $editing['status'] ?? 'aktif') ?>>Aktif</option>
                        <option value="nonaktif"<?= admin_option('nonaktif', $editing['status'] ?? '') ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <?php else: ?>
            <div class="field">
                <label>Nama Pelanggan *</label>
                <input name="customer_name" required value="<?= h($editing['customer_name'] ?? '') ?>">
            </div>
            <div class="field" style="margin-top:12px">
                <label>Isi Testimoni *</label>
                <textarea name="content" required><?= h($editing['content'] ?? '') ?></textarea>
            </div>
            <div class="form-grid" style="margin-top:12px">
                <div class="field">
                    <label>Rating</label>
                    <select name="rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                        <option value="<?= $i ?>"<?= admin_option($i, $editing['rating'] ?? 5) ?>><?= $i ?> / 5</option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Status</label>
                    <select name="status">
                        <option value="aktif"<?= admin_option('aktif', $editing['status'] ?? 'aktif') ?>>Aktif</option>
                        <option value="nonaktif"<?= admin_option('nonaktif', $editing['status'] ?? '') ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="form-grid" style="margin-top:12px">
                <div class="field">
                    <label>Sumber Ulasan</label>
                    <select name="source">
                        <option value="internal"<?= admin_option('internal', $editing['source'] ?? 'internal') ?>>Internal (dicatat tim)</option>
                        <option value="google"<?= admin_option('google', $editing['source'] ?? '') ?>>Google</option>
                        <option value="whatsapp"<?= admin_option('whatsapp', $editing['source'] ?? '') ?>>WhatsApp</option>
                        <option value="instagram"<?= admin_option('instagram', $editing['source'] ?? '') ?>>Instagram</option>
                    </select>
                </div>
                <div class="field">
                    <label>Tautan Ulasan Asli (https)</label>
                    <input type="url" name="source_url" placeholder="https://..." value="<?= h($editing['source_url'] ?? '') ?>">
                </div>
            </div>
            <div class="form-grid" style="margin-top:12px">
                <div class="field">
                    <label>Jenis Layanan</label>
                    <input name="service_type" placeholder="Rental / Tour / Antar-jemput bandara" value="<?= h($editing['service_type'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Detail Perjalanan</label>
                    <input name="trip_detail" placeholder="Toraja 3H2M · Avanza + driver" value="<?= h($editing['trip_detail'] ?? '') ?>">
                </div>
            </div>
            <div class="form-grid" style="margin-top:12px">
                <div class="field">
                    <label>Tanggal Perjalanan</label>
                    <input type="date" name="trip_date" value="<?= h($editing['trip_date'] ?? '') ?>">
                </div>
                <div class="field">
                    <label>Urutan Tampil</label>
                    <input type="number" name="sort_order" value="<?= h($editing['sort_order'] ?? '0') ?>">
                </div>
            </div>
            <div class="field" style="margin-top:12px">
                <label>Balasan Pemilik (opsional)</label>
                <textarea name="owner_reply"><?= h($editing['owner_reply'] ?? '') ?></textarea>
            </div>
            <div class="field" style="margin-top:12px">
                <label>Foto Perjalanan (opsional, maksimal 6)</label>
                <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple>
                <small class="muted">JPG/PNG/WEBP, maksimal 2 MB per file. Bisa pilih beberapa foto sekaligus.</small>
                <?php if ($editing && $photoRows): ?>
                <div class="admin-photo-list">
                  <?php foreach ($photoRows as $photoRow): ?>
                  <div class="admin-photo-item">
                    <img src="<?= h(asset_url($photoRow['path'])) ?>" alt="Foto perjalanan tersimpan" loading="lazy">
                    <label>Urutan <input type="number" name="photo_sort[<?= (int)$photoRow['id'] ?>]" value="<?= (int)$photoRow['sort_order'] ?>" min="0" max="99"></label>
                    <label class="admin-photo-remove"><input type="checkbox" name="remove_photos[]" value="<?= (int)$photoRow['id'] ?>"> Hapus</label>
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php elseif ($editing && !empty($editing['photo'])): ?>
                <p class="muted" style="margin-top:8px">Foto lama belum dipindahkan ke galeri. Jalankan <code>php tools/migrate-testimonial-photos.php</code> dulu agar bisa diurutkan/dihapus per foto.</p>
                <img src="<?= h(asset_url($editing['photo'])) ?>" alt="Foto testimoni lama" style="max-width:120px;display:block;margin-top:8px;border-radius:8px">
                <label style="display:flex;gap:.5rem;align-items:center;margin-top:8px"><input type="checkbox" name="remove_photo" value="1"> Hapus foto lama</label>
                <?php endif; ?>
            </div>
            <div class="field" style="margin-top:12px">
                <label style="display:flex;gap:.5rem;align-items:center"><input type="checkbox" name="verified" value="1"<?= !empty($editing['verified']) ? ' checked' : '' ?>> Pelanggan terverifikasi</label>
                <small class="muted">Centang hanya jika identitas dan pengalaman pelanggan benar-benar sudah dicek. Data lama sengaja tidak otomatis terverifikasi.</small>
            </div>
            <?php endif; ?>
            <div class="form-actions">
                <a class="btn btn-secondary" href="<?= h(admin_url('content.php?type=' . $type)) ?>">Reset</a>
                <button class="btn btn-primary">Simpan Konten</button>
            </div>
        </form>
    </section>
    <section class="card">
        <h3 class="card-title">Daftar <?= h($def['title']) ?></h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Konten</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                    <tr>
                        <td colspan="3" class="empty-state">Belum ada konten.</td>
                    </tr>
                    <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td>
                            <?php if ($type === 'faqs'): ?>
                            <b><?= h($r['question']) ?></b><br><small class="muted"><?= h(substr($r['answer'], 0, 100) . '...') ?></small>
                            <?php else: ?>
                            <b><?= h($r['customer_name']) ?> · <?= (int)$r['rating'] ?>/5</b>
                            <br><small class="muted"><?= h(function_exists('testimonial_source_label') ? testimonial_source_label($r['source'] ?? 'internal') : ($r['source'] ?? 'internal')) ?><?= !empty($r['verified']) ? ' · Terverifikasi' : '' ?><?= !empty($r['trip_detail']) ? ' · ' . h($r['trip_detail']) : '' ?></small>
                            <br><small class="muted"><?= h(substr((string)$r['content'], 0, 100) . '...') ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                        <td>
                            <div class="inline-form">
                                <a class="btn btn-secondary btn-small" href="<?= h(admin_url('content.php?type=' . $type . '&edit=' . $r['id'])) ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Hapus konten ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-danger btn-small">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php admin_footer(); ?>
