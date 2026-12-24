<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/blog-functions.php';
require_once __DIR__ . '/../includes/markdown.php';

$activeTag = trim((string) ($_GET['tag'] ?? ''));
$activeCat = trim((string) ($_GET['category'] ?? 'all'));
if ($activeCat === '') {
    $activeCat = 'all';
}
$activeSearch = trim((string) ($_GET['q'] ?? ''));
$currentPage = 1;
$perPage = 6;

$isFiltered = ($activeTag !== '' || ($activeCat !== '' && $activeCat !== 'all') || $activeSearch !== '');

$allPosts = [];
$featuredPost = null;
$totalPosts = 0;
$totalPages = 1;
$categories = [];
$tagsByBlog = [];

try {
    $pdo = get_db();
    $categories = get_blog_categories($pdo);
    $fRow = $activeTag === '' ? get_featured_blog($pdo) : null;
    if ($fRow) {
        $fid = (int) $fRow['id'];
        $fWords = max(200, str_word_count(strip_tags((string) ($fRow['content'] ?? $fRow['excerpt'] ?? ''))));
        $featuredPost = [
            'id'             => $fid,
            'slug'           => $fRow['slug'],
            'title'          => $fRow['title'],
            'excerpt'        => $fRow['excerpt'],
            'author_name'    => trim((string) ($fRow['author_name'] ?? '')),
            'featured_image' => $fRow['featured_image'] ?: '/assets/images/Web-Development.webp',
            'category_name'  => $fRow['category_name'] ?: 'Engineering',
            'category_slug'  => $fRow['category_slug'] ?: 'webapps',
            'date_label'     => date('M j, Y', strtotime($fRow['published_at'] ?: $fRow['created_at'])),
            'read_time'      => max(3, (int) ceil($fWords / 200)) . ' min read',
        ];
    }

    $res = get_published_blogs_filtered($pdo, [
        'tag'        => $activeTag,
        'category'   => $activeCat,
        'q'          => $activeSearch,
        'page'       => $currentPage,
        'per_page'   => $perPage,
    ]);
    $totalPosts = $res['total'];
    $totalPages = $res['total_pages'];
    $currentPage = $res['page'];

    $blogIds = array_column($res['rows'], 'id');
    $tagsByBlog = get_tags_for_blogs($pdo, $blogIds);

    foreach ($res['rows'] as $row) {
        $bid = (int) $row['id'];
        $wordCount = max(200, str_word_count(strip_tags((string) ($row['content'] ?? $row['excerpt'] ?? ''))));
        $allPosts[] = [
            'id'             => $bid,
            'slug'           => $row['slug'],
            'title'          => $row['title'],
            'excerpt'        => $row['excerpt'],
            'featured_image' => $row['featured_image'] ?: '/assets/images/Web-Development.webp',
            'category_name'  => $row['category_name'] ?: 'Engineering',
            'category_slug'  => $row['category_slug'] ?: 'webapps',
            'date_label'     => date('M j, Y', strtotime($row['published_at'] ?: $row['created_at'])),
            'read_time'      => max(3, (int) ceil($wordCount / 200)) . ' min read',
            'tags'           => $tagsByBlog[$bid] ?? [],
        ];
    }
} catch (Throwable $ex) {
    $allPosts = [];
}

$buildQueryUrl = static function (array $overrides = []) use ($activeTag, $activeCat, $activeSearch, $currentPage): string {
    $q = [
        'tag'      => $overrides['tag'] ?? $activeTag,
        'category' => $overrides['category'] ?? $activeCat,
        'q'        => $overrides['q'] ?? $activeSearch,
        'page'     => $overrides['page'] ?? $currentPage,
    ];
    if ($q['tag'] === '') unset($q['tag']);
    if ($q['category'] === '' || $q['category'] === 'all') unset($q['category']);
    if ($q['q'] === '') unset($q['q']);
    if ((int) $q['page'] <= 1) unset($q['page']);
    $qs = http_build_query($q);
    return '/blogs' . ($qs !== '' ? '?' . $qs : '');
};

