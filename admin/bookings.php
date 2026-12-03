<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'operasional',
    'keuangan'
]);
$pdo = admin_db();
$error = '';
$editing = null;
$editingUnits = [];
$handover = null;
$handoverUnits = [];
$returningBooking = null;
$returningUnits = [];
$detail = null;
$detailUnits = [];
$detailPhotos = [];
$detailRequirements = [];
$completedEditing = null;
$completedEditingUnits = [];
$detailPendingCount = 0;
$toSqlDateTime = function ($value) {
    $value = trim((string)$value);
    if ($value === '') return null;
    $value = str_replace('T', ' ', $value);
    return strlen($value) === 16 ? $value . ':00' : $value;
};
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $action = $_POST['action'] ?? '';
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);

            // Booking berstatus Berlangsung dikunci. Hanya catatan yang boleh berubah.
            if ($id) {
                $lockStmt = $pdo->prepare('SELECT status, notes FROM rental_bookings WHERE id = ?');
                $lockStmt->execute([$id]);
                $lockedBooking = $lockStmt->fetch();
                if ($lockedBooking && $lockedBooking['status'] === 'berlangsung') {
                    $lockedNotes = trim($_POST['notes'] ?? '');
                    $pdo->prepare('UPDATE rental_bookings SET notes = ? WHERE id = ?')->execute([$lockedNotes, $id]);
                    admin_log('update_notes', 'bookings', $id, [
                        'notes' => $lockedBooking['notes']
                    ], [
                        'notes' => $lockedNotes
                    ]);
                    admin_flash('success', 'Pemesanan berstatus Berlangsung. Hanya catatan yang diperbarui.');
                    redirect(admin_url('bookings.php'));
                }
            }

            $customer = (int)($_POST['customer_id'] ?? 0);
            $start = $toSqlDateTime($_POST['start_at'] ?? '');
            $end = $toSqlDateTime($_POST['end_at'] ?? '');
            $unitIds = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['vehicle_unit_ids'] ?? [])))));
            if (!$customer || !$start || !$end) throw new RuntimeException('Pelanggan, jadwal mulai, dan jadwal selesai wajib diisi.');
            if (!$unitIds) throw new RuntimeException('Pilih minimal satu unit/plat kendaraan.');
            if (strtotime($end) <= strtotime($start)) throw new RuntimeException('Tanggal selesai harus setelah tanggal mulai.');
            $status = $_POST['status'] ?? 'menunggu_konfirmasi';
            $valid = [
                'menunggu_konfirmasi',
                'dikonfirmasi',
                'ditolak',
                'dibatalkan'
            ];
            if (!in_array($status, $valid, true)) $status = 'menunggu_konfirmasi';

            // Validasi seluruh unit yang dicentang sebelum menyimpan.
            $selectedUnits = [];
            foreach ($unitIds as $unitId) {
                $unitData = admin_vehicle_unit($unitId);
                if (!$unitData) throw new RuntimeException('Unit fisik tidak ditemukan.');
                if ($unitData['vehicle_status'] !== 'aktif') throw new RuntimeException('Model ' . $unitData['vehicle_name'] . ' sedang tidak aktif.');
                if ($unitData['status'] === 'nonaktif') throw new RuntimeException('Unit ' . $unitData['plate_number'] . ' sedang nonaktif dan tidak bisa dipesan.');
                if ($status === 'dikonfirmasi' && !admin_check_vehicle_unit_availability($unitId, $start, $end, $id ?: null)) {
                    throw new RuntimeException('Unit ' . $unitData['plate_number'] . ' sudah memiliki jadwal yang bentrok atau sedang dalam perawatan.');
                }
                $selectedUnits[$unitId] = $unitData;
            }

            // Model dan jumlah unit harus mengikuti penawaran yang disetujui.
            $selectedCounts = [];
            $selectedNames = [];
            foreach ($selectedUnits as $selectedUnit) {
                $selectedVehicleId = (int)$selectedUnit['vehicle_id'];
                $selectedCounts[$selectedVehicleId] = ($selectedCounts[$selectedVehicleId] ?? 0) + 1;
                $selectedNames[$selectedVehicleId] = (string)$selectedUnit['vehicle_name'];
            }
            if ($id) {
                $requirementError = admin_booking_requirement_error(
                    $id,
                    $selectedCounts,
                    $selectedNames,
                    $status === 'dikonfirmasi'
                );
                if ($requirementError) throw new RuntimeException($requirementError);
            }

            $old = null;
            if ($id) {
                $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=?');
                $q->execute([$id]);
                $old = $q->fetch();
                if (!$old) throw new RuntimeException('Pemesanan tidak ditemukan.');

                // Unit yang sudah diserahterimakan tidak boleh dilepas dari booking.
                foreach (admin_booking_units($id) as $existingUnit) {
                    if (!empty($existingUnit['transaction_id']) && !in_array((int)$existingUnit['vehicle_unit_id'], $unitIds, true)) {
                        throw new RuntimeException('Unit ' . $existingUnit['plate_number'] . ' sudah memiliki transaksi serah terima sehingga tidak bisa dilepas.');
                    }
                }
            }

            $firstUnit = reset($selectedUnits);
            $vehicle = (int)$firstUnit['vehicle_id'];
            $unitId = (int)$firstUnit['id'];
            $price = (int)($_POST['price_snapshot'] ?? 0);
            if ($price <= 0) $price = (int)$firstUnit['price'];
            $duration = (float)($_POST['duration_units'] ?? 0);
            if ($duration <= 0) {
                // Tarif harian: 24 jam = 1 hari, kelebihan jam dibulatkan ke atas.
                $hours = max(1, (strtotime($end) - strtotime($start)) / 3600);
                $duration = ceil($hours / 24);
            }
            $discount = max(0, (int)($_POST['discount_amount'] ?? 0));
            $additional = max(0, (int)($_POST['additional_amount'] ?? 0));
            $subtotal = (int)round($price * $duration);
            $total = max(0, $subtotal - $discount + $additional);
            // Booking dari penawaran: nilai kontrak dikunci ke total penawaran
            // selama harga, durasi, diskon, dan biaya tambahan tidak diubah.
            if ($old && !empty($old['quotation_id'])
                && $price === (int)$old['price_snapshot']
                && abs($duration - (float)$old['duration_units']) < 0.001
                && $discount === (int)$old['discount_amount']
                && $additional === (int)$old['additional_amount']) {
                $subtotal = (int)$old['subtotal'];
                $total = (int)$old['total_amount'];
            }
            $data = [
                $customer,
                $vehicle,
                $unitId,
                $start,
                $end,
                trim($_POST['pickup_location'] ?? ''),
                trim($_POST['return_location'] ?? ''),
                $price,
                $duration,
                $subtotal,
                $discount,
                $additional,
                $total,
                trim($_POST['notes'] ?? ''),
                $status
            ];

            $pdo->beginTransaction();
            if ($id) {
                $pdo->prepare('UPDATE rental_bookings SET customer_id=?,vehicle_id=?,vehicle_unit_id=?,start_at=?,end_at=?,pickup_location=?,return_location=?,price_snapshot=?,duration_units=?,subtotal=?,discount_amount=?,additional_amount=?,total_amount=?,notes=?,status=? WHERE id=?')->execute(array_merge($data, [
                    $id
                ]));
                $bookingId = $id;
                $pdo->prepare('DELETE FROM rental_booking_units WHERE booking_id=?')->execute([$bookingId]);
                admin_log('update', 'bookings', $id, $old, [
                    'status' => $status,
                    'unit_count' => count($unitIds),
                    'total_amount' => $total
                ]);
                $message = 'Pemesanan berhasil diperbarui.';
            } else {
                $code = admin_code('BOOK');
                $pdo->prepare('INSERT INTO rental_bookings(booking_code,customer_id,vehicle_id,vehicle_unit_id,start_at,end_at,pickup_location,return_location,price_snapshot,duration_units,subtotal,discount_amount,additional_amount,total_amount,notes,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute(array_merge([
                    $code
                ], $data, [
                    $_SESSION['admin_id']
                ]));
                $bookingId = (int)$pdo->lastInsertId();
                admin_log('create', 'bookings', $bookingId, null, [
                    'booking_code' => $code,
                    'unit_count' => count($unitIds),
                    'total_amount' => $total
                ]);
                $message = 'Pemesanan berhasil dibuat dengan kode ' . $code . '.';
            }

            $insertUnit = $pdo->prepare('INSERT INTO rental_booking_units (booking_id, vehicle_id, vehicle_unit_id) VALUES (?,?,?)');
            foreach ($selectedUnits as $selectedUnit) {
                $insertUnit->execute([$bookingId, (int)$selectedUnit['vehicle_id'], (int)$selectedUnit['id']]);
            }
            admin_sync_booking_primary_unit($bookingId);
            $pdo->commit();

            admin_flash('success', $message . ' ' . count($unitIds) . ' unit ditugaskan.');
            redirect(admin_url('bookings.php'));
        }
        if ($action === 'status') {
            $id = (int)$_POST['id'];
            $status = $_POST['status'] ?? '';
            $validStatuses = [
                'menunggu_konfirmasi',
                'dikonfirmasi',
                'ditolak',
                'dibatalkan'
            ];

            if (!in_array($status, $validStatuses, true)) {
                throw new RuntimeException('Status pemesanan tidak valid.');
            }

            $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=?');
            $q->execute([
                $id
            ]);
            $b = $q->fetch();
            if (!$b) throw new RuntimeException('Pemesanan tidak ditemukan.');
            if ($b['status'] === 'berlangsung') {
                throw new RuntimeException('Pemesanan sedang berlangsung. Status dan jadwal dikunci; hanya catatan yang dapat diubah.');
            }
            if ($status === 'dikonfirmasi') {
                $bookingUnits = admin_booking_units($id);
                if (!$bookingUnits) throw new RuntimeException('Pemesanan ini belum memiliki unit fisik. Edit pemesanan dan centang minimal satu unit/plat terlebih dahulu.');
                $confirmedCounts = [];
                $confirmedNames = [];
                foreach ($bookingUnits as $bookingUnit) {
                    if (!admin_check_vehicle_unit_availability((int)$bookingUnit['vehicle_unit_id'], $b['start_at'], $b['end_at'], $id)) {
                        throw new RuntimeException('Unit ' . $bookingUnit['plate_number'] . ' sudah memiliki jadwal yang bentrok atau sedang dalam perawatan.');
                    }
                    $confirmedVehicleId = (int)$bookingUnit['vehicle_id'];
                    $confirmedCounts[$confirmedVehicleId] = ($confirmedCounts[$confirmedVehicleId] ?? 0) + 1;
                    $confirmedNames[$confirmedVehicleId] = (string)$bookingUnit['vehicle_name'];
                }
                $requirementError = admin_booking_requirement_error($id, $confirmedCounts, $confirmedNames, true);
                if ($requirementError) throw new RuntimeException($requirementError);
            }
            $pdo->prepare('UPDATE rental_bookings SET status=? WHERE id=?')->execute([
                $status,
                $id
            ]);
            admin_log('change_status', 'bookings', $id, [
                'status' => $b['status']
            ], [
                'status' => $status
            ]);
            admin_flash('success', 'Status pemesanan diperbarui.');
            redirect(admin_url('bookings.php'));
        }
        if ($action === 'start_all') {
            $id = (int)$_POST['id'];
            $postedUnits = is_array($_POST['units'] ?? null) ? $_POST['units'] : [];
            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=? FOR UPDATE');
            $q->execute([
                $id
            ]);
            $b = $q->fetch();
            if (!$b || !in_array($b['status'], ['dikonfirmasi', 'berlangsung'], true)) throw new RuntimeException('Hanya pemesanan terkonfirmasi atau berlangsung yang dapat diserahterimakan.');
            $bookingUnits = admin_booking_units($id);
            if (!$bookingUnits) throw new RuntimeException('Pemesanan ini belum memiliki unit fisik.');

            $pendingUnits = array_values(array_filter($bookingUnits, function ($unit) {
                return empty($unit['transaction_id']);
            }));
            if (!$pendingUnits) throw new RuntimeException('Semua unit pada pemesanan ini sudah diserahterimakan.');

            $handedOver = [];
            foreach ($pendingUnits as $pendingUnit) {
                $unitId = (int)$pendingUnit['vehicle_unit_id'];
                $row = is_array($postedUnits[$unitId] ?? null) ? $postedUnits[$unitId] : [];

                if (!admin_check_vehicle_unit_availability($unitId, $b['start_at'], $b['end_at'], $id)) {
                    throw new RuntimeException('Unit ' . $pendingUnit['plate_number'] . ' sudah memiliki jadwal yang bentrok atau sedang dalam perawatan.');
                }

                $contract = admin_code('CTR');
                $pdo->prepare("INSERT INTO rental_transactions(booking_id,vehicle_unit_id,contract_number,actual_start_at,odometer_start,fuel_start,handover_notes,status,created_by) VALUES(?,?,?,NOW(),?,?,?,'berlangsung',?)")->execute([
                    $id,
                    $unitId,
                    $contract,
                    (int)($row['odometer_start'] ?? 0) ?: null,
                    trim((string)($row['fuel_start'] ?? '')),
                    trim((string)($row['handover_notes'] ?? '')),
                    $_SESSION['admin_id']
                ]);
                $handedOver[] = [
                    'vehicle_unit_id' => $unitId,
                    'plate_number' => $pendingUnit['plate_number'],
                    'contract_number' => $contract
                ];
            }

            // Unit pertama diserahkan -> booking otomatis Berlangsung.
            $pdo->prepare("UPDATE rental_bookings SET status = 'berlangsung' WHERE id = ? AND status IN ('menunggu_konfirmasi','dikonfirmasi')")->execute([$id]);
            $pdo->commit();

            admin_log('handover', 'bookings', $id, null, [
                'units' => $handedOver
            ]);
            $plates = array_map(function ($unit) {
                return $unit['plate_number'];
            }, $handedOver);
            admin_flash('success', 'Serah terima ' . count($handedOver) . ' unit dicatat (' . implode(', ', $plates) . '). Pemesanan sekarang berstatus Berlangsung.');
            redirect(admin_url('bookings.php'));
        }
        if ($action === 'return_all') {
            $bookingId = (int)($_POST['booking_id'] ?? 0);
            $postedUnits = is_array($_POST['units'] ?? null) ? $_POST['units'] : [];
            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=? FOR UPDATE');
            $q->execute([$bookingId]);
            $b = $q->fetch();
            if (!$b) throw new RuntimeException('Pemesanan tidak ditemukan.');

            $q = $pdo->prepare("SELECT * FROM rental_transactions WHERE booking_id=? AND status='berlangsung' FOR UPDATE");
            $q->execute([$bookingId]);
            $activeTransactions = $q->fetchAll();
            if (!$activeTransactions) throw new RuntimeException('Tidak ada unit berlangsung yang dapat dikembalikan.');

            $uploadedPaths = [];
            $feeTotal = 0;
            $returnedUnits = [];
            $vehicleIds = [];

            try {
                foreach ($activeTransactions as $t) {
                    $unitId = (int)$t['vehicle_unit_id'];
                    $row = is_array($postedUnits[$unitId] ?? null) ? $postedUnits[$unitId] : [];
                    $odoEnd = (int)($row['odometer_end'] ?? 0);
                    if ($odoEnd > 0 && $t['odometer_start'] !== null && $odoEnd < (int)$t['odometer_start']) {
                        throw new RuntimeException('Kilometer akhir tidak boleh lebih kecil dari kilometer awal.');
                    }
                    $late = max(0, (int)($row['late_fee'] ?? 0));
                    $damage = max(0, (int)($row['damage_fee'] ?? 0));
                    $notes = trim((string)($row['return_notes'] ?? ''));

                    $pdo->prepare("UPDATE rental_transactions SET actual_end_at=NOW(),odometer_end=?,fuel_end=?,return_notes=?,late_fee=?,damage_fee=?,status='selesai' WHERE id=?")->execute([
                        $odoEnd ?: null,
                        trim((string)($row['fuel_end'] ?? '')),
                        $notes,
                        $late,
                        $damage,
                        (int)$t['id']
                    ]);

                    $photoUploads = admin_upload_files('photos_unit_' . $unitId, 'transaksi', 5242880, 6);
                    if ($photoUploads) {
                        $insertPhoto = $pdo->prepare("INSERT INTO rental_transaction_photos(transaction_id,phase,file_path,original_name,caption,uploaded_by) VALUES(?,?,?,?,?,?)");
                        foreach ($photoUploads as $photoUpload) {
                            $uploadedPaths[] = $photoUpload['path'];
                            $insertPhoto->execute([
                                (int)$t['id'],
                                $damage > 0 ? 'kerusakan' : 'pengembalian',
                                $photoUpload['path'],
                                $photoUpload['name'],
                                $notes,
                                $_SESSION['admin_id'] ?? null
                            ]);
                        }
                    }

                    $fee = $late + $damage;
                    if ($fee > 0) {
                        $feeTotal += $fee;
                    }
                    if (!empty($t['vehicle_unit_id'])) {
                        admin_release_returned_unit((int)$t['vehicle_unit_id']);
                        $vehicleIds[] = (int)$t['vehicle_unit_id'];
                    }
                    $returnedUnits[] = [
                        'transaction_id' => (int)$t['id'],
                        'vehicle_unit_id' => $unitId,
                        'late_fee' => $late,
                        'damage_fee' => $damage
                    ];
                }

                if ($feeTotal > 0) {
                    $pdo->prepare("UPDATE rental_bookings SET additional_amount=additional_amount+?,total_amount=total_amount+? WHERE id=?")->execute([
                        $feeTotal,
                        $feeTotal,
                        $bookingId
                    ]);
                }

                // Jika seluruh unit yang diserahkan sudah kembali, lepaskan unit
                // yang tidak pernah diserahkan agar booking tidak menggantung.
                $remainingActive = $pdo->prepare("SELECT COUNT(*) FROM rental_transactions WHERE booking_id=? AND status='berlangsung'");
                $remainingActive->execute([$bookingId]);
                $releasedPendingUnits = [];
                if ((int)$remainingActive->fetchColumn() === 0) {
                    $pendingStmt = $pdo->prepare("SELECT bu.vehicle_unit_id, u.plate_number
                        FROM rental_booking_units bu
                        JOIN rental_vehicle_units u ON u.id = bu.vehicle_unit_id
                        WHERE bu.booking_id = ?
                          AND NOT EXISTS (
                              SELECT 1 FROM rental_transactions t
                              WHERE t.booking_id = bu.booking_id
                                AND t.vehicle_unit_id = bu.vehicle_unit_id
                          )");
                    $pendingStmt->execute([$bookingId]);
                    $pendingBookingUnits = $pendingStmt->fetchAll();
                    if ($pendingBookingUnits) {
                        $deletePending = $pdo->prepare('DELETE FROM rental_booking_units WHERE booking_id=? AND vehicle_unit_id=?');
                        foreach ($pendingBookingUnits as $pendingBookingUnit) {
                            $deletePending->execute([$bookingId, (int)$pendingBookingUnit['vehicle_unit_id']]);
                            admin_release_returned_unit((int)$pendingBookingUnit['vehicle_unit_id']);
                            $releasedPendingUnits[] = [
                                'vehicle_unit_id' => (int)$pendingBookingUnit['vehicle_unit_id'],
                                'plate_number' => $pendingBookingUnit['plate_number']
                            ];
                        }
                        admin_sync_booking_primary_unit($bookingId);
                    }
                }

                admin_sync_booking_completion($bookingId);
                foreach (array_unique($vehicleIds) as $vehicleUnitId) {
                    $returnUnit = admin_vehicle_unit((int)$vehicleUnitId);
                    if ($returnUnit) {
                        admin_sync_vehicle_operational_status((int)$returnUnit['vehicle_id']);
                    }
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                foreach ($uploadedPaths as $uploadedPath) {
                    admin_delete_upload($uploadedPath);
                }
                throw $e;
            }

            admin_log('vehicle_return', 'bookings', $bookingId, null, [
                'units' => $returnedUnits,
                'late_fee' => $feeTotal,
                'released_pending_units' => $releasedPendingUnits
            ]);
            $remaining = $pdo->prepare("SELECT COUNT(*) FROM rental_transactions WHERE booking_id=? AND status='berlangsung'");
            $remaining->execute([$bookingId]);
            $remainingCount = (int)$remaining->fetchColumn();
            admin_flash('success', $remainingCount > 0
                ? 'Pengembalian ' . count($returnedUnits) . ' unit dicatat. Masih ada ' . $remainingCount . ' unit yang belum dikembalikan.'
                : 'Pengembalian ' . count($returnedUnits) . ' unit dicatat. Seluruh unit sudah kembali dan pemesanan selesai.');
            redirect(admin_url('bookings.php'));
        }
        if ($action === 'release_pending_units') {
            $id = (int)($_POST['id'] ?? 0);
            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            $b = $q->fetch();
            if (!$b) throw new RuntimeException('Pemesanan tidak ditemukan.');
            if ($b['status'] !== 'berlangsung') {
                throw new RuntimeException('Hanya pemesanan berstatus Berlangsung yang dapat melepas unit belum diserahkan.');
            }

            $txCount = $pdo->prepare('SELECT COUNT(*) FROM rental_transactions WHERE booking_id = ?');
            $txCount->execute([$id]);
            if ((int)$txCount->fetchColumn() === 0) {
                throw new RuntimeException('Belum ada unit yang diserahkan pada pemesanan ini.');
            }

            $pendingStmt = $pdo->prepare("SELECT bu.vehicle_unit_id, u.plate_number
                FROM rental_booking_units bu
                JOIN rental_vehicle_units u ON u.id = bu.vehicle_unit_id
                WHERE bu.booking_id = ?
                  AND NOT EXISTS (
                      SELECT 1 FROM rental_transactions t
                      WHERE t.booking_id = bu.booking_id
                        AND t.vehicle_unit_id = bu.vehicle_unit_id
                  )
                FOR UPDATE");
            $pendingStmt->execute([$id]);
            $pendingBookingUnits = $pendingStmt->fetchAll();
            if (!$pendingBookingUnits) {
                throw new RuntimeException('Tidak ada unit yang belum diserahkan pada pemesanan ini.');
            }

            $deletePending = $pdo->prepare('DELETE FROM rental_booking_units WHERE booking_id=? AND vehicle_unit_id=?');
            $released = [];
            foreach ($pendingBookingUnits as $pendingBookingUnit) {
                $deletePending->execute([$id, (int)$pendingBookingUnit['vehicle_unit_id']]);
                admin_release_returned_unit((int)$pendingBookingUnit['vehicle_unit_id']);
                $released[] = [
                    'vehicle_unit_id' => (int)$pendingBookingUnit['vehicle_unit_id'],
                    'plate_number' => $pendingBookingUnit['plate_number']
                ];
            }
            admin_sync_booking_primary_unit($id);
            admin_sync_booking_completion($id);

            $left = $pdo->prepare('SELECT COUNT(*) FROM rental_booking_units WHERE booking_id = ?');
            $left->execute([$id]);
            if ((int)$left->fetchColumn() === 0) {
                $pdo->prepare("UPDATE rental_bookings SET status='selesai' WHERE id=? AND status='berlangsung'")->execute([$id]);
            }
            $pdo->commit();

            admin_log('release_pending_units', 'bookings', $id, null, [
                'units' => $released
            ]);
            admin_flash('success', count($released) . ' unit yang belum diserahkan dilepas. Unit tersebut sekarang tersedia untuk pemesanan lain.');
            redirect(admin_url('bookings.php?detail=' . $id));
        }
        if ($action === 'save_completed') {
            $id = (int)($_POST['id'] ?? 0);
            $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=?');
            $q->execute([$id]);
            $b = $q->fetch();
            if (!$b) throw new RuntimeException('Pemesanan tidak ditemukan.');
            if ($b['status'] !== 'selesai') {
                throw new RuntimeException('Hanya pemesanan berstatus Selesai yang dapat diubah melalui form ini.');
            }

            $notes = trim((string)($_POST['notes'] ?? ''));
            $pickup = trim((string)($_POST['pickup_location'] ?? ''));
            $returnLocation = trim((string)($_POST['return_location'] ?? ''));

            $pdo->prepare('UPDATE rental_bookings SET notes=?,pickup_location=?,return_location=? WHERE id=?')->execute([
                $notes,
                $pickup,
                $returnLocation,
                $id
            ]);
            admin_log('update_completed', 'bookings', $id, [
                'notes' => $b['notes'],
                'pickup_location' => $b['pickup_location'],
                'return_location' => $b['return_location']
            ], [
                'notes' => $notes,
                'pickup_location' => $pickup,
                'return_location' => $returnLocation
            ]);
            admin_flash('success', 'Catatan dan lokasi pemesanan selesai berhasil diperbarui. Unit, tanggal, dan nilai kontrak tidak diubah.');
            redirect(admin_url('bookings.php?detail=' . $id));
        }
        if ($action === 'delete_booking') {
            if (($_SESSION['admin_role'] ?? '') !== 'super_admin') {
                throw new RuntimeException('Hanya Super Admin yang dapat menghapus pemesanan.');
            }

            $id = (int)($_POST['id'] ?? 0);
            $pdo->beginTransaction();

            $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            $b = $q->fetch();
            if (!$b) throw new RuntimeException('Pemesanan tidak ditemukan.');
            if (!in_array($b['status'], ['selesai', 'dibatalkan', 'ditolak'], true)) {
                throw new RuntimeException('Hanya pemesanan Selesai, Dibatalkan, atau Ditolak yang dapat dihapus permanen.');
            }

            $photoStmt = $pdo->prepare('SELECT p.file_path FROM rental_transaction_photos p JOIN rental_transactions t ON t.id = p.transaction_id WHERE t.booking_id = ?');
            $photoStmt->execute([$id]);
            $filePaths = $photoStmt->fetchAll(PDO::FETCH_COLUMN);

            $paymentStmt = $pdo->prepare('SELECT proof_path FROM rental_payments WHERE booking_id = ? AND proof_path IS NOT NULL AND proof_path <> ?');
            $paymentStmt->execute([$id, '']);
            $filePaths = array_merge($filePaths, $paymentStmt->fetchAll(PDO::FETCH_COLUMN));

            $transactionCount = $pdo->prepare('SELECT COUNT(*) FROM rental_transactions WHERE booking_id = ?');
            $transactionCount->execute([$id]);
            $transactionCount = (int)$transactionCount->fetchColumn();

            $paymentCount = $pdo->prepare('SELECT COUNT(*) FROM rental_payments WHERE booking_id = ?');
            $paymentCount->execute([$id]);
            $paymentCount = (int)$paymentCount->fetchColumn();

            $pdo->prepare('UPDATE rental_quotations SET booking_id = NULL WHERE booking_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM rental_transactions WHERE booking_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM rental_payments WHERE booking_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM rental_bookings WHERE id = ?')->execute([$id]);
            $pdo->commit();

            foreach (array_unique(array_filter($filePaths)) as $filePath) {
                admin_delete_upload($filePath);
            }

            admin_log('delete', 'bookings', $id, [
                'booking_code' => $b['booking_code'],
                'status' => $b['status'],
                'customer_id' => (int)$b['customer_id'],
                'total_amount' => (int)$b['total_amount']
            ], [
                'deleted_transactions' => $transactionCount,
                'deleted_payments' => $paymentCount
            ]);
            admin_flash('success', 'Pemesanan ' . $b['booking_code'] . ' dihapus permanen beserta ' . $transactionCount . ' transaksi dan ' . $paymentCount . ' pembayaran terkait.');
            redirect(admin_url('bookings.php'));
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $error = $e->getMessage();
    }
}
$customers = $pdo->query('SELECT id,name,phone FROM rental_customers ORDER BY name')->fetchAll();
$vehicles = $pdo->query("SELECT id,name,price FROM rental_vehicles WHERE status='aktif' ORDER BY name")->fetchAll();
$units = admin_vehicle_units(0, true);
$unitsByVehicle = [];
foreach ($units as $unit) {
    $unitsByVehicle[(int)$unit['vehicle_id']][] = $unit;
}

// Rentang jadwal yang sudah dipakai (booking terkonfirmasi + perawatan),
// dikirim ke browser agar checklist bisa menolak unit bentrok secara langsung.
$unitBusy = [];
$busyQuery = $pdo->query("SELECT bu.vehicle_unit_id, b.id AS booking_id, b.start_at, b.end_at
    FROM rental_booking_units bu
    JOIN rental_bookings b ON b.id = bu.booking_id
    WHERE b.status IN ('dikonfirmasi','berlangsung')
      AND NOT EXISTS (
          SELECT 1 FROM rental_transactions t
          WHERE t.booking_id = b.id
            AND t.vehicle_unit_id = bu.vehicle_unit_id
            AND t.status IN ('selesai','dikembalikan')
      )");
foreach ($busyQuery->fetchAll() as $busy) {
    $unitBusy[(int)$busy['vehicle_unit_id']][] = [
        'start' => date('c', strtotime($busy['start_at'])),
        'end' => date('c', strtotime($busy['end_at'])),
        'booking_id' => (int)$busy['booking_id']
    ];
}
$maintenanceQuery = $pdo->query("SELECT vehicle_unit_id, start_at, end_at FROM rental_maintenance WHERE status IN ('dijadwalkan','proses')");
foreach ($maintenanceQuery->fetchAll() as $maintenance) {
    if (empty($maintenance['vehicle_unit_id'])) continue;
    $unitBusy[(int)$maintenance['vehicle_unit_id']][] = [
        'start' => date('c', strtotime($maintenance['start_at'])),
        'end' => $maintenance['end_at'] ? date('c', strtotime($maintenance['end_at'])) : '9999-12-31T23:59:59+08:00',
        'maintenance' => true
    ];
}

$editingCustomerName = '';
if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_bookings WHERE id=?');
    $q->execute([
        (int)$_GET['edit']
    ]);
    $editing = $q->fetch();
    if ($editing) {
        $editingUnits = admin_booking_units((int)$editing['id']);
        foreach ($customers as $customerRow) {
            if ((int)$customerRow['id'] === (int)$editing['customer_id']) {
                $editingCustomerName = $customerRow['name'];
                break;
            }
        }
    }
}
$editingUnitIds = array_map(function ($unit) {
    return (int)$unit['vehicle_unit_id'];
}, $editingUnits);
$editingRequirements = $editing ? admin_booking_requirements((int)$editing['id']) : [];
$editingRequirementByVehicle = [];
foreach ($editingRequirements as $editingRequirement) {
    $editingRequirementByVehicle[(int)$editingRequirement['vehicle_id']] = (int)$editingRequirement['quantity'];
}
$pickerUnitsByVehicle = $unitsByVehicle;
$pickerVehicles = $vehicles;
$missingRequirementModels = [];
if ($editingRequirements) {
    $pickerUnitsByVehicle = [];
    $pickerVehicles = [];
    foreach ($editingRequirements as $editingRequirement) {
        $requirementVehicleId = (int)$editingRequirement['vehicle_id'];
        if (!empty($unitsByVehicle[$requirementVehicleId])) {
            $pickerUnitsByVehicle[$requirementVehicleId] = $unitsByVehicle[$requirementVehicleId];
        } else {
            $missingRequirementModels[] = $editingRequirement;
        }
    }
    foreach ($vehicles as $vehicleRow) {
        if (isset($editingRequirementByVehicle[(int)$vehicleRow['id']])) {
            $pickerVehicles[] = $vehicleRow;
        }
    }
}

if (isset($_GET['handover'])) {
    $q = $pdo->prepare("SELECT b.*,c.name AS customer_name FROM rental_bookings b JOIN rental_customers c ON c.id=b.customer_id WHERE b.id=?");
    $q->execute([
        (int)$_GET['handover']
    ]);
    $handover = $q->fetch();
    if ($handover) {
        $handoverUnits = admin_booking_units((int)$handover['id']);
    }
}
if (isset($_GET['return_booking'])) {
    $q = $pdo->prepare("SELECT b.*,c.name AS customer_name FROM rental_bookings b JOIN rental_customers c ON c.id=b.customer_id WHERE b.id=?");
    $q->execute([
        (int)$_GET['return_booking']
    ]);
    $returningBooking = $q->fetch();
    if ($returningBooking) {
        $q = $pdo->prepare("SELECT t.*, v.name AS vehicle_name, u.plate_number AS unit_plate
            FROM rental_transactions t
            LEFT JOIN rental_vehicle_units u ON u.id = t.vehicle_unit_id
            LEFT JOIN rental_vehicles v ON v.id = u.vehicle_id
            WHERE t.booking_id = ? AND t.status = 'berlangsung'
            ORDER BY v.name ASC, u.plate_number ASC");
        $q->execute([(int)$returningBooking['id']]);
        $returningUnits = $q->fetchAll();
    }
}
if (isset($_GET['detail'])) {
    $q = $pdo->prepare("SELECT b.*,c.name AS customer_name,c.phone,q.quotation_code
        FROM rental_bookings b
        JOIN rental_customers c ON c.id=b.customer_id
        LEFT JOIN rental_quotations q ON q.id=b.quotation_id
        WHERE b.id=?");
    $q->execute([(int)$_GET['detail']]);
    $detail = $q->fetch();
    if ($detail) {
        $detailUnits = admin_booking_units((int)$detail['id']);
        $detailPendingCount = count(array_filter($detailUnits, function ($detailUnit) {
            return empty($detailUnit['transaction_id']);
        }));
        $detailTransactionIds = [];
        foreach ($detailUnits as $detailUnit) {
            if (!empty($detailUnit['transaction_id'])) $detailTransactionIds[] = (int)$detailUnit['transaction_id'];
        }
        $detailPhotos = admin_transaction_photos_grouped($detailTransactionIds);
        $detailRequirements = admin_booking_requirements((int)$detail['id']);
    }
}
if (isset($_GET['edit_completed'])) {
    $q = $pdo->prepare("SELECT b.*,c.name AS customer_name,c.phone
        FROM rental_bookings b
        JOIN rental_customers c ON c.id=b.customer_id
        WHERE b.id=?");
    $q->execute([(int)$_GET['edit_completed']]);
    $completedEditing = $q->fetch();
    if ($completedEditing) {
        if ($completedEditing['status'] !== 'selesai') {
            $completedEditing = null;
        } else {
            $completedEditingUnits = admin_booking_units((int)$completedEditing['id']);
        }
    }
}
$rows = $pdo->query('SELECT b.*,c.name AS customer_name,c.phone,q.quotation_code FROM rental_bookings b JOIN rental_customers c ON c.id=b.customer_id LEFT JOIN rental_quotations q ON q.id=b.quotation_id ORDER BY b.created_at DESC')->fetchAll();
$bookingUnits = admin_booking_units_grouped(array_column($rows, 'id'));
$requirementsByBooking = admin_booking_requirements_grouped(array_column($rows, 'id'));
$pendingUnits = $pdo->query("SELECT b.*,c.name AS customer_name,c.phone,q.quotation_code
    FROM rental_bookings b
    JOIN rental_customers c ON c.id=b.customer_id
    LEFT JOIN rental_quotations q ON q.id=b.quotation_id
    WHERE b.status='menunggu_konfirmasi'
      AND NOT EXISTS (SELECT 1 FROM rental_booking_units bu WHERE bu.booking_id=b.id)
    ORDER BY b.start_at ASC, b.id ASC")->fetchAll();

// Unit yang sedang dipakai dan menunggu pengembalian.
$activeReturns = $pdo->query("SELECT t.id AS transaction_id, t.actual_start_at, t.odometer_start,
        b.id AS booking_id, b.booking_code, b.end_at,
        c.name AS customer_name,
        v.name AS vehicle_name, u.plate_number AS unit_plate
    FROM rental_transactions t
    JOIN rental_bookings b ON b.id = t.booking_id
    JOIN rental_customers c ON c.id = b.customer_id
    LEFT JOIN rental_vehicle_units u ON u.id = COALESCE(t.vehicle_unit_id, b.vehicle_unit_id)
    LEFT JOIN rental_vehicles v ON v.id = COALESCE(u.vehicle_id, b.vehicle_id)
    WHERE t.status = 'berlangsung'
    ORDER BY b.end_at ASC, u.plate_number ASC")->fetchAll();
$activeReturnBookings = [];
foreach ($activeReturns as $activeReturn) {
    $activeReturnBookings[(int)$activeReturn['booking_id']][] = $activeReturn;
}
$showForm = isset($_GET['new']) || $editing;
admin_header('Pemesanan', 'bookings');
?>
<style>
.unit-picker{display:grid;gap:12px}
.unit-group{border:1px solid #e2e8f0;border-radius:12px;padding:10px 12px;background:#fbfdff}
.unit-group-head{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px}
.unit-group-head b{font-size:12px;color:#0b2545}
.unit-group-head .muted{font-size:10px}
.unit-group-head .btn{margin-left:auto}
.unit-option{display:flex;align-items:center;gap:10px;padding:7px 8px;border-radius:9px;font-weight:600;cursor:pointer}
.unit-option:hover{background:#f1f6fd}
.unit-option.is-disabled{cursor:not-allowed;opacity:.55;background:#f8fafc}
.unit-option input{width:16px;height:16px;flex:0 0 auto}
.unit-plate{font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px}
.unit-meta{margin-left:auto;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:#64748b}
.unit-option.is-busy .unit-meta,.unit-option.is-disabled .unit-meta{color:#b45309}
.unit-option.is-nonaktif .unit-meta{color:#b91c1c}
.unit-lines{display:grid;gap:2px}
.unit-lines small{color:#64748b;font-size:10px}
</style>
<div class="page-head">
    <div>
        <h2>Manajemen pemesanan</h2>
        <p>Catat booking dari WhatsApp, tugaskan unit sesuai model penawaran, lalu proses serah terima dan pengembalian semua unit sekaligus.</p>
    </div>
    <a class="btn btn-primary" href="<?= h(admin_url('bookings.php?new=1')) ?>"><i data-lucide="plus"></i> Buat Pemesanan</a>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>
<?php if ($pendingUnits): ?>
<section class="card">
    <h3 class="card-title">Antrean Penugasan Unit</h3>
    <p class="muted" style="margin:-8px 0 14px;font-size:11px">Booking berikut dibuat otomatis dari penawaran yang disetujui. Model dan jumlah unit sudah ditentukan; pilih plat yang tersedia pada jadwal tersebut, lalu simpan sebagai terkonfirmasi.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode / Pelanggan</th>
                    <th>Kendaraan</th>
                    <th>Jadwal</th>
                    <th>Penawaran</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pendingUnits as $p): ?>
                <tr>
                    <td><b><?= h($p['booking_code']) ?></b><br><?= h($p['customer_name']) ?><br><small class="muted"><?= h($p['phone']) ?></small></td>
                    <td>
                        <?php $pendingRequirements = $requirementsByBooking[(int)$p['id']] ?? []; ?>
                        <?php if ($pendingRequirements): ?>
                        <div class="unit-lines">
                            <?php foreach ($pendingRequirements as $pendingRequirement): ?>
                            <span><?= h($pendingRequirement['vehicle_name']) ?> <b>× <?= (int)$pendingRequirement['quantity'] ?></b></span>
                            <?php endforeach; ?>
                        </div>
                        <small class="muted">Sesuai penawaran · pilih plat yang tersedia</small>
                        <?php else: ?>
                        Model belum dipilih<br><small class="muted">Unit belum dipilih</small>
                        <?php endif; ?>
                    </td>
                    <td><?= h(admin_date($p['start_at'], true)) ?><br><small class="muted">s/d <?= h(admin_date($p['end_at'], true)) ?></small></td>
                    <td><?= $p['quotation_code'] ? '<b>' . h($p['quotation_code']) . '</b>' : '<span class="muted">-</span>' ?></td>
                    <td><a class="btn btn-primary btn-small" href="<?= h(admin_url('bookings.php?edit=' . (int)$p['id'])) ?>">Pilih Unit</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php if ($handover): ?>
<?php
$handoverPending = array_values(array_filter($handoverUnits, function ($unit) {
    return empty($unit['transaction_id']);
}));
?>
<section class="card">
    <h3 class="card-title">Serah Terima Kendaraan · <?= h($handover['booking_code']) ?></h3>
    <p class="muted" style="margin:-8px 0 16px"><?= h($handover['customer_name']) ?> · <?= h(admin_date($handover['start_at'], true)) ?> s/d <?= h(admin_date($handover['end_at'], true)) ?></p>
    <?php if ($handoverPending): ?>
    <div class="alert alert-info" style="margin-bottom:14px"><i data-lucide="car-front"></i> Isi data <b><?= count($handoverPending) ?> unit</b> di bawah lalu simpan satu kali. Setelah disimpan, pemesanan otomatis berstatus <b>Berlangsung</b>.</div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="start_all">
        <input type="hidden" name="id" value="<?= (int)$handover['id'] ?>">
        <?php foreach ($handoverPending as $hu): $huId = (int)$hu['vehicle_unit_id']; ?>
        <div class="unit-group">
            <div class="unit-group-head">
                <b><?= h($hu['vehicle_name']) ?></b>
                <span class="unit-plate"><?= h($hu['plate_number']) ?></span>
                <span class="muted">Belum diserahkan</span>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label>Kilometer Awal</label>
                    <input type="number" min="0" name="units[<?= $huId ?>][odometer_start]" placeholder="Contoh: 45000">
                </div>
                <div class="field">
                    <label>Bahan Bakar Awal</label>
                    <select name="units[<?= $huId ?>][fuel_start]">
                        <option value="">Pilih</option>
                        <?php foreach ([ 'Full', '3/4', '1/2', '1/4', 'Hampir kosong' ] as $f): ?>
                        <option><?= h($f) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field full">
                    <label>Catatan Kondisi Saat Diserahkan</label>
                    <textarea name="units[<?= $huId ?>][handover_notes]" placeholder="Kondisi bodi, interior, kelengkapan..."></textarea>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php')) ?>">Batal</a>
            <button class="btn btn-primary"><i data-lucide="key-round"></i> Serah Terima Semua Unit (<?= count($handoverPending) ?>)</button>
        </div>
    </form>
    <?php else: ?>
    <div class="alert alert-success" style="margin-bottom:14px"><i data-lucide="check-circle-2"></i> Semua unit pada pemesanan ini sudah diserahterimakan.</div>
    <?php endif; ?>
    <div class="table-wrap" style="margin-top:14px">
        <table>
            <thead>
                <tr>
                    <th>Unit / Plat</th>
                    <th>Status</th>
                    <th>Waktu Serah Terima</th>
                    <th>KM Awal / BBM</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$handoverUnits): ?>
                <tr><td colspan="4" class="empty-state">Pemesanan ini belum memiliki unit. Edit pemesanan untuk memilih unit.</td></tr>
                <?php else: foreach ($handoverUnits as $hu): ?>
                <tr>
                    <td><b><?= h($hu['vehicle_name']) ?></b><br><small class="muted"><?= h($hu['plate_number']) ?></small></td>
                    <td><?= $hu['transaction_id']
                        ? '<span class="badge badge-warning">' . h(admin_status_label($hu['transaction_status'])) . '</span>'
                        : '<span class="badge badge-muted">Belum diserahkan</span>' ?></td>
                    <td><?= $hu['transaction_id'] ? h(admin_date($hu['actual_start_at'], true)) : '<span class="muted">-</span>' ?></td>
                    <td><?= $hu['transaction_id']
                        ? h(($hu['odometer_start'] !== null ? number_format((int)$hu['odometer_start'], 0, ',', '.') . ' km' : '-') . ' · ' . ($hu['fuel_start'] ?: '-'))
                        : '<span class="muted">-</span>' ?></td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php')) ?>">Selesai</a>
    </div>
</section>
<?php endif; ?>
<?php if ($returningBooking): ?>
<section class="card">
    <h3 class="card-title">Pengembalian Kendaraan · <?= h($returningBooking['booking_code']) ?></h3>
    <p class="muted" style="margin:-8px 0 16px"><?= h($returningBooking['customer_name']) ?> · <?= h(admin_date($returningBooking['start_at'], true)) ?> s/d <?= h(admin_date($returningBooking['end_at'], true)) ?></p>
    <?php if (!$returningUnits): ?>
    <div class="alert alert-info">Tidak ada unit berlangsung pada pemesanan ini. Semua unit mungkin sudah dikembalikan.</div>
    <?php else: ?>
    <div class="alert alert-info" style="margin-bottom:14px"><i data-lucide="undo-2"></i> Isi data pengembalian <b><?= count($returningUnits) ?> unit</b>, tambahkan foto bukti bila ada kerusakan, lalu simpan satu kali. Pemesanan berstatus <b>Selesai</b> setelah semua unit kembali.</div>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="return_all">
        <input type="hidden" name="booking_id" value="<?= (int)$returningBooking['id'] ?>">
        <?php foreach ($returningUnits as $ru): $ruId = (int)$ru['vehicle_unit_id']; ?>
        <div class="unit-group">
            <div class="unit-group-head">
                <b><?= h($ru['vehicle_name'] ?: 'Unit') ?></b>
                <span class="unit-plate"><?= h($ru['unit_plate'] ?: '-') ?></span>
                <span class="muted">KM awal <?= $ru['odometer_start'] !== null ? h(number_format((int)$ru['odometer_start'], 0, ',', '.')) . ' km' : '-' ?> · Diserahkan <?= h(admin_date($ru['actual_start_at'], true)) ?></span>
            </div>
            <div class="form-grid">
                <div class="field">
                    <label>Kilometer Akhir</label>
                    <input type="number" min="0" name="units[<?= $ruId ?>][odometer_end]" placeholder="Contoh: 45200">
                </div>
                <div class="field">
                    <label>Bahan Bakar Akhir</label>
                    <select name="units[<?= $ruId ?>][fuel_end]">
                        <option value="">Pilih</option>
                        <?php foreach ([ 'Full', '3/4', '1/2', '1/4', 'Hampir kosong' ] as $f): ?>
                        <option><?= h($f) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Denda Keterlambatan (Rp)</label>
                    <input type="number" min="0" name="units[<?= $ruId ?>][late_fee]" value="0">
                </div>
                <div class="field">
                    <label>Biaya Kerusakan (Rp)</label>
                    <input type="number" min="0" name="units[<?= $ruId ?>][damage_fee]" value="0">
                </div>
                <div class="field full">
                    <label>Catatan Pengembalian</label>
                    <textarea name="units[<?= $ruId ?>][return_notes]" placeholder="Kondisi kendaraan, kelengkapan, keterlambatan..."></textarea>
                </div>
                <div class="field full">
                    <label>Foto Bukti Kerusakan / Kondisi <span class="muted">(boleh beberapa)</span></label>
                    <input type="file" name="photos_unit_<?= $ruId ?>[]" accept="image/jpeg,image/png,image/webp" multiple>
                    <small>Format JPG, PNG, atau WEBP. Maksimal 5 MB per foto, maksimal 6 foto per unit.</small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php')) ?>">Batal</a>
            <button class="btn btn-success"><i data-lucide="check-circle-2"></i> Simpan Pengembalian Semua Unit (<?= count($returningUnits) ?>)</button>
        </div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if ($activeReturnBookings): ?>
<section class="card">
    <h3 class="card-title">Pengembalian Unit</h3>
    <p class="muted" style="margin:-8px 0 14px;font-size:11px">Unit yang sedang berlangsung dan menunggu dikembalikan. Klik <b>Proses Pengembalian</b> untuk mengisi semua unit pada booking dalam satu form, termasuk foto bukti kerusakan.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Booking / Pelanggan</th>
                    <th>Unit Berlangsung</th>
                    <th>Jadwal Kembali</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activeReturnBookings as $activeBookingId => $activeGroup): $activeFirst = $activeGroup[0]; ?>
                <tr>
                    <td><b><?= h($activeFirst['booking_code']) ?></b><br><small class="muted"><?= h($activeFirst['customer_name']) ?></small></td>
                    <td>
                        <div class="unit-lines">
                            <?php foreach ($activeGroup as $activeReturn): ?>
                            <span><?= h($activeReturn['vehicle_name'] ?: 'Unit') ?> · <b class="unit-plate"><?= h($activeReturn['unit_plate'] ?: '-') ?></b><br><small>KM awal <?= $activeReturn['odometer_start'] !== null ? h(number_format((int)$activeReturn['odometer_start'], 0, ',', '.')) . ' km' : '-' ?></small></span>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td><?= h(admin_date($activeFirst['end_at'], true)) ?></td>
                    <td><a class="btn btn-success btn-small" href="<?= h(admin_url('bookings.php?return_booking=' . (int)$activeBookingId)) ?>"><i data-lucide="undo-2"></i> Proses Pengembalian (<?= count($activeGroup) ?> unit)</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php if ($detail): ?>
<section class="card">
    <h3 class="card-title">Detail Pemesanan · <?= h($detail['booking_code']) ?></h3>
    <p class="muted" style="margin:-8px 0 16px">
        <?= h($detail['customer_name']) ?><?= $detail['phone'] ? ' · ' . h($detail['phone']) : '' ?>
        <?php if (!empty($detail['quotation_code'])): ?> · Penawaran <b><?= h($detail['quotation_code']) ?></b><?php endif; ?>
    </p>
    <div class="form-grid" style="margin-bottom:16px">
        <div class="field">
            <label>Status</label>
            <input value="<?= h(admin_status_label($detail['status'])) ?>" disabled>
        </div>
        <div class="field">
            <label>Mulai Sewa</label>
            <input value="<?= h(admin_date($detail['start_at'], true)) ?>" disabled>
        </div>
        <div class="field">
            <label>Selesai Sewa</label>
            <input value="<?= h(admin_date($detail['end_at'], true)) ?>" disabled>
        </div>
        <div class="field">
            <label>Nilai Kontrak</label>
            <input value="<?= h(admin_rupiah($detail['total_amount'])) ?>" disabled>
        </div>
        <div class="field">
            <label>Lokasi Pengambilan</label>
            <input value="<?= h($detail['pickup_location'] ?: '-') ?>" disabled>
        </div>
        <div class="field">
            <label>Lokasi Pengembalian</label>
            <input value="<?= h($detail['return_location'] ?: '-') ?>" disabled>
        </div>
    </div>
    <?php if ($detailRequirements && !$detailUnits): ?>
    <div class="alert alert-info" style="margin-bottom:14px">
        Model yang dibutuhkan sesuai penawaran:
        <?php foreach ($detailRequirements as $detailRequirement): ?><b><?= h($detailRequirement['vehicle_name']) ?> × <?= (int)$detailRequirement['quantity'] ?></b> <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Unit / Plat</th>
                    <th>Serah Terima</th>
                    <th>Pengembalian</th>
                    <th>Biaya</th>
                    <th>Catatan</th>
                    <th>Foto Bukti</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$detailUnits): ?>
                <tr><td colspan="6" class="empty-state">Belum ada unit yang ditugaskan pada pemesanan ini.</td></tr>
                <?php else: foreach ($detailUnits as $detailUnit):
                    $detailPhotosForUnit = !empty($detailUnit['transaction_id']) ? ($detailPhotos[(int)$detailUnit['transaction_id']] ?? []) : [];
                ?>
                <tr>
                    <td>
                        <b><?= h($detailUnit['vehicle_name']) ?></b><br>
                        <small class="muted"><?= h($detailUnit['plate_number']) ?></small>
                        <?php if (!empty($detailUnit['contract_number'])): ?><br><small class="muted"><?= h($detailUnit['contract_number']) ?></small><?php endif; ?>
                    </td>
                    <td>
                        <?php if (!empty($detailUnit['transaction_id'])): ?>
                        <small><?= h(admin_date($detailUnit['actual_start_at'], true)) ?></small><br>
                        <small class="muted">KM <?= $detailUnit['odometer_start'] !== null ? h(number_format((int)$detailUnit['odometer_start'], 0, ',', '.')) : '-' ?> · BBM <?= h($detailUnit['fuel_start'] ?: '-') ?></small>
                        <?php else: ?>
                        <span class="muted">Belum diserahkan</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (in_array($detailUnit['transaction_status'], ['selesai', 'dikembalikan'], true)): ?>
                        <small><?= h(admin_date($detailUnit['actual_end_at'], true)) ?></small><br>
                        <small class="muted">KM <?= $detailUnit['odometer_end'] !== null ? h(number_format((int)$detailUnit['odometer_end'], 0, ',', '.')) : '-' ?> · BBM <?= h($detailUnit['fuel_end'] ?: '-') ?></small>
                        <?php elseif (!empty($detailUnit['transaction_id'])): ?>
                        <span class="badge badge-warning">Berlangsung</span>
                        <?php else: ?>
                        <span class="muted">-</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ((int)$detailUnit['late_fee'] > 0): ?><small>Denda: <?= h(admin_rupiah($detailUnit['late_fee'])) ?></small><br><?php endif; ?>
                        <?php if ((int)$detailUnit['damage_fee'] > 0): ?><small>Kerusakan: <?= h(admin_rupiah($detailUnit['damage_fee'])) ?></small><?php endif; ?>
                        <?php if ((int)$detailUnit['late_fee'] <= 0 && (int)$detailUnit['damage_fee'] <= 0): ?><span class="muted">-</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($detailUnit['handover_notes']): ?><small class="muted">Serah: <?= nl2br(h($detailUnit['handover_notes'])) ?></small><br><?php endif; ?>
                        <?php if ($detailUnit['return_notes']): ?><small class="muted">Kembali: <?= nl2br(h($detailUnit['return_notes'])) ?></small><?php endif; ?>
                        <?php if (!$detailUnit['handover_notes'] && !$detailUnit['return_notes']): ?><span class="muted">-</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$detailPhotosForUnit): ?>
                        <span class="muted">-</span>
                        <?php else: ?>
                        <div style="display:flex;flex-wrap:wrap;gap:6px">
                            <?php foreach ($detailPhotosForUnit as $detailPhoto): ?>
                            <a href="<?= h(base_url($detailPhoto['file_path'])) ?>" target="_blank" rel="noopener" title="<?= h($detailPhoto['original_name'] ?: $detailPhoto['file_path']) ?>">
                                <img loading="lazy" src="<?= h(base_url($detailPhoto['file_path'])) ?>" alt="Foto <?= h($detailPhoto['phase']) ?>" style="width:80px;height:80px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0">
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($detail['notes']): ?>
    <div class="alert alert-info" style="margin-top:16px"><b>Catatan:</b> <?= nl2br(h($detail['notes'])) ?></div>
    <?php endif; ?>
    <div class="form-actions">
        <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php')) ?>">Kembali ke Daftar</a>
        <?php if ($detail['status'] === 'berlangsung' && $detailPendingCount > 0): ?>
        <form method="post" onsubmit="return confirm('Lepas <?= (int)$detailPendingCount ?> unit yang belum diserahkan? Unit akan tersedia untuk pemesanan lain.')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="release_pending_units">
            <input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
            <button class="btn btn-secondary">Lepas Unit Belum Diserahkan (<?= (int)$detailPendingCount ?>)</button>
        </form>
        <?php endif; ?>
        <?php if ($detail['status'] === 'selesai'): ?>
        <a class="btn btn-primary" href="<?= h(admin_url('bookings.php?edit_completed=' . (int)$detail['id'])) ?>"><i data-lucide="pencil"></i> Edit Catatan</a>
        <?php endif; ?>
        <?php if (($_SESSION['admin_role'] ?? '') === 'super_admin' && in_array($detail['status'], ['selesai', 'dibatalkan', 'ditolak'], true)): ?>
        <form method="post" onsubmit="return confirm('Hapus permanen pemesanan <?= h($detail['booking_code']) ?>? Transaksi, pembayaran, foto, dan unit terkait akan ikut dihapus. Tindakan ini tidak dapat dibatalkan.')">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_booking">
            <input type="hidden" name="id" value="<?= (int)$detail['id'] ?>">
            <button class="btn btn-danger">Hapus Pemesanan</button>
        </form>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>
<?php if ($completedEditing): ?>
<section class="card">
    <h3 class="card-title">Edit Pemesanan Selesai · <?= h($completedEditing['booking_code']) ?></h3>
    <div class="alert alert-info" style="margin-bottom:14px"><i data-lucide="lock"></i> Pemesanan sudah <b>Selesai</b>. Hanya catatan dan lokasi yang dapat diubah. Pelanggan, jadwal, unit, dan nilai kontrak dikunci agar riwayat transaksi tetap valid.</div>
    <div class="form-grid">
        <div class="field">
            <label>Pelanggan</label>
            <input value="<?= h($completedEditing['customer_name'] ?: '-') ?>" disabled>
        </div>
        <div class="field">
            <label>Status</label>
            <input value="<?= h(admin_status_label($completedEditing['status'])) ?>" disabled>
        </div>
        <div class="field">
            <label>Mulai Sewa</label>
            <input value="<?= h(admin_date($completedEditing['start_at'], true)) ?>" disabled>
        </div>
        <div class="field">
            <label>Selesai Sewa</label>
            <input value="<?= h(admin_date($completedEditing['end_at'], true)) ?>" disabled>
        </div>
        <div class="field">
            <label>Nilai Kontrak</label>
            <input value="<?= h(admin_rupiah($completedEditing['total_amount'])) ?>" disabled>
        </div>
        <div class="field full">
            <label>Unit / Nomor Polisi</label>
            <div class="unit-lines" style="padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc">
                <?php if (!$completedEditingUnits): ?>
                <span class="muted">Tidak ada unit tercatat.</span>
                <?php else: foreach ($completedEditingUnits as $completedUnit): ?>
                <span><?= h($completedUnit['vehicle_name']) ?> · <b class="unit-plate"><?= h($completedUnit['plate_number']) ?></b></span>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_completed">
        <input type="hidden" name="id" value="<?= (int)$completedEditing['id'] ?>">
        <div class="form-grid">
            <div class="field">
                <label>Lokasi Pengambilan</label>
                <input name="pickup_location" value="<?= h($completedEditing['pickup_location'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Lokasi Pengembalian</label>
                <input name="return_location" value="<?= h($completedEditing['return_location'] ?? '') ?>">
            </div>
            <div class="field full">
                <label>Catatan</label>
                <textarea name="notes" rows="5"><?= h($completedEditing['notes'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php?detail=' . (int)$completedEditing['id'])) ?>">Batal</a>
            <button class="btn btn-primary"><i data-lucide="save"></i> Simpan Perubahan</button>
        </div>
    </form>
</section>
<?php endif; ?>
<?php if ($showForm): ?>
<section class="card">
    <h3 class="card-title"><?= $editing ? ($editing['status'] === 'berlangsung' ? 'Pemesanan Berlangsung · Hanya Catatan' : 'Edit Pemesanan') : 'Pemesanan Baru' ?></h3>
    <?php if ($editing && $editing['status'] === 'berlangsung'): ?>
    <div class="alert alert-info" style="margin-bottom:14px"><i data-lucide="lock"></i> Pemesanan sedang <b>Berlangsung</b>. Pelanggan, jadwal, unit, harga, dan status dikunci. Anda hanya dapat menambah atau mengubah catatan.</div>
    <div class="form-grid">
        <div class="field">
            <label>Pelanggan</label>
            <input value="<?= h($editingCustomerName ?: '-') ?>" disabled>
        </div>
        <div class="field">
            <label>Mulai Sewa</label>
            <input value="<?= h(admin_date($editing['start_at'], true)) ?>" disabled>
        </div>
        <div class="field">
            <label>Selesai Sewa</label>
            <input value="<?= h(admin_date($editing['end_at'], true)) ?>" disabled>
        </div>
        <div class="field">
            <label>Status</label>
            <input value="<?= h(admin_status_label($editing['status'])) ?>" disabled>
        </div>
        <div class="field full">
            <label>Unit / Nomor Polisi</label>
            <div class="unit-lines" style="padding:10px 12px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc">
                <?php if (!$editingUnits): ?>
                <span class="muted">Belum ada unit.</span>
                <?php else: foreach ($editingUnits as $editingUnit): ?>
                <span><?= h($editingUnit['vehicle_name']) ?> · <b class="unit-plate"><?= h($editingUnit['plate_number']) ?></b></span>
                <?php endforeach; endif; ?>
            </div>
        </div>
        <div class="field">
            <label>Nilai Kontrak</label>
            <input value="<?= h(admin_rupiah($editing['total_amount'])) ?>" disabled>
        </div>
    </div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$editing['id'] ?>">
        <div class="field full">
            <label>Catatan</label>
            <textarea name="notes" rows="5" placeholder="Tambahkan catatan operasional, permintaan pelanggan, atau kondisi khusus..."><?= h($editing['notes'] ?? '') ?></textarea>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php')) ?>">Batal</a>
            <button class="btn btn-primary"><i data-lucide="save"></i> Simpan Catatan</button>
        </div>
    </form>
    <?php elseif (!$customers || !$vehicles || !$units): ?>
    <div class="alert alert-warning">Pastikan data pelanggan, model mobil, dan unit fisik sudah tersedia sebelum membuat pemesanan. Tambahkan unit melalui menu <b>Unit &amp; Plat</b>.</div>
    <?php else: ?>
    <form method="post" id="bookingForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= h($editing['id'] ?? '') ?>">
        <div class="form-grid">
            <div class="field">
                <label>Pelanggan *</label>
                <select name="customer_id" required>
                    <option value="">Pilih pelanggan</option>
                    <?php foreach ($customers as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"<?= admin_option($c['id'], $editing['customer_id'] ?? '') ?>><?= h($c['name'] . ' · ' . $c['phone']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Mulai Sewa *</label>
                <input type="datetime-local" name="start_at" id="startAt" required value="<?= h(isset($editing['start_at']) ? date('Y-m-d\TH:i', strtotime($editing['start_at'])) : '') ?>">
            </div>
            <div class="field">
                <label>Selesai Sewa *</label>
                <input type="datetime-local" name="end_at" id="endAt" required value="<?= h(isset($editing['end_at']) ? date('Y-m-d\TH:i', strtotime($editing['end_at'])) : '') ?>">
            </div>
            <div class="field">
                <label>Filter Model</label>
                <select id="modelFilter">
                    <option value="">Semua model</option>
                    <?php foreach ($pickerVehicles as $v): ?>
                    <option value="<?= (int)$v['id'] ?>"><?= h($v['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <small><?= $editingRequirements ? 'Hanya model yang tercantum pada penawaran.' : 'Gunakan filter untuk mempercepat pencarian unit.' ?></small>
            </div>
            <div class="field full">
                <label>Unit / Nomor Polisi * <span class="muted">(boleh lebih dari satu)</span></label>
                <?php if ($editingRequirements): ?>
                <div class="alert alert-info" style="margin-bottom:10px">
                    <i data-lucide="clipboard-list"></i>
                    Booking ini mengikuti penawaran: 
                    <?php foreach ($editingRequirements as $editingRequirementIndex => $editingRequirement): ?><?= $editingRequirementIndex > 0 ? ' · ' : '' ?><b><?= h($editingRequirement['vehicle_name']) ?> × <?= (int)$editingRequirement['quantity'] ?></b><?php endforeach; ?>.
                    Jumlah unit per model harus sama persis sebelum dikonfirmasi.
                </div>
                <?php if ($missingRequirementModels): ?>
                <div class="alert alert-warning" style="margin-bottom:10px">
                    Model berikut belum memiliki unit terdaftar:
                    <?php foreach ($missingRequirementModels as $missingRequirement): ?><b><?= h($missingRequirement['vehicle_name']) ?> × <?= (int)$missingRequirement['quantity'] ?></b> <?php endforeach; ?>
                    Tambahkan unit melalui menu <a href="<?= h(admin_url('vehicle-units.php')) ?>">Unit &amp; Plat</a>.
                </div>
                <?php endif; ?>
                <div style="margin-bottom:10px">
                    <button type="button" class="btn btn-primary btn-small" id="autoSelectUnits"><i data-lucide="wand-2"></i> Pilih unit tersedia sesuai penawaran</button>
                </div>
                <?php endif; ?>
                <div class="unit-picker" id="unitPicker">
                    <?php foreach ($pickerUnitsByVehicle as $vehicleId => $groupUnits):
                        $requiredQuantity = $editingRequirementByVehicle[(int)$vehicleId] ?? 0;
                    ?>
                    <div class="unit-group" data-vehicle="<?= (int)$vehicleId ?>">
                        <div class="unit-group-head">
                            <b><?= h($groupUnits[0]['vehicle_name']) ?></b>
                            <span class="muted"><?= count($groupUnits) ?> unit</span>
                            <?php if ($requiredQuantity > 0): ?>
                            <span class="badge badge-warning">Butuh <?= (int)$requiredQuantity ?> unit</span>
                            <?php endif; ?>
                            <button type="button" class="btn btn-secondary btn-small js-select-available">Pilih <?= $requiredQuantity > 0 ? (int)$requiredQuantity . ' tersedia' : 'semua tersedia' ?></button>
                        </div>
                        <?php foreach ($groupUnits as $u):
                            $busy = array_values(array_filter($unitBusy[(int)$u['id']] ?? [], function ($range) use ($editing) {
                                return !$editing || (int)($range['booking_id'] ?? 0) !== (int)$editing['id'];
                            }));
                        ?>
                        <label class="unit-option<?= in_array((int)$u['id'], $editingUnitIds, true) ? ' is-checked' : '' ?>" data-unit-row>
                            <input type="checkbox" name="vehicle_unit_ids[]" value="<?= (int)$u['id'] ?>"
                                data-vehicle="<?= (int)$u['vehicle_id'] ?>"
                                data-status="<?= h($u['status']) ?>"
                                data-price="<?= (int)$u['price'] ?>"
                                data-busy="<?= h(json_encode($busy)) ?>"
                                <?= in_array((int)$u['id'], $editingUnitIds, true) ? 'checked' : '' ?>>
                            <span class="unit-plate"><?= h($u['plate_number']) ?></span>
                            <span class="unit-meta"><?= h($u['status'] === 'tersedia' ? 'Tersedia' : admin_status_label($u['status'])) ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <small><?= $editingRequirements ? 'Centang unit dari model di atas sesuai jumlah pada penawaran. Unit yang bentrok pada jadwal otomatis tidak bisa dipilih.' : 'Centang satu atau beberapa unit, boleh dari model berbeda. Unit yang bentrok pada jadwal otomatis tidak bisa dipilih.' ?></small>
            </div>
            <div class="field">
                <label>Harga per Hari (Rp)</label>
                <input type="number" min="0" name="price_snapshot" id="priceSnapshot" value="<?= h($editing['price_snapshot'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Jumlah Hari</label>
                <input type="number" min="1" step="1" name="duration_units" placeholder="Otomatis dari tanggal" value="<?= h($editing['duration_units'] ?? '') ?>">
                <small>Terisi otomatis dari tanggal: 1 hari = 24 jam, kelebihan jam dibulatkan ke atas.</small>
            </div>
            <div class="field">
                <label>Diskon (Rp)</label>
                <input type="number" min="0" name="discount_amount" value="<?= h($editing['discount_amount'] ?? '0') ?>">
            </div>
            <div class="field">
                <label>Biaya Tambahan (Rp)</label>
                <input type="number" min="0" name="additional_amount" value="<?= h($editing['additional_amount'] ?? '0') ?>">
            </div>
            <div class="field">
                <label>Lokasi Pengambilan</label>
                <input name="pickup_location" value="<?= h($editing['pickup_location'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Lokasi Pengembalian</label>
                <input name="return_location" value="<?= h($editing['return_location'] ?? '') ?>">
            </div>
            <div class="field">
                <label>Status Pemesanan</label>
                <select name="status">
                    <?php foreach ([ 'menunggu_konfirmasi', 'dikonfirmasi', 'ditolak', 'dibatalkan' ] as $s): ?>
                    <option value="<?= h($s) ?>"<?= admin_option($s, $editing['status'] ?? 'menunggu_konfirmasi') ?>><?= h(admin_status_label($s)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field full">
                <label>Catatan</label>
                <textarea name="notes"><?= h($editing['notes'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('bookings.php')) ?>">Batal</a>
            <button class="btn btn-primary">Simpan Pemesanan</button>
        </div>
    </form>
    <script>
    (function () {
        var form = document.getElementById('bookingForm');
        var picker = document.getElementById('unitPicker');
        var filter = document.getElementById('modelFilter');
        var startInput = document.getElementById('startAt');
        var endInput = document.getElementById('endAt');
        var priceInput = document.getElementById('priceSnapshot');
        if (!form || !picker) return;

        var rows = Array.prototype.slice.call(picker.querySelectorAll('[data-unit-row]'));

        function pair(value) {
            var date = new Date(value);
            return isNaN(date.getTime()) ? null : date.getTime();
        }

        function refreshAvailability() {
            var start = startInput && startInput.value ? pair(startInput.value) : null;
            var end = endInput && endInput.value ? pair(endInput.value) : null;
            rows.forEach(function (row) {
                var checkbox = row.querySelector('input[type="checkbox"]');
                if (!checkbox) return;
                var status = checkbox.getAttribute('data-status') || 'tersedia';
                var reason = '';
                if (status === 'nonaktif') {
                    reason = 'Nonaktif';
                    row.classList.add('is-nonaktif');
                } else {
                    row.classList.remove('is-nonaktif');
                }

                var ranges = [];
                try { ranges = JSON.parse(checkbox.getAttribute('data-busy') || '[]'); } catch (e) { ranges = []; }
                var conflict = false;
                if (start && end) {
                    ranges.forEach(function (range) {
                        var rangeStart = pair(range.start);
                        var rangeEnd = pair(range.end);
                        if (rangeStart === null) return;
                        if (rangeEnd === null) rangeEnd = 8640000000000000;
                        if (start < rangeEnd && end > rangeStart) conflict = true;
                    });
                }

                if (!reason && status === 'perawatan') reason = 'Perawatan';
                if (!reason && conflict) reason = 'Bentrok';

                row.classList.toggle('is-busy', conflict);
                row.classList.toggle('is-disabled', reason !== '');
                checkbox.disabled = reason !== '';
                if (reason !== '' && checkbox.checked) checkbox.checked = false;

                var meta = row.querySelector('.unit-meta');
                if (meta) {
                    meta.textContent = reason !== '' ? reason : (status === 'tersedia' ? 'Tersedia' : status);
                }
            });
        }

        function applyFilter() {
            var vehicleId = filter ? filter.value : '';
            Array.prototype.forEach.call(picker.querySelectorAll('.unit-group'), function (group) {
                var match = vehicleId === '' || group.getAttribute('data-vehicle') === vehicleId;
                group.hidden = !match;
            });
        }

        picker.addEventListener('change', function (event) {
            var target = event.target;
            if (target && target.type === 'checkbox' && target.checked && priceInput && !priceInput.value) {
                var price = parseInt(target.getAttribute('data-price') || '0', 10);
                if (price > 0) priceInput.value = price;
            }
            refreshAvailability();
        });

        var requirementByVehicle = <?= json_encode((object)$editingRequirementByVehicle) ?>;
        var statusSelect = form.querySelector('select[name="status"]');

        function selectGroup(group, limit) {
            var checked = 0;
            var boxes = Array.prototype.slice.call(group.querySelectorAll('input[type="checkbox"]'));
            boxes.forEach(function (checkbox) {
                if (checkbox.disabled) {
                    if (checkbox.checked) checkbox.checked = false;
                    return;
                }
                if (!limit || checked < limit) {
                    checkbox.checked = true;
                    checked++;
                } else {
                    checkbox.checked = false;
                }
            });
            var first = group.querySelector('input[type="checkbox"]:checked');
            if (priceInput && !priceInput.value && first) {
                var price = parseInt(first.getAttribute('data-price') || '0', 10);
                if (price > 0) priceInput.value = price;
            }
        }

        picker.addEventListener('click', function (event) {
            var button = event.target.closest('.js-select-available');
            if (!button) return;
            var group = button.closest('.unit-group');
            if (!group) return;
            var vehicleId = group.getAttribute('data-vehicle') || '';
            var limit = parseInt(requirementByVehicle[vehicleId] || '0', 10);
            selectGroup(group, limit);
            refreshAvailability();
        });

        var autoSelectButton = document.getElementById('autoSelectUnits');
        if (autoSelectButton) {
            autoSelectButton.addEventListener('click', function () {
                Array.prototype.forEach.call(picker.querySelectorAll('.unit-group'), function (group) {
                    var vehicleId = group.getAttribute('data-vehicle') || '';
                    var limit = parseInt(requirementByVehicle[vehicleId] || '0', 10);
                    selectGroup(group, limit);
                });
                refreshAvailability();
            });
        }

        if (filter) filter.addEventListener('change', applyFilter);
        if (startInput) startInput.addEventListener('change', refreshAvailability);
        if (endInput) endInput.addEventListener('change', refreshAvailability);

        form.addEventListener('submit', function (event) {
            var checked = picker.querySelectorAll('input[type="checkbox"]:checked');
            if (!checked.length) {
                event.preventDefault();
                alert('Pilih minimal satu unit/plat kendaraan.');
                return;
            }
            var statusValue = statusSelect ? statusSelect.value : '';
            if (statusValue !== 'dikonfirmasi') return;

            var counts = {};
            Array.prototype.forEach.call(checked, function (checkbox) {
                var vehicleId = checkbox.getAttribute('data-vehicle') || '';
                counts[vehicleId] = (counts[vehicleId] || 0) + 1;
            });
            var problems = [];
            Object.keys(requirementByVehicle).forEach(function (vehicleId) {
                var required = parseInt(requirementByVehicle[vehicleId], 10);
                var selected = counts[vehicleId] || 0;
                if (selected !== required) {
                    problems.push(required + ' unit dibutuhkan, ' + selected + ' unit dipilih');
                }
            });
            if (problems.length) {
                event.preventDefault();
                alert('Jumlah unit belum sesuai penawaran:\n- ' + problems.join('\n- '));
            }
        });

        applyFilter();
        refreshAvailability();
    })();
    </script>
    <?php endif; ?>
</section>
<?php endif; ?>
<section class="card">
    <h3 class="card-title">Daftar Pemesanan</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode / Pelanggan</th>
                    <th>Kendaraan</th>
                    <th>Jadwal</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Operasional</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr>
                    <td colspan="7" class="empty-state">Belum ada pemesanan.</td>
                </tr>
                <?php else: foreach ($rows as $r):
                    $rowUnits = $bookingUnits[(int)$r['id']] ?? [];
                    $rowRequirements = $requirementsByBooking[(int)$r['id']] ?? [];
                    $rowUnitCount = count($rowUnits);
                    $startedCount = 0;
                    $returnedCount = 0;
                    $runningUnits = [];
                    foreach ($rowUnits as $rowUnit) {
                        if (!empty($rowUnit['transaction_id'])) $startedCount++;
                        if (in_array($rowUnit['transaction_status'], ['selesai', 'dikembalikan'], true)) $returnedCount++;
                        if ($rowUnit['transaction_status'] === 'berlangsung') $runningUnits[] = $rowUnit;
                    }
                ?>
                <tr>
                    <td><b><?= h($r['booking_code']) ?></b><br><?= h($r['customer_name']) ?><br><small class="muted"><?= h($r['phone']) ?></small><?php if (!empty($r['quotation_code'])): ?><br><a class="muted" style="font-size:10px" href="<?= h(admin_url('quotations.php?q=' . rawurlencode($r['quotation_code']))) ?>">Dari <?= h($r['quotation_code']) ?></a><?php endif; ?></td>
                    <td>
                        <?php if (!$rowUnits): ?>
                            <?php if ($rowRequirements): ?>
                            <div class="unit-lines">
                                <?php foreach ($rowRequirements as $rowRequirement): ?>
                                <span><?= h($rowRequirement['vehicle_name']) ?> <b>× <?= (int)$rowRequirement['quantity'] ?></b></span>
                                <?php endforeach; ?>
                            </div>
                            <small class="muted">Sesuai penawaran · unit belum dipilih</small>
                            <?php else: ?>
                            <span class="muted">Model belum dipilih</span><br><small class="muted">Unit belum dipilih</small>
                            <?php endif; ?>
                        <?php else: ?>
                        <div class="unit-lines">
                            <?php foreach ($rowUnits as $rowUnit): ?>
                            <span><?= h($rowUnit['vehicle_name']) ?><br><small><?= h($rowUnit['plate_number']) ?></small></span>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td><?= h(admin_date($r['start_at'], true)) ?><br><small class="muted">s/d <?= h(admin_date($r['end_at'], true)) ?></small></td>
                    <td><b><?= h(admin_rupiah($r['total_amount'])) ?></b></td>
                    <td><span class="badge badge-<?= h(admin_status_class($r['status'])) ?>"><?= h(admin_status_label($r['status'])) ?></span></td>
                    <td>
                        <?php if (!$rowUnitCount): ?>
                        <span class="muted">Belum ada unit</span>
                        <?php else: ?>
                        <small class="muted">Serah terima <?= $startedCount ?>/<?= $rowUnitCount ?> · Kembali <?= $returnedCount ?>/<?= $rowUnitCount ?></small>
                        <?php foreach ($runningUnits as $runningUnit): ?>
                        <div><span class="badge badge-warning">Berlangsung</span> <small><?= h($runningUnit['plate_number']) ?></small></div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="inline-form">
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('bookings.php?detail=' . (int)$r['id'])) ?>"><i data-lucide="eye"></i> Detail</a>
                            <?php if ($r['status'] === 'berlangsung'): ?>
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('bookings.php?edit=' . $r['id'])) ?>">Catatan</a>
                            <?php elseif ($r['status'] === 'selesai'): ?>
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('bookings.php?edit_completed=' . $r['id'])) ?>">Edit Catatan</a>
                            <?php else: ?>
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('bookings.php?edit=' . $r['id'])) ?>">Edit</a>
                            <?php endif; ?>
                            <?php if ($r['status'] === 'berlangsung' && $rowUnitCount - $startedCount > 0): ?>
                            <form method="post" onsubmit="return confirm('Lepas <?= (int)($rowUnitCount - $startedCount) ?> unit yang belum diserahkan pada <?= h($r['booking_code']) ?>?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="release_pending_units">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-secondary btn-small">Lepas <?= (int)($rowUnitCount - $startedCount) ?> Unit</button>
                            </form>
                            <?php endif; ?>
                            <?php if (($_SESSION['admin_role'] ?? '') === 'super_admin' && in_array($r['status'], ['selesai', 'dibatalkan', 'ditolak'], true)): ?>
                            <form method="post" onsubmit="return confirm('Hapus permanen pemesanan <?= h($r['booking_code']) ?>? Transaksi, pembayaran, foto, dan unit terkait akan ikut dihapus. Tindakan ini tidak dapat dibatalkan.')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_booking">
                                <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                <button class="btn btn-danger btn-small">Hapus</button>
                            </form>
                            <?php endif; ?>
                            <?php if ($r['status'] === 'menunggu_konfirmasi'): ?>
                                <?php if ($rowUnitCount): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="status">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <input type="hidden" name="status" value="dikonfirmasi">
                                    <button class="btn btn-success btn-small">Konfirmasi</button>
                                </form>
                                <?php else: ?>
                                <span class="badge badge-warning">Perlu unit</span>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if (in_array($r['status'], ['dikonfirmasi', 'berlangsung'], true) && $startedCount < $rowUnitCount): ?>
                            <a class="btn btn-primary btn-small" href="<?= h(admin_url('bookings.php?handover=' . (int)$r['id'])) ?>">Serah Terima (<?= $rowUnitCount - $startedCount ?> unit)</a>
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
