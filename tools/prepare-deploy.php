<?php
/**
 * Menyiapkan paket hosting yang bersih di folder dist/.
 *
 * File sumber TIDAK diubah atau dihapus. Yang tidak disertakan:
 * - config/local.php (kredensial lokal)
 * - storage/backups/** dan storage/logs/**
 * - file *.sql serta artefak pengembangan (Untitled.png, screenshot root, .git)
 *
 * Jalankan: php tools/prepare-deploy.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan dari CLI.');
}

$root = dirname(__DIR__);
$target = $root . DIRECTORY_SEPARATOR . 'dist';
$marker = $target . DIRECTORY_SEPARATOR . '.deploy-generated';

function deploy_remove_dir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    $items = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($items as $item) {
        $path = $item->getPathname();
        if ($item->isDir() && !$item->isLink()) {
            @rmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

if (is_dir($target)) {
    if (!is_file($marker)) {
        fwrite(STDERR, "Folder dist/ sudah ada dan bukan hasil generator ini. Hapus manual terlebih dahulu.\n");
        exit(1);
    }
    deploy_remove_dir($target);
}

if (!@mkdir($target, 0775, true) && !is_dir($target)) {
    fwrite(STDERR, "Gagal membuat folder dist/\n");
    exit(1);
}

$excludedDirs = [
    'dist',
    'storage/backups',
    'storage/logs',
];
$excludedFiles = [
    'config/local.php',
    'Untitled.png',
];

$source = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
$filter = new RecursiveCallbackFilterIterator($source, function ($item, $key, $iterator) use ($root, $excludedDirs, $excludedFiles) {
    $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));

    if (strpos($relative, '.git/') === 0 || $relative === '.git') {
        return false;
    }
    if (in_array($relative, $excludedDirs, true)) {
        return false;
    }
    if (in_array($relative, $excludedFiles, true)) {
        return false;
    }
    // Screenshot hasil pemeriksaan UI tidak boleh ikut ke paket hosting.
    if (preg_match('#^Screenshot[^/]*\.png$#i', $relative)) {
        return false;
    }
    if (strtolower(substr($relative, -4)) === '.sql') {
        return false;
    }
    return true;
});

$iterator = new RecursiveIteratorIterator($filter, RecursiveIteratorIterator::SELF_FIRST);
$copied = 0;

foreach ($iterator as $item) {
    $relative = str_replace('\\', '/', substr($item->getPathname(), strlen($root) + 1));
    $destination = $target . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);

    if ($item->isDir()) {
        if (!is_dir($destination)) {
            @mkdir($destination, 0775, true);
        }
        continue;
    }

    $parent = dirname($destination);
    if (!is_dir($parent)) {
        @mkdir($parent, 0775, true);
    }
    if (!@copy($item->getPathname(), $destination)) {
        fwrite(STDERR, "Gagal menyalin: {$relative}\n");
        exit(1);
    }
    $copied++;
}

/* local.php sengaja dibuat ulang dari contoh agar tidak membawa kredensial lokal. */
$example = $root . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'local.example.php';
$localTarget = $target . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'local.php';
if (is_file($example)) {
    $banner = "<?php\n/* ============================================================\n"
        . " * PAKET HOSTING - WAJIB DIEDIT SEBELUM DIGUNAKAN.\n"
        . " * Isi DB_HOST/DB_NAME/DB_USER/DB_PASS sesuai hosting, lalu buat\n"
        . " * APP_KEY baru: php -r \"echo bin2hex(random_bytes(32));\"\n"
        . " * Aktifkan TRUST_PROXY (bila pakai Cloudflare) dan FORCE_HTTPS\n"
        . " * setelah SSL terpasang.\n"
        . " * ============================================================ */\n";
    $content = file_get_contents($example);
    $content = preg_replace('/^<\?php\s*/', '', $content, 1);
    @file_put_contents($localTarget, $banner . $content);
}

@file_put_contents($marker, 'generated ' . date('Y-m-d H:i:s') . PHP_EOL);

echo "Paket hosting dibuat: {$target}\n";
echo "File disalin : {$copied}\n";
echo PHP_EOL;
echo "LANGKAH SELANJUTNYA:\n";
echo "1. Edit dist/config/local.php (DB + APP_KEY + TRUST_PROXY/FORCE_HTTPS).\n";
echo "2. Import dump SQL ke database hosting secara manual (tidak ikut di dist/).\n";
echo "3. Upload isi folder dist/ ke document root hosting.\n";
echo "4. chmod 0755 untuk storage/ dan assets/uploads/ beserta subfoldernya.\n";
echo "5. Buka docs/HOSTING.md untuk checklist lengkap.\n";
