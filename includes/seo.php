<?php
/**
 * Meta SEO, Open Graph, Twitter Card, dan structured data (schema.org).
 *
 * Dipakai halaman publik CV. Simpati Trans. Semua URL dibentuk absolut dari
 * request berjalan, sehingga canonical dan OG tetap benar saat situs diakses
 * dari localhost (XAMPP) maupun domain produksi.
 *
 * File ini dimuat otomatis oleh includes/functions.php.
 */

if (!function_exists('seo_origin')) {
    /**
     * Skema + host request saat ini, tanpa trailing slash.
     * Contoh: https://simpatitrans.com
     */
    function seo_origin(): string
    {
        $scheme = is_https() ? 'https' : 'http';
        $host = trim((string)($_SERVER['HTTP_HOST'] ?? ''));
        if ($host === '') {
            $host = 'localhost';
        }
        return $scheme . '://' . $host;
    }
}

if (!function_exists('seo_url')) {
    /**
     * URL absolut halaman. Path kosong berarti beranda.
     */
    function seo_url(string $path = '', array $params = []): string
    {
        $path = ltrim(str_replace('\\', '/', trim($path)), '/');

        // Normalisasi URL bersih: hilangkan .php pada halaman publik.
        if ($path === 'index.php') {
            $path = '';
        } elseif ($path === 'artikel-detail.php' && isset($params['slug']) && $params['slug'] !== '') {
            $path = 'artikel/' . rawurlencode((string)$params['slug']);
            unset($params['slug']);
        } elseif (substr($path, -4) === '.php') {
            $path = substr($path, 0, -4);
        }

        $url = seo_origin() . base_url($path);
        $url = str_replace(' ', '%20', $url);

        if ($params !== []) {
            $url .= (strpos($url, '?') === false ? '?' : '&')
                . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }

        return $url;
    }
}

if (!function_exists('seo_asset_url')) {
    /**
     * URL absolut untuk aset (gambar) agar bisa dipakai og:image.
     */
    function seo_asset_url(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if (preg_match('~^https?://~i', $path)) {
            return $path;
        }

        $url = seo_origin() . base_url(ltrim(str_replace('\\', '/', $path), '/'));
        return str_replace(' ', '%20', $url);
    }
}

if (!function_exists('seo_website_schema')) {
    function seo_website_schema(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => seo_url('') . '#website',
            'url' => seo_url(''),
            'name' => 'CV. Simpati Trans Makassar',
            'inLanguage' => 'id-ID',
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => seo_url('artikel') . '?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }
}

if (!function_exists('seo_business_schema')) {
    /**
     * Profil organisasi (TravelAgency sekaligus LocalBusiness) untuk semua
     * halaman publik. Membantu Google menampilkan alamat, telepon, dan jam.
     */
    function seo_business_schema(): array
    {
        $phone = function_exists('wa_number') ? wa_number() : (defined('WA_NUMBER') ? WA_NUMBER : '');
        $email = function_exists('get_setting')
            ? get_setting('email', 'simpatitransmks03@gmail.com')
            : 'simpatitransmks03@gmail.com';
        $address = function_exists('get_setting')
            ? get_setting('alamat', 'Jl. Adyaksa Baru No.40, Pandang, Panakkukang, Makassar 90231')
            : 'Jl. Adyaksa Baru No.40, Pandang, Panakkukang, Makassar 90231';

        $sameAs = [];
        if (function_exists('get_setting')) {
            foreach (['instagram', 'facebook', 'tiktok', 'youtube'] as $key) {
                $url = trim((string)get_setting($key, ''));
                if ($url !== '' && $url !== '#' && preg_match('~^https?://~i', $url)) {
                    $sameAs[] = $url;
                }
            }
        }

        $schema = [
            '@type' => ['TravelAgency', 'LocalBusiness'],
            '@id' => seo_url('') . '#organisasi',
            'name' => 'CV. Simpati Trans Makassar',
            'alternateName' => 'Simpati Trans Makassar',
            'url' => seo_url(''),
            'description' => 'Rental mobil lepas kunci dan + driver, paket tour, serta antar-jemput bandara di Makassar dan Sulawesi Selatan.',
            'logo' => seo_asset_url('assets/logo.png'),
            'image' => seo_asset_url('assets/ikon makassar lanscape.jpg'),
            'email' => $email,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $address,
                'addressLocality' => 'Makassar',
                'addressRegion' => 'Sulawesi Selatan',
                'postalCode' => '90231',
                'addressCountry' => 'ID',
            ],
            'areaServed' => [
                '@type' => 'AdministrativeArea',
                'name' => 'Sulawesi Selatan',
            ],
            'openingHoursSpecification' => [[
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                'opens' => '00:00',
                'closes' => '23:59',
            ]],
            'priceRange' => 'Rp',
        ];

        if ($phone !== '') {
            $schema['telephone'] = '+' . preg_replace('/\D+/', '', $phone);
        }
        if ($sameAs !== []) {
            $schema['sameAs'] = array_values(array_unique($sameAs));
        }

        /* Rating dihitung dari testimoni aktif; kosong berarti tidak ditampilkan. */
        if (function_exists('testimonial_rating_summary')) {
            try {
                $summary = testimonial_rating_summary();
                if ($summary['count'] > 0 && $summary['average'] !== null) {
                    $schema['aggregateRating'] = [
                        '@type' => 'AggregateRating',
                        'ratingValue' => (string)$summary['average'],
                        'reviewCount' => (int)$summary['count'],
                        'bestRating' => '5',
                        'worstRating' => '1',
                    ];
                }
            } catch (Throwable $e) {
                /* Schema tetap valid walau database belum tersedia. */
            }
        }

        return $schema;
    }
}

