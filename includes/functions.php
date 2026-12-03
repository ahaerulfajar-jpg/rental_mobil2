<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/seo.php';

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    if (empty($text)) return 'n-a';
    return $text;
}

function rupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function upload_image($file, $dir = 'armada') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'msg' => 'Tidak ada file atau terjadi error upload.'];
    }
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $maxSize = 2 * 1024 * 1024; // 2MB
    
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['ok' => false, 'msg' => 'Format file tidak diizinkan. (jpg, jpeg, png, webp, gif)'];
    }
    if ($file['size'] > $maxSize) {
        return ['ok' => false, 'msg' => 'Ukuran file terlalu besar. Maksimal 2MB.'];
    }
    
    $uploadDir = __DIR__ . '/../assets/uploads/' . $dir . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $filename = uniqid('img_') . '.' . $ext;
    $target = $uploadDir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target)) {
        return ['ok' => true, 'filename' => $filename, 'path' => 'assets/uploads/' . $dir . '/' . $filename];
    }
    return ['ok' => false, 'msg' => 'Gagal memindahkan file.'];
}

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Bahasa aktif halaman publik.
 * Prioritas: parameter ?lang= lalu cookie simpati_lang, default Indonesia.
 */
function current_lang() {
    $candidate = $_GET['lang'] ?? ($_COOKIE['simpati_lang'] ?? '');
    $candidate = strtolower(trim((string)$candidate));
    return in_array($candidate, ['id', 'en'], true) ? $candidate : 'id';
}

/**
 * Mode terjemahan otomatis yang dipilih admin.
 * - widget : Google Translate Widget di browser pengunjung (tanpa API key)
 * - off    : hanya kamus statis lama yang aktif
 */
function translation_mode() {
    $mode = (string)get_setting('translation_mode', 'widget');
    return in_array($mode, ['widget', 'off'], true) ? $mode : 'widget';
}

function get_armada($limit = null, $only_active = true) {
    $pdo = getDB();
    $sql = "SELECT v.*, c.name AS category_name, c.slug AS category_slug
            FROM rental_vehicles v
            LEFT JOIN rental_categories c ON c.id = v.category_id";
    if ($only_active) $sql .= " WHERE v.status = 'aktif' AND v.operational_status = 'tersedia'";
    $sql .= " ORDER BY v.sort_order ASC, v.id ASC";
    if ($limit) $sql .= " LIMIT " . (int)$limit;
    return $pdo->query($sql)->fetchAll();
}

function get_categories($only_active = true) {
    $pdo = getDB();
    $sql = "SELECT * FROM rental_categories";
    if ($only_active) $sql .= " WHERE status = 'aktif'";
    $sql .= " ORDER BY name ASC";
    return $pdo->query($sql)->fetchAll();
}

