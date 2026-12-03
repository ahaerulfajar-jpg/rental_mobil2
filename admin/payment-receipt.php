<?php
require_once __DIR__ . '/_init.php';
admin_require_role(['admin', 'keuangan']);

$pdo = admin_db();
$id = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT p.*, b.booking_code, b.total_amount, b.start_at, b.end_at, b.quotation_id,
        c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address,
        u.name AS verifier, q.quotation_code, v.name AS vehicle_name, vu.plate_number AS unit_plate
    FROM rental_payments p
    JOIN rental_bookings b ON b.id = p.booking_id
    JOIN rental_customers c ON c.id = b.customer_id
    LEFT JOIN rental_admin_users u ON u.id = p.verified_by
    LEFT JOIN rental_quotations q ON q.id = b.quotation_id
    LEFT JOIN rental_vehicles v ON v.id = b.vehicle_id
    LEFT JOIN rental_vehicle_units vu ON vu.id = b.vehicle_unit_id
    WHERE p.id = ? LIMIT 1");
$stmt->execute([$id]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    exit('Kwitansi tidak ditemukan.');
}
if ($payment['status'] !== 'terverifikasi') {
    http_response_code(403);
    exit('Kwitansi hanya dapat dicetak setelah pembayaran diverifikasi.');
}