if (!function_exists('seo_testimonial_review_schemas')) {
    /**
     * Node Review JSON-LD untuk tiap testimoni aktif.
     * Hanya data yang benar-benar tersimpan yang dipakai: tidak ada angka
     * atau nama yang dibuat-buat.
     */
    function seo_testimonial_review_schemas(array $testimonials = []): array
    {
        $nodes = [];
        foreach ($testimonials as $t) {
            $body = trim((string)($t['content'] ?? ''));
            $name = trim((string)($t['customer_name'] ?? ''));
            $rating = max(1, min(5, (int)($t['rating'] ?? 0)));
            if ($body === '' || $name === '' || $rating < 1) continue;

            $published = trim((string)($t['trip_date'] ?? ''));
            if ($published === '') $published = trim((string)($t['created_at'] ?? ''));
            $publishedAt = $published !== '' ? strtotime($published) : false;
            $published = $publishedAt !== false ? date('c', $publishedAt) : '';

            $review = [
                '@type' => 'Review',
                '@id' => seo_url('') . '#ulasan-' . (int)($t['id'] ?? 0),
                'itemReviewed' => [
                    '@type' => 'LocalBusiness',
                    '@id' => seo_url('') . '#organisasi',
                    'name' => 'CV. Simpati Trans Makassar',
                ],
                'author' => ['@type' => 'Person', 'name' => $name],
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (string)$rating,
                    'bestRating' => '5',
                    'worstRating' => '1',
                ],
                'reviewBody' => $body,
            ];

            /* Gambar hanya diambil dari foto nyata yang tersimpan di database. */
            if (function_exists('testimonial_photos')) {
                $images = [];
                foreach (testimonial_photos((int)($t['id'] ?? 0), $t['photo'] ?? '') as $path) {
                    $imageUrl = seo_asset_url($path);
                    if ($imageUrl !== '') $images[] = $imageUrl;
                }
                if ($images !== []) $review['image'] = array_values(array_unique($images));
            }

            if ($published !== '') $review['datePublished'] = $published;
            $sourceUrl = function_exists('testimonial_source_url') ? testimonial_source_url($t['source_url'] ?? '') : '';
            if ($sourceUrl !== '') $review['url'] = $sourceUrl;
            $nodes[] = $review;
        }
        return $nodes;
    }
}

if (!function_exists('seo_json_ld')) {
    /**
     * Bungkus beberapa node schema menjadi satu blok @graph.
     */
    function seo_json_ld(array $nodes): string
    {
        $graph = [];
        foreach ($nodes as $node) {
            if (is_array($node) && $node !== []) {
                $graph[] = $node;
            }
        }
        if ($graph === []) {
            return '';
        }

        $json = json_encode(
            ['@context' => 'https://schema.org', '@graph' => $graph],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP
        );
        if ($json === false) {
            return '';
        }

        return '<script type="application/ld+json">' . $json . '</script>';
    }
}

