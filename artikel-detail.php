<?php
require_once __DIR__ . '/includes/article-chrome.php';

$ctx = article_chrome_context();
$slug = trim((string)($_GET['slug'] ?? ''));
$isPreview = isset($_GET['preview']) && is_logged_in();
$article = $slug !== '' ? get_article_by_slug($slug, !$isPreview, $isPreview) : null;

if (!$article) {
    http_response_code(404);
    article_document_head(
        'Artikel Tidak Ditemukan — CV. Simpati Trans Makassar',
        'Artikel yang Anda cari tidak tersedia atau sudah dipindahkan. Jelajahi artikel lain di CV. Simpati Trans.'
    );
    article_site_header('artikel');
    ?>
  <section class="page-hero" id="main-content" tabindex="-1">
    <div class="page-hero-bg"></div>
    <div class="page-hero-blobs"><span></span><span></span><span></span></div>
    <div class="container page-hero-grid reveal">
      <nav class="breadcrumb"><a href="<?= e(base_url('')) ?>">Beranda</a> <span>/</span> <a href="<?= e(base_url('artikel')) ?>">Artikel</a> <span>/</span> <span>Tidak Ditemukan</span></nav>
      <h1>Artikel tidak ditemukan</h1>
      <p>Maaf, artikel yang Anda cari tidak tersedia atau sudah dipindahkan.</p>
    </div>
  </section>
  <section class="section">
    <div class="container">
      <div class="art-empty" style="max-width:640px;margin:0 auto">
        <svg><use href="#i-search"/></svg>
        <h3>Halaman yang Anda cari tidak ada</h3>
        <p>Periksa kembali tautan, atau jelajahi kumpulan artikel dan tips perjalanan kami.</p>
        <div style="display:flex;gap:.7rem;flex-wrap:wrap;justify-content:center;margin-top:1.2rem">
          <a class="btn btn-primary" href="<?= e(base_url('artikel')) ?>"><svg><use href="#i-arrow"/></svg> Lihat Semua Artikel</a>
          <a class="btn btn-outline" href="<?= e(base_url('')) ?>"><svg><use href="#i-car"/></svg> Ke Beranda</a>
        </div>
      </div>
    </div>
  </section>
    <?php
    article_site_footer();
    exit;
}

$related = get_related_articles($article, 3);
$prevNext = get_prev_next_article($article);

$publishedAt = $article['published_at'] ?: ($article['created_at'] ?? date('Y-m-d H:i:s'));
$updatedAt = $article['updated_at'] ?: $publishedAt;
$dateLong = article_date($publishedAt);
$dateIso = date('c', strtotime($publishedAt));
$reading = article_reading_time($article['content'] ?? '');
$categoryName = trim((string)($article['category_name'] ?? '')) ?: 'Artikel';
$author = trim((string)($article['author'] ?? '')) ?: 'Tim CV. Simpati Trans';
$cover = trim((string)($article['cover_image'] ?? ''));
$coverSrc = $cover !== '' ? (preg_match('~^https?://~i', $cover) ? $cover : base_url($cover)) : '';
$theme = article_cover_theme($article);
$contentHtml = (string)($article['content'] ?? '');
$contentHtml = article_normalize_content_urls($contentHtml);
$tocHtml = article_toc($contentHtml, $contentHtml);
$excerpt = article_excerpt($article, 190);

$pageTitle = trim((string)($article['meta_title'] ?? '')) ?: $article['title'];
$pageDescription = trim((string)($article['meta_description'] ?? '')) ?: article_excerpt($article, 155);
$focusKeyword = trim((string)($article['focus_keyword'] ?? ''));
$noindexArticle = !empty($article['noindex']);
$robotsDirective = ($isPreview || $noindexArticle) ? 'noindex,follow' : '';

$canonical = seo_canonical_url(seo_url('artikel-detail.php', ['slug' => $article['slug']]));
$coverUrl = $cover !== '' ? seo_asset_url($cover) : '';
$ogImage = $coverUrl !== '' ? $cover : 'assets/ikon makassar lanscape.jpg';

$shareText = rawurlencode($article['title']);
$shareUrl = rawurlencode($canonical);

$jsonLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BlogPosting',
    'headline' => $article['title'],
    'description' => $pageDescription,
    'datePublished' => $dateIso,
    'dateModified' => date('c', strtotime($updatedAt)),
    'author' => ['@type' => 'Person', 'name' => $author],
    'publisher' => ['@type' => 'Organization', 'name' => 'CV. Simpati Trans Makassar'],
    'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonical],
    'articleSection' => $categoryName,
];
if ($focusKeyword !== '') $jsonLd['keywords'] = $focusKeyword;
if ($coverUrl !== '') $jsonLd['image'] = [$coverUrl];

$extraHead = seo_social_extra([
    'title' => $pageTitle,
    'description' => $pageDescription,
    'canonical' => $canonical,
    'image' => $ogImage,
    'image_alt' => $article['title'],
    'robots' => $robotsDirective,
]);
$extraHead .= "\n  " . '<meta property="article:published_time" content="' . e($dateIso) . '">'
    . "\n  " . '<meta property="article:section" content="' . e($categoryName) . '">'
    . "\n  " . seo_breadcrumb_schema([
        ['name' => 'Beranda', 'url' => seo_url('')],
        ['name' => 'Artikel', 'url' => seo_url('artikel')],
        ['name' => $article['title'], 'url' => $canonical],
    ])
    . "\n  " . '<script type="application/ld+json">' . json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';

$faqSchema = seo_faq_schema(seo_faq_from_content($contentHtml));
if ($faqSchema !== '') {
    $extraHead .= "\n  " . $faqSchema;
}