$unitStmt = $pdo->prepare("SELECT v.name AS vehicle_name, u.plate_number
    FROM rental_booking_units bu
    JOIN rental_vehicles v ON v.id = bu.vehicle_id
    JOIN rental_vehicle_units u ON u.id = bu.vehicle_unit_id
    WHERE bu.booking_id = ?
    ORDER BY v.name ASC, u.plate_number ASC");
$unitStmt->execute([(int)$payment['booking_id']]);
$paymentUnits = $unitStmt->fetchAll();

$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM rental_payments WHERE booking_id=? AND status='terverifikasi' AND payment_type<>'refund'");
$paidStmt->execute([(int)$payment['booking_id']]);
$totalPaid = (int)$paidStmt->fetchColumn();
$remaining = max(0, (int)$payment['total_amount'] - $totalPaid);

function receipt_terbilang($number) {
    $number = (int)round((float)$number);
    if ($number === 0) return 'nol';
    if ($number < 0) return 'minus ' . receipt_terbilang(abs($number));

    $satuan = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    if ($number < 12) return $satuan[$number];
    if ($number < 20) return receipt_terbilang($number - 10) . ' belas';
    if ($number < 100) {
        $sisa = $number % 10;
        return receipt_terbilang(intdiv($number, 10)) . ' puluh' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    if ($number < 200) {
        $sisa = $number % 100;
        return 'seratus' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    if ($number < 1000) {
        $sisa = $number % 100;
        return receipt_terbilang(intdiv($number, 100)) . ' ratus' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    if ($number < 2000) {
        $sisa = $number % 1000;
        return 'seribu' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    if ($number < 1000000) {
        $sisa = $number % 1000;
        return receipt_terbilang(intdiv($number, 1000)) . ' ribu' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    if ($number < 1000000000) {
        $sisa = $number % 1000000;
        return receipt_terbilang(intdiv($number, 1000000)) . ' juta' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    if ($number < 1000000000000) {
        $sisa = $number % 1000000000;
        return receipt_terbilang(intdiv($number, 1000000000)) . ' miliar' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
    }
    $sisa = $number % 1000000000000;
    return receipt_terbilang(intdiv($number, 1000000000000)) . ' triliun' . ($sisa ? ' ' . receipt_terbilang($sisa) : '');
}

function receipt_money($value) {
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}

function receipt_date($value) {
    if (!$value) return '-';
    $time = strtotime($value);
    if (!$time) return $value;
    $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('j', $time) . ' ' . $months[(int)date('n', $time)] . ' ' . date('Y', $time);
}

$companyName = get_setting('company_name', 'CV SIMPATI TRANS RENT TOUR & TRAVEL');
$companyAddress = get_setting('alamat', 'Jl. Meranti 1B No 1 RT.005/RW.009 Paropo, Panakkukang, Kota Makassar - Sulawesi Selatan');
$companyPhone = get_setting('company_phone', '+62 81242265207');
$companyEmail = get_setting('email', 'simpatitrans2@gmail.com');
$companyNpwp = get_setting('company_npwp', '930722962805000');

$typeLabels = [
    'dp' => 'Uang Muka (DP)',
    'pelunasan' => 'Pelunasan',
    'tambahan' => 'Biaya Tambahan',
    'refund' => 'Refund'
];
$methodLabels = [
    'transfer' => 'Transfer Bank',
    'tunai' => 'Tunai',
    'qris' => 'QRIS',
    'lainnya' => 'Lainnya'
];
$typeLabel = $typeLabels[$payment['payment_type']] ?? ucwords($payment['payment_type']);
$methodLabel = $methodLabels[$payment['method']] ?? ucwords($payment['method']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Kwitansi <?= htmlspecialchars($payment['payment_code'], ENT_QUOTES, 'UTF-8') ?> | CV. Simpati Trans</title>
<style>
:root{--blue:#176bb5;--ink:#202b3b;--muted:#687385;--line:#d9e0e8}
*{box-sizing:border-box}
body{margin:0;background:#eef2f6;color:var(--ink);font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.45}
.toolbar{position:sticky;top:0;z-index:5;display:flex;justify-content:center;gap:10px;padding:12px;background:#102d55;color:#fff}
.toolbar a,.toolbar button{border:0;border-radius:7px;padding:9px 14px;font-weight:700;font-size:12px;text-decoration:none;cursor:pointer}
.toolbar .print{background:#fff;color:#102d55}.toolbar .back{background:rgba(255,255,255,.14);color:#fff}
.paper{width:210mm;min-height:297mm;margin:22px auto;padding:16mm 15mm;background:#fff;box-shadow:0 8px 30px rgba(20,40,70,.12)}
.doc-title{text-align:center;font-size:26px;letter-spacing:1px;font-weight:800;color:var(--blue);margin:0 0 18px;text-transform:uppercase}
.company-row{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding-bottom:12px;border-bottom:2px solid #8ab7df}
.company-info{flex:1;min-width:0}.company-info h2{font-size:16px;color:var(--blue);margin:0 0 5px;font-weight:800;text-transform:uppercase}
.company-info p{margin:1px 0;font-size:11.5px;line-height:1.35;overflow-wrap:anywhere}
.company-logo{width:180px;max-height:72px;object-fit:contain;object-position:right top}
.head-grid{display:grid;grid-template-columns:1fr 1fr;gap:24px;padding:16px 0 14px;align-items:start}
.head-grid h3{color:var(--blue);font-size:13px;margin:0 0 5px}
.head-grid p{margin:2px 0;overflow-wrap:anywhere}
.meta-table{width:100%;border-collapse:collapse}.meta-table td{padding:2px 0;vertical-align:top}.meta-table td:first-child{color:#4c5868;width:46%}.meta-table td:last-child{text-align:right;font-weight:700;white-space:nowrap}
.amount-box{display:grid;grid-template-columns:1fr auto;gap:16px;align-items:center;border:1px solid var(--line);border-left:5px solid var(--blue);border-radius:8px;padding:15px 17px;margin:8px 0 16px;background:#f8fbfe}
.amount-box span{display:block;color:var(--muted);font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px}
.amount-box b{display:block;font-size:24px;color:var(--blue);margin-top:3px}
.amount-box .words{text-align:right;font-style:italic;color:#4c5868;font-size:11px;max-width:260px}
.detail-table{width:100%;border-collapse:collapse;margin-bottom:16px}
.detail-table td{padding:7px 0;border-bottom:1px solid #e8edf3;font-size:12px;vertical-align:top}
.detail-table td:first-child{color:#4c5868;width:38%}
.detail-table td:last-child{font-weight:700;overflow-wrap:anywhere}
.balance{display:flex;justify-content:space-between;gap:16px;border-top:2px solid #8ab7df;border-bottom:2px solid #8ab7df;padding:9px 0;font-weight:800;color:var(--blue);font-size:14px}
.note{margin-top:18px;font-size:10.5px;color:#5a6678;line-height:1.55}
.signature{display:flex;justify-content:space-between;gap:30px;margin-top:44px;text-align:center;font-size:11px}
.signature div{width:180px}.signature .line{margin-top:52px;border-top:1px solid #6b7789;padding-top:5px}
.footer{margin-top:30px;padding-top:9px;border-top:1px solid #dfe6ed;font-size:9.5px;color:#647184;text-align:center}
@page{size:A4;margin:0}
@media print{
    html,body,*{-webkit-print-color-adjust:exact !important;print-color-adjust:exact !important}
    body{background:#fff;font-size:11px}
    .toolbar{display:none}
    .paper{width:210mm;min-height:297mm;margin:0;padding:16mm 15mm;box-shadow:none;background:#fff !important}
    .head-grid,.amount-box,.detail-table,.signature,.footer{break-inside:avoid;page-break-inside:avoid}
}
@media screen and (max-width:800px){.paper{width:100%;min-height:0;margin:0;padding:22px 18px;box-shadow:none}.company-logo{width:120px}.head-grid{grid-template-columns:1fr;gap:12px}.amount-box{grid-template-columns:1fr}.amount-box .words{text-align:left}}
</style>
</head>
<body>
<div class="toolbar">
    <a class="back" href="<?= htmlspecialchars(admin_url('payments.php'), ENT_QUOTES, 'UTF-8') ?>">← Kembali</a>
    <button class="print" type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
</div>
<main class="paper">
    <h1 class="doc-title">Kwitansi</h1>

    <section class="company-row">
        <div class="company-info">
            <h2><?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($companyAddress !== ''): ?><p><?= nl2br(htmlspecialchars($companyAddress, ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
            <?php if ($companyNpwp !== ''): ?><p>NPWP: <?= htmlspecialchars($companyNpwp, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($companyPhone !== ''): ?><p>Mobile: <?= htmlspecialchars($companyPhone, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($companyEmail !== ''): ?><p>Email: <?= htmlspecialchars($companyEmail, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        </div>
        <img class="company-logo" src="<?= htmlspecialchars(base_url('assets/logo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo CV. Simpati Trans">
    </section>

    <section class="head-grid">
        <div>
            <h3>Diterima dari</h3>
            <p><strong><?= htmlspecialchars($payment['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
            <?php if (!empty($payment['customer_phone'])): ?><p>WhatsApp: <?= htmlspecialchars($payment['customer_phone'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if (!empty($payment['customer_address'])): ?><p><?= nl2br(htmlspecialchars($payment['customer_address'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
        </div>
        <div>
            <table class="meta-table">
                <tr><td>No. Kwitansi</td><td><?= htmlspecialchars($payment['payment_code'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><td>Tanggal</td><td><?= receipt_date($payment['payment_date']) ?></td></tr>
                <tr><td>Kode Booking</td><td><?= htmlspecialchars($payment['booking_code'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <?php if (!empty($payment['quotation_code'])): ?>
                <tr><td>No. Penawaran</td><td><?= htmlspecialchars($payment['quotation_code'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <div class="amount-box">
        <div>
            <span>Jumlah diterima</span>
            <b><?= receipt_money($payment['amount']) ?></b>
        </div>
        <div class="words"><?= htmlspecialchars(ucfirst(receipt_terbilang($payment['amount'])), ENT_QUOTES, 'UTF-8') ?> rupiah</div>
    </div>

    <table class="detail-table">
        <tr><td>Untuk pembayaran</td><td><?= htmlspecialchars($typeLabel, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <tr><td>Metode pembayaran</td><td><?= htmlspecialchars($methodLabel, ENT_QUOTES, 'UTF-8') ?></td></tr>
        <?php if ($paymentUnits): ?>
        <tr><td>Kendaraan</td><td>
            <?php foreach ($paymentUnits as $unitIndex => $paymentUnit): ?>
            <?= htmlspecialchars($paymentUnit['vehicle_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($paymentUnit['plate_number'], ENT_QUOTES, 'UTF-8') ?><?php if ($unitIndex < count($paymentUnits) - 1): ?><br><?php endif; ?>
            <?php endforeach; ?>
        </td></tr>
        <?php elseif (!empty($payment['vehicle_name'])): ?>
        <tr><td>Kendaraan</td><td><?= htmlspecialchars($payment['vehicle_name'], ENT_QUOTES, 'UTF-8') ?><?= !empty($payment['unit_plate']) ? ' · ' . htmlspecialchars($payment['unit_plate'], ENT_QUOTES, 'UTF-8') : '' ?></td></tr>
        <?php endif; ?>
        <?php if (!empty($payment['start_at']) && !empty($payment['end_at'])): ?>
        <tr><td>Jadwal sewa</td><td><?= receipt_date($payment['start_at']) ?> <?= date('H:i', strtotime($payment['start_at'])) ?> – <?= receipt_date($payment['end_at']) ?> <?= date('H:i', strtotime($payment['end_at'])) ?></td></tr>
        <?php endif; ?>
        <tr><td>Total nilai kontrak</td><td><?= receipt_money($payment['total_amount']) ?></td></tr>
        <tr><td>Total pembayaran terverifikasi</td><td><?= receipt_money($totalPaid) ?></td></tr>
        <?php if (!empty($payment['notes'])): ?>
        <tr><td>Catatan</td><td><?= nl2br(htmlspecialchars($payment['notes'], ENT_QUOTES, 'UTF-8')) ?></td></tr>
        <?php endif; ?>
    </table>

    <div class="balance">
        <span>Sisa tagihan</span>
        <span><?= receipt_money($remaining) ?></span>
    </div>

    <p class="note">Kwitansi ini diterbitkan secara otomatis setelah pembayaran diverifikasi oleh admin. Dokumen ini merupakan bukti pembayaran yang sah untuk transaksi rental kendaraan pada CV. Simpati Trans.</p>

    <section class="signature">
        <div>
            <div>Penerima</div>
            <div class="line"><?= htmlspecialchars($payment['verifier'] ?: 'Admin Keuangan', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div>
            <div>Pelanggan</div>
            <div class="line"><?= htmlspecialchars($payment['customer_name'], ENT_QUOTES, 'UTF-8') ?></div>
        </div>
    </section>

    <div class="footer">
        <?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($companyPhone, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($companyEmail, ENT_QUOTES, 'UTF-8') ?>
    </div>
</main>
</body>
</html>