if (!function_exists('seo_meta')) {
    /**
     * Cetak canonical + Open Graph + Twitter Card + JSON-LD untuk satu halaman.
     *
     * Opsi:
     * - title       : judul untuk OG/Twitter (wajib diisi agar akurat)
     * - description : deskripsi untuk OG/Twitter
     * - path        : file relatif, kosong = beranda
     * - params      : query string tambahan
     * - image       : path aset gambar, default foto Makassar
     * - image_alt   : alt og:image
     * - type        : website|article
     * - schema      : array node schema tambahan
     */
    function seo_meta(array $options = []): string
    {
        $title = trim((string)($options['title'] ?? (defined('SITE_NAME') ? SITE_NAME : 'CV. Simpati Trans Makassar')));
        $description = trim((string)($options['description'] ?? ''));
        $type = (($options['type'] ?? 'website') === 'article') ? 'article' : 'website';
        $url = seo_url((string)($options['path'] ?? ''), (array)($options['params'] ?? []));
        $canonicalOption = trim((string)($options['canonical'] ?? ''));
        if ($canonicalOption !== '') {
            $url = preg_match('~^https?://~i', $canonicalOption)
                ? seo_canonical_url($canonicalOption)
                : seo_canonical_url(seo_url(ltrim(str_replace('\\', '/', $canonicalOption), '/')));
        }
        $image = seo_asset_url((string)($options['image'] ?? 'assets/ikon makassar lanscape.jpg'));
        $imageAlt = trim((string)($options['image_alt'] ?? $title));
        $robots = trim((string)($options['robots'] ?? ''));

        $pageKey = trim((string)($options['page_key'] ?? ''));
        if ($pageKey !== '') {
            $meta = seo_page_meta($pageKey, $options);
            $title = $meta['title'];
            $description = $meta['description'];
            $url = $meta['canonical'];
            $image = $meta['image'];
            $imageAlt = $meta['image_alt'];
            if ($meta['noindex'] && $robots === '') {
                $robots = 'noindex,follow';
            }
        }

        $tags = [];
        $verification = seo_verification_meta();
        if ($verification !== '') {
            $tags[] = $verification;
        }
        $tags[] = '<link rel="canonical" href="' . e($url) . '">';
        if ($robots !== '') {
            $tags[] = seo_robots_meta($robots);
        }
        $tags[] = '<meta property="og:type" content="' . e($type) . '">';
        $tags[] = '<meta property="og:site_name" content="CV. Simpati Trans Makassar">';
        $tags[] = '<meta property="og:locale" content="id_ID">';
        $tags[] = '<meta property="og:title" content="' . e($title) . '">';
        if ($description !== '') {
            $tags[] = '<meta property="og:description" content="' . e($description) . '">';
        }
        $tags[] = '<meta property="og:url" content="' . e($url) . '">';
        if ($image !== '') {
            $tags[] = '<meta property="og:image" content="' . e($image) . '">';
            $tags[] = '<meta property="og:image:alt" content="' . e($imageAlt) . '">';
            $tags[] = seo_image_meta((int)($options['image_width'] ?? 1200), (int)($options['image_height'] ?? 630));
        }

        $tags[] = '<meta name="twitter:card" content="summary_large_image">';
        $tags[] = '<meta name="twitter:title" content="' . e($title) . '">';
        if ($description !== '') {
            $tags[] = '<meta name="twitter:description" content="' . e($description) . '">';
        }
        if ($image !== '') {
            $tags[] = '<meta name="twitter:image" content="' . e($image) . '">';
        }

        $nodes = [seo_business_schema(), seo_website_schema()];
        foreach ((array)($options['schema'] ?? []) as $node) {
            $nodes[] = $node;
        }
        $jsonLd = seo_json_ld($nodes);
        if ($jsonLd !== '') {
            $tags[] = $jsonLd;
        }

        return implode("\n", $tags);
    }
}

if (!function_exists('seo_social_extra')) {
    /**
     * Tambahan untuk halaman artikel yang sudah punya og:title/description
     * sendiri di includes/article-chrome.php. Hanya melengkapi yang belum ada:
     * canonical, og:url, og:image, dan judul/deskripsi Twitter.
     */
    function seo_social_extra(array $options = []): string
    {
        $title = trim((string)($options['title'] ?? ''));
        $description = trim((string)($options['description'] ?? ''));
        $url = trim((string)($options['canonical'] ?? ''));
        if ($url === '') {
            $url = seo_url((string)($options['path'] ?? ''), (array)($options['params'] ?? []));
        }
        $url = seo_canonical_url($url);
        $image = seo_asset_url((string)($options['image'] ?? 'assets/ikon makassar lanscape.jpg'));
        $imageAlt = trim((string)($options['image_alt'] ?? $title));
        $robots = trim((string)($options['robots'] ?? ''));

        $tags = [];
        $tags[] = '<link rel="canonical" href="' . e($url) . '">';
        if ($robots !== '') {
            $tags[] = seo_robots_meta($robots);
        }
        $tags[] = '<meta property="og:url" content="' . e($url) . '">';
        if ($image !== '') {
            $tags[] = '<meta property="og:image" content="' . e($image) . '">';
            $tags[] = '<meta property="og:image:alt" content="' . e($imageAlt) . '">';
            $tags[] = seo_image_meta((int)($options['image_width'] ?? 1200), (int)($options['image_height'] ?? 630));
        }
        if ($title !== '') {
            $tags[] = '<meta name="twitter:title" content="' . e($title) . '">';
        }
        if ($description !== '') {
            $tags[] = '<meta name="twitter:description" content="' . e($description) . '">';
        }
        if ($image !== '') {
            $tags[] = '<meta name="twitter:image" content="' . e($image) . '">';
        }

        return implode("\n  ", $tags);
    }
}

