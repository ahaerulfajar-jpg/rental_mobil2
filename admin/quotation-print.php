<?php
require_once __DIR__ . '/_init.php';
admin_require_role(['admin', 'keuangan']);

$pdo = admin_db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM rental_quotations WHERE id=? LIMIT 1');
$stmt->execute([$id]);
$quotation = $stmt->fetch();
if (!$quotation) {
    http_response_code(404);
    exit('Dokumen penawaran tidak ditemukan.');
}
$itemStmt = $pdo->prepare('SELECT * FROM rental_quotation_items WHERE quotation_id=? ORDER BY sort_order,id');
$itemStmt->execute([$id]);
$items = $itemStmt->fetchAll();

function quotation_amount_in_words_en($number) {
    $number = (int)round((float)$number);
    if ($number === 0) return 'Zero rupiah';

    $small = [
        'zero','one','two','three','four','five','six','seven','eight','nine',
        'ten','eleven','twelve','thirteen','fourteen','fifteen','sixteen',
        'seventeen','eighteen','nineteen'
    ];
    $tens = [
        2=>'twenty', 3=>'thirty', 4=>'forty', 5=>'fifty',
        6=>'sixty', 7=>'seventy', 8=>'eighty', 9=>'ninety'
    ];

    $underThousand = function ($value) use ($small, $tens, &$underThousand) {
        $parts = [];
        if ($value >= 100) {
            $parts[] = $small[(int)floor($value / 100)] . ' hundred';
            $value %= 100;
        }
        if ($value >= 20) {
            $word = $tens[(int)floor($value / 10)];
            if (($value % 10) > 0) $word .= '-' . $small[$value % 10];
            $parts[] = $word;
        } elseif ($value > 0) {
            $parts[] = $small[$value];
        }
        return implode(' ', $parts);
    };

    $spell = function ($value) use ($underThousand) {
        if ($value < 0) return 'minus ' . $underThousand(abs($value));
        $scales = ['', 'thousand', 'million', 'billion', 'trillion'];
        $parts = [];
        $scaleIndex = 0;
        while ($value > 0 && $scaleIndex < count($scales)) {
            $chunk = $value % 1000;
            if ($chunk > 0) {
                $chunkWords = $underThousand($chunk);
                if ($scales[$scaleIndex] !== '') $chunkWords .= ' ' . $scales[$scaleIndex];
                array_unshift($parts, $chunkWords);
            }
            $value = (int)floor($value / 1000);
            $scaleIndex++;
        }
        return implode(' ', $parts);
    };

    $prefix = $number < 0 ? 'Minus ' : '';
    return $prefix . ucfirst($spell(abs($number))) . ' rupiah';
}

function quotation_date_id($date) {
    if (!$date) return '-';
    $time = strtotime($date);
    if (!$time) return $date;
    $months = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return date('j', $time) . ' ' . $months[(int)date('n', $time)] . ' ' . date('Y', $time);
}
function quotation_money($value) {
    return 'Rp ' . number_format((float)$value, 0, ',', '.');
}

