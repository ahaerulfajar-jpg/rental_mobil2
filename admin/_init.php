<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Pastikan session tersedia sebelum helper admin digunakan.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}
function admin_db() {
    return getDB();
}
function admin_flash($type, $message) {
    $_SESSION['admin_flash'] = [
        'type' => $type,
        'message' => $message
    ];
}
function admin_take_flash() {
    $flash = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $flash;
}
function admin_require_login() {
    if (empty($_SESSION['admin_id'])) {
        redirect(admin_url('login.php'));
    }

    $stmt = admin_db()->prepare('SELECT name, email, role, status FROM rental_admin_users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['admin_id']]);
    $user = $stmt->fetch();

    if (!$user || $user['status'] !== 'aktif') {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect(admin_url('login.php'));
    }

    // Sinkronkan role dan identitas agar perubahan akun langsung berlaku.
    $_SESSION['admin_name'] = $user['name'];
    $_SESSION['admin_email'] = $user['email'];
    $_SESSION['admin_role'] = $user['role'];

    // Bersihkan riwayat aktivitas lama (maksimal sekali sehari).
    admin_prune_activity_logs();
}
function admin_require_role($roles = []) {
    admin_require_login();
    if (!$roles) return;
    $role = $_SESSION['admin_role'] ?? 'admin';
    if ($role !== 'super_admin' && !in_array($role, $roles, true)) {
        http_response_code(403);
        exit('Anda tidak memiliki hak akses untuk halaman ini.');
    }
}
/**
 * Hapus riwayat aktivitas yang lebih lama dari 30 hari.
 * Log login/logout (module = auth) dikecualikan.
 * Berjalan otomatis maksimal sekali sehari, atau paksa dengan $force.
 *
 * @return int Jumlah baris yang dihapus.
 */
function admin_prune_activity_logs($force = false) {
    $retentionDays = 30;

    try {
        $pdo = admin_db();

        if (!$force) {
            $lastStmt = $pdo->prepare('SELECT setting_value FROM rental_settings WHERE setting_key = ? LIMIT 1');
            $lastStmt->execute(['activity_last_purge_at']);
            $lastValue = (string)$lastStmt->fetchColumn();
            if ($lastValue !== '') {
                // Gunakan tanggal server database agar konsisten dengan created_at.
                $today = (string)$pdo->query('SELECT CURDATE()')->fetchColumn();
                if (substr($lastValue, 0, 10) === $today) {
                    return 0;
                }
            }
        }

        $days = (int)$retentionDays;
        $delete = $pdo->prepare("DELETE FROM rental_activity_logs
            WHERE created_at < DATE_SUB(NOW(), INTERVAL $days DAY)
              AND (module IS NULL OR module <> ?)");
        $delete->execute(['auth']);
        $deleted = $delete->rowCount();

        $save = $pdo->prepare('INSERT INTO rental_settings(setting_key,setting_value) VALUES(?,NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        $save->execute(['activity_last_purge_at']);

        if ($deleted > 0) {
            admin_log('purge', 'activity', null, null, [
                'deleted' => $deleted,
                'retention_days' => $days,
                'excluded_module' => 'auth'
            ]);
        }

        return $deleted;
    } catch (Throwable $e) {
        error_log('Prune activity log gagal: ' . $e->getMessage());
        return 0;
    }
}

function admin_log($action, $module, $recordId = null, $oldValues = null, $newValues = null) {
    try {
        $stmt = admin_db()->prepare("INSERT INTO rental_activity_logs (user_id, action, module, record_id, old_values, new_values, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $_SESSION['admin_id'] ?? null,
            $action,
            $module,
            $recordId,
            $oldValues === null ? null : json_encode($oldValues, JSON_UNESCAPED_UNICODE),
            $newValues === null ? null : json_encode($newValues, JSON_UNESCAPED_UNICODE),
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (Throwable $e) {
        error_log('Activity log gagal: ' . $e->getMessage());
    }
}
function admin_code($prefix) {
    return $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}
function admin_rupiah($amount) {
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}
function admin_date($value, $withTime = false) {
    if (!$value) return '-';
    $time = strtotime($value);
    if (!$time) return h($value);
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $time);
}
function admin_upload_file($file, $folder, $maxSize = 5242880) {
    if (!is_array($file) || !isset($file['error'])) {
        throw new RuntimeException('Data upload tidak valid.');
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload file gagal.');
    }

    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('File upload tidak valid.');
    }

    $fileSize = (int)($file['size'] ?? 0);
    $maxSize = max(1, (int)$maxSize);

    if ($fileSize <= 0 || $fileSize > $maxSize) {
        $maxSizeMb = number_format($maxSize / 1048576, 1, ',', '.');
        throw new RuntimeException('Ukuran file harus lebih dari 0 dan maksimal ' . $maxSizeMb . ' MB.');
    }

    if (!preg_match('/^[a-zA-Z0-9_-]+$/', (string)$folder)) {
        throw new RuntimeException('Lokasi penyimpanan upload tidak valid.');
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!class_exists('finfo')) {
        throw new RuntimeException('Ekstensi Fileinfo belum tersedia pada server.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $imageInfo = @getimagesize($file['tmp_name']);

    if (
        !isset($allowed[$mime]) ||
        $imageInfo === false ||
        ($imageInfo['mime'] ?? '') !== $mime
    ) {
        throw new RuntimeException('Format gambar harus JPG, PNG, atau WEBP yang valid.');
    }

    $directory = __DIR__ . '/../assets/uploads/' . $folder . '/';

    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Folder upload tidak dapat dibuat.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $destination = $directory . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('File tidak dapat disimpan.');
    }

    return 'assets/uploads/' . $folder . '/' . $filename;
}

function admin_upload($field, $folder, $maxSize = 5242880) {
    if (!isset($_FILES[$field])) {
        return null;
    }
    return admin_upload_file($_FILES[$field], $folder, $maxSize);
}

/**
 * Unggah banyak file dari satu input (name="field[]" multiple).
 * Mengembalikan daftar ['path' => path relatif, 'name' => nama asli file].
 */
function admin_upload_files($field, $folder, $maxSize = 5242880, $maxFiles = 10) {
    if (empty($_FILES[$field]) || !isset($_FILES[$field]['name'])) {
        return [];
    }

    $files = $_FILES[$field];
    $uploads = [];

    if (is_array($files['name'])) {
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            if (count($uploads) >= $maxFiles) break;
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            $uploads[] = [
                'path' => admin_upload_file([
                    'name' => $files['name'][$i],
                    'type' => $files['type'][$i] ?? '',
                    'tmp_name' => $files['tmp_name'][$i] ?? '',
                    'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$i] ?? 0
                ], $folder, $maxSize),
                'name' => (string)$files['name'][$i]
            ];
        }
        return $uploads;
    }

    if (($files['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $uploads[] = [
            'path' => admin_upload_file($files, $folder, $maxSize),
            'name' => (string)$files['name']
        ];
    }
    return $uploads;
}

function admin_delete_upload($relativePath) {
    $relativePath = str_replace('\\', '/', trim((string)$relativePath));
    if (!$relativePath || strpos($relativePath, 'assets/uploads/') !== 0) return;

    $base = realpath(__DIR__ . '/../assets/uploads');
    $target = realpath(__DIR__ . '/../' . $relativePath);
    if ($base && $target && strpos($target, $base . DIRECTORY_SEPARATOR) === 0 && is_file($target)) {
        @unlink($target);
    }
}
function admin_status_label($status) {
    $map = [
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        'tersedia' => 'Tersedia',
        'perawatan' => 'Perawatan',
        'baru' => 'Baru',
        'diproses' => 'Diproses',
        'menunggu_jawaban' => 'Menunggu Jawaban',
        'berhasil' => 'Berhasil',
        'tidak_jadi' => 'Tidak Jadi',
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
        'berlangsung' => 'Berlangsung',
        'dikembalikan' => 'Dikembalikan',
        'selesai' => 'Selesai',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'terverifikasi' => 'Terverifikasi',
        'dijadwalkan' => 'Dijadwalkan',
        'proses' => 'Dalam Proses'
    ];
    return $map[$status] ?? ucwords(str_replace('_', ' ', (string)$status));
}
function admin_status_class($status) {
    $success = [
        'aktif',
        'terbit',
        'tersedia',
        'berhasil',
        'dikonfirmasi',
        'terverifikasi',
        'selesai'
    ];
    $warning = [
        'baru',
        'draf',
        'diproses',
        'menunggu_jawaban',
        'menunggu_konfirmasi',
        'menunggu_verifikasi',
        'dijadwalkan',
        'proses',
        'berlangsung',
        'perawatan'
    ];
    $danger = [
        'nonaktif',
        'tidak_jadi',
        'ditolak',
        'dibatalkan'
    ];
    if (in_array($status, $success, true)) return 'success';
    if (in_array($status, $warning, true)) return 'warning';
    if (in_array($status, $danger, true)) return 'danger';
    return 'muted';
}
function admin_option($value, $current) {
    return (string)$value === (string)$current ? ' selected' : '';
}
/**
 * Menyiapkan tabel unit fisik kendaraan, kolom relasi pada booking/perawatan,
 * dan mengisi satu unit awal untuk setiap model yang belum memiliki unit.
 * Dibuat otomatis agar perubahan skema tidak memerlukan migrasi manual.
 */
function admin_ensure_vehicle_units_schema() {
    static $done = false;
    if ($done) return;
    $done = true;

    $pdo = admin_db();

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS rental_vehicle_units (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            vehicle_id BIGINT UNSIGNED NOT NULL,
            unit_code VARCHAR(40) NOT NULL,
            plate_number VARCHAR(20) NOT NULL,
            chassis_number VARCHAR(60) DEFAULT NULL,
            engine_number VARCHAR(60) DEFAULT NULL,
            color VARCHAR(60) DEFAULT NULL,
            production_year SMALLINT UNSIGNED DEFAULT NULL,
            status ENUM('tersedia','perawatan','nonaktif') NOT NULL DEFAULT 'tersedia',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_unit_code (unit_code),
            UNIQUE KEY uniq_unit_plate (plate_number),
            UNIQUE KEY uniq_unit_chassis (chassis_number),
            UNIQUE KEY uniq_unit_engine (engine_number),
            KEY idx_unit_vehicle_status (vehicle_id, status),
            CONSTRAINT fk_unit_vehicle FOREIGN KEY (vehicle_id) REFERENCES rental_vehicles (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan tabel unit kendaraan: ' . $e->getMessage());
        return;
    }

    // Penghubung booking <-> unit: satu booking boleh memakai banyak unit.
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS rental_booking_units (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id BIGINT UNSIGNED NOT NULL,
            vehicle_id BIGINT UNSIGNED NOT NULL,
            vehicle_unit_id BIGINT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_booking_unit (booking_id, vehicle_unit_id),
            KEY idx_booking_units_booking (booking_id),
            KEY idx_booking_units_unit (vehicle_unit_id),
            KEY idx_booking_units_vehicle (vehicle_id),
            CONSTRAINT fk_booking_units_booking FOREIGN KEY (booking_id) REFERENCES rental_bookings (id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_booking_units_vehicle FOREIGN KEY (vehicle_id) REFERENCES rental_vehicles (id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_booking_units_unit FOREIGN KEY (vehicle_unit_id) REFERENCES rental_vehicle_units (id) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan tabel rental_booking_units: ' . $e->getMessage());
    }

    // Kebutuhan model/unit yang berasal dari penawaran yang disetujui.
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS rental_booking_unit_requirements (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            booking_id BIGINT UNSIGNED NOT NULL,
            vehicle_id BIGINT UNSIGNED NOT NULL,
            quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_requirement_booking_vehicle (booking_id, vehicle_id),
            KEY idx_requirement_booking (booking_id),
            KEY idx_requirement_vehicle (vehicle_id),
            CONSTRAINT fk_requirement_booking FOREIGN KEY (booking_id) REFERENCES rental_bookings (id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_requirement_vehicle FOREIGN KEY (vehicle_id) REFERENCES rental_vehicles (id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan requirement unit booking: ' . $e->getMessage());
    }

    // Foto bukti serah terima / pengembalian / kerusakan per unit.
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS rental_transaction_photos (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            transaction_id BIGINT UNSIGNED NOT NULL,
            phase ENUM('serah_terima','pengembalian','kerusakan') NOT NULL DEFAULT 'pengembalian',
            file_path VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) DEFAULT NULL,
            caption VARCHAR(255) DEFAULT NULL,
            uploaded_by BIGINT UNSIGNED DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_photo_transaction (transaction_id),
            KEY idx_photo_phase (phase),
            CONSTRAINT fk_photo_transaction FOREIGN KEY (transaction_id) REFERENCES rental_transactions (id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_photo_admin FOREIGN KEY (uploaded_by) REFERENCES rental_admin_users (id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan foto transaksi: ' . $e->getMessage());
    }

    // Transaksi rental dicatat per unit sehingga serah terima/pengembalian
    // bisa berbeda waktu untuk setiap mobil dalam satu booking.
    try {
        $check = $pdo->prepare("SHOW COLUMNS FROM `rental_transactions` LIKE 'vehicle_unit_id'");
        $check->execute();
        if (!$check->fetch()) {
            $pdo->exec('ALTER TABLE `rental_transactions` ADD COLUMN vehicle_unit_id BIGINT UNSIGNED NULL AFTER booking_id');
            $pdo->exec('ALTER TABLE `rental_transactions` ADD KEY idx_transaction_unit (vehicle_unit_id)');
            try {
                $pdo->exec('ALTER TABLE `rental_transactions` ADD CONSTRAINT fk_transaction_unit FOREIGN KEY (vehicle_unit_id) REFERENCES rental_vehicle_units (id) ON DELETE SET NULL ON UPDATE CASCADE');
            } catch (Throwable $e) {
                error_log('Gagal menambah foreign key unit pada rental_transactions: ' . $e->getMessage());
            }
        }

        $indexes = $pdo->query("SHOW INDEX FROM `rental_transactions` WHERE Key_name IN ('booking_id','uniq_transaction_booking_unit','idx_transaction_booking')")->fetchAll();
        $names = array_column($indexes, 'Key_name');
        if (!in_array('uniq_transaction_booking_unit', $names, true)) {
            $pdo->exec('ALTER TABLE `rental_transactions` ADD UNIQUE KEY uniq_transaction_booking_unit (booking_id, vehicle_unit_id)');
        }
        if (!in_array('idx_transaction_booking', $names, true)) {
            $pdo->exec('ALTER TABLE `rental_transactions` ADD KEY idx_transaction_booking (booking_id)');
        }
        if (in_array('booking_id', $names, true)) {
            $pdo->exec('ALTER TABLE `rental_transactions` DROP INDEX booking_id');
        }
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan transaksi multi-unit: ' . $e->getMessage());
    }

    // Status booking "berlangsung" dipakai sejak unit pertama diserahterimakan.
    try {
        $column = $pdo->query("SHOW COLUMNS FROM `rental_bookings` LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
        $type = strtolower((string)($column['Type'] ?? $column['type'] ?? ''));
        if ($type !== '' && strpos($type, "'berlangsung'") === false) {
            $pdo->exec("ALTER TABLE `rental_bookings` MODIFY `status` ENUM('menunggu_konfirmasi','dikonfirmasi','berlangsung','ditolak','dibatalkan','selesai') NOT NULL DEFAULT 'menunggu_konfirmasi'");
        }
    } catch (Throwable $e) {
        error_log('Gagal menyiapkan status booking berlangsung: ' . $e->getMessage());
    }

    // Data lama: booking yang unitnya sudah berjalan wajib berstatus berlangsung.
    try {
        $pdo->exec("UPDATE rental_bookings b
            JOIN rental_transactions t ON t.booking_id = b.id
            SET b.status = 'berlangsung'
            WHERE t.status = 'berlangsung'
              AND b.status IN ('menunggu_konfirmasi','dikonfirmasi')");
    } catch (Throwable $e) {
        error_log('Gagal menyinkronkan status booking berlangsung: ' . $e->getMessage());
    }

    $relations = [
        'rental_bookings' => 'booking',
        'rental_maintenance' => 'maintenance'
    ];
    foreach ($relations as $table => $prefix) {
        try {
            $check = $pdo->prepare('SHOW COLUMNS FROM `' . $table . "` LIKE 'vehicle_unit_id'");
            $check->execute();
            if ($check->fetch()) continue;

            $pdo->exec('ALTER TABLE `' . $table . '` ADD COLUMN vehicle_unit_id BIGINT UNSIGNED NULL AFTER vehicle_id');
            $pdo->exec('ALTER TABLE `' . $table . '` ADD KEY idx_' . $prefix . '_unit (vehicle_unit_id)');
            try {
                $pdo->exec('ALTER TABLE `' . $table . '` ADD CONSTRAINT fk_' . $prefix . '_unit FOREIGN KEY (vehicle_unit_id) REFERENCES rental_vehicle_units (id) ON DELETE SET NULL ON UPDATE CASCADE');
            } catch (Throwable $e) {
                error_log('Gagal menambah foreign key unit pada ' . $table . ': ' . $e->getMessage());
            }
        } catch (Throwable $e) {
            error_log('Gagal menambah kolom unit pada ' . $table . ': ' . $e->getMessage());
        }
    }

    // Lengkapi data lama: booking yang sudah punya unit tunggal dipindahkan
    // ke tabel penghubung agar tetap tampil sebagai booking multi-unit.
    try {
        $pending = (int)$pdo->query("SELECT COUNT(*) FROM rental_bookings b
            LEFT JOIN rental_booking_units bu ON bu.booking_id = b.id AND bu.vehicle_unit_id = b.vehicle_unit_id
            WHERE b.vehicle_unit_id IS NOT NULL AND b.vehicle_id IS NOT NULL AND bu.id IS NULL")->fetchColumn();
        if ($pending > 0) {
            $pdo->exec("INSERT IGNORE INTO rental_booking_units (booking_id, vehicle_id, vehicle_unit_id)
                SELECT b.id, b.vehicle_id, b.vehicle_unit_id FROM rental_bookings b
                WHERE b.vehicle_unit_id IS NOT NULL AND b.vehicle_id IS NOT NULL");
            $pdo->exec("UPDATE rental_transactions t
                JOIN rental_bookings b ON b.id = t.booking_id
                SET t.vehicle_unit_id = b.vehicle_unit_id
                WHERE t.vehicle_unit_id IS NULL AND b.vehicle_unit_id IS NOT NULL");
        }
    } catch (Throwable $e) {
        error_log('Gagal melengkapi data unit booking lama: ' . $e->getMessage());
    }

    try {
        $vehicles = $pdo->query("SELECT v.* FROM rental_vehicles v LEFT JOIN rental_vehicle_units u ON u.vehicle_id = v.id WHERE u.id IS NULL ORDER BY v.id")->fetchAll();
        $insert = $pdo->prepare('INSERT INTO rental_vehicle_units (vehicle_id, unit_code, plate_number, chassis_number, engine_number, color, production_year, status) VALUES (?,?,?,?,?,?,?,?)');
        foreach ($vehicles as $vehicle) {
            $plate = trim((string)($vehicle['plate_number'] ?? ''));
            if ($plate === '') $plate = 'BELUM-' . str_pad((string)$vehicle['id'], 3, '0', STR_PAD_LEFT);
            $code = admin_unique_unit_code(($vehicle['code'] ?: ('UNIT-' . $vehicle['id'])) . '-U1');
            $status = in_array($vehicle['operational_status'], ['tersedia', 'perawatan', 'nonaktif'], true) ? $vehicle['operational_status'] : 'tersedia';

            try {
                $insert->execute([
                    (int)$vehicle['id'],
                    $code,
                    admin_unique_unit_plate($plate),
                    null,
                    null,
                    trim((string)($vehicle['color'] ?? '')) ?: null,
                    (int)($vehicle['production_year'] ?? 0) ?: null,
                    $status
                ]);
            } catch (Throwable $e) {
                error_log('Gagal mengisi unit awal kendaraan #' . $vehicle['id'] . ': ' . $e->getMessage());
            }
        }
    } catch (Throwable $e) {
        error_log('Gagal mengisi unit awal kendaraan: ' . $e->getMessage());
    }
}

function admin_unique_unit_plate($plate) {
    $base = trim((string)$plate) ?: 'BELUM';
    $base = substr($base, 0, 20);
    $candidate = $base;
    $i = 1;
    $pdo = admin_db();
    $check = $pdo->prepare('SELECT COUNT(*) FROM rental_vehicle_units WHERE plate_number = ?');

    while (true) {
        $check->execute([$candidate]);
        if ((int)$check->fetchColumn() === 0) return $candidate;
        $suffix = '-' . $i;
        $candidate = substr($base, 0, max(1, 20 - strlen($suffix))) . $suffix;
        $i++;
    }
}

function admin_unique_unit_code($code) {
    $base = strtoupper(trim((string)$code));
    $base = preg_replace('/[^A-Z0-9._-]+/', '-', $base);
    $base = trim($base, '-_') ?: 'UNIT';
    $base = substr($base, 0, 40);
    $candidate = $base;
    $i = 1;
    $pdo = admin_db();
    $check = $pdo->prepare('SELECT COUNT(*) FROM rental_vehicle_units WHERE unit_code = ?');

    while (true) {
        $check->execute([$candidate]);
        if ((int)$check->fetchColumn() === 0) return $candidate;
        $suffix = '-' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
        $candidate = substr($base, 0, max(1, 40 - strlen($suffix))) . $suffix;
        $i++;
    }
}

function admin_next_unit_code($vehicleId) {
    $vehicleId = (int)$vehicleId;
    $pdo = admin_db();
    $q = $pdo->prepare('SELECT code FROM rental_vehicles WHERE id = ?');
    $q->execute([$vehicleId]);
    $vehicleCode = (string)$q->fetchColumn();
    $base = strtoupper($vehicleCode ?: ('UNIT-' . $vehicleId));

    $q = $pdo->prepare('SELECT unit_code FROM rental_vehicle_units WHERE vehicle_id = ?');
    $q->execute([$vehicleId]);
    $max = 0;
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $existing) {
        if (preg_match('/-U(\d+)$/', (string)$existing, $match)) {
            $max = max($max, (int)$match[1]);
        }
    }

    return admin_unique_unit_code($base . '-U' . str_pad((string)($max + 1), 2, '0', STR_PAD_LEFT));
}

function admin_vehicle_unit($unitId) {
    $stmt = admin_db()->prepare('SELECT u.*, v.name AS vehicle_name, v.code AS vehicle_code, v.price, v.period_hours, v.status AS vehicle_status FROM rental_vehicle_units u JOIN rental_vehicles v ON v.id = u.vehicle_id WHERE u.id = ? LIMIT 1');
    $stmt->execute([(int)$unitId]);
    return $stmt->fetch();
}

function admin_vehicle_units($vehicleId = 0, $includeInactive = true) {
    $sql = 'SELECT u.*, v.name AS vehicle_name, v.code AS vehicle_code, v.price, v.period_hours FROM rental_vehicle_units u JOIN rental_vehicles v ON v.id = u.vehicle_id WHERE 1=1';
    $params = [];
    if ((int)$vehicleId > 0) {
        $sql .= ' AND u.vehicle_id = ?';
        $params[] = (int)$vehicleId;
    }
    if (!$includeInactive) {
        $sql .= " AND u.status <> 'nonaktif'";
    }
    $sql .= ' ORDER BY v.name ASC, u.plate_number ASC';
    $stmt = admin_db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Daftar unit yang ditugaskan pada satu booking beserta status transaksinya.
 */
function admin_booking_units($bookingId) {
    $bookingId = (int)$bookingId;
    if ($bookingId <= 0) return [];

    $stmt = admin_db()->prepare("SELECT bu.id AS booking_unit_id, bu.booking_id, bu.vehicle_id, bu.vehicle_unit_id,
            v.name AS vehicle_name, v.price, v.period_hours,
            u.plate_number, u.unit_code, u.status AS unit_status,
            t.id AS transaction_id, t.status AS transaction_status,
            t.contract_number, t.actual_start_at, t.actual_end_at,
            t.odometer_start, t.odometer_end, t.fuel_start, t.fuel_end,
            t.handover_notes, t.return_notes, t.late_fee, t.damage_fee
        FROM rental_booking_units bu
        JOIN rental_vehicles v ON v.id = bu.vehicle_id
        JOIN rental_vehicle_units u ON u.id = bu.vehicle_unit_id
        LEFT JOIN rental_transactions t ON t.booking_id = bu.booking_id AND t.vehicle_unit_id = bu.vehicle_unit_id
        WHERE bu.booking_id = ?
        ORDER BY v.name ASC, u.plate_number ASC");
    $stmt->execute([$bookingId]);
    return $stmt->fetchAll();
}

/**
 * Ambil unit untuk banyak booking sekaligus, dikelompokkan per booking_id.
 */
function admin_booking_units_grouped(array $bookingIds) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $bookingIds))));
    if (!$ids) return [];

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = admin_db()->prepare("SELECT bu.booking_id, bu.vehicle_id, bu.vehicle_unit_id,
            v.name AS vehicle_name, u.plate_number,
            t.id AS transaction_id, t.status AS transaction_status
        FROM rental_booking_units bu
        JOIN rental_vehicles v ON v.id = bu.vehicle_id
        JOIN rental_vehicle_units u ON u.id = bu.vehicle_unit_id
        LEFT JOIN rental_transactions t ON t.booking_id = bu.booking_id AND t.vehicle_unit_id = bu.vehicle_unit_id
        WHERE bu.booking_id IN ($in)
        ORDER BY v.name ASC, u.plate_number ASC");
    $stmt->execute($ids);

    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $grouped[(int)$row['booking_id']][] = $row;
    }
    return $grouped;
}

/**
 * Kebutuhan model/unit dari penawaran yang disetujui, urut berdasarkan model.
 */
function admin_booking_requirements($bookingId) {
    $bookingId = (int)$bookingId;
    if ($bookingId <= 0) return [];

    $stmt = admin_db()->prepare("SELECT r.booking_id, r.vehicle_id, r.quantity, v.name AS vehicle_name
        FROM rental_booking_unit_requirements r
        JOIN rental_vehicles v ON v.id = r.vehicle_id
        WHERE r.booking_id = ?
        ORDER BY v.name ASC");
    $stmt->execute([$bookingId]);
    return $stmt->fetchAll();
}

/**
 * Ambil requirement untuk banyak booking sekaligus, dikelompokkan per booking_id.
 */
function admin_booking_requirements_grouped(array $bookingIds) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $bookingIds))));
    if (!$ids) return [];

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = admin_db()->prepare("SELECT r.booking_id, r.vehicle_id, r.quantity, v.name AS vehicle_name
        FROM rental_booking_unit_requirements r
        JOIN rental_vehicles v ON v.id = r.vehicle_id
        WHERE r.booking_id IN ($in)
        ORDER BY v.name ASC");
    $stmt->execute($ids);

    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $grouped[(int)$row['booking_id']][] = $row;
    }
    return $grouped;
}

/**
 * Periksa kesesuaian unit yang dipilih terhadap kebutuhan model dari penawaran.
 *
 * @param int   $bookingId
 * @param array $countsByVehicle [vehicle_id => jumlah unit]
 * @param array $vehicleNames    [vehicle_id => nama model] (untuk pesan)
 * @param bool  $requireExact    true = jumlah per model harus sama persis
 * @return string|null Pesan kesalahan, atau null jika sesuai.
 */
function admin_booking_requirement_error($bookingId, array $countsByVehicle, array $vehicleNames = [], $requireExact = true) {
    $requirements = admin_booking_requirements((int)$bookingId);
    if (!$requirements) return null;

    $required = [];
    foreach ($requirements as $requirement) {
        $required[(int)$requirement['vehicle_id']] = [
            'quantity' => max(1, (int)$requirement['quantity']),
            'name' => (string)$requirement['vehicle_name']
        ];
    }

    foreach ($countsByVehicle as $vehicleId => $count) {
        $vehicleId = (int)$vehicleId;
        if ((int)$count > 0 && !isset($required[$vehicleId])) {
            $name = $vehicleNames[$vehicleId] ?? ('model #' . $vehicleId);
            return 'Model ' . $name . ' tidak termasuk dalam penawaran yang disetujui. Pilih unit dari model yang tercantum pada penawaran.';
        }
    }

    if (!$requireExact) return null;

    foreach ($required as $vehicleId => $requirement) {
        $selected = (int)($countsByVehicle[$vehicleId] ?? 0);
        if ($selected < $requirement['quantity']) {
            return 'Unit ' . $requirement['name'] . ' kurang: penawaran membutuhkan ' . $requirement['quantity']
                . ' unit, hanya ' . $selected . ' unit yang dipilih/tersedia.';
        }
        if ($selected > $requirement['quantity']) {
            return 'Unit ' . $requirement['name'] . ' melebihi penawaran: maksimal ' . $requirement['quantity']
                . ' unit, dipilih ' . $selected . ' unit.';
        }
    }

    return null;
}

/**
 * Foto bukti milik satu transaksi rental.
 */
function admin_transaction_photos($transactionId) {
    $transactionId = (int)$transactionId;
    if ($transactionId <= 0) return [];

    $stmt = admin_db()->prepare("SELECT id, transaction_id, phase, file_path, original_name, caption, created_at
        FROM rental_transaction_photos
        WHERE transaction_id = ?
        ORDER BY id ASC");
    $stmt->execute([$transactionId]);
    return $stmt->fetchAll();
}

/**
 * Foto bukti untuk banyak transaksi sekaligus, dikelompokkan per transaction_id.
 */
function admin_transaction_photos_grouped(array $transactionIds) {
    $ids = array_values(array_unique(array_filter(array_map('intval', $transactionIds))));
    if (!$ids) return [];

    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = admin_db()->prepare("SELECT id, transaction_id, phase, file_path, original_name, caption, created_at
        FROM rental_transaction_photos
        WHERE transaction_id IN ($in)
        ORDER BY id ASC");
    $stmt->execute($ids);

    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $grouped[(int)$row['transaction_id']][] = $row;
    }
    return $grouped;
}

/**
 * Menyelaraskan kolom unit lama pada rental_bookings dengan unit pertama.
 * Kolom lama dipertahankan agar query/dokumen lama tetap berfungsi.
 */
function admin_sync_booking_primary_unit($bookingId) {
    $bookingId = (int)$bookingId;
    if ($bookingId <= 0) return;

    $pdo = admin_db();
    $q = $pdo->prepare('SELECT vehicle_id, vehicle_unit_id FROM rental_booking_units WHERE booking_id = ? ORDER BY id ASC LIMIT 1');
    $q->execute([$bookingId]);
    $first = $q->fetch();
    $pdo->prepare('UPDATE rental_bookings SET vehicle_id = ?, vehicle_unit_id = ? WHERE id = ?')->execute([
        $first ? (int)$first['vehicle_id'] : null,
        $first ? (int)$first['vehicle_unit_id'] : null,
        $bookingId
    ]);
}

function admin_unit_counts() {
    $counts = [];
    $rows = admin_db()->query("SELECT vehicle_id, COUNT(*) AS total, COALESCE(SUM(status='tersedia'),0) AS available, COALESCE(SUM(status='perawatan'),0) AS maintenance, COALESCE(SUM(status='nonaktif'),0) AS inactive FROM rental_vehicle_units GROUP BY vehicle_id")->fetchAll();
    foreach ($rows as $row) {
        $counts[(int)$row['vehicle_id']] = $row;
    }
    return $counts;
}

/**
 * Status operasional model dihitung dari status seluruh unit fisiknya:
 * tersedia bila ada unit siap, perawatan bila semua unit nonaktif sementara
 * sedang diservis, dan nonaktif bila seluruh unit dinonaktifkan.
 */
function admin_sync_vehicle_operational_status($vehicleId) {
    $vehicleId = (int)$vehicleId;
    if ($vehicleId <= 0) return;

    $pdo = admin_db();
    $stmt = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(status='tersedia'),0) AS available, COALESCE(SUM(status='perawatan'),0) AS maintenance FROM rental_vehicle_units WHERE vehicle_id = ?");
    $stmt->execute([$vehicleId]);
    $counts = $stmt->fetch();
    if (!$counts || (int)$counts['total'] === 0) return;

    if ((int)$counts['available'] > 0) {
        $status = 'tersedia';
    } elseif ((int)$counts['maintenance'] > 0) {
        $status = 'perawatan';
    } else {
        $status = 'nonaktif';
    }

    $pdo->prepare("UPDATE rental_vehicles SET operational_status = ? WHERE id = ? AND operational_status <> ?")->execute([$status, $vehicleId, $status]);
}

/**
 * Menyelaraskan status satu unit dengan catatan perawatan aktifnya.
 */
function admin_sync_unit_maintenance($unitId) {
    $unitId = (int)$unitId;
    if ($unitId <= 0) return;

    $pdo = admin_db();
    $q = $pdo->prepare('SELECT vehicle_id FROM rental_vehicle_units WHERE id = ?');
    $q->execute([$unitId]);
    $vehicleId = (int)$q->fetchColumn();
    if (!$vehicleId) return;

    $q = $pdo->prepare("SELECT COUNT(*) FROM rental_maintenance WHERE vehicle_unit_id = ? AND status IN ('dijadwalkan','proses')");
    $q->execute([$unitId]);
    $activeMaintenance = (int)$q->fetchColumn();

    if ($activeMaintenance > 0) {
        $pdo->prepare("UPDATE rental_vehicle_units SET status = 'perawatan' WHERE id = ? AND status <> 'nonaktif'")->execute([$unitId]);
    } else {
        $pdo->prepare("UPDATE rental_vehicle_units SET status = 'tersedia' WHERE id = ? AND status = 'perawatan'")->execute([$unitId]);
    }

    admin_sync_vehicle_operational_status($vehicleId);
}

/**
 * Unit yang baru dikembalikan langsung dilepas agar bisa dipakai lagi.
 * Perawatan aktif tetap diprioritaskan; selain itu status menjadi tersedia.
 */
function admin_release_returned_unit($unitId) {
    $unitId = (int)$unitId;
    if ($unitId <= 0) return;

    $pdo = admin_db();
    $q = $pdo->prepare('SELECT vehicle_id FROM rental_vehicle_units WHERE id = ?');
    $q->execute([$unitId]);
    $vehicleId = (int)$q->fetchColumn();
    if (!$vehicleId) return;

    $q = $pdo->prepare("SELECT COUNT(*) FROM rental_maintenance WHERE vehicle_unit_id = ? AND status IN ('dijadwalkan','proses')");
    $q->execute([$unitId]);
    $status = (int)$q->fetchColumn() > 0 ? 'perawatan' : 'tersedia';

    $pdo->prepare('UPDATE rental_vehicle_units SET status = ? WHERE id = ?')->execute([$status, $unitId]);
    admin_sync_vehicle_operational_status($vehicleId);
}

/**
 * Kompatibilitas: menyelaraskan seluruh unit milik satu model.
 */
function admin_sync_vehicle_maintenance($vehicleId) {
    $vehicleId = (int)$vehicleId;
    if ($vehicleId <= 0) return;

    $pdo = admin_db();
    $q = $pdo->prepare('SELECT id FROM rental_vehicle_units WHERE vehicle_id = ?');
    $q->execute([$vehicleId]);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $unitId) {
        admin_sync_unit_maintenance((int)$unitId);
    }
    admin_sync_vehicle_operational_status($vehicleId);
}

/**
 * Unit dianggap tersedia bila aktif, berstatus tersedia, tidak punya booking
 * terkonfirmasi yang bentrok, dan tidak sedang dalam perawatan aktif.
 */
function admin_check_vehicle_unit_availability($unitId, $startAt, $endAt, $excludeBookingId = null) {
    $startTimestamp = strtotime((string)$startAt);
    $endTimestamp = strtotime((string)$endAt);

    if (
        (int)$unitId <= 0 ||
        $startTimestamp === false ||
        $endTimestamp === false ||
        $endTimestamp <= $startTimestamp
    ) {
        return false;
    }

    $pdo = admin_db();
    $unitStatus = $pdo->prepare('SELECT u.status AS unit_status, v.status AS vehicle_status FROM rental_vehicle_units u JOIN rental_vehicles v ON v.id = u.vehicle_id WHERE u.id = ?');
    $unitStatus->execute([(int)$unitId]);
    $unitState = $unitStatus->fetch();
    if (!$unitState || $unitState['unit_status'] !== 'tersedia' || $unitState['vehicle_status'] !== 'aktif') return false;

    // Unit yang transaksinya sudah selesai/dikembalikan langsung bebas dipakai,
    // walaupun booking induknya masih berlangsung untuk unit lain.
    $sql = "SELECT COUNT(*) FROM rental_booking_units bu
        JOIN rental_bookings b ON b.id = bu.booking_id
        WHERE bu.vehicle_unit_id = ? AND b.status IN ('dikonfirmasi','berlangsung') AND b.start_at < ? AND b.end_at > ?
          AND NOT EXISTS (
              SELECT 1 FROM rental_transactions t
              WHERE t.booking_id = b.id
                AND t.vehicle_unit_id = bu.vehicle_unit_id
                AND t.status IN ('selesai','dikembalikan')
          )";
    $params = [(int)$unitId, $endAt, $startAt];
    if ($excludeBookingId) {
        $sql .= ' AND bu.booking_id <> ?';
        $params[] = (int)$excludeBookingId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    if ((int)$stmt->fetchColumn() > 0) return false;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM rental_maintenance WHERE vehicle_unit_id = ? AND status IN ('dijadwalkan','proses') AND start_at < ? AND (end_at IS NULL OR end_at > ?)");
    $stmt->execute([(int)$unitId, $endAt, $startAt]);
    return (int)$stmt->fetchColumn() === 0;
}

/**
 * Mengecek apakah model masih memiliki minimal satu unit yang bisa dipakai
 * pada rentang tanggal tertentu.
 */
function admin_check_vehicle_availability($vehicleId, $startAt, $endAt, $excludeBookingId = null) {
    $vehicleId = (int)$vehicleId;
    if ($vehicleId <= 0) return false;

    $pdo = admin_db();
    $q = $pdo->prepare("SELECT id FROM rental_vehicle_units WHERE vehicle_id = ? AND status = 'tersedia'");
    $q->execute([$vehicleId]);
    foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $unitId) {
        if (admin_check_vehicle_unit_availability((int)$unitId, $startAt, $endAt, $excludeBookingId)) return true;
    }
    return false;
}

function admin_unit_has_history($unitId) {
    $unitId = (int)$unitId;
    if ($unitId <= 0) return false;

    $pdo = admin_db();
    $q = $pdo->prepare('SELECT (SELECT COUNT(*) FROM rental_booking_units WHERE vehicle_unit_id = ?) + (SELECT COUNT(*) FROM rental_transactions WHERE vehicle_unit_id = ?) + (SELECT COUNT(*) FROM rental_maintenance WHERE vehicle_unit_id = ?)');
    $q->execute([$unitId, $unitId, $unitId]);
    return (int)$q->fetchColumn() > 0;
}

/**
 * Booking selesai otomatis setelah seluruh unit dikembalikan.
 */
function admin_sync_booking_completion($bookingId) {
    $bookingId = (int)$bookingId;
    if ($bookingId <= 0) return;

    $pdo = admin_db();
    $q = $pdo->prepare('SELECT COUNT(*) FROM rental_booking_units WHERE booking_id = ?');
    $q->execute([$bookingId]);
    $unitCount = (int)$q->fetchColumn();
    if ($unitCount <= 0) return;

    // Minimal satu unit sudah diserahterimakan -> booking berstatus berlangsung.
    $q = $pdo->prepare('SELECT COUNT(*) FROM rental_transactions WHERE booking_id = ?');
    $q->execute([$bookingId]);
    if ((int)$q->fetchColumn() > 0) {
        $pdo->prepare("UPDATE rental_bookings SET status = 'berlangsung' WHERE id = ? AND status IN ('menunggu_konfirmasi','dikonfirmasi')")->execute([$bookingId]);
    }

    $q = $pdo->prepare("SELECT COUNT(*) FROM rental_transactions WHERE booking_id = ? AND status = 'berlangsung'");
    $q->execute([$bookingId]);
    if ((int)$q->fetchColumn() > 0) return;

    $q = $pdo->prepare("SELECT COUNT(*) FROM rental_transactions WHERE booking_id = ? AND status IN ('selesai','dikembalikan')");
    $q->execute([$bookingId]);
    if ((int)$q->fetchColumn() < $unitCount) return;

    $pdo->prepare("UPDATE rental_bookings SET status = 'selesai' WHERE id = ? AND status <> 'selesai'")->execute([$bookingId]);
}

admin_ensure_vehicle_units_schema();