if (!function_exists('seo_setting')) {
    /** Ambil pengaturan SEO dari rental_settings. */
    function seo_setting(string $key, string $default = ''): string
    {
        return function_exists('get_setting') ? (string)get_setting($key, $default) : $default;
    }
}

if (!function_exists('seo_verification_meta')) {
    /** Meta verifikasi Search Console / Bing (hanya dicetak bila diisi di admin). */
    function seo_verification_meta(): string
    {
        $tags = [];
        $gsc = trim(seo_setting('seo_gsc_verification'));
        $bing = trim(seo_setting('seo_bing_verification'));
        if ($gsc !== '') {
            $tags[] = '<meta name="google-site-verification" content="' . e($gsc) . '">';
        }
        if ($bing !== '') {
            $tags[] = '<meta name="msvalidate.01" content="' . e($bing) . '">';
        }
        return implode("\n", $tags);
    }
}

if (!function_exists('seo_robots_meta')) {
    /** Arahkan robots untuk halaman duplikat/preview. */
    function seo_robots_meta(string $directive = 'noindex,follow'): string
    {
        $directive = preg_replace('/[^a-z,]/i', '', $directive);
        return $directive === '' ? '' : '<meta name="robots" content="' . e($directive) . '">';
    }
}

if (!function_exists('seo_image_meta')) {
    /** Ukuran gambar untuk preview sosial (mencegah crop tidak konsisten). */
    function seo_image_meta(int $width = 1200, int $height = 630): string
    {
        $width = $width > 0 ? $width : 1200;
        $height = $height > 0 ? $height : 630;
        return '<meta property="og:image:width" content="' . $width . '">'
            . "\n" . '<meta property="og:image:height" content="' . $height . '">'
            . "\n" . '<meta property="og:image:type" content="image/jpeg">';
    }
}

if (!function_exists('seo_breadcrumb_node')) {
    /** Node BreadcrumbList untuk dimasukkan ke schema seo_meta(). */
    function seo_breadcrumb_node(array $trail): array
    {
        $items = [];
        $position = 1;
        foreach ($trail as $crumb) {
            $name = trim((string)($crumb['name'] ?? ''));
            if ($name === '') continue;
            $url = (string)($crumb['url'] ?? '');
            if ($url === '') continue;
            if (!preg_match('~^https?://~i', $url)) $url = seo_url(ltrim($url, '/'));
            $items[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $name,
                'item' => $url,
            ];
        }
        if ($items === []) return [];
        return [
            '@type' => 'BreadcrumbList',
            '@id' => seo_url('') . '#breadcrumb',
            'itemListElement' => $items,
        ];
    }
}

if (!function_exists('seo_breadcrumb_schema')) {
    /** JSON-LD BreadcrumbList dari array [['name'=>..,'url'=>..], ...]. */
    function seo_breadcrumb_schema(array $trail): string
    {
        $node = seo_breadcrumb_node($trail);
        return $node === [] ? '' : seo_json_ld([$node]);
    }
}

if (!function_exists('seo_faq_schema')) {
    /** JSON-LD FAQPage dari array [['q'=>..,'a'=>..], ...]. */
    function seo_faq_schema(array $faqs): string
    {
        $items = [];
        foreach ($faqs as $faq) {
            $q = trim((string)($faq['q'] ?? ''));
            $a = trim((string)($faq['a'] ?? ''));
            if ($q === '' || $a === '') continue;
            $items[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
            ];
        }
        if ($items === []) return '';
        return seo_json_ld([['@type' => 'FAQPage', 'mainEntity' => $items]]);
    }
}