$blogsMdPath = md_resolve_path('pages', '/blogs');
$blogsMdDoc = $blogsMdPath ? md_parse_file($blogsMdPath) : null;
$blogsMeta = $blogsMdDoc ? $blogsMdDoc['meta'] : [];
$blogsDefaultTitle = ($blogsMeta['meta_title'] ?? '') !== '' ? $blogsMeta['meta_title'] : 'Technical Web Engineering Blogs & Insights — Sanjeev Kumar Malik';
$blogsDefaultDesc = ($blogsMeta['meta_description'] ?? '') !== '' ? $blogsMeta['meta_description'] : 'In-depth technical guides, WordPress engineering, UI/UX design patterns, Core Web Vitals, and e-commerce optimization authored for founders and technical teams.';
$blogsDefaultIntro = ($blogsMdDoc && $blogsMdDoc['summary'] !== '') ? $blogsMdDoc['summary'] : 'Practical, battle-tested perspectives on WordPress development, headless architecture, UI/UX conversions, and technical SEO written for founders and engineers.';

$pageHeading = $activeTag !== ''
    ? 'Articles Tagged #' . $activeTag
    : 'Engineering Blogs &amp; <span class="accent-highlight">Architectural Essays</span>';
$pageIntro = $activeTag !== ''
    ? 'Showing published technical articles and engineering guides tagged under #' . $activeTag . '.'
    : $blogsDefaultIntro;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $activeTag !== '' ? e('Articles Tagged #' . $activeTag) . ' | ' : '' ?><?= e($blogsDefaultTitle) ?></title>
  <meta name="description" content="<?= e($blogsDefaultDesc) ?>">
  <?php if ($isFiltered): ?>
    <meta name="robots" content="noindex, follow">
  <?php endif; ?>
  <meta property="og:type" content="website">
  <meta property="og:title" content="Technical Web Engineering Blogs &amp; Insights — Sanjeev Kumar Malik">
  <meta property="og:description" content="Actionable engineering essays on WordPress, Next.js, Core Web Vitals, and E-commerce conversion flows.">
  <meta property="og:image" content="/assets/images/Web-Development.webp">
  <link rel="canonical" href="http://demo.sanjeevkumarmalik.in/blogs">
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0%25' stop-color='%23BE185D'/><stop offset='65%25' stop-color='%239333EA'/><stop offset='100%25' stop-color='%23A21CAF'/></linearGradient></defs><circle cx='50' cy='50' r='48' fill='url(%23g)'/><text x='50' y='64' font-size='42' font-family='sans-serif' font-weight='bold' fill='white' text-anchor='middle'>S</text></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Sora:wght@600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap">
  <link rel="stylesheet" href="/css/variables.css">
  <link rel="stylesheet" href="/css/reset.css">
  <link rel="stylesheet" href="/css/global.css">
  <link rel="stylesheet" href="/css/header.css">
  <link rel="stylesheet" href="/css/footer.css">
  <link rel="stylesheet" href="/css/components.css">
  <link rel="stylesheet" href="/css/pages.css">
  <link rel="stylesheet" href="/css/responsive.css">
  <link rel="stylesheet" href="/css/editorial.css">
  <script type="application/ld+json">
  {
    "@context": "https://schema.org",
    "@type": "Blog",
    "@id": "http://demo.sanjeevkumarmalik.in/blogs#blog",
    "url": "http://demo.sanjeevkumarmalik.in/blogs",
    "name": "Technical Web Engineering Blogs & Insights — Sanjeev Kumar Malik"
  }
  </script>
</head>
<body class="editorial-page">
<?php require __DIR__ . '/../includes/public-header.php'; ?>

