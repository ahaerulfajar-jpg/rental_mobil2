<?php
require_once __DIR__ . '/_init.php';
require_once __DIR__ . '/_layout.php';
admin_require_role([
    'admin',
    'konten'
]);
$pdo = admin_db();
$error = '';
$editing = null;

$categories = $pdo->query('SELECT * FROM rental_article_categories ORDER BY sort_order ASC, name ASC')->fetchAll();

function article_unique_slug($pdo, $slug, $ignoreId = 0) {
    $base = $slug !== '' ? $slug : 'artikel';
    $candidate = $base;
    $counter = 2;
    while (true) {
        $stmt = $pdo->prepare('SELECT id FROM rental_articles WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute([$candidate, (int)$ignoreId]);
        if (!$stmt->fetchColumn()) return $candidate;
        $candidate = $base . '-' . $counter;
        $counter++;
    }
}

if (isset($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM rental_articles WHERE id = ?');
    $q->execute([(int)$_GET['edit']]);
    $editing = $q->fetch() ?: null;
}

$form = [
    'id' => $editing['id'] ?? 0,
    'title' => $editing['title'] ?? '',
    'slug' => $editing['slug'] ?? '',
    'excerpt' => $editing['excerpt'] ?? '',
    'content' => $editing['content'] ?? '',
    'category_id' => $editing['category_id'] ?? '',
    'cover_image' => $editing['cover_image'] ?? null,
    'author' => $editing['author'] ?? 'Tim CV. Simpati Trans',
    'status' => $editing['status'] ?? 'draf',
    'is_featured' => $editing['is_featured'] ?? 0,
    'meta_title' => $editing['meta_title'] ?? '',
    'meta_description' => $editing['meta_description'] ?? '',
    'focus_keyword' => $editing['focus_keyword'] ?? '',
    'noindex' => $editing['noindex'] ?? 0,
    'published_at' => $editing['published_at'] ?? '',
];
$showForm = isset($_GET['new']) || $editing;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $existing = null;
            if ($id) {
                $q = $pdo->prepare('SELECT * FROM rental_articles WHERE id = ?');
                $q->execute([$id]);
                $existing = $q->fetch();
                if (!$existing) throw new RuntimeException('Artikel tidak ditemukan.');
            }

            $title = trim($_POST['title'] ?? '');
            if ($title === '') throw new RuntimeException('Judul artikel wajib diisi.');

            $slugInput = trim($_POST['slug'] ?? '');
            $slug = article_unique_slug($pdo, slugify($slugInput !== '' ? $slugInput : $title), $id);
            $categoryId = (int)($_POST['category_id'] ?? 0);
            if ($categoryId <= 0) {
                $categoryId = null;
            } else {
                $check = $pdo->prepare('SELECT id FROM rental_article_categories WHERE id = ?');
                $check->execute([$categoryId]);
                if (!$check->fetchColumn()) $categoryId = null;
            }

            $status = ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf';
            $publishedRaw = trim($_POST['published_at'] ?? '');
            $publishedAt = null;
            if ($publishedRaw !== '') {
                $timestamp = strtotime(str_replace('T', ' ', $publishedRaw));
                if ($timestamp) $publishedAt = date('Y-m-d H:i:s', $timestamp);
            }
            if ($status === 'terbit' && !$publishedAt) $publishedAt = date('Y-m-d H:i:s');

            $author = trim($_POST['author'] ?? '');
            if ($author === '') $author = 'Tim CV. Simpati Trans';

            $metaTitle = trim($_POST['meta_title'] ?? '');
            $metaDescription = trim($_POST['meta_description'] ?? '');
            $focusKeyword = trim($_POST['focus_keyword'] ?? '');
            $noindex = isset($_POST['noindex']) ? 1 : 0;
            $excerpt = trim($_POST['excerpt'] ?? '');
            $content = sanitize_article_html($_POST['content'] ?? '');

            $removeCover = ($_POST['remove_cover'] ?? '0') === '1';
            $uploadedCover = admin_upload('cover', 'articles');
            if ($uploadedCover) {
                $cover = $uploadedCover;
            } elseif ($removeCover) {
                $cover = null;
            } else {
                $cover = $existing['cover_image'] ?? null;
            }

            $data = [
                $title,
                $slug,
                $excerpt !== '' ? $excerpt : null,
                $content !== '' ? $content : null,
                $categoryId,
                $cover,
                $author,
                $status,
                isset($_POST['is_featured']) ? 1 : 0,
                $metaTitle !== '' ? $metaTitle : null,
                $metaDescription !== '' ? $metaDescription : null,
                $focusKeyword !== '' ? $focusKeyword : null,
                $noindex,
                $publishedAt,
            ];

            if ($id) {
                $pdo->prepare('UPDATE rental_articles SET title=?,slug=?,excerpt=?,content=?,category_id=?,cover_image=?,author=?,status=?,is_featured=?,meta_title=?,meta_description=?,focus_keyword=?,noindex=?,published_at=? WHERE id=?')
                    ->execute(array_merge($data, [$id]));
                if (!empty($existing['cover_image']) && $cover !== $existing['cover_image']) {
                    admin_delete_upload($existing['cover_image']);
                }
            } else {
                $pdo->prepare('INSERT INTO rental_articles(title,slug,excerpt,content,category_id,cover_image,author,status,is_featured,meta_title,meta_description,focus_keyword,noindex,published_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute($data);
                $id = (int)$pdo->lastInsertId();
            }

            admin_log('save', 'articles', $id, null, ['title' => $title]);
            admin_flash('success', 'Artikel berhasil disimpan.');
            redirect(admin_url('articles.php?edit=' . $id));
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $q = $pdo->prepare('SELECT cover_image FROM rental_articles WHERE id = ?');
            $q->execute([$id]);
            $cover = $q->fetchColumn();
            if ($cover) admin_delete_upload($cover);
            $pdo->prepare('DELETE FROM rental_articles WHERE id = ?')->execute([$id]);
            admin_log('delete', 'articles', $id);
            admin_flash('success', 'Artikel dihapus.');
            redirect(admin_url('articles.php'));
        }

        if ($action === 'toggle') {
            $id = (int)($_POST['id'] ?? 0);
            $q = $pdo->prepare('SELECT status, published_at FROM rental_articles WHERE id = ?');
            $q->execute([$id]);
            $row = $q->fetch();
            if (!$row) throw new RuntimeException('Artikel tidak ditemukan.');
            if ($row['status'] === 'terbit') {
                $pdo->prepare("UPDATE rental_articles SET status='draf' WHERE id = ?")->execute([$id]);
            } else {
                $publishedAt = $row['published_at'] ?: date('Y-m-d H:i:s');
                $pdo->prepare("UPDATE rental_articles SET status='terbit', published_at=? WHERE id = ?")->execute([$publishedAt, $id]);
            }
            admin_log('update', 'articles', $id, null, ['status' => $row['status'] === 'terbit' ? 'draf' : 'terbit']);
            admin_flash('success', 'Status artikel diperbarui.');
            redirect(admin_url('articles.php'));
        }
    } catch (Throwable $e) {
        $error = $e->getMessage();
        $showForm = true;
        $form = [
            'id' => (int)($_POST['id'] ?? 0),
            'title' => trim($_POST['title'] ?? ''),
            'slug' => trim($_POST['slug'] ?? ''),
            'excerpt' => trim($_POST['excerpt'] ?? ''),
            'content' => sanitize_article_html($_POST['content'] ?? ''),
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'cover_image' => $editing['cover_image'] ?? null,
            'author' => trim($_POST['author'] ?? ''),
            'status' => ($_POST['status'] ?? 'draf') === 'terbit' ? 'terbit' : 'draf',
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'meta_title' => trim($_POST['meta_title'] ?? ''),
            'meta_description' => trim($_POST['meta_description'] ?? ''),
            'focus_keyword' => trim($_POST['focus_keyword'] ?? ''),
            'noindex' => isset($_POST['noindex']) ? 1 : 0,
            'published_at' => trim($_POST['published_at'] ?? ''),
        ];
    }
}

