<?php
/**
 * Migrasi foto perjalanan testimoni menjadi banyak foto.
 *
 * Tabel baru: rental_testimonial_photos
 * - satu testimoni bisa memiliki maksimal 6 foto
 * - foto lama di rental_testimonials.photo dipindahkan menjadi 1 baris pertama
 * - kolom lama sengaja dipertahankan (legacy) tetapi dikosongkan setelah
 *   pemindahan supaya tidak tampil dua kali
 *
 * Aman dijalankan ulang (idempoten).
 *
 * Jalankan: php tools/migrate-testimonial-photos.php
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip migrasi hanya dapat dijalankan dari CLI.');
}

$pdo = getDB();

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS rental_testimonial_photos (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        testimonial_id BIGINT UNSIGNED NOT NULL,
        path VARCHAR(255) NOT NULL,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_testimonial_photo_testimonial (testimonial_id),
        CONSTRAINT fk_testimonial_photos_testimonial FOREIGN KEY (testimonial_id)
            REFERENCES rental_testimonials (id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    echo "OK: tabel rental_testimonial_photos siap.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'GAGAL membuat rental_testimonial_photos: ' . $e->getMessage() . "\n");
    exit(1);
}

$moved = 0;
$skipped = 0;
$legacyRows = $pdo->query("SELECT id, photo FROM rental_testimonials WHERE photo <> '' ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);

$findStmt = $pdo->prepare('SELECT id FROM rental_testimonial_photos WHERE testimonial_id=? AND path=? LIMIT 1');
$insertStmt = $pdo->prepare('INSERT INTO rental_testimonial_photos(testimonial_id, path, sort_order) VALUES(?, ?, 0)');
$clearStmt = $pdo->prepare("UPDATE rental_testimonials SET photo='' WHERE id=?");

foreach ($legacyRows as $row) {
    $testimonialId = (int)$row['id'];
    $photo = str_replace('\\', '/', trim((string)$row['photo']));

    if ($photo === '' || preg_match('~^assets/uploads/testimonials/[A-Za-z0-9_.-]+$~', $photo) !== 1) {
        echo "WARN: foto testimoni #{$testimonialId} tidak dikenali ({$photo}); kolom legacy dikosongkan.\n";
        $clearStmt->execute([$testimonialId]);
        $skipped++;
        continue;
    }

    if (!is_file(__DIR__ . '/../' . $photo)) {
        echo "WARN: file foto testimoni #{$testimonialId} tidak ditemukan ({$photo}); kolom legacy dikosongkan.\n";
        $clearStmt->execute([$testimonialId]);
        $skipped++;
        continue;
    }

    $findStmt->execute([$testimonialId, $photo]);
    if (!$findStmt->fetchColumn()) {
        $insertStmt->execute([$testimonialId, $photo]);
        $moved++;
    }
    $clearStmt->execute([$testimonialId]);
}

echo "Foto lama dipindahkan: {$moved}. Dilewati: {$skipped}.\n";
echo 'Total foto tersimpan: ' . (int)$pdo->query('SELECT COUNT(*) FROM rental_testimonial_photos')->fetchColumn() . "\n";
echo 'Jumlah testimoni aktif: ' . (int)$pdo->query("SELECT COUNT(*) FROM rental_testimonials WHERE status='aktif'")->fetchColumn() . "\n";
