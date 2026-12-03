<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'operasional',
    'keuangan'
]);
$pdo = admin_db();
$monthInput = $_GET['month'] ?? date('Y-m');
$monthDate = is_string($monthInput)
    ? DateTimeImmutable::createFromFormat('!Y-m-d', $monthInput . '-01')
    : false;

if (!$monthDate || $monthDate->format('Y-m') !== $monthInput) {
    $monthInput = date('Y-m');
}

$monthStart = new DateTimeImmutable($monthInput . '-01');
$nextMonth = $monthStart->modify('+1 month');
$monthEnd = $nextMonth->modify('-1 day');
$startSql = $monthStart->format('Y-m-d 00:00:00');
$nextSql = $nextMonth->format('Y-m-d 00:00:00');
$q = $pdo->prepare("SELECT b.id,b.booking_code,b.start_at,b.end_at,b.status,c.name AS customer_name,v.name AS vehicle_name,u.plate_number AS unit_plate
    FROM rental_bookings b
    JOIN rental_customers c ON c.id=b.customer_id
    JOIN rental_booking_units bu ON bu.booking_id=b.id
    JOIN rental_vehicles v ON v.id=bu.vehicle_id
    JOIN rental_vehicle_units u ON u.id=bu.vehicle_unit_id
    WHERE b.status IN ('dikonfirmasi','berlangsung') AND b.start_at < ? AND b.end_at >= ?
    ORDER BY b.start_at, u.plate_number");
$q->execute([
    $nextSql,
    $startSql
]);
$bookings = $q->fetchAll();
$q = $pdo->prepare("SELECT m.id,m.maintenance_code,m.start_at,m.end_at,m.status,m.service_type,v.name AS vehicle_name,u.plate_number AS unit_plate FROM rental_maintenance m JOIN rental_vehicles v ON v.id=m.vehicle_id LEFT JOIN rental_vehicle_units u ON u.id=m.vehicle_unit_id WHERE m.status IN ('dijadwalkan','proses') AND m.start_at < ? AND (m.end_at IS NULL OR m.end_at >= ?) ORDER BY m.start_at");
$q->execute([
    $nextSql,
    $startSql
]);
$maintenances = $q->fetchAll();
$events = [];
$addEvent = function ($start, $end, $event) use (&$events, $monthStart, $monthEnd) {
    $from = new DateTimeImmutable(date('Y-m-d', strtotime($start)));
    $to = new DateTimeImmutable(date('Y-m-d', strtotime($end ?: $monthEnd->format('Y-m-d'))));
    if ($from < $monthStart) $from = $monthStart;
    if ($to > $monthEnd) $to = $monthEnd;
    for ($day = $from; $day <= $to; $day = $day->modify('+1 day')) {
        $key = $day->format('Y-m-d');
        $events[$key][] = $event;
    }
};
foreach ($bookings as $b) $addEvent($b['start_at'], $b['end_at'], [
    'type' => 'booking',
    'title' => $b['vehicle_name'] . ($b['unit_plate'] ? ' · ' . $b['unit_plate'] : ''),
    'detail' => $b['customer_name'],
    'id' => $b['id'],
    'code' => $b['booking_code']
]);
foreach ($maintenances as $m) $addEvent($m['start_at'], $m['end_at'], [
    'type' => 'maintenance',
    'title' => $m['vehicle_name'] . ($m['unit_plate'] ? ' · ' . $m['unit_plate'] : ''),
    'detail' => $m['service_type'],
    'id' => $m['id'],
    'code' => $m['maintenance_code']
]);
$offset = (int)$monthStart->format('N') - 1;
$days = (int)$monthEnd->format('j');
$today = date('Y-m-d');
$monthLabel = $monthStart->format('F Y');
$prev = $monthStart->modify('-1 month')->format('Y-m');
$next = $nextMonth->format('Y-m');
$weekday = [
    'Sen',
    'Sel',
    'Rab',
    'Kam',
    'Jum',
    'Sab',
    'Min'
];
admin_header('Jadwal Rental', 'schedule');
?>
<div class="page-head">
    <div>
        <h2>Kalender armada</h2>
        <p>Pantau jadwal pemesanan terkonfirmasi dan kendaraan yang masuk perawatan.</p>
    </div>
    <a class="btn btn-primary" href="<?= h(admin_url('bookings.php?new=1')) ?>"><i data-lucide="plus"></i> Buat Pemesanan</a>
</div>
<section class="card">
    <div class="calendar-head">
        <div>
            <h2><?= h($monthLabel) ?></h2>
            <small class="muted">Pemesanan terkonfirmasi dan jadwal perawatan.</small>
        </div>
        <div class="inline-form"><a class="btn btn-secondary btn-small" href="<?= h(admin_url('schedule.php?month=' . $prev)) ?>">Bulan Sebelumnya</a><a class="btn btn-secondary btn-small" href="<?= h(admin_url('schedule.php?month=' . date('Y-m'))) ?>">Hari Ini</a><a class="btn btn-secondary btn-small" href="<?= h(admin_url('schedule.php?month=' . $next)) ?>">Bulan Berikutnya</a></div>
    </div>
    <div class="calendar-grid">
        <?php foreach ($weekday as $day): ?>
        <div class="calendar-weekday"><?= h($day) ?></div>
        <?php endforeach; ?>
        <?php for ($i = 0; $i < $offset; $i++): ?>
        <div class="calendar-day outside"></div>
        <?php endfor; ?>
        <?php for ($day = 1; $day <= $days; $day++): $date = $monthStart->setDate((int)$monthStart->format('Y'), (int)$monthStart->format('m'), $day)->format('Y-m-d'); ?>
        <div class="calendar-day <?= $date === $today ? 'today' : '' ?>">
            <div class="calendar-number"><?= $day ?><?= $date === $today ? ' · Hari ini' : '' ?></div>
            <?php foreach (($events[$date] ?? []) as $event): ?>
            <div class="calendar-event <?= $event['type'] === 'maintenance' ? 'maintenance' : '' ?>"><a href="<?= h(admin_url($event['type'] === 'booking' ? 'bookings.php?edit=' . $event['id'] : 'maintenance.php')) ?>"><?= h($event['title']) ?></a><br><?= h($event['detail']) ?><br><span><?= h($event['code']) ?></span></div>
            <?php endforeach; ?>
        </div>
        <?php endfor; ?>
        <?php
$usedCells = $offset + $days;
$tail = (7 - ($usedCells % 7)) % 7;
for ($i = 0; $i < $tail; $i++):
?>
        <div class="calendar-day outside"></div>
        <?php endfor; ?>
    </div>
    <div class="calendar-legend"><span><i class="calendar-dot"></i> Pemesanan</span><span><i class="calendar-dot maintenance"></i> Perawatan</span></div>
</section>
<?php admin_footer(); ?>
