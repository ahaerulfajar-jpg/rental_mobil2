<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role(['admin', 'keuangan']);

$pdo = admin_db();
$error = '';
$editing = null;
$items = [];

$customers = $pdo->query('SELECT id,name,phone,email,address FROM rental_customers ORDER BY name ASC')->fetchAll();
$vehicles = $pdo->query("SELECT id,name,price FROM rental_vehicles WHERE status='aktif' ORDER BY sort_order ASC, name ASC")->fetchAll();
$defaultValidity = max(1, (int)get_setting('quotation_validity_days', '7'));
$defaultTerms = (string)get_setting('quotation_terms', "1. Harga dapat berubah apabila terdapat perubahan rute, durasi, atau kebutuhan layanan.\n2. Ketersediaan kendaraan dikonfirmasi kembali oleh petugas sebelum kesepakatan.\n3. Pemesanan dianggap disepakati setelah ada konfirmasi langsung melalui WhatsApp.");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        if (($_POST['action'] ?? '') !== 'save') throw new RuntimeException('Aksi formulir tidak dikenali.');

        $id = (int)($_POST['id'] ?? 0);
        $customerId = (int)($_POST['customer_id'] ?? 0) ?: null;
        $customerName = trim((string)($_POST['customer_name'] ?? ''));
        $customerCompany = trim((string)($_POST['customer_company'] ?? ''));
        $customerPhone = trim((string)($_POST['customer_phone'] ?? ''));
        $customerEmail = trim((string)($_POST['customer_email'] ?? ''));
        $customerAddress = trim((string)($_POST['customer_address'] ?? ''));
        $quotationDate = trim((string)($_POST['quotation_date'] ?? date('Y-m-d')));
        $validUntil = trim((string)($_POST['valid_until'] ?? ''));
        $subject = trim((string)($_POST['subject'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));
        $terms = trim((string)($_POST['terms'] ?? ''));
        $status = (string)($_POST['status'] ?? 'draft');

        if ($customerName === '') throw new RuntimeException('Nama pelanggan atau instansi wajib diisi.');
        if ((function_exists('mb_strlen') ? mb_strlen($customerName, 'UTF-8') : strlen($customerName)) > 180) throw new RuntimeException('Nama pelanggan terlalu panjang.');
        if ($customerEmail !== '' && !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Format email pelanggan tidak valid.');
        if ($customerPhone !== '' && strlen(preg_replace('/\D+/', '', $customerPhone)) < 8) throw new RuntimeException('Nomor WhatsApp pelanggan tidak valid.');
        $dateObj = DateTime::createFromFormat('Y-m-d', $quotationDate);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $quotationDate) throw new RuntimeException('Tanggal penawaran tidak valid.');
        if ($validUntil !== '') {
            $validObj = DateTime::createFromFormat('Y-m-d', $validUntil);
            if (!$validObj || $validObj->format('Y-m-d') !== $validUntil) throw new RuntimeException('Tanggal akhir masa berlaku tidak valid.');
            if ($validUntil < $quotationDate) throw new RuntimeException('Masa berlaku tidak boleh lebih awal daripada tanggal penawaran.');
        } else {
            $validUntil = null;
        }
        if (!in_array($status, ['draft', 'sent', 'accepted', 'rejected', 'expired'], true)) $status = 'draft';
        if ($validUntil && $validUntil < date('Y-m-d') && in_array($status, ['draft', 'sent'], true)) $status = 'expired';

        if ($customerId) {
            $checkCustomer = $pdo->prepare('SELECT id FROM rental_customers WHERE id=? LIMIT 1');
            $checkCustomer->execute([$customerId]);
            if (!$checkCustomer->fetchColumn()) $customerId = null;
        }

        $postedItems = $_POST['items'] ?? [];
        if (!is_array($postedItems)) throw new RuntimeException('Rincian penawaran tidak valid.');
        $cleanItems = [];
        $subtotal = 0;
        foreach ($postedItems as $row) {
            if (!is_array($row)) continue;
            $description = trim((string)($row['description'] ?? ''));
            $destination = trim((string)($row['destination'] ?? ''));
            $quantityRaw = trim((string)($row['quantity'] ?? '1'));
            $quantity = ctype_digit($quantityRaw) ? (int)$quantityRaw : 0;
            $durationDaysRaw = trim((string)($row['duration_days'] ?? '1'));
            $durationDays = ctype_digit($durationDaysRaw) ? (int)$durationDaysRaw : 0;
            // Harga diisi otomatis dari master kendaraan, tetapi tetap dapat diedit manual.
            $unitPrice = max(0, (int)($row['unit_price'] ?? 0));
            $vehicleId = (int)($row['vehicle_id'] ?? 0) ?: null;
            if ($description === '') continue;
            if ($quantity <= 0 || $quantity > 1000) throw new RuntimeException('Jumlah unit kendaraan harus antara 1 sampai 1.000 unit.');
            if ($durationDays <= 0 || $durationDays > 365) throw new RuntimeException('Durasi pemakaian harus antara 1 sampai 365 hari.');
            if ((function_exists('mb_strlen') ? mb_strlen($description, 'UTF-8') : strlen($description)) > 2000) throw new RuntimeException('Deskripsi item terlalu panjang.');
            if ((function_exists('mb_strlen') ? mb_strlen($destination, 'UTF-8') : strlen($destination)) > 255) throw new RuntimeException('Destinasi terlalu panjang (maksimal 255 karakter).');
            if ($vehicleId) {
                $checkVehicle = $pdo->prepare('SELECT id FROM rental_vehicles WHERE id=? LIMIT 1');
                $checkVehicle->execute([$vehicleId]);
                if (!$checkVehicle->fetchColumn()) $vehicleId = null;
            }
            // Total item = jumlah unit x durasi hari x harga per unit per hari.
            $lineTotal = (int)($quantity * $durationDays * $unitPrice);
            $subtotal += $lineTotal;
            $cleanItems[] = [
                'vehicle_id' => $vehicleId,
                'description' => $description,
                'destination' => $destination,
                'quantity' => $quantity,
                'duration_days' => $durationDays,
                'unit' => 'unit',
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal
            ];
        }
        if (!$cleanItems) throw new RuntimeException('Tambahkan minimal satu rincian layanan atau kendaraan.');
        if ($subtotal > 999999999999999) throw new RuntimeException('Nilai subtotal melebihi batas sistem.');

        $discount = max(0, (int)($_POST['discount_amount'] ?? 0));
        $additional = max(0, (int)($_POST['additional_amount'] ?? 0));
        if ($discount > $subtotal) throw new RuntimeException('Diskon tidak boleh melebihi subtotal.');
        $total = max(0, $subtotal - $discount + $additional);

        $pdo->beginTransaction();
        if ($id > 0) {
            $find = $pdo->prepare('SELECT * FROM rental_quotations WHERE id=? FOR UPDATE');
            $find->execute([$id]);
            $old = $find->fetch();
            if (!$old) throw new RuntimeException('Penawaran yang akan diubah tidak ditemukan.');
            $pdo->prepare('UPDATE rental_quotations SET customer_id=?,customer_name=?,customer_company=?,customer_phone=?,customer_email=?,customer_address=?,quotation_date=?,valid_until=?,subject=?,subtotal=?,discount_amount=?,additional_amount=?,total_amount=?,notes=?,terms=?,status=? WHERE id=?')->execute([
                $customerId, $customerName, $customerCompany, $customerPhone, $customerEmail, $customerAddress,
                $quotationDate, $validUntil, $subject, $subtotal, $discount, $additional, $total, $notes, $terms, $status, $id
            ]);
            $pdo->prepare('DELETE FROM rental_quotation_items WHERE quotation_id=?')->execute([$id]);
            $quotationId = $id;
            $quotationCode = $old['quotation_code'];
        } else {
            $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)get_setting('quotation_prefix', 'QUO')));
            if ($prefix === '') $prefix = 'QUO';
            $quotationCode = $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $pdo->prepare('INSERT INTO rental_quotations (quotation_code,customer_id,customer_name,customer_company,customer_phone,customer_email,customer_address,quotation_date,valid_until,subject,subtotal,discount_amount,additional_amount,total_amount,notes,terms,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([
                $quotationCode, $customerId, $customerName, $customerCompany, $customerPhone, $customerEmail, $customerAddress,
                $quotationDate, $validUntil, $subject, $subtotal, $discount, $additional, $total, $notes, $terms, $status, $_SESSION['admin_id'] ?? null
            ]);
            $quotationId = (int)$pdo->lastInsertId();
        }

        $insertItem = $pdo->prepare('INSERT INTO rental_quotation_items (quotation_id,vehicle_id,description,destination,quantity,duration_days,unit,unit_price,line_total,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)');
        foreach ($cleanItems as $index => $item) {
            $insertItem->execute([
                $quotationId,
                $item['vehicle_id'],
                $item['description'],
                $item['destination'],
                $item['quantity'],
                $item['duration_days'],
                $item['unit'],
                $item['unit_price'],
                $item['line_total'],
                $index
            ]);
        }
        $pdo->commit();

        admin_log($id > 0 ? 'update' : 'create', 'quotations', $quotationId, $id > 0 ? ['quotation_code' => $quotationCode] : null, [
            'quotation_code' => $quotationCode,
            'customer_name' => $customerName,
            'total_amount' => $total,
            'status' => $status
        ]);
        admin_flash('success', 'Penawaran ' . $quotationCode . ' berhasil disimpan.');
        if (isset($_POST['save_print'])) redirect(admin_url('quotation-print.php?id=' . $quotationId));
        redirect(admin_url('quotations.php'));
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
        // Pertahankan input yang sudah diisi apabila validasi gagal.
        $editing = $_POST;
        $editing['id'] = (int)($_POST['id'] ?? 0);
        if ($editing['id'] > 0) {
            $codeStmt = $pdo->prepare('SELECT quotation_code FROM rental_quotations WHERE id=? LIMIT 1');
            $codeStmt->execute([$editing['id']]);
            $editing['quotation_code'] = $codeStmt->fetchColumn() ?: '';
        }
        $items = is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [];
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_quotations WHERE id=? LIMIT 1');
    $q->execute([(int)$_GET['edit']]);
    $editing = $q->fetch();
    if (!$editing) {
        admin_flash('error', 'Penawaran tidak ditemukan.');
        redirect(admin_url('quotations.php'));
    }
    $qItems = $pdo->prepare('SELECT * FROM rental_quotation_items WHERE quotation_id=? ORDER BY sort_order,id');
    $qItems->execute([(int)$editing['id']]);
    $items = $qItems->fetchAll();
}