$headTitle = mb_strlen($pageTitle) < 48 ? $pageTitle . ' — CV. Simpati Trans' : $pageTitle;
article_document_head($headTitle, $pageDescription, $extraHead);
article_site_header('artikel');
?>
  <section class="page-hero page-hero-article" id="main-content" tabindex="-1">
    <div class="page-hero-bg"></div>
    <div class="page-hero-blobs"><span></span><span></span><span></span></div>
    <div class="container page-hero-grid reveal">
      <nav class="breadcrumb"><a href="<?= e(base_url('')) ?>">Beranda</a> <span>/</span> <a href="<?= e(base_url('artikel')) ?>">Artikel</a> <span>/</span> <span><?= e($categoryName) ?></span></nav>
      <span class="read-tag read-tag-hero"><?= e($categoryName) ?></span>
      <h1><?= e($article['title']) ?></h1>
      <?php if ($excerpt !== ''): ?><p><?= e($excerpt) ?></p><?php endif; ?>
    </div>
  </section>

  <section class="section">
    <div class="container">
      <?php if ($isPreview && $article['status'] !== 'terbit'): ?>
      <div class="preview-note"><svg><use href="#i-info"/></svg> Mode pratinjau — artikel ini belum diterbitkan dan hanya terlihat oleh admin.</div>
      <?php endif; ?>
      <div class="read-wrap reveal">

        <div class="read-meta">
          <span class="read-tag"><?= e($categoryName) ?></span>
          <span><svg><use href="#i-cal"/></svg> <time datetime="<?= e($dateIso) ?>"><?= e($dateLong) ?></time></span>
          <span><svg><use href="#i-clock"/></svg> <?= (int)$reading ?> menit baca</span>
          <span><svg><use href="#i-user"/></svg> <?= e($author) ?></span>
          <span><svg><use href="#i-cam"/></svg> <?= number_format((int)$article['views'], 0, ',', '.') ?> kali dibaca</span>
        </div>

        <?php if ($coverSrc !== ''): ?>
        <img class="read-hero-img" src="<?= e($coverSrc) ?>" alt="<?= e($article['title']) ?>" fetchpriority="high" decoding="async">
        <?php else: ?>
        <div class="read-hero-img read-hero-fallback" style="background:linear-gradient(135deg,<?= e($theme['from']) ?>,<?= e($theme['to']) ?>)">
          <svg viewBox="0 0 400 200" preserveAspectRatio="xMidYMid slice" style="color:<?= e($theme['ink']) ?>"><use href="#<?= e($theme['scene']) ?>"/></svg>
        </div>
        <?php endif; ?>

        <?php if ($tocHtml !== ''): ?>
        <?= $tocHtml ?>
        <?php endif; ?>

        <article class="read-content">
          <?php if ($contentHtml !== ''): ?>
          <?= $contentHtml ?>
          <?php else: ?>
          <p class="read-lead"><?= e(article_excerpt($article, 300)) ?></p>
          <?php endif; ?>
        </article>

        <div class="read-share">
          <span>Bagikan artikel ini:</span>
          <a href="https://wa.me/?text=<?= $shareText ?>%20-%20<?= $shareUrl ?>" target="_blank" rel="noopener" aria-label="Bagikan ke WhatsApp"><svg><use href="#i-wa"/></svg></a>
          <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrl ?>" target="_blank" rel="noopener" aria-label="Bagikan ke Facebook"><svg><use href="#i-fb"/></svg></a>
          <a href="https://twitter.com/intent/tweet?text=<?= $shareText ?>&amp;url=<?= $shareUrl ?>" target="_blank" rel="noopener" aria-label="Bagikan ke X"><svg><use href="#i-x"/></svg></a>
          <button class="read-copy" type="button" data-copy="<?= e($canonical) ?>" aria-label="Salin tautan artikel"><svg><use href="#i-copy"/></svg></button>
        </div>

        <div class="read-author">
          <div class="ra-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($author, 0, 1))) ?></div>
          <div>
            <strong><?= e($author) ?></strong>
            <span>Kontributor CV. Simpati Trans</span>
            <p>Menulis panduan perjalanan, tips sewa mobil, dan informasi wisata Sulawesi Selatan untuk membantu perjalanan Anda lebih mudah.</p>
          </div>
        </div>

        <div class="read-cta">
          <h3>Butuh Sewa Mobil di Makassar?</h3>
          <p>CV. Simpati Trans siap melayani 24 jam — lepas kunci maupun + driver, harga transparan tanpa biaya tersembunyi.</p>
          <div class="btn-row">
            <a class="btn btn-wa" href="<?= e(wa_link('Halo CV. Simpati Trans, saya ingin sewa mobil')) ?>" target="_blank" rel="noopener"><svg><use href="#i-wa"/></svg> Booking via WhatsApp</a>
            <a class="btn btn-white" href="rental"><svg><use href="#i-car"/></svg> Lihat Armada</a>
          </div>
        </div>

        <?php if ($prevNext['prev'] || $prevNext['next']): ?>
        <nav class="read-pager" aria-label="Navigasi artikel">
          <?php if ($prevNext['prev']): $prev = $prevNext['prev']; ?>
          <a class="read-pager-item read-pager-prev" href="<?= e(article_url($prev)) ?>">
            <span><svg><use href="#i-chevL"/></svg> Artikel Sebelumnya</span>
            <b><?= e($prev['title']) ?></b>
          </a>
          <?php else: ?><span></span><?php endif; ?>
          <?php if ($prevNext['next']): $next = $prevNext['next']; ?>
          <a class="read-pager-item read-pager-next" href="<?= e(article_url($next)) ?>">
            <span>Artikel Berikutnya <svg><use href="#i-chevR"/></svg></span>
            <b><?= e($next['title']) ?></b>
          </a>
          <?php endif; ?>
        </nav>
        <?php endif; ?>

      </div>
    </div>
  </section>

  <?php if ($related): ?>
  <section class="section soft">
    <div class="container">
      <div class="section-head reveal">
        <span class="eyebrow">Baca Juga</span>
        <h2>Artikel Terkait</h2>
        <div class="divider-line"></div>
      </div>
      <div class="read-next">
        <?php foreach ($related as $i => $item): ?>
        <?= render_article_card($item, $i) ?>
        <?php endforeach; ?>
      </div>
      <div style="text-align:center;margin-top:2.4rem" class="reveal">
        <a class="btn btn-outline" href="artikel"><svg><use href="#i-arrow"/></svg> Lihat Semua Artikel</a>
      </div>
    </div>
  </section>
  <?php endif; ?>

  <div class="read-toast" id="readToast" role="status" aria-live="polite"></div>

<?php article_site_footer('<script src="' . e(asset_url('js/artikel.js')) . '"></script><script src="' . e(asset_url('js/artikel-detail.js')) . '"></script>'); ?>