if (!function_exists('seo_faq_from_content')) {
    /** Ambil pasangan h3 + p di bawah heading FAQ untuk schema FAQPage. */
    function seo_faq_from_content(string $html): array
    {
        $html = trim($html);
        if ($html === '' || !class_exists('DOMDocument')) return [];

        $doc = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML(
            '<?xml encoding="utf-8" ?><div id="faq-root">' . $html . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new DOMXPath($doc);
        $root = $xpath->query('//*[@id="faq-root"]')->item(0);
        if (!$root) return [];

        $faqs = [];
        $inFaq = false;
        foreach ($root->childNodes as $node) {
            if ($node->nodeType !== XML_ELEMENT_NODE) continue;
            $tag = strtolower($node->nodeName);
            $text = trim(preg_replace('/\s+/u', ' ', $node->textContent ?? ''));

            if ($tag === 'h2' || $tag === 'h3') {
                if (preg_match('/(pertanyaan|faq|tanya jawab|tanya-jawab)/iu', $text)) {
                    $inFaq = true;
                    continue;
                }
            }
            if ($tag === 'h2' && $inFaq) {
                break;
            }
            if (!$inFaq || $tag !== 'h3') {
                continue;
            }

            $question = $text;
            $answer = '';
            $next = $node->nextSibling;
            while ($next) {
                if ($next->nodeType === XML_ELEMENT_NODE) {
                    $nextTag = strtolower($next->nodeName);
                    if ($nextTag === 'h3' || $nextTag === 'h2') break;
                    if ($nextTag === 'p' && $answer === '') {
                        $answer = trim(preg_replace('/\s+/u', ' ', $next->textContent ?? ''));
                    }
                }
                $next = $next->nextSibling;
            }
            if ($question !== '' && $answer !== '') {
                $faqs[] = ['q' => $question, 'a' => $answer];
                if (count($faqs) >= 6) break;
            }
        }
        return $faqs;
    }
}

if (!function_exists('seo_page_override')) {
    /** Override meta halaman statis dari tabel rental_seo_pages. */
    function seo_page_override(string $pageKey): array
    {
        $pageKey = trim($pageKey);
        if ($pageKey === '' || !function_exists('getDB')) return [];
        try {
            $stmt = getDB()->prepare('SELECT meta_title,meta_description,canonical,og_image,noindex FROM rental_seo_pages WHERE page_key=? LIMIT 1');
            $stmt->execute([$pageKey]);
            $row = $stmt->fetch();
            return is_array($row) ? $row : [];
        } catch (Throwable $e) {
            return [];
        }
    }
}

if (!function_exists('seo_canonical_url')) {
    /** Pakai domain kanonis dari admin bila sudah diisi (untuk produksi). */
    function seo_canonical_url(string $url): string
    {
        $url = trim($url);
        if ($url === '') return $url;
        $domain = trim(seo_setting('seo_canonical_domain'));
        if ($domain === '') return $url;

        $domain = preg_replace('~^https?://~i', '', $domain);
        $domain = rtrim((string)$domain, '/');
        if ($domain === '' || preg_match('~\s~', $domain)) return $url;

        $scheme = is_https() ? 'https' : 'http';
        $path = (string)(parse_url($url, PHP_URL_PATH) ?: '/');
        $query = parse_url($url, PHP_URL_QUERY);
        return $scheme . '://' . $domain . $path . ($query ? '?' . $query : '');
    }
}

if (!function_exists('seo_page_meta')) {
    /** Gabungkan default halaman dengan override dari panel SEO admin. */
    function seo_page_meta(string $pageKey, array $options = []): array
    {
        $override = seo_page_override($pageKey);
        $defaultTitle = trim((string)($options['title'] ?? ''));
        $defaultDescription = trim((string)($options['description'] ?? ''));

        $title = trim((string)($override['meta_title'] ?? '')) ?: $defaultTitle;
        $description = trim((string)($override['meta_description'] ?? '')) ?: $defaultDescription;

        $path = (string)($options['path'] ?? '');
        $params = (array)($options['params'] ?? []);
        $canonical = trim((string)($override['canonical'] ?? ''));
        if ($canonical === '') {
            $canonical = seo_url($path, $params);
        } elseif (!preg_match('~^https?://~i', $canonical)) {
            $canonical = seo_url(ltrim(str_replace('\\', '/', $canonical), '/'));
        }
        $canonical = seo_canonical_url($canonical);

        $imagePath = trim((string)($override['og_image'] ?? ''))
            ?: (string)($options['image'] ?? 'assets/ikon makassar lanscape.jpg');

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'image' => seo_asset_url($imagePath),
            'image_alt' => trim((string)($options['image_alt'] ?? '')) ?: $title,
            'noindex' => !empty($override['noindex']),
        ];
    }
}