if (!$items) {
    $items = [[
        'vehicle_id' => null,
        'description' => '',
        'destination' => '',
        'quantity' => '1',
        'duration_days' => '1',
        'unit' => 'unit',
        'unit_price' => 0
    ]];
}

$validDefault = date('Y-m-d', strtotime('+' . $defaultValidity . ' days'));
$customerCurrent = (int)($editing['customer_id'] ?? 0);
$vehicleJson = json_encode($vehicles, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
$customerJson = json_encode($customers, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);

admin_header($editing ? 'Edit Penawaran' : 'Buat Penawaran', 'quotations');
?>
<style>
.quote-items input,.quote-items select{min-width:80px;width:100%;padding:9px;border:1px solid #dce3ed;border-radius:8px}
.quote-items .desc-input{min-width:220px}
.quote-items th{white-space:nowrap}
.quote-total-preview{display:flex;justify-content:flex-end;gap:12px;align-items:center;padding:14px 0;font-size:16px}
.quote-total-preview strong{font-size:22px;color:#0c3b83}
.form-hint{color:#68758a;font-size:12px;margin-top:5px;line-height:1.5}
@media(max-width:800px){.quote-items{min-width:1250px}}
</style>
<div class="page-head">
    <div>
        <h2><?= $editing ? 'Edit Penawaran ' . h($editing['quotation_code']) : 'Buat Penawaran Harga' ?></h2>
        <p>Isi data pelanggan, model kendaraan, destinasi, jumlah unit, durasi pemakaian, dan harga per unit per hari.</p>
    </div>
    <a class="btn btn-secondary" href="<?= h(admin_url('quotations.php')) ?>"><i data-lucide="arrow-left"></i> Kembali</a>
</div>
<?php if ($error): ?><div class="alert alert-error"><?= h($error) ?></div><?php endif; ?>
<form method="post" id="quotationForm">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int)($editing['id'] ?? 0) ?>">

    <section class="card">
        <h3 class="card-title">Informasi Penawaran</h3>
        <div class="form-grid">
            <div class="field">
                <label>Nomor Penawaran</label>
                <input value="<?= h($editing['quotation_code'] ?? 'Dibuat otomatis saat disimpan') ?>" readonly>
            </div>
            <div class="field">
                <label>Status Penawaran</label>
                <select name="status">
                    <?php foreach (['draft'=>'Draft','sent'=>'Terkirim','accepted'=>'Disetujui','rejected'=>'Ditolak','expired'=>'Kedaluwarsa'] as $value=>$label): ?>
                    <option value="<?= h($value) ?>"<?= admin_option($value, $editing['status'] ?? 'draft') ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Tanggal Penawaran *</label>
                <input type="date" name="quotation_date" required value="<?= h($editing['quotation_date'] ?? date('Y-m-d')) ?>">
            </div>
            <div class="field">
                <label>Berlaku Sampai</label>
                <input type="date" name="valid_until" min="<?= h($editing['quotation_date'] ?? date('Y-m-d')) ?>" value="<?= h($editing['valid_until'] ?? $validDefault) ?>">
            </div>
            <div class="field full">
                <label>Perihal Penawaran</label>
                <input name="subject" maxlength="255" value="<?= h($editing['subject'] ?? 'Penawaran jasa transportasi / rental kendaraan') ?>" placeholder="Contoh: Penawaran transportasi kegiatan perusahaan">
            </div>
        </div>
    </section>

    <section class="card">
        <h3 class="card-title">Informasi Pelanggan</h3>
        <div class="field" style="margin-bottom:14px">
            <label>Pilih pelanggan terdaftar (opsional)</label>
            <select id="customerSelect" name="customer_id">
                <option value="">Pelanggan baru / isi manual</option>
                <?php foreach ($customers as $customer): ?>
                <option value="<?= (int)$customer['id'] ?>"<?= admin_option($customer['id'], $customerCurrent) ?>><?= h($customer['name'] . ' · ' . $customer['phone']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-hint">Memilih pelanggan akan mengisi data di bawah. Data pada dokumen tetap disimpan sebagai snapshot agar riwayat penawaran tidak berubah jika data pelanggan diedit kemudian.</div>
        </div>
        <div class="form-grid">
            <div class="field">
                <label>Nama Pelanggan</label>
                <input name="customer_name" id="customerName" required maxlength="180" value="<?= h($editing['customer_name'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Nama Perusahaan / Instansi</label>
                <input name="customer_company" id="customerCompany" maxlength="180" value="<?= h($editing['customer_company'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Nomor WhatsApp</label>
                <input name="customer_phone" id="customerPhone" value="<?= h($editing['customer_phone'] ?? '') ?>" placeholder="08xxxxxxxxxx">
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="customer_email" id="customerEmail" value="<?= h($editing['customer_email'] ?? '') ?>">
            </div>
            <div class="field full">
                <label>Alamat Pelanggan / Instansi</label>
                <textarea name="customer_address" id="customerAddress" rows="2"><?= h($editing['customer_address'] ?? '') ?></textarea>
            </div>
        </div>
    </section>

    <section class="card">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <h3 class="card-title">Rincian Penawaran</h3>
            <button type="button" class="btn btn-secondary btn-small" id="addItem"><i data-lucide="plus"></i> Tambah Item</button>
        </div>
        <p class="form-hint">Pilih model kendaraan untuk mengisi harga awal dari master kendaraan. Isi destinasi, jumlah unit, dan durasi hari. Harga per unit per hari tetap dapat Anda ubah secara manual. Pemilihan model tidak memesan atau mengunci unit kendaraan.</p>
        <div class="table-wrap">
            <table class="quote-items">
                <thead>
                    <tr>
                        <th style="width:170px">Model Kendaraan</th>
                        <th style="width:220px">Deskripsi Layanan *</th>
                        <th style="width:160px">Destinasi</th>
                        <th style="width:95px">Jumlah Unit</th>
                        <th style="width:95px">Durasi (Hari)</th>
                        <th style="width:155px">Harga / Unit / Hari (Rp)</th>
                        <th style="width:145px">Jumlah (Rp)</th>
                        <th style="width:55px"></th>
                    </tr>
                </thead>
                <tbody id="quotationItems">
                <?php foreach ($items as $index=>$item): ?>
                    <tr class="item-row">
                        <td>
                            <select name="items[<?= (int)$index ?>][vehicle_id]" class="vehicle-select">
                                <option value="">Pilih model</option>
                                <?php foreach ($vehicles as $vehicle): ?>
                                <option value="<?= (int)$vehicle['id'] ?>" data-name="<?= h($vehicle['name']) ?>" data-price="<?= (int)$vehicle['price'] ?>"<?= admin_option($vehicle['id'], $item['vehicle_id'] ?? '') ?>><?= h($vehicle['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><input class="desc-input" name="items[<?= (int)$index ?>][description]" required value="<?= h($item['description'] ?? '') ?>" placeholder="Contoh: Rental Toyota Innova Reborn"></td>
                        <td><input type="text" name="items[<?= (int)$index ?>][destination]" value="<?= h($item['destination'] ?? '') ?>" placeholder="Destinasi / tujuan"></td>
                        <td><input type="number" class="qty-input" name="items[<?= (int)$index ?>][quantity]" min="1" max="1000" step="1" required value="<?= h(max(1, (int)($item['quantity'] ?? 1))) ?>"></td>
                        <td><input type="number" class="days-input" name="items[<?= (int)$index ?>][duration_days]" min="1" max="365" step="1" required value="<?= h(max(1, (int)($item['duration_days'] ?? 1))) ?>"></td>
                        <td>
                            <input type="number" class="price-input" name="items[<?= (int)$index ?>][unit_price]" min="0" step="1" required value="<?= h($item['unit_price'] ?? '0') ?>">
                            <input type="hidden" name="items[<?= (int)$index ?>][unit]" value="unit">
                        </td>
                        <td><input class="line-total" value="<?= h(number_format((float)($item['line_total'] ?? ((int)($item['quantity'] ?? 1) * (int)($item['duration_days'] ?? 1) * (float)($item['unit_price'] ?? 0))), 0, ',', '.')) ?>" readonly></td>
                        <td><button type="button" class="btn btn-danger btn-small remove-item" title="Hapus item"><i data-lucide="x"></i></button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="form-grid" style="margin-top:18px;max-width:650px;margin-left:auto">
            <div class="field"><label>Diskon (Rp)</label><input type="number" name="discount_amount" id="discountAmount" min="0" step="1" value="<?= h($editing['discount_amount'] ?? '0') ?>"></div>
            <div class="field"><label>Biaya Tambahan (Rp)</label><input type="number" name="additional_amount" id="additionalAmount" min="0" step="1" value="<?= h($editing['additional_amount'] ?? '0') ?>"></div>
        </div>
        <div class="quote-total-preview"><span>Estimasi Total Penawaran</span><strong id="totalPreview">Rp 0</strong></div>
        <div class="form-hint" style="text-align:right">Jumlah setiap item dihitung dari jumlah unit × durasi hari × harga per unit per hari, lalu dikurangi diskon dan ditambah biaya tambahan. Perhitungan final dilakukan kembali di server.</div>
    </section>

    <section class="card">
        <h3 class="card-title">Catatan dan Ketentuan</h3>
        <div class="form-grid">
            <div class="field full">
                <label>Catatan pada Dokumen</label>
                <textarea name="notes" rows="3" placeholder="Contoh: Harga termasuk kendaraan dan pengemudi; biaya parkir dan tol di luar penawaran."><?= h($editing['notes'] ?? '') ?></textarea>
            </div>
            <div class="field full">
                <label>Syarat dan Ketentuan</label>
                <textarea name="terms" rows="5"><?= h($editing['terms'] ?? $defaultTerms) ?></textarea>
                <div class="form-hint">Ketentuan awal dapat disesuaikan untuk setiap penawaran.</div>
            </div>
        </div>
    </section>

    <div class="form-actions" style="display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-bottom:24px">
        <a class="btn btn-secondary" href="<?= h(admin_url('quotations.php')) ?>">Batal</a>
        <button class="btn btn-secondary" type="submit" name="save" value="1">Simpan Penawaran</button>
        <button class="btn btn-primary" type="submit" name="save_print" value="1"><i data-lucide="printer"></i> Simpan & Cetak / PDF</button>
    </div>
</form>
<script>
const customerData = <?= $customerJson ?: '[]' ?>;
const customerSelect = document.getElementById('customerSelect');
customerSelect?.addEventListener('change', () => {
    const customer = customerData.find(item => String(item.id) === customerSelect.value);
    if (!customer) return;
    document.getElementById('customerName').value = customer.name || '';
    document.getElementById('customerPhone').value = customer.phone || '';
    document.getElementById('customerEmail').value = customer.email || '';
    document.getElementById('customerAddress').value = customer.address || '';
});

const vehicleData = <?= $vehicleJson ?: '[]' ?>;
const tbody = document.getElementById('quotationItems');
let nextItemIndex = <?= count($items) ?>;
const money = value => new Intl.NumberFormat('id-ID', {style:'currency',currency:'IDR',maximumFractionDigits:0}).format(value || 0);
function recalculateQuotation(){
    let subtotal = 0;
    tbody.querySelectorAll('.item-row').forEach(row => {
        const qty = Math.max(0, parseInt(row.querySelector('.qty-input')?.value || 0, 10));
        const days = Math.max(0, parseInt(row.querySelector('.days-input')?.value || 0, 10));
        const price = Math.max(0, parseInt(row.querySelector('.price-input')?.value || 0, 10));
        const line = qty * days * price;
        subtotal += line;
        row.querySelector('.line-total').value = new Intl.NumberFormat('id-ID').format(line);
    });
    const discount = Math.max(0, parseInt(document.getElementById('discountAmount').value || 0, 10));
    const additional = Math.max(0, parseInt(document.getElementById('additionalAmount').value || 0, 10));
    document.getElementById('totalPreview').textContent = money(Math.max(0, subtotal - discount + additional));
}
function bindRow(row){
    row.querySelectorAll('.qty-input,.days-input,.price-input').forEach(input => input.addEventListener('input', recalculateQuotation));
    row.querySelector('.remove-item')?.addEventListener('click', () => {
        if (tbody.querySelectorAll('.item-row').length <= 1) {
            row.querySelector('.desc-input').value = '';
            row.querySelector('[name$="[destination]"]').value = '';
            row.querySelector('.qty-input').value = '1';
            row.querySelector('.days-input').value = '1';
            row.querySelector('.price-input').value = '0';
            row.querySelector('.vehicle-select').value = '';
        } else row.remove();
        recalculateQuotation();
    });
    row.querySelector('.vehicle-select')?.addEventListener('change', event => {
        const option = event.target.selectedOptions[0];
        if (!option || !option.value) return;
        const desc = row.querySelector('.desc-input');
        if (!desc.value.trim()) desc.value = 'Jasa rental kendaraan ' + (option.dataset.name || '');
        row.querySelector('.price-input').value = option.dataset.price || 0;
                recalculateQuotation();
    });
}
tbody.querySelectorAll('.item-row').forEach(bindRow);
document.getElementById('addItem').addEventListener('click', () => {
    const index = nextItemIndex++;
    const tr = document.createElement('tr');
    tr.className = 'item-row';
    let options = '<option value="">Pilih model</option>';
    vehicleData.forEach(vehicle => {
        const name = String(vehicle.name || '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[ch]));
        options += `<option value="${Number(vehicle.id)}" data-name="${name}" data-price="${Number(vehicle.price)}">${name}</option>`;
    });
    tr.innerHTML = '<td><select name="items[' + index + '][vehicle_id]" class="vehicle-select">' + options + '</select></td>' +
        '<td><input class="desc-input" name="items[' + index + '][description]" required placeholder="Deskripsi layanan"></td>' +
        '<td><input name="items[' + index + '][destination]" placeholder="Destinasi / tujuan"></td>' +
        '<td><input type="number" class="qty-input" name="items[' + index + '][quantity]" min="1" max="1000" step="1" required value="1"></td>' +
        '<td><input type="number" class="days-input" name="items[' + index + '][duration_days]" min="1" max="365" step="1" required value="1"></td>' +
        '<td><input type="number" class="price-input" name="items[' + index + '][unit_price]" min="0" step="1" required value="0"><input type="hidden" name="items[' + index + '][unit]" value="unit"></td>' +
        '<td><input class="line-total" value="0" readonly></td>' +
        '<td><button type="button" class="btn btn-danger btn-small remove-item" title="Hapus item">×</button></td>';
    tbody.appendChild(tr);
    bindRow(tr);
    recalculateQuotation();
});
document.getElementById('discountAmount').addEventListener('input', recalculateQuotation);
document.getElementById('additionalAmount').addEventListener('input', recalculateQuotation);
recalculateQuotation();
</script>
<?php admin_footer(); ?>