<main id="mainContent">
  <section class="page-header-section">
    <div class="container">
      <div class="breadcrumb-nav">
        <a href="/">Home</a><span>/</span>
        <?php if ($activeTag !== ''): ?>
          <a href="/blogs">Technical Blogs</a><span>/</span><span>#<?= e($activeTag) ?></span>
        <?php else: ?>
          <span>Technical Blogs</span>
        <?php endif; ?>
      </div>
      <div class="section-eyebrow">Insights &amp; Engineering Standards</div>
      <h1 class="section-title">Engineering Blogs &amp; <span class="accent-highlight">Architectural Essays</span></h1>
      <p class="section-description" style="max-width: 780px; margin: 0 auto;">
        Practical, battle-tested perspectives on WordPress development, headless architecture, UI/UX conversions, and technical SEO written for founders and engineers.
      </p>
    </div>
  </section>

  <?php if ($featuredPost !== null && $activeTag === ''): ?>
  <section class="section featured-article-section" aria-label="Featured Article">
    <div class="container">
      <article class="featured-article-card" data-category="<?= e($featuredPost['category_slug']) ?>" data-slug="<?= e($featuredPost['slug']) ?>">
        <span class="featured-article-badge">FEATURED ARTICLE</span>
        <div class="featured-article-media">
          <a href="/blogs/<?= e($featuredPost['slug']) ?>" class="featured-article-image-link" aria-label="Read <?= e($featuredPost['title']) ?>">
            <img src="<?= e($featuredPost['featured_image']) ?>" alt="<?= e($featuredPost['title']) ?>" class="featured-article-image" loading="eager">
          </a>
        </div>
        <div class="featured-article-body">
          <div class="featured-article-meta">
            <?php if (!empty($featuredPost['category_slug'])): ?>
              <a href="<?= e($buildQueryUrl(['category' => $featuredPost['category_slug'], 'page' => 1])) ?>" class="blog-category-tag"><?= e($featuredPost['category_name']) ?></a>
            <?php else: ?>
              <span class="blog-category-tag"><?= e($featuredPost['category_name']) ?></span>
            <?php endif; ?>
            <span class="featured-meta-text"><?= e($featuredPost['date_label']) ?></span>
            <span class="featured-meta-dot" aria-hidden="true">•</span>
            <span class="featured-meta-text"><?= e($featuredPost['read_time']) ?></span>
          </div>
          <h2 class="featured-article-title">
            <a href="/blogs/<?= e($featuredPost['slug']) ?>"><?= e($featuredPost['title']) ?></a>
          </h2>
          <p class="featured-article-excerpt"><?= e($featuredPost['excerpt']) ?></p>
          <?php if ($featuredPost['author_name'] !== ''): ?>
            <div class="featured-article-author">By <?= e($featuredPost['author_name']) ?></div>
          <?php endif; ?>
          <div class="featured-article-actions">
            <a href="/blogs/<?= e($featuredPost['slug']) ?>" class="btn-primary featured-read-btn">Read Article →</a>
          </div>
        </div>
      </article>
    </div>
  </section>
  <?php endif; ?>

  <section class="section" style="padding-top: 0;">
    <div class="container">
      <h2 class="blogs-topic-heading">Explore by Topic</h2>
      <div class="blogs-controls-row">
        <div class="blogs-filter-strip">
          <a href="<?= e($buildQueryUrl(['category' => 'all', 'page' => 1])) ?>" class="filter-btn <?= $activeCat === 'all' ? 'active' : '' ?>">All Categories</a>
          <?php foreach ($categories as $cat): ?>
            <a href="<?= e($buildQueryUrl(['category' => $cat['slug'], 'page' => 1])) ?>" class="filter-btn <?= $activeCat === $cat['slug'] ? 'active' : '' ?>">
              <?= e($cat['name']) ?>
            </a>
          <?php endforeach; ?>
        </div>

        <form method="get" action="/blogs" class="blogs-search-form">
          <?php if ($activeTag !== ''): ?>
            <input type="hidden" name="tag" value="<?= e($activeTag) ?>">
          <?php endif; ?>
          <?php if ($activeCat !== '' && $activeCat !== 'all'): ?>
            <input type="hidden" name="category" value="<?= e($activeCat) ?>">
          <?php endif; ?>
          <input type="search" name="q" class="form-input" value="<?= e($activeSearch) ?>" placeholder="Search articles..." aria-label="Search articles">
          <button type="submit" class="btn-primary" style="padding:0.52rem 1.05rem; font-size:0.86rem;">Search</button>
          <?php if ($activeTag !== '' || $activeCat !== 'all' || $activeSearch !== ''): ?>
            <a href="/blogs" class="btn-secondary" style="padding:0.52rem 0.95rem; font-size:0.86rem;">Reset</a>
          <?php endif; ?>
        </form>
      </div>

      <?php if ($activeTag !== ''): ?>
        <div class="active-tag-banner">
          <span>Active Tag: <strong><?= e($activeTag) ?></strong></span>
          <a href="<?= e($buildQueryUrl(['tag' => '', 'page' => 1])) ?>" class="filter-clear-link">× Remove Filter</a>
        </div>
      <?php endif; ?>

      <?php if (empty($allPosts)): ?>
        <div class="blogs-empty-state">
          <div class="blogs-empty-icon" aria-hidden="true">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <circle cx="11.5" cy="14.5" r="2.5"/>
              <path d="M13.3 16.3 15.5 18.5"/>
            </svg>
          </div>
          <h2 class="blogs-empty-title">No Articles Found</h2>
          <p class="blogs-empty-desc">
            We couldn't find any articles matching your current selection. Explore all articles to discover more insights.
          </p>
          <a href="/blogs" class="blogs-empty-btn">View All Articles</a>
        </div>
      <?php else: ?>
        <?php if (!empty($allPosts)): ?>
        <div class="blogs-grid" id="blogsGrid">
          <?php foreach ($allPosts as $post): ?>
            <article class="blog-card" data-category="<?= e($post['category_slug']) ?>" data-slug="<?= e($post['slug']) ?>">
              <div class="blog-image-box">
                <a href="/blogs/<?= e($post['slug']) ?>" class="blog-image-link" aria-label="Read <?= e($post['title']) ?>">
                  <img src="<?= e($post['featured_image']) ?>" alt="<?= e($post['title']) ?>" class="blog-image" loading="lazy">
                </a>
              </div>
              <?php if (!empty($post['category_slug'])): ?>
                <a href="<?= e($buildQueryUrl(['category' => $post['category_slug'], 'page' => 1])) ?>" class="blog-category-tag"><?= e($post['category_name']) ?></a>
              <?php else: ?>
                <span class="blog-category-tag"><?= e($post['category_name']) ?></span>
              <?php endif; ?>
              <h2 class="blog-card-title">
                <a href="/blogs/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a>
              </h2>
              <p class="blog-card-excerpt"><?= e($post['excerpt']) ?></p>
              <?php if (!empty($post['tags'])): ?>
                <div class="article-tags-cloud blog-card-tags">
                  <?php foreach (array_slice($post['tags'], 0, 3) as $tg): ?>
                    <a href="/blogs?tag=<?= urlencode($tg['name']) ?>" class="article-tag">#<?= e($tg['name']) ?></a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
              <div class="blog-card-meta">
                <span><?= e($post['date_label']) ?></span>
                <span>•</span>
                <span><?= e($post['read_time']) ?></span>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($totalPages > 1): ?>
          <div id="blogsShowMoreWrap"
               data-next-page="2"
               data-per-page="<?= $perPage ?>"
               data-tag="<?= e($activeTag) ?>"
               data-category="<?= e($activeCat) ?>"
               data-q="<?= e($activeSearch) ?>"
               style="text-align:center; margin-top:2.5rem;">
            <button type="button" id="blogsShowMoreBtn" class="btn-primary">Show More</button>
            <div id="blogsLoadError" role="alert" style="display:none; color:#FCA5A5; font-size:0.86rem; margin-top:0.75rem;"></div>
          </div>
        <?php endif; ?>
        <script src="/js/blogs-show-more.js" defer></script>
      <?php endif; ?>
    </div>
  </section>

  <section class="section" style="padding-top: 0;">
    <div class="container">
      <div class="contact-hero-banner">
        <div>
          <div class="section-eyebrow" style="margin-bottom: 0.5rem;">Have a Complex Project?</div>
          <h2 style="font-size: 2.25rem; margin-bottom: 0.5rem;">Turn These Technical Insights Into Your Own Platform</h2>
          <p style="color: var(--text-secondary); max-width: 650px;">
            Direct founder architecture and milestone-driven execution for ambitious Delhi NCR businesses and global startups.
          </p>
        </div>
        <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
          <a href="/contact-us" class="btn-primary">Book Founder Session →</a>
          <a href="/about-sanjeev-kumar-malik" class="btn-secondary">Meet Sanjeev Kumar Malik</a>
        </div>
      </div>
    </div>
  </section>
</main>

<?php require __DIR__ . '/../includes/public-footer.php'; ?>