function get_settings_all() {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (getDB()->query("SELECT setting_key, setting_value FROM rental_settings") as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache;
}

function get_setting($key, $default = '') {
    $all = get_settings_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

/** Versi alamat ringkas untuk topbar: nama usaha + jalan saja. */
function site_address_short($address = null) {
    $address = trim((string)($address !== null ? $address : get_setting('alamat', '')));
    if ($address === '') return '';
    $parts = array_map('trim', explode(',', $address));
    if (count($parts) > 2) {
        return $parts[0] . ', ' . $parts[1];
    }
    return $address;
}

function wa_number() {
    $number = preg_replace('/\D+/', '', (string)get_setting('wa_number', WA_NUMBER));
    return $number !== '' ? $number : WA_NUMBER;
}

function wa_link($text = '', $number = null) {
    $number = $number ? preg_replace('/\D+/', '', (string)$number) : wa_number();
    $url = 'https://wa.me/' . $number;
    if ($text !== '') $url .= '?text=' . rawurlencode($text);
    return $url;
}

function phone_display($number = null) {
    $digits = preg_replace('/\D+/', '', (string)($number ?: wa_number()));
    if (strpos($digits, '62') === 0) $digits = '0' . substr($digits, 2);
    return trim(chunk_split($digits, 4, ' '));
}

function vehicle_categories($vehicle) {
    $cats = [];
    if (!empty($vehicle['category_slug'])) $cats[] = $vehicle['category_slug'];
    foreach (explode(',', (string)($vehicle['service_types'] ?? '')) as $service) {
        $service = trim($service);
        if ($service !== '') $cats[] = $service;
    }
    return array_values(array_unique($cats));
}

function vehicle_price_label($vehicle) {
    // Seluruh armada memakai tarif per hari (24 jam).
    return 'Hari';
}

function vehicle_wa_link($vehicle) {
    return wa_link('Halo CV. Simpati Trans, saya ingin sewa ' . ($vehicle['name'] ?? 'mobil'));
}

function get_public_stats() {
    $pdo = getDB();
    return [
        'vehicles' => (int)$pdo->query("SELECT COUNT(*) FROM rental_vehicles WHERE status='aktif' AND operational_status='tersedia'")->fetchColumn(),
        'bookings' => (int)$pdo->query("SELECT COUNT(*) FROM rental_bookings WHERE status IN ('dikonfirmasi','selesai')")->fetchColumn(),
        'customers' => (int)$pdo->query("SELECT COUNT(*) FROM rental_customers")->fetchColumn(),
    ];
}

/**
 * Simpan data calon pelanggan dari form kontak publik.
 * Detail permintaan tetap dikirim lewat WhatsApp pengunjung;
 * fungsi ini hanya memastikan data pelanggan tersimpan.
 */
function create_public_lead(array $input) {
    $pdo = getDB();
    $name = trim((string)($input['nama'] ?? ''));
    $phone = trim((string)($input['whatsapp'] ?? ''));
    $email = trim((string)($input['email'] ?? ''));

    if ($name === '' || $phone === '') {
        throw new RuntimeException('Nama dan nomor WhatsApp wajib diisi.');
    }
    if (strlen($name) > 150) {
        throw new RuntimeException('Nama terlalu panjang.');
    }
    $digits = preg_replace('/\D+/', '', $phone);
    if (strlen($digits) < 8 || strlen($digits) > 15) {
        throw new RuntimeException('Nomor WhatsApp tidak valid.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('Alamat email tidak valid.');
    }

    $variants = [$phone, $digits];
    if (strpos($digits, '62') === 0) $variants[] = '0' . substr($digits, 2);
    if (strpos($digits, '0') === 0) $variants[] = '62' . substr($digits, 1);
    $variants = array_values(array_unique(array_filter($variants)));

    $find = $pdo->prepare('SELECT id FROM rental_customers WHERE phone IN (' . implode(',', array_fill(0, count($variants), '?')) . ') ORDER BY id DESC LIMIT 1');
    $find->execute($variants);
    $customerId = (int)$find->fetchColumn();

    if (!$customerId) {
        $insert = $pdo->prepare('INSERT INTO rental_customers (name, phone, email, notes) VALUES (?, ?, ?, ?)');
        $insert->execute([$name, $phone, $email !== '' ? $email : null, 'Dibuat otomatis dari form kontak website.']);
        $customerId = (int)$pdo->lastInsertId();
    }

    return ['customer_id' => $customerId];
}

function get_banners($limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM rental_banners WHERE status = 'aktif' ORDER BY sort_order ASC, id DESC";
    if ($limit) $sql .= " LIMIT " . (int)$limit;
    return $pdo->query($sql)->fetchAll();
}

function get_faqs($limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM rental_faqs WHERE status = 'aktif' ORDER BY sort_order ASC, id ASC";
    if ($limit) $sql .= " LIMIT " . (int)$limit;
    return $pdo->query($sql)->fetchAll();
}

function get_testimonials($limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM rental_testimonials WHERE status = 'aktif' ORDER BY sort_order ASC, verified DESC, created_at DESC, id DESC";
    if ($limit) $sql .= " LIMIT " . (int)$limit;
    return $pdo->query($sql)->fetchAll();
}

/**
 * Label sumber testimoni. Sengaja dibedakan supaya ulasan internal tidak
 * terlihat seolah-olah berasal dari Google/WhatsApp.
 */
function testimonial_source_label($source) {
    $map = [
        'google' => 'Google',
        'whatsapp' => 'WhatsApp',
        'instagram' => 'Instagram',
        'internal' => 'Internal',
    ];
    $source = (string)($source ?? 'internal');
    return isset($map[$source]) ? $map[$source] : ucfirst($source);
}

/** Hanya tautan https yang ditampilkan sebagai "ulasan asli". */
function testimonial_source_url($url) {
    $url = trim((string)($url ?? ''));
    if ($url === '' || !preg_match('~^https://~i', $url)) return '';
    return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
}

/**
 * Ikon sumber memakai sprite bersama di includes/icons.php.
 * Google memakai logo G berwarna; WA/IG memakai ikon brand yang sudah ada;
 * ulasan internal memakai ikon user netral supaya tidak menyamar sebagai ulasan
 * platform luar.
 */
function testimonial_source_icon($source) {
    $map = [
        'google'    => ['symbol' => 'i-google', 'class' => 'google'],
        'whatsapp'  => ['symbol' => 'i-wa', 'class' => 'whatsapp'],
        'instagram' => ['symbol' => 'i-ig', 'class' => 'instagram'],
        'internal'  => ['symbol' => 'i-user', 'class' => 'internal'],
    ];
    $source = (string)($source ?? 'internal');
    return isset($map[$source]) ? $map[$source] : $map['internal'];
}

/** Path foto testimoni hanya diterima bila berada di folder upload dan file-nya ada. */
function testimonial_photo_path_valid($path) {
    $path = str_replace('\\', '/', trim((string)$path));
    if ($path === '' || preg_match('~^assets/uploads/testimonials/[A-Za-z0-9_.-]+$~', $path) !== 1) {
        return false;
    }
    return is_file(__DIR__ . '/../' . $path);
}

/**
 * Foto perjalanan dari tabel Relasi (maksimal 6).
 * Kolom lama rental_testimonials.photo dipakai sebagai fallback bila migrasi
 * belum dijalankan, jadi halaman tidak rusak pada database lama.
 */
function testimonial_photos($testimonialId, $legacyPhoto = '') {
    $photos = [];
    try {
        $pdo = getDB();
        static $tableReady = null;
        if ($tableReady === null) {
            $tableReady = (bool)$pdo->query("SHOW TABLES LIKE 'rental_testimonial_photos'")->fetchColumn();
        }
        if ($tableReady) {
            $stmt = $pdo->prepare('SELECT path FROM rental_testimonial_photos WHERE testimonial_id=? ORDER BY sort_order ASC, id ASC');
            $stmt->execute([(int)$testimonialId]);
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $path) {
                $path = str_replace('\\', '/', trim((string)$path));
                if (testimonial_photo_path_valid($path)) $photos[] = $path;
            }
        }
    } catch (Throwable $e) {
        /* Fallback ke foto legacy di bawah. */
    }

    if (!$photos) {
        $legacy = str_replace('\\', '/', trim((string)$legacyPhoto));
        if (testimonial_photo_path_valid($legacy)) $photos[] = $legacy;
    }

    return array_slice(array_values(array_unique($photos)), 0, 6);
}

/**
 * Ringkasan rating dari data yang benar-benar ada di database.
 * Tidak mengarang angka: bila kosong, count = 0 dan average = null.
 */
function testimonial_rating_summary($testimonials = null) {
    $rows = $testimonials === null ? get_testimonials() : (array)$testimonials;
    $count = count($rows);
    if ($count === 0) return ['count' => 0, 'average' => null, 'five_star' => 0];

    $total = 0;
    $five = 0;
    foreach ($rows as $row) {
        $rating = max(1, min(5, (int)($row['rating'] ?? 0)));
        $total += $rating;
        if ($rating === 5) $five++;
    }
    return [
        'count' => $count,
        'average' => round($total / $count, 1),
        'five_star' => $five,
    ];
}

/**
 * Tanggal pengalaman lebih jujur daripada tanggal input database.
 * Bila trip_date kosong, beri label "Dicatat" agar tidak menyesatkan.
 */
function testimonial_date_info($testimonial) {
    $tripDate = trim((string)($testimonial['trip_date'] ?? ''));
    if ($tripDate !== '' && ($ts = strtotime($tripDate)) !== false) {
        return ['label' => 'Perjalanan', 'date' => date('d M Y', $ts)];
    }
    $createdAt = trim((string)($testimonial['created_at'] ?? ''));
    if ($createdAt !== '' && ($ts = strtotime($createdAt)) !== false) {
        return ['label' => 'Dicatat', 'date' => date('d M Y', $ts)];
    }
    return ['label' => '', 'date' => ''];
}

/* =========================================================
   BADGE BBM ARMADA
   ========================================================= */

/**
 * Sumber badge "BBM Termasuk" adalah kolom fuel_included (checkbox admin).
 * Kolom facilities adalah data legacy dan tidak lagi dipakai di kartu mobil.
 */
function vehicle_fuel_included($vehicle) {
    return !empty($vehicle['fuel_included']);
}

/**
 * Badge BBM untuk kartu mobil. Hanya tampil bila fuel_included aktif.
 */
function render_vehicle_fuel_badge($vehicle) {
    if (!vehicle_fuel_included($vehicle)) return '';
    return '<span class="spec spec-fuel"><svg aria-hidden="true"><use href="#i-fuel"/></svg> BBM Termasuk</span>';
}

function render_vehicle_card($vehicle, $context = '', $index = 0) {
    $name = $vehicle['name'] ?? 'Mobil';
    $price = $vehicle['price'] ?? 0;
    $image = $vehicle['image_path'] ?: 'assets/logo.png';
    $services = array_values(array_filter(array_map('trim', explode(',', (string)($vehicle['service_types'] ?? '')))));

    $specs = [];
    if (!empty($vehicle['capacity'])) {
        $specs[] = '<span class="spec"><svg><use href="#i-seat"/></svg> ' . (int)$vehicle['capacity'] . ' Seat</span>';
    }
    if (in_array('driver', $services, true)) {
        $specs[] = '<span class="spec"><svg><use href="#i-driver"/></svg> + Driver</span>';
    }
    if (in_array('lepas-kunci', $services, true)) {
        $specs[] = '<span class="spec tag"><svg><use href="#i-key"/></svg> Lepas Kunci</span>';
    }
    $specHtml = implode('', $specs) . render_vehicle_fuel_badge($vehicle);
    $specHtml = $specHtml !== '' ? '<div class="car-specs">' . $specHtml . '</div>' : '';

    $delay = ($index % 3) + 1;

    return '
      <article class="car-card tilt reveal" data-delay="' . $delay . '" data-name="' . e(strtolower($name)) . '" data-analytics-type="vehicle" data-analytics-id="' . (int)($vehicle['id'] ?? 0) . '" data-analytics-name="' . e($name) . '">
        <div class="car-media">
          <img src="' . e($image) . '" alt="' . e($name) . '" class="car-art-img" loading="lazy">
        </div>
        <div class="car-body">
          <h3>' . e($name) . '</h3>
          ' . $specHtml . '
          <div class="car-price"><b>' . e(rupiah($price)) . '</b><span>/ ' . e(vehicle_price_label($vehicle)) . '</span></div>
          <div class="car-foot">
            <a class="btn btn-primary" href="' . e(vehicle_wa_link($vehicle)) . '" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Sewa</a>
          </div>
        </div>
      </article>';
}

/* =========================================================
   ARTIKEL / BLOG
   ========================================================= */

function get_article_categories($only_active = true) {
    $pdo = getDB();
    $sql = 'SELECT * FROM rental_article_categories';
    if ($only_active) $sql .= " WHERE status = 'aktif'";
    $sql .= ' ORDER BY sort_order ASC, name ASC';
    return $pdo->query($sql)->fetchAll();
}

/**
 * Bangun klausa WHERE artikel publik.
 */
function article_filter_sql($args, array &$params) {
    $where = [
        "a.status = 'terbit'",
        '(a.published_at IS NULL OR a.published_at <= NOW())',
    ];

    if (!empty($args['category'])) {
        $where[] = 'c.slug = ?';
        $params[] = $args['category'];
    }
    if (!empty($args['category_id'])) {
        $where[] = 'a.category_id = ?';
        $params[] = (int)$args['category_id'];
    }
    if (!empty($args['search'])) {
        $like = '%' . $args['search'] . '%';
        $where[] = '(a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if (!empty($args['featured'])) {
        $where[] = 'a.is_featured = 1';
    }
    if (!empty($args['exclude_id'])) {
        $where[] = 'a.id <> ?';
        $params[] = (int)$args['exclude_id'];
    }
    if (!empty($args['exclude_ids']) && is_array($args['exclude_ids'])) {
        $ids = array_values(array_filter(array_map('intval', $args['exclude_ids'])));
        if ($ids) {
            $where[] = 'a.id NOT IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            foreach ($ids as $id) $params[] = $id;
        }
    }

    return implode(' AND ', $where);
}

function get_articles($args = []) {
    $pdo = getDB();
    $params = [];
    $where = article_filter_sql($args, $params);

    $order = 'a.is_featured DESC, COALESCE(a.published_at, a.created_at) DESC, a.id DESC';
    if (($args['order'] ?? '') === 'latest') {
        $order = 'COALESCE(a.published_at, a.created_at) DESC, a.id DESC';
    } elseif (($args['order'] ?? '') === 'oldest') {
        $order = 'COALESCE(a.published_at, a.created_at) ASC, a.id ASC';
    } elseif (($args['order'] ?? '') === 'views') {
        $order = 'a.views DESC, COALESCE(a.published_at, a.created_at) DESC';
    }

    $sql = "SELECT a.*, c.name AS category_name, c.slug AS category_slug
            FROM rental_articles a
            LEFT JOIN rental_article_categories c ON c.id = a.category_id
            WHERE {$where}
            ORDER BY {$order}";

    $limit = isset($args['limit']) ? max(0, (int)$args['limit']) : 0;
    $offset = isset($args['offset']) ? max(0, (int)$args['offset']) : 0;
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit . ' OFFSET ' . $offset;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function count_articles($args = []) {
    $pdo = getDB();
    $params = [];
    $where = article_filter_sql($args, $params);
    $sql = "SELECT COUNT(*) FROM rental_articles a
            LEFT JOIN rental_article_categories c ON c.id = a.category_id
            WHERE {$where}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetchColumn();
}

function get_article_by_slug($slug, $incrementView = false, $allowUnpublished = false) {
    $pdo = getDB();
    $sql = "SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM rental_articles a
        LEFT JOIN rental_article_categories c ON c.id = a.category_id
        WHERE a.slug = ?";
    if (!$allowUnpublished) {
        $sql .= " AND a.status = 'terbit'
          AND (a.published_at IS NULL OR a.published_at <= NOW())";
    }
    $sql .= ' LIMIT 1';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$slug]);
    $article = $stmt->fetch();
    if (!$article) return null;

    if ($incrementView) {
        $pdo->prepare('UPDATE rental_articles SET views = views + 1 WHERE id = ?')->execute([(int)$article['id']]);
        $article['views'] = (int)$article['views'] + 1;
    }
    return $article;
}

function get_related_articles($article, $limit = 3) {
    $pdo = getDB();
    $limit = max(1, (int)$limit);
    $exclude = [(int)($article['id'] ?? 0)];

    $rows = [];
    if (!empty($article['category_id'])) {
        $stmt = $pdo->prepare("SELECT a.*, c.name AS category_name, c.slug AS category_slug
            FROM rental_articles a
            LEFT JOIN rental_article_categories c ON c.id = a.category_id
            WHERE a.status = 'terbit' AND (a.published_at IS NULL OR a.published_at <= NOW())
              AND a.category_id = ? AND a.id <> ?
            ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
            LIMIT {$limit}");
        $stmt->execute([(int)$article['category_id'], (int)($article['id'] ?? 0)]);
        $rows = $stmt->fetchAll();
    }

    if (count($rows) < $limit) {
        $exclude = array_merge($exclude, array_map(static function ($row) {
            return (int)$row['id'];
        }, $rows));
        $placeholders = implode(',', array_fill(0, count($exclude), '?'));
        $need = $limit - count($rows);
        $stmt = $pdo->prepare("SELECT a.*, c.name AS category_name, c.slug AS category_slug
            FROM rental_articles a
            LEFT JOIN rental_article_categories c ON c.id = a.category_id
            WHERE a.status = 'terbit' AND (a.published_at IS NULL OR a.published_at <= NOW())
              AND a.id NOT IN ({$placeholders})
            ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
            LIMIT {$need}");
        $stmt->execute($exclude);
        $rows = array_merge($rows, $stmt->fetchAll());
    }

    return $rows;
}

function get_prev_next_article($article) {
    $pdo = getDB();
    $currentDate = $article['published_at'] ?: ($article['created_at'] ?? date('Y-m-d H:i:s'));
    $id = (int)($article['id'] ?? 0);

    $prevStmt = $pdo->prepare("SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM rental_articles a
        LEFT JOIN rental_article_categories c ON c.id = a.category_id
        WHERE a.status = 'terbit' AND (a.published_at IS NULL OR a.published_at <= NOW())
          AND a.id <> ?
          AND COALESCE(a.published_at, a.created_at) < ?
        ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
        LIMIT 1");
    $prevStmt->execute([$id, $currentDate]);

    $nextStmt = $pdo->prepare("SELECT a.*, c.name AS category_name, c.slug AS category_slug
        FROM rental_articles a
        LEFT JOIN rental_article_categories c ON c.id = a.category_id
        WHERE a.status = 'terbit' AND (a.published_at IS NULL OR a.published_at <= NOW())
          AND a.id <> ?
          AND COALESCE(a.published_at, a.created_at) > ?
        ORDER BY COALESCE(a.published_at, a.created_at) ASC, a.id ASC
        LIMIT 1");
    $nextStmt->execute([$id, $currentDate]);

    return [
        'prev' => $prevStmt->fetch() ?: null,
        'next' => $nextStmt->fetch() ?: null,
    ];
}

function article_url($article) {
    $slug = is_array($article) ? ($article['slug'] ?? '') : (string)$article;
    $slug = rawurlencode((string)$slug);
    $path = $slug !== '' ? 'artikel/' . $slug : 'artikel';
    return function_exists('base_url') ? base_url($path) : $path;
}

function article_reading_time($html) {
    $words = str_word_count(strip_tags((string)$html));
    if ($words < 1) return 1;
    return max(1, (int)ceil($words / 200));
}

function article_excerpt($article, $length = 160) {
    $text = trim((string)($article['excerpt'] ?? ''));
    if ($text === '') $text = trim(strip_tags((string)($article['content'] ?? '')));
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/', ' ', $text));
    if (mb_strlen($text) <= $length) return $text;
    return rtrim(mb_substr($text, 0, $length - 3)) . '...';
}

function article_date($value, $short = false) {
    $timestamp = $value ? strtotime($value) : false;
    if (!$timestamp) return '';
    if ($short) {
        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    } else {
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    }
    return date('d', $timestamp) . ' ' . $months[(int)date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp);
}

function article_date_parts($value) {
    $timestamp = $value ? strtotime($value) : false;
    if (!$timestamp) $timestamp = time();
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return [
        'day' => date('d', $timestamp),
        'month' => $months[(int)date('n', $timestamp) - 1],
    ];
}

function article_cover_theme($article) {
    $slug = (string)($article['category_slug'] ?? '');
    $themes = [
        'rental-mobil' => ['from' => '#0746b0', 'to' => '#031f4e', 'ink' => 'rgba(255,255,255,.35)', 'scene' => 'scene-city'],
        'lepas-kunci' => ['from' => '#810404', 'to' => '#4a0d2e', 'ink' => 'rgba(255,255,255,.30)', 'scene' => 'scene-mountain'],
        'paket-wisata' => ['from' => '#01218f', 'to' => '#254b7c', 'ink' => 'rgba(255,255,255,.30)', 'scene' => 'scene-sea'],
        'tips-perjalanan' => ['from' => '#166534', 'to' => '#052e16', 'ink' => 'rgba(255,255,255,.35)', 'scene' => 'scene-park'],
        'promo' => ['from' => '#b45309', 'to' => '#7c2d12', 'ink' => 'rgba(255,255,255,.40)', 'scene' => 'scene-city'],
    ];
    return $themes[$slug] ?? ['from' => '#0746b0', 'to' => '#031f4e', 'ink' => 'rgba(255,255,255,.35)', 'scene' => 'scene-city'];
}

function article_media_html($article, $class = '') {
    $cover = trim((string)($article['cover_image'] ?? ''));
    $title = (string)($article['title'] ?? 'Artikel');
    if ($cover !== '') {
        $coverSrc = preg_match('~^https?://~i', $cover) ? $cover : base_url($cover);
        return '<img src="' . e($coverSrc) . '" alt="' . e($title) . '" loading="lazy"' . ($class !== '' ? ' class="' . e($class) . '"' : '') . '>';
    }
    $theme = article_cover_theme($article);
    return '<svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" style="background:linear-gradient(135deg,' . e($theme['from']) . ',' . e($theme['to']) . ');color:' . e($theme['ink']) . '"><use href="#' . e($theme['scene']) . '"/></svg>';
}

function render_article_card($article, $index = 0, $extraClass = '') {
    $url = article_url($article);
    $title = (string)($article['title'] ?? 'Artikel');
    $category = (string)($article['category_name'] ?? 'Artikel');
    $date = article_date_parts($article['published_at'] ?? ($article['created_at'] ?? ''));
    $excerpt = article_excerpt($article, 150);
    $reading = article_reading_time($article['content'] ?? '');
    $delay = ($index % 3) + 1;
    $cardClass = 'blog-card reveal' . ($extraClass !== '' ? ' ' . $extraClass : '');

    return '
      <article class="' . e($cardClass) . '" data-delay="' . $delay . '">
        <a class="blog-media" href="' . e($url) . '" aria-label="' . e($title) . '">
          ' . article_media_html($article) . '
          <span class="blog-date"><b>' . e($date['day']) . '</b><span>' . e($date['month']) . '</span></span>
        </a>
        <div class="blog-body">
          <span class="blog-meta">' . e($category) . ' · ' . (int)$reading . ' menit baca</span>
          <h3><a href="' . e($url) . '">' . e($title) . '</a></h3>
          <p>' . e($excerpt) . '</p>
          <a class="blog-more" href="' . e($url) . '">Baca Selengkapnya <svg width="14" height="14" fill="currentColor"><use href="#i-arrow"/></svg></a>
        </div>
      </article>';
}

/**
 * Bangun daftar isi dari heading h2/h3, sekaligus menambahkan id pada heading.
 * Mengembalikan HTML TOC dan mengisi $contentOut dengan konten yang sudah diberi id.
 */
function article_toc($html, &$contentOut) {
    $html = (string)$html;
    $contentOut = $html;
    if (trim($html) === '' || !class_exists('DOMDocument')) return '';

    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="utf-8" ?><div id="toc-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($doc);
    $root = $xpath->query('//*[@id="toc-root"]')->item(0);
    if (!$root) return '';

    $items = [];
    foreach ($xpath->query('.//h2|.//h3', $root) as $node) {
        $text = trim(preg_replace('/\s+/', ' ', $node->textContent));
        if ($text === '') continue;
        $index = count($items) + 1;
        $base = slugify($text);
        if ($base === 'n-a' || $base === '') $base = 'bagian';
        $id = 'bagian-' . $index . '-' . mb_substr($base, 0, 40);
        $node->setAttribute('id', $id);
        $items[] = [
            'id' => $id,
            'text' => $text,
            'level' => strtolower($node->nodeName) === 'h3' ? 3 : 2,
        ];
    }

    if (!$items) return '';

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $doc->saveHTML($child);
    }
    $contentOut = trim($out);

    $nav = '<nav class="read-toc" aria-label="Daftar isi artikel">'
        . '<div class="read-toc-head"><svg><use href="#i-grid"/></svg> Daftar Isi</div><ol>';
    foreach ($items as $item) {
        $nav .= '<li class="toc-lv' . $item['level'] . '"><a href="#' . e($item['id']) . '">' . e($item['text']) . '</a></li>';
    }
    $nav .= '</ol></nav>';
    return $nav;
}

function article_normalize_content_urls($html) {
    $html = (string)$html;
    if ($html === '' || stripos($html, '<') === false) return $html;

    $base = rtrim(str_replace('%20', ' ', (string)base_url()), '/');
    $normalize = static function ($url) use ($base) {
        $url = trim((string)$url);
        if ($url === '' || preg_match('~^(?:https?:)?//|^(?:data:|mailto:|tel:|javascript:|#)~i', $url)) {
            return $url;
        }
        if ($url[0] === '/') {
            // Sudah root-relative; biarkan apa adanya.
            return $url;
        }
        return $base . '/' . ltrim($url, '/');
    };

    return preg_replace_callback(
        '/\b(src|href)\s*=\s*(["\'])([^"\']+)\2/i',
        static function ($m) use ($normalize) {
            return $m[1] . '=' . $m[2] . e($normalize($m[3])) . $m[2];
        },
        $html
    );
}

/* =========================================================
   SANITASI HTML ARTIKEL (editor admin)
   ========================================================= */

function sanitize_article_node($node) {
    static $allowed = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's',
        'h2', 'h3', 'h4', 'ul', 'ol', 'li', 'blockquote',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td',
        'div', 'span',
    ];
    static $attributes = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height', 'loading', 'decoding'],
        'th' => ['colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
    ];
    static $dropContent = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math', 'link', 'meta', 'base'];

    if ($node->nodeType === XML_TEXT_NODE) {
        return htmlspecialchars($node->nodeValue, ENT_QUOTES, 'UTF-8');
    }
    if ($node->nodeType !== XML_ELEMENT_NODE) {
        return '';
    }

    $tag = strtolower($node->nodeName);
    $inner = '';
    foreach ($node->childNodes as $child) {
        $inner .= sanitize_article_node($child);
    }

    if (in_array($tag, $dropContent, true)) return '';
    if (!in_array($tag, $allowed, true)) return $inner;

    $attrHtml = '';
    $allowedAttrs = $attributes[$tag] ?? [];
    if ($node->attributes) {
        foreach ($node->attributes as $attribute) {
            $name = strtolower($attribute->nodeName);
            if (!in_array($name, $allowedAttrs, true)) continue;
            $value = trim((string)$attribute->nodeValue);
            if ($name === 'href' || $name === 'src') {
                if ($value === '' || preg_match('/^\s*(javascript|vbscript|data):/i', $value)) continue;
            }
            if (($name === 'width' || $name === 'height') && !preg_match('/^\d{1,4}$/', $value)) continue;
            if ($name === 'target' && $value !== '_blank') continue;
            $attrHtml .= ' ' . $name . '="' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8') . '"';
        }
    }

    if ($tag === 'img') {
        // Pastikan gambar artikel tidak menghambat render dan tetap
        // memiliki teks alternatif meski editor lupa mengisinya.
        if (stripos($attrHtml, ' alt=') === false) $attrHtml .= ' alt=""';
        if (stripos($attrHtml, ' loading=') === false) $attrHtml .= ' loading="lazy"';
        if (stripos($attrHtml, ' decoding=') === false) $attrHtml .= ' decoding="async"';
    }

    if (in_array($tag, ['br', 'hr', 'img'], true)) {
        return '<' . $tag . $attrHtml . '>';
    }
    return '<' . $tag . $attrHtml . '>' . $inner . '</' . $tag . '>';
}

function sanitize_article_html($html) {
    $html = trim((string)$html);
    if ($html === '') return '';

    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<p><br><hr><strong><b><em><i><u><s><h2><h3><h4><ul><ol><li><blockquote><a><img><figure><figcaption><table><thead><tbody><tfoot><tr><th><td><div><span>');
    }

    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML(
        '<?xml encoding="utf-8" ?><div id="article-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $xpath = new DOMXPath($doc);
    $root = $xpath->query('//*[@id="article-root"]')->item(0);
    if (!$root) return '';

    $output = '';
    foreach ($root->childNodes as $child) {
        $output .= sanitize_article_node($child);
    }
    return trim($output);
}