/* ---------- Daftar artikel ---------- */
$search = trim($_GET['q'] ?? '');
$categoryFilter = (int)($_GET['category'] ?? 0);
$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, ['draf', 'terbit'], true)) $statusFilter = '';

$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(a.title LIKE ? OR a.slug LIKE ? OR a.excerpt LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($categoryFilter > 0) {
    $where[] = 'a.category_id = ?';
    $params[] = $categoryFilter;
}
if ($statusFilter !== '') {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM rental_articles a {$whereSql}");
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();

$perPage = 15;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$listStmt = $pdo->prepare("SELECT a.*, c.name AS category_name, c.slug AS category_slug
    FROM rental_articles a
    LEFT JOIN rental_article_categories c ON c.id = a.category_id
    {$whereSql}
    ORDER BY COALESCE(a.published_at, a.created_at) DESC, a.id DESC
    LIMIT {$perPage} OFFSET {$offset}");
$listStmt->execute($params);
$rows = $listStmt->fetchAll();

$queryParams = $_GET;
unset($queryParams['page']);
$queryBase = http_build_query($queryParams);

$quillHead = '<link rel="stylesheet" href="https://cdn.quilljs.com/1.3.7/quill.snow.css">
<style>
  #articleEditor { min-height: 280px; background: #fff; }
  .article-editor-wrap .ql-toolbar { border-radius: 10px 10px 0 0; border-color: #dbe3ef; }
  .article-editor-wrap .ql-container { border-radius: 0 0 10px 10px; border-color: #dbe3ef; font-family: inherit; font-size: .95rem; }
  .art-thumb { width: 62px; height: 46px; border-radius: 8px; overflow: hidden; display: inline-block; vertical-align: middle; flex: none; }
  .art-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
  .list-toolbar { display: flex; gap: 10px; flex-wrap: wrap; align-items: end; margin-bottom: 16px; }
  .list-toolbar .field { margin: 0; min-width: 150px; }
  .list-toolbar .field input, .list-toolbar .field select { margin: 0; }
  .pagination { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 16px; }
  .pagination a, .pagination span { padding: 7px 12px; border-radius: 8px; border: 1px solid #dbe3ef; font-size: .85rem; color: #334155; }
  .pagination .active { background: #0746b0; border-color: #0746b0; color: #fff; }
</style>';

admin_header('Artikel', 'articles', $quillHead);
?>
<div class="page-head">
    <div>
        <h2>Manajemen artikel</h2>
        <p>Tulis, kelola, dan terbitkan artikel untuk website.</p>
    </div>
    <a class="btn btn-primary" href="<?= h(admin_url('articles.php?new=1')) ?>">+ Tulis Artikel</a>
</div>
<?php if ($error): ?>
<div class="alert alert-error"><?= h($error) ?></div>
<?php endif; ?>

<?php if ($showForm): ?>
<section class="card" style="margin-bottom:24px">
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:16px">
        <h3 class="card-title" style="margin:0"><?= $form['id'] ? 'Edit Artikel' : 'Artikel Baru' ?></h3>
        <?php if ($form['id']): ?>
        <a class="btn btn-secondary btn-small" href="<?= h(base_url('artikel-detail.php?slug=' . rawurlencode($form['slug']) . ($form['status'] === 'terbit' ? '' : '&preview=1'))) ?>" target="_blank" rel="noopener"><?= $form['status'] === 'terbit' ? 'Lihat Artikel' : 'Pratinjau' ?></a>
        <?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data" id="articleForm">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= h($form['id']) ?>">
        <input type="hidden" name="content" id="articleContent" value="">

        <div class="form-grid">
            <div class="field">
                <label>Judul Artikel *</label>
                <input name="title" id="articleTitle" required value="<?= h($form['title']) ?>" placeholder="Contoh: Wisata Toraja dari Makassar">
            </div>
            <div class="field">
                <label>Slug URL</label>
                <input name="slug" id="articleSlug" value="<?= h($form['slug']) ?>" placeholder="otomatis dari judul">
                <small class="muted">Kosongkan agar dibuat otomatis.</small>
            </div>
        </div>

        <div class="form-grid" style="margin-top:13px">
            <div class="field">
                <label>Kategori</label>
                <select name="category_id">
                    <option value="">— Tanpa kategori —</option>
                    <?php foreach ($categories as $category): ?>
                    <option value="<?= (int)$category['id'] ?>"<?= admin_option($category['id'], $form['category_id']) ?>><?= h($category['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Penulis</label>
                <input name="author" value="<?= h($form['author'] ?: 'Tim CV. Simpati Trans') ?>">
            </div>
        </div>

        <div class="field" style="margin-top:13px">
            <label>Ringkasan / Excerpt</label>
            <textarea name="excerpt" rows="3" maxlength="400" placeholder="Ringkasan singkat yang tampil di kartu artikel dan hasil pencarian."><?= h($form['excerpt']) ?></textarea>
        </div>

        <div class="field article-editor-wrap" style="margin-top:13px">
            <label>Isi Artikel *</label>
            <div id="articleEditor"><?= $form['content'] ?></div>
        </div>

        <div class="form-grid" style="margin-top:16px">
            <div class="field">
                <label>Status</label>
                <select name="status">
                    <option value="draf"<?= admin_option('draf', $form['status']) ?>>Draf</option>
                    <option value="terbit"<?= admin_option('terbit', $form['status']) ?>>Terbit</option>
                </select>
            </div>
            <div class="field">
                <label>Tanggal Terbit</label>
                <input type="datetime-local" name="published_at" value="<?= h($form['published_at'] ? date('Y-m-d\TH:i', strtotime($form['published_at'])) : '') ?>">
                <small class="muted">Kosongkan untuk memakai waktu sekarang saat diterbitkan.</small>
            </div>
        </div>

        <div class="field" style="margin-top:13px">
            <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                <input type="checkbox" name="is_featured" value="1"<?= !empty($form['is_featured']) ? ' checked' : '' ?>>
                Tandai sebagai artikel unggulan (tampil besar di halaman Artikel)
            </label>
        </div>

        <div class="field" style="margin-top:13px">
            <label>Gambar Cover</label>
            <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
            <small class="muted">JPG, PNG, atau WEBP maksimal 5 MB. Jika kosong, cover otomatis memakai tema warna kategori.</small>
            <?php if (!empty($form['cover_image'])): ?>
            <div style="margin-top:10px;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
                <img src="<?= h(base_url($form['cover_image'])) ?>" alt="Cover artikel" style="max-width:220px;max-height:130px;border-radius:10px;object-fit:cover">
                <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                    <input type="checkbox" name="remove_cover" value="1"> Hapus cover saat menyimpan
                </label>
            </div>
            <?php endif; ?>
        </div>

        <div class="form-grid" style="margin-top:16px">
            <div class="field">
                <label>Meta Title (SEO)</label>
                <input name="meta_title" maxlength="200" value="<?= h($form['meta_title']) ?>" placeholder="Kosongkan untuk memakai judul artikel">
            </div>
            <div class="field">
                <label>Meta Description (SEO)</label>
                <input name="meta_description" maxlength="255" value="<?= h($form['meta_description']) ?>" placeholder="Kosongkan untuk memakai ringkasan">
            </div>
            <div class="field">
                <label>Focus Keyword</label>
                <input name="focus_keyword" maxlength="120" value="<?= h($form['focus_keyword']) ?>" placeholder="Misal: sewa mobil lepas kunci">
                <small class="muted"> dipakai sebagai panduan internal link dan keywords pada structured data, bukan meta keywords.</small>
            </div>
        </div>
        <div class="field" style="margin-top:13px">
            <label style="display:flex;gap:8px;align-items:center;font-weight:400">
                <input type="checkbox" name="noindex" value="1"<?= !empty($form['noindex']) ? ' checked' : '' ?>>
                Jangan indeks artikel ini di mesin pencari (<code>noindex,follow</code>)
            </label>
        </div>

        <div class="form-actions">
            <a class="btn btn-secondary" href="<?= h(admin_url('articles.php')) ?>">Batal</a>
            <button class="btn btn-primary">Simpan Artikel</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="card">
    <h3 class="card-title">Daftar Artikel (<?= (int)$totalRows ?>)</h3>

    <form class="list-toolbar" method="get" action="<?= h(admin_url('articles.php')) ?>">
        <div class="field">
            <label>Cari</label>
            <input type="search" name="q" value="<?= h($search) ?>" placeholder="Judul / slug">
        </div>
        <div class="field">
            <label>Kategori</label>
            <select name="category">
                <option value="0">Semua</option>
                <?php foreach ($categories as $category): ?>
                <option value="<?= (int)$category['id'] ?>"<?= admin_option($category['id'], $categoryFilter) ?>><?= h($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label>Status</label>
            <select name="status">
                <option value="">Semua</option>
                <option value="terbit"<?= admin_option('terbit', $statusFilter) ?>>Terbit</option>
                <option value="draf"<?= admin_option('draf', $statusFilter) ?>>Draf</option>
            </select>
        </div>
        <button class="btn btn-secondary btn-small">Terapkan</button>
        <?php if ($search !== '' || $categoryFilter || $statusFilter !== ''): ?>
        <a class="btn btn-secondary btn-small" href="<?= h(admin_url('articles.php')) ?>">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Artikel</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Views</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$rows): ?>
                <tr><td colspan="6" class="empty-state">Belum ada artikel.</td></tr>
                <?php else: foreach ($rows as $row): $theme = article_cover_theme($row); ?>
                <tr>
                    <td>
                        <div style="display:flex;gap:10px;align-items:center">
                            <span class="art-thumb" style="background:linear-gradient(135deg,<?= h($theme['from']) ?>,<?= h($theme['to']) ?>)">
                                <?php if (!empty($row['cover_image'])): ?>
                                <img src="<?= h(base_url($row['cover_image'])) ?>" alt="">
                                <?php endif; ?>
                            </span>
                            <div>
                                <b><?= h($row['title']) ?></b><br>
                                <small class="muted"><?= h($row['slug']) ?></small>
                                <?php if (!empty($row['is_featured'])): ?><span class="badge badge-success" style="margin-left:6px">Unggulan</span><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= h($row['category_name'] ?: '—') ?></td>
                    <td><span class="badge badge-<?= h(admin_status_class($row['status'])) ?>"><?= h(admin_status_label($row['status'])) ?></span></td>
                    <td><?= (int)$row['views'] ?></td>
                    <td><?= h(admin_date($row['published_at'] ?: $row['created_at'])) ?></td>
                    <td>
                        <div class="inline-form">
                            <a class="btn btn-secondary btn-small" href="<?= h(admin_url('articles.php?edit=' . $row['id'])) ?>">Edit</a>
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="btn btn-secondary btn-small"><?= $row['status'] === 'terbit' ? 'Jadikan Draf' : 'Terbitkan' ?></button>
                            </form>
                            <a class="btn btn-secondary btn-small" href="<?= h(base_url('artikel-detail.php?slug=' . rawurlencode($row['slug']) . ($row['status'] === 'terbit' ? '' : '&preview=1'))) ?>" target="_blank" rel="noopener"><?= $row['status'] === 'terbit' ? 'Lihat' : 'Pratinjau' ?></a>
                            <form method="post" onsubmit="return confirm('Hapus artikel ini?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="btn btn-danger btn-small">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a class="<?= $i === $page ? 'active' : '' ?>" href="<?= h(admin_url('articles.php?' . ($queryBase !== '' ? $queryBase . '&' : '') . 'page=' . $i)) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
</section>

<?php
$quillScripts = '<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
(function () {
  var editorEl = document.getElementById("articleEditor");
  var form = document.getElementById("articleForm");
  if (!editorEl || !form || typeof Quill === "undefined") return;

  var quill = new Quill("#articleEditor", {
    theme: "snow",
    placeholder: "Tulis isi artikel di sini...",
    modules: {
      toolbar: [
        [{ header: [2, 3, false] }],
        ["bold", "italic", "underline", "strike"],
        [{ list: "ordered" }, { list: "bullet" }],
        ["blockquote", "link"],
        ["clean"]
      ]
    }
  });

  var titleInput = document.getElementById("articleTitle");
  var slugInput = document.getElementById("articleSlug");
  var slugTouched = slugInput && slugInput.value.trim() !== "";
  if (slugInput) {
    slugInput.addEventListener("input", function () { slugTouched = true; });
  }
  if (titleInput && slugInput) {
    titleInput.addEventListener("input", function () {
      if (slugTouched) return;
      slugInput.value = titleInput.value
        .toLowerCase()
        .normalize("NFKD").replace(/[^\w\s-]/g, "")
        .trim().replace(/\s+/g, "-").replace(/-+/g, "-");
    });
  }

  form.addEventListener("submit", function () {
    document.getElementById("articleContent").value = quill.root.innerHTML;
  });
})();
</script>';
admin_footer($quillScripts);
?>