$companyName = get_setting('company_name', 'CV SIMPATI TRANS RENT TOUR & TRAVEL');
$companyAddress = get_setting('alamat', 'Jl. Meranti 1B No 1 RT.005/RW.009 Paropo, Panakkukang, Kota Makassar - Sulawesi Selatan');
$companyNpwp = get_setting('company_npwp', '930722962805000');
$companyPhone = get_setting('company_phone', '+62 81242265207');
$companyEmail = get_setting('email', 'simpatitrans2@gmail.com');
$companyWebsite = get_setting('company_website', '');
$bankName = get_setting('bank_name', 'BANK BRI');
$bankAccountName = get_setting('bank_account_name', 'SYAMSUDDIN');
$bankAccountNumber = get_setting('bank_account_number', '507301019986530');
$quotationFooter = get_setting('quotation_footer', 'Terima kasih atas kesempatan dan kepercayaan yang diberikan kepada CV. Simpati Trans.');
$customerWa = preg_replace('/\D+/', '', (string)($quotation['customer_phone'] ?? ''));
if (strpos($customerWa, '0') === 0) $customerWa = '62' . substr($customerWa, 1);
elseif (strpos($customerWa, '8') === 0) $customerWa = '62' . $customerWa;
$waMessage = 'Halo ' . ($quotation['customer_name'] ?? 'Bapak/Ibu') . ', berikut informasi penawaran harga dari ' . $companyName . '. Nomor penawaran: ' . $quotation['quotation_code'] . '. Total penawaran: ' . quotation_money($quotation['total_amount']) . '. Mohon informasikan apabila ada pertanyaan atau penyesuaian. Terima kasih.';
$customerWaUrl = $customerWa !== '' ? 'https://wa.me/' . $customerWa . '?text=' . rawurlencode($waMessage) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Penawaran <?= htmlspecialchars($quotation['quotation_code'], ENT_QUOTES, 'UTF-8') ?> | CV. Simpati Trans</title>
<style>
:root{--blue:#176bb5;--blue-dark:#145b9c;--ink:#202b3b;--muted:#687385;--line:#d9e0e8;--soft:#f4f7fa}
*{box-sizing:border-box}
body{margin:0;background:#eef2f6;color:var(--ink);font-family:Arial,Helvetica,sans-serif;font-size:12px;line-height:1.42}
.toolbar{position:sticky;top:0;z-index:5;display:flex;justify-content:center;gap:10px;padding:12px;background:#102d55;color:#fff}
.toolbar a,.toolbar button{border:0;border-radius:7px;padding:9px 14px;font-weight:700;font-size:12px;text-decoration:none;cursor:pointer}
.toolbar .print{background:#fff;color:#102d55}.toolbar .back{background:rgba(255,255,255,.14);color:#fff}
.paper{width:210mm;min-height:297mm;margin:22px auto;padding:13mm 13mm 12mm;background:#fff;box-shadow:0 8px 30px rgba(20,40,70,.12)}
.doc-title{text-align:center;font-size:25px;line-height:1.1;font-weight:800;color:var(--blue);letter-spacing:.5px;margin:0 0 16px;text-transform:uppercase}
.company-row{display:flex;align-items:flex-start;justify-content:space-between;gap:18px;padding-bottom:12px;border-bottom:2px solid #8ab7df}
.company-info{flex:1;min-width:0}.company-info h2{font-size:16px;color:var(--blue);margin:0 0 5px;font-weight:800;text-transform:uppercase}
.company-info p{margin:1px 0;font-size:11.5px;line-height:1.35;overflow-wrap:anywhere}
.company-logo{width:190px;max-height:76px;object-fit:contain;object-position:right top}
.doc-meta{display:grid;grid-template-columns:1fr 1fr;gap:20px;padding:13px 0 14px;align-items:start}
.section-label{color:var(--blue);font-weight:800;font-size:13px;margin:0 0 4px}
.customer-block p{margin:2px 0;overflow-wrap:anywhere}
.meta-table{width:100%;border-collapse:collapse}.meta-table td{padding:2px 0;vertical-align:top}.meta-table td:first-child{color:#3f4a59;width:48%}.meta-table td:last-child{text-align:right;font-weight:700;white-space:nowrap}.meta-table .subject-row td:first-child{color:var(--blue);font-weight:800}.meta-table .subject-row td:last-child{font-weight:400;white-space:normal}
.items-table{width:100%;border-collapse:collapse;margin:0 0 14px;table-layout:fixed}
.items-table thead{display:table-header-group}.items-table th{background:var(--blue);color:#fff;padding:7px 7px;text-align:left;font-size:11px;font-weight:700}
.items-table th:nth-child(1){width:6%;text-align:center}.items-table th:nth-child(2){width:43%}.items-table th:nth-child(3){width:11%;text-align:center}.items-table th:nth-child(4){width:19%;text-align:right}.items-table th:nth-child(5){width:21%;text-align:right}
.items-table td{padding:8px 7px;border-bottom:1px solid #e4e9ef;vertical-align:top;overflow-wrap:anywhere}.items-table td:nth-child(1),.items-table td:nth-child(3){text-align:center}.items-table td:nth-child(4),.items-table td:nth-child(5){text-align:right;white-space:nowrap}
.lower-grid{display:grid;grid-template-columns:1fr 1fr;gap:28px;margin-top:5px;align-items:start}
.info-block h3{font-size:12px;color:var(--blue);margin:0 0 5px}.info-block p{margin:2px 0;white-space:pre-line;overflow-wrap:anywhere}.info-block .muted{color:var(--muted)}
.totals{width:100%;border-collapse:collapse}.totals td{padding:5px 0;border-bottom:1px solid #e5eaf0}.totals td:first-child{text-align:right;padding-right:16px;color:#4c5868}.totals td:last-child{text-align:right;font-weight:700;white-space:nowrap}.totals .grand td{border-top:2px solid #8ab7df;border-bottom:2px solid #8ab7df;color:var(--blue);font-size:15px;font-weight:800;padding:8px 0}
.words{margin-top:14px}.words strong,.notes strong{color:var(--blue)}.words p{margin:3px 0;font-style:italic}.notes{margin-top:11px}.notes p{margin:3px 0;white-space:pre-line;overflow-wrap:anywhere}
.terms{margin-top:12px;padding-top:9px;border-top:1px solid #dfe6ed}.terms h3{font-size:12px;color:var(--blue);margin:0 0 5px}.terms p{margin:0 0 4px;line-height:0.8;white-space:pre-line;overflow-wrap:anywhere}
.notes{margin-top:12px;padding-top:9px;border-top:1px solid #dfe6ed}.notes h3{font-size:12px;color:var(--blue);margin:0 0 5px}.notes p{margin:0 0 4px;line-height:0.8;white-space:pre-line;overflow-wrap:anywhere}
.doc-footer{margin-top:18px;padding-top:9px;border-top:1px solid #dfe6ed;color:#647184;font-size:10px;display:flex;justify-content:space-between;gap:15px}
.status-stamp{display:inline-block;border:1px solid #b8c8d8;color:#52657a;border-radius:4px;padding:2px 6px;font-size:9px;font-weight:700;letter-spacing:.5px;margin-top:4px}
@page{size:A4;margin:0}

/* Pertahankan warna latar dan warna teks saat dicetak / disimpan sebagai PDF. */
@media print{
    html,body,*{
        -webkit-print-color-adjust:exact !important;
        print-color-adjust:exact !important;
    }
    body{background:#fff;font-size:11px}
    .toolbar{display:none}
    .paper{
        width:210mm;
        min-height:297mm;
        margin:0;
        padding:13mm 13mm 12mm;
        box-shadow:none;
        background:#fff !important;
    }
    .items-table thead{display:table-header-group}
    .items-table th{
        background:#176bb5 !important;
        color:#fff !important;
        -webkit-print-color-adjust:exact !important;
        print-color-adjust:exact !important;
    }
    .totals .grand td{
        color:#176bb5 !important;
        border-top:2px solid #8ab7df !important;
        border-bottom:2px solid #8ab7df !important;
    }
    .items-table tr,.lower-grid,.words,.notes,.terms{
        break-inside:avoid;
        page-break-inside:avoid;
    }
    .doc-footer{break-inside:avoid}
}
@media screen and (max-width:800px){.paper{width:100%;min-height:0;margin:0;padding:22px 18px;box-shadow:none}.company-logo{width:120px}.doc-meta{gap:10px}.lower-grid{gap:15px}}
</style>
</head>
<body>
<div class="toolbar">
    <a class="back" href="<?= htmlspecialchars(admin_url('quotations.php'), ENT_QUOTES, 'UTF-8') ?>">← Kembali</a>
    <button class="print" type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    <?php if ($customerWaUrl !== ''): ?><a class="back" href="<?= htmlspecialchars($customerWaUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener">Buka WhatsApp Pelanggan</a><?php endif; ?>
</div>
<main class="paper">
    <h1 class="doc-title">Kwintasi</h1>
    <section class="company-row">
        <div class="company-info">
            <h2><?= htmlspecialchars($companyName, ENT_QUOTES, 'UTF-8') ?></h2>
            <?php if ($companyAddress !== ''): ?><p><?= nl2br(htmlspecialchars($companyAddress, ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
            <?php if ($companyNpwp !== ''): ?><p>NPWP: <?= htmlspecialchars($companyNpwp, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($companyPhone !== ''): ?><p>Mobile: <?= htmlspecialchars($companyPhone, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($companyEmail !== ''): ?><p>Email: <?= htmlspecialchars($companyEmail, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($companyWebsite !== ''): ?><p><?= htmlspecialchars($companyWebsite, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        </div>
        <img class="company-logo" src="<?= htmlspecialchars(base_url('assets/logo.png'), ENT_QUOTES, 'UTF-8') ?>" alt="Logo CV. Simpati Trans">
    </section>

    <section class="doc-meta">
        <div class="customer-block">
            <div class="section-label">Kepada</div>
            <p><strong><?= htmlspecialchars($quotation['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong></p>
            <?php if (!empty($quotation['customer_company'])): ?><p><?= htmlspecialchars($quotation['customer_company'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if (!empty($quotation['customer_address'])): ?><p><?= nl2br(htmlspecialchars($quotation['customer_address'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
            <?php if (!empty($quotation['customer_phone'])): ?><p>WhatsApp: <?= htmlspecialchars($quotation['customer_phone'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if (!empty($quotation['customer_email'])): ?><p>Email: <?= htmlspecialchars($quotation['customer_email'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        </div>
        <div>
            <table class="meta-table">
                <tr><td>No. Penawaran</td><td><?= htmlspecialchars($quotation['quotation_code'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <tr><td>Tanggal</td><td><?= quotation_date_id($quotation['quotation_date']) ?></td></tr>
                <?php if (!empty($quotation['subject'])): ?>
                <tr class="subject-row"><td>Perihal:</td><td><?= htmlspecialchars($quotation['subject'], ENT_QUOTES, 'UTF-8') ?></td></tr>
                <?php endif; ?>
            </table>
        </div>
    </section>

    <table class="items-table">
        <thead><tr><th>Sl.</th><th>Description</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead>
        <tbody>
        <?php foreach ($items as $index=>$item): ?>
            <tr>
                <td><?= $index + 1 ?></td>
                <td>
                    <?= nl2br(htmlspecialchars($item['description'], ENT_QUOTES, 'UTF-8')) ?>
                    <?php if (!empty($item['destination'])): ?>
                        <br><span style="color:#687385">Destination: <?= htmlspecialchars($item['destination'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </td>
                <td><?= (int)$item['quantity'] ?></td>
                <td><?= quotation_money($item['unit_price']) ?></td>
                <td><?= quotation_money($item['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <section class="lower-grid">
        <div class="info-block">
            <?php if ($bankName !== '' || $bankAccountName !== '' || $bankAccountNumber !== ''): ?>
            <h3>Payments Instruction</h3>
            <p class="muted">Send to bank</p>
            <?php if ($bankName !== ''): ?><p><?= htmlspecialchars($bankName, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($bankAccountName !== ''): ?><p><?= htmlspecialchars($bankAccountName, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php if ($bankAccountNumber !== ''): ?><p><?= htmlspecialchars($bankAccountNumber, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
            <?php endif; ?>
        </div>
        <div>
            <table class="totals">
                <tr><td>Subtotal</td><td><?= quotation_money($quotation['subtotal']) ?></td></tr>
                <?php if ((int)$quotation['discount_amount'] > 0): ?><tr><td>Discount</td><td>- <?= quotation_money($quotation['discount_amount']) ?></td></tr><?php endif; ?>
                <?php if ((int)$quotation['additional_amount'] > 0): ?><tr><td>Additional</td><td><?= quotation_money($quotation['additional_amount']) ?></td></tr><?php endif; ?>
                <tr class="grand"><td>Balance Due</td><td><?= quotation_money($quotation['total_amount']) ?></td></tr>
            </table>
        </div>
    </section>

    <section class="words">
        <strong>Total Amount (in words):</strong>
        <p><?= htmlspecialchars(quotation_amount_in_words_en($quotation['total_amount']), ENT_QUOTES, 'UTF-8') ?> only.</p>
    </section>

    <?php if (!empty($quotation['notes'])): ?>
    <section class="notes">
        <strong>Notes</strong>
        <p><?= nl2br(htmlspecialchars($quotation['notes'], ENT_QUOTES, 'UTF-8')) ?></p>
    </section>
    <?php endif; ?>

    <?php if (!empty($quotation['terms'])): ?>
    <section class="terms">
        <h3>Terms &amp; Conditions</h3>
        <p><?= nl2br(htmlspecialchars($quotation['terms'], ENT_QUOTES, 'UTF-8')) ?></p>
    </section>
    <?php endif; ?>

    <footer class="doc-footer">
        <span><?= htmlspecialchars($quotationFooter, ENT_QUOTES, 'UTF-8') ?></span>
        <span><?= htmlspecialchars($quotation['quotation_code'], ENT_QUOTES, 'UTF-8') ?></span>
    </footer>
    <p style="margin:8px 0 0;color:#687385;font-size:9px;text-align:center">Dokumen ini merupakan penawaran harga, bukan invoice atau bukti pembayaran. Pemesanan dan ketersediaan kendaraan dikonfirmasi langsung oleh petugas CV. Simpati Trans melalui WhatsApp.</p>
</main>
</body>
</html>