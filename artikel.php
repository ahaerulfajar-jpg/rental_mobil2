<?php
require_once __DIR__ . '/includes/article-chrome.php';

$ctx = article_chrome_context();
$categories = get_article_categories();

$q = trim((string)($_GET['q'] ?? ''));
$activeCat = trim((string)($_GET['kategori'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'latest');
if (!in_array($sort, ['latest', 'oldest', 'views'], true)) $sort = 'latest';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 9;

$activeCatName = '';
foreach ($categories as $cat) {
    if ($cat['slug'] === $activeCat) {
        $activeCatName = $cat['name'];
        break;
    }
}
if ($activeCat !== '' && $activeCatName === '') $activeCat = '';

$listArgs = [
    'search' => $q,
    'category' => $activeCat,
    'order' => $sort,
];

$featuredList = [];
if ($q === '' && $activeCat === '') {
    $featuredList = get_articles(['featured' => 1, 'limit' => 3, 'order' => 'latest']);
    if ($featuredList) {
        // Unggulan selalu ditampilkan terpisah, jadi konsisten dikeluarkan dari grid
        // di semua halaman agar pagination tidak tumpang tindih.
        $listArgs['exclude_ids'] = array_column($featuredList, 'id');
    }
}

$total = count_articles($listArgs);
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) $page = $totalPages;
$featured = ($page === 1) ? $featuredList : [];
$listArgs['limit'] = $perPage;
$listArgs['offset'] = ($page - 1) * $perPage;
$articles = get_articles($listArgs);

$filterParams = [];
if ($q !== '') $filterParams['q'] = $q;
if ($activeCat !== '') $filterParams['kategori'] = $activeCat;
if ($sort !== 'latest') $filterParams['sort'] = $sort;

$buildUrl = function (array $overrides = []) use ($filterParams) {
    $params = array_merge($filterParams, $overrides);
    foreach ($params as $key => $value) {
        if ($value === null || $value === '') unset($params[$key]);
    }
    $qs = http_build_query($params);
    return 'artikel' . ($qs !== '' ? '?' . $qs : '');
};

$pageTitle = 'Artikel & Tips Perjalanan — CV. Simpati Trans Makassar';
$pageDescription = 'Kumpulan artikel, tips perjalanan, panduan rental mobil Makassar, info wisata Sulawesi Selatan, dan promo terbaru dari CV. Simpati Trans Makassar.';
if ($q !== '') {
    $pageTitle = 'Pencarian “' . $q . '” — Artikel CV. Simpati Trans';
    $pageDescription = 'Hasil pencarian artikel dengan kata kunci ' . $q . ' di website CV. Simpati Trans Makassar.';
} elseif ($activeCatName !== '') {
    $pageTitle = $activeCatName . ' — Artikel CV. Simpati Trans Makassar';
} elseif ($page > 1) {
    $pageTitle = 'Artikel & Tips Perjalanan (Halaman ' . $page . ') — CV. Simpati Trans';
}

$sorts = [
    'latest' => 'Terbaru',
    'oldest' => 'Terlama',
    'views' => 'Paling Dibaca',
];

$listParams = [];
if ($activeCat !== '') $listParams['kategori'] = $activeCat;
if ($q !== '') $listParams['q'] = $q;
if ($sort !== 'latest') $listParams['sort'] = $sort;
if ($page > 1) $listParams['page'] = $page;

/*
 * SEO: pencarian, filter, dan urutan dibuat noindex agar tidak muncul sebagai
 * halaman tipis ganda. Pagination tanpa filter memakai canonical ke dirinya
 * sendiri, tetap noindex karena semua artikel sudah ada di sitemap.
 */
$isFiltered = ($q !== '' || $activeCat !== '' || $sort !== 'latest');
$isVariant = $isFiltered || $page > 1;
$seoParams = ($page > 1 && !$isFiltered) ? ['page' => $page] : [];
$seoMeta = seo_page_meta('artikel', [
    'title' => $pageTitle,
    'description' => $pageDescription,
    'path' => 'artikel',
    'params' => $seoParams,
]);
$pageTitle = $seoMeta['title'];
$pageDescription = $seoMeta['description'];
$robotsDirective = ($isVariant || $seoMeta['noindex']) ? 'noindex,follow' : '';

$extraHead = seo_social_extra([
    'title' => $pageTitle,
    'description' => $pageDescription,
    'canonical' => $seoMeta['canonical'],
    'image' => $seoMeta['image'],
    'robots' => $robotsDirective,
]) . "\n  " . seo_breadcrumb_schema([
    ['name' => 'Beranda', 'url' => seo_url('')],
    ['name' => 'Artikel', 'url' => seo_url('artikel')],
]);

article_document_head($pageTitle, $pageDescription, $extraHead, 'website');
article_site_header('artikel');
?>
  <section class="page-hero" id="main-content" tabindex="-1">
    <div class="page-hero-bg"></div>
    <div class="page-hero-blobs"><span></span><span></span><span></span></div>
    <div class="container page-hero-grid reveal">
      <nav class="breadcrumb"><a href="<?= e(base_url('')) ?>">Beranda</a> <span>/</span> <span>Artikel</span></nav>
      <h1><?php if ($activeCatName !== ''): ?><?= e($activeCatName) ?><?php elseif ($q !== ''): ?>Hasil Pencarian<?php else: ?>Artikel &amp; Tips Perjalanan<?php endif; ?></h1>
      <p><?php if ($q !== ''): ?>Menampilkan artikel yang cocok dengan kata kunci “<b><?= e($q) ?></b>”.<?php elseif ($activeCatName !== ''): ?>Kumpulan artikel dalam kategori <?= e($activeCatName) ?>.<?php else: ?>Panduan rental mobil Makassar, tips wisata Sulawesi Selatan, dan informasi promo terbaru dari CV. Simpati Trans.<?php endif; ?></p>
    </div>
  </section>

  <section class="section">
    <div class="container">

      <div class="art-toolbar reveal">
        <form class="art-search" method="get" action="<?= e(base_url('artikel')) ?>" role="search">
          <svg><use href="#i-search"/></svg>
          <label class="sr-only" for="artSearch">Cari artikel</label>
          <input type="search" id="artSearch" name="q" value="<?= e($q) ?>" placeholder="Cari artikel… (mis. Toraja, lepas kunci, bandara)">
          <?php if ($activeCat !== ''): ?><input type="hidden" name="kategori" value="<?= e($activeCat) ?>"><?php endif; ?>
          <?php if ($sort !== 'latest'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>
          <button class="art-search-submit" type="submit" aria-label="Cari artikel"><svg><use href="#i-arrow"/></svg></button>
        </form>
        <form class="art-sort-form" method="get" action="<?= e(base_url('artikel')) ?>">
          <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <?php if ($activeCat !== ''): ?><input type="hidden" name="kategori" value="<?= e($activeCat) ?>"><?php endif; ?>
          <label for="artSort">Urutkan</label>
          <select id="artSort" name="sort" onchange="this.form.submit()">
            <?php foreach ($sorts as $value => $label): ?>
            <option value="<?= e($value) ?>"<?= $sort === $value ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>

      <div class="art-filters-wrap reveal">
        <div class="art-filters" id="artFilters">
          <a class="art-chip<?= $activeCat === '' ? ' active' : '' ?>" href="<?= e($buildUrl(['kategori' => null, 'page' => null])) ?>"><svg><use href="#i-filter"/></svg> Semua</a>
          <?php foreach ($categories as $cat): ?>
          <a class="art-chip<?= $activeCat === $cat['slug'] ? ' active' : '' ?>" href="<?= e($buildUrl(['kategori' => $cat['slug'], 'page' => null])) ?>"><?= e($cat['name']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($featured): ?>
      <div class="art-featured-block reveal">
        <div class="art-block-head">
          <div>
            <span class="eyebrow">Pilihan Editor</span>
            <h2>Artikel Unggulan</h2>
          </div>
          <p>Tulisan pilihan yang paling berguna untuk perjalanan Anda.</p>
        </div>
        <div class="art-featured">
          <?php foreach ($featured as $i => $item): ?>
          <?= render_article_card($item, $i, $i === 0 ? 'art-feat-main' : 'art-feat-mini') ?>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="art-block-head art-list-head reveal">
        <div>
          <span class="eyebrow"><?= $activeCatName !== '' ? 'Kategori' : 'Semua Tulisan' ?></span>
          <h2><?= $activeCatName !== '' ? e($activeCatName) : 'Artikel Terbaru' ?></h2>
        </div>
        <p class="art-count">
          <?php if ($total > 0): ?>
          Menampilkan <b><?= count($articles) ?></b> dari <b><?= (int)$total ?></b> artikel<?php if ($q !== ''): ?> untuk “<?= e($q) ?>”<?php endif; ?>
          <?php else: ?>
          Belum ada artikel yang cocok
          <?php endif; ?>
        </p>
      </div>

      <?php if ($articles): ?>
      <div class="blog-grid art-grid" id="artGrid">
        <?php foreach ($articles as $i => $item): ?>
        <?= render_article_card($item, $i) ?>
        <?php endforeach; ?>
      </div>
      <?php else: ?>
      <div class="art-empty" id="artEmpty">
        <svg><use href="#i-search"/></svg>
        <h3>Artikel tidak ditemukan</h3>
        <p>Coba kata kunci lain atau pilih kategori “Semua”.</p>
        <?php if ($q !== '' || $activeCat !== ''): ?>
        <a class="btn btn-outline" href="<?= e(base_url('artikel')) ?>" style="margin-top:1rem"><svg><use href="#i-arrow"/></svg> Lihat Semua Artikel</a>
        <?php endif; ?>
      </div>
      <?php endif; ?>

      <?php if ($totalPages > 1): ?>
      <nav class="art-pager" aria-label="Navigasi halaman artikel">
        <a class="art-page-btn<?= $page <= 1 ? ' is-disabled' : '' ?>" href="<?= $page <= 1 ? '#' : e($buildUrl(['page' => $page - 1])) ?>" aria-label="Halaman sebelumnya"><svg><use href="#i-chevL"/></svg> Sebelumnya</a>
        <div class="art-page-numbers">
          <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a class="art-page-num<?= $i === $page ? ' active' : '' ?>" href="<?= e($buildUrl(['page' => $i])) ?>"<?= $i === $page ? ' aria-current="page"' : '' ?>><?= $i ?></a>
          <?php endfor; ?>
        </div>
        <a class="art-page-btn<?= $page >= $totalPages ? ' is-disabled' : '' ?>" href="<?= $page >= $totalPages ? '#' : e($buildUrl(['page' => $page + 1])) ?>" aria-label="Halaman berikutnya">Berikutnya <svg><use href="#i-chevR"/></svg></a>
      </nav>
      <?php endif; ?>

    </div>
  </section>

  <section class="section soft">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Butuh Bantuan?</span>
        <h2>Siap Membantu Perjalanan Anda</h2>
        <p>Punya pertanyaan soal sewa mobil atau paket wisata? Tim CV. Simpati Trans siap membantu 24 jam.</p>
        <div class="divider-line"></div>
      </div>
      <div style="display:flex;gap:.9rem;flex-wrap:wrap;justify-content:center" class="reveal">
        <a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin bertanya')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Chat via WhatsApp</a>
        <a class="btn btn-outline" href="rental"><svg><use href="#i-car"/></svg> Lihat Armada</a>
        <a class="btn btn-outline" href="kontak"><svg><use href="#i-pin"/></svg> Hubungi Kami</a>
      </div>
    </div>
  </section>

<?php article_site_footer('<script src="' . e(asset_url('js/artikel.js')) . '"></script>'); ?>
