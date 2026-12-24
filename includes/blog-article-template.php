<?php
declare(strict_types=1);

$isPreview = !empty($isPreview);
$metaTitle = trim((string) (($post['meta_title'] ?? '') ?: ($post['title'] ?? 'Article')));
$metaDesc = trim((string) (($post['meta_description'] ?? '') ?: ($post['excerpt'] ?? '')));
$metaKeywords = trim((string) ($post['meta_keywords'] ?? ''));
$slug = trim((string) ($post['slug'] ?? 'article'));
$canonicalUrl = rtrim(BASE_URL, '/') . '/blogs/' . $slug;

$featuredImg = trim((string) ($post['featured_image'] ?? '')) ?: '/assets/images/Web-Development.webp';
$featuredAlt = trim((string) (($post['featured_image_alt'] ?? '') ?: ($post['featured_alt'] ?? ''))) ?: (string) ($post['title'] ?? 'Featured Article Image');
$featuredCaption = trim((string) (($post['featured_image_caption'] ?? '') ?: ($post['featured_caption'] ?? '')));

$authorName = trim((string) ($post['author_name'] ?? ''));
$authorImage = trim((string) ($post['author_image'] ?? ''));
$authorDesignation = trim((string) ($post['author_designation'] ?? ''));
$authorBio = trim((string) ($post['author_bio'] ?? ''));
$authorInitial = $authorName !== '' ? strtoupper(mb_substr($authorName, 0, 1)) : 'S';

$sidebarEnabled = isset($post['sidebar_cta_enabled']) ? (bool) (int) $post['sidebar_cta_enabled'] : true;
$sidebarHeading = trim((string) ($post['sidebar_cta_heading'] ?? '')) ?: 'Quick Technical Consultation';
$sidebarDesc = trim((string) ($post['sidebar_cta_desc'] ?? '')) ?: 'Need help implementing this architecture? Get a 1:1 roadmap from our engineering desk.';
$sidebarBtn = trim((string) ($post['sidebar_cta_btn'] ?? '')) ?: 'Request Consultation →';

$pubRaw = (string) (($post['published_at'] ?? '') ?: ($post['created_at'] ?? 'now'));
$pubTs = strtotime($pubRaw) ?: time();
$pubDateIso = date('c', $pubTs);
$pubDateHuman = date('F j, Y', $pubTs);

$updatedHuman = '';
$updIso = $pubDateIso;
if (!empty($post['updated_at'])) {
    $updTs = strtotime((string) $post['updated_at']);
    if ($updTs) {
        $updIso = date('c', $updTs);
        if (date('Y-m-d', $updTs) !== date('Y-m-d', $pubTs)) {
            $updatedHuman = date('F j, Y', $updTs);
        }
    }
}

$rawHtml = (string) ($post['content'] ?? '');
$sanitizedContent = sanitize_blog_html($rawHtml);
$basePrimary = rtrim(BASE_URL, '/');
$sanitizedContent = preg_replace('/https?:\/\/(?:www\.)?sanjeevkumarmalik\.in/i', $basePrimary, $sanitizedContent);
$wordCount = max(1, str_word_count(strip_tags($sanitizedContent)));
$readMins = max(1, (int) ceil($wordCount / 200));

$schemaCheck = validate_blog_schema_json(
    (string) ($post['schema_json'] ?? ''),
    (string) ($post['schema_type'] ?? ''),
    (string) ($post['custom_schema_name'] ?? '')
);
if ($schemaCheck['valid'] && $schemaCheck['normalized'] !== null) {
    $schemaJson = $schemaCheck['normalized'];
} else {
    $schemaPayload = [
        '@context' => 'https://schema.org',
        '@type' => 'BlogPosting',
        'headline' => (string) ($post['title'] ?? ''),
        'description' => $metaDesc,
        'image' => str_starts_with($featuredImg, 'http') ? $featuredImg : (rtrim(BASE_URL, '/') . $featuredImg),
        'url' => $canonicalUrl,
        'datePublished' => $pubDateIso,
        'dateModified' => $updIso,
        'publisher' => ['@type' => 'Organization', 'name' => SITE_NAME],
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $canonicalUrl],
    ];
    if ($authorName !== '') {
        $schemaPayload['author'] = ['@type' => 'Person', 'name' => $authorName];
    }
    $schemaJson = json_encode($schemaPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}
$schemaJsonSafe = str_ireplace('</script>', '<\/script>', (string) $schemaJson);
$schemaJsonSafe = preg_replace('/https?:\/\/(?:www\.)?sanjeevkumarmalik\.in(?:\.\.)?/i', $basePrimary, $schemaJsonSafe);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $isPreview ? '[Preview] ' : '' ?><?= e($metaTitle) ?> | <?= e(SITE_NAME) ?></title>
  <?php if ($isPreview): ?>
    <meta name="robots" content="noindex, nofollow">
  <?php else: ?>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <?php if ($metaKeywords !== ''): ?>
      <meta name="keywords" content="<?= e($metaKeywords) ?>">
    <?php endif; ?>
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?= e($canonicalUrl) ?>">
    <meta property="og:title" content="<?= e($metaTitle) ?>">
    <meta property="og:description" content="<?= e($metaDesc) ?>">
    <meta property="og:image" content="<?= e($featuredImg) ?>">
    <?php
    $articleAuthorMeta = $authorName !== '' ? $authorName : 'The MY UGC VIDEO Editorial Team';
    ?>
    <meta property="article:author" content="<?= e($articleAuthorMeta) ?>">
    <?php
    if (!empty($tags) && is_array($tags)) {
        $seenArticleTags = [];
        foreach ($tags as $tagItem) {
            $tagName = trim((string) (is_array($tagItem) ? ($tagItem['name'] ?? '') : $tagItem));
            if ($tagName === '') {
                continue;
            }
            $tagKey = mb_strtolower($tagName);
            if (isset($seenArticleTags[$tagKey])) {
                continue;
            }
            $seenArticleTags[$tagKey] = true;
            ?>
    <meta property="article:tag" content="<?= e($tagName) ?>">
            <?php
        }
    }
    ?>
    <link rel="canonical" href="<?= e($canonicalUrl) ?>">
    <script type="application/ld+json"><?= $schemaJsonSafe ?></script>
  <?php endif; ?>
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
  <link rel="stylesheet" href="/css/editorial.css?v=<?= (int) @filemtime(__DIR__ . '/../css/editorial.css') ?>">
</head>
<body class="editorial-page">
<div class="reading-progress-track" aria-hidden="true">
  <div class="reading-progress-bar" id="readingProgressBar"></div>
</div>

<?php if ($isPreview): ?>
  <div class="preview-mode-banner">
    <span class="preview-mode-badge">● Inline Article Preview (Unsaved / Draft View — Not Visible to Public)</span>
  </div>
<?php endif; ?>

<?php if (!$isPreview): ?>
<?php require __DIR__ . '/public-header.php'; ?>
<?php endif; ?>

<main id="mainContent">
  <section class="section" style="padding-top: <?= $isPreview ? '1.75rem' : 'calc(var(--header-total-h) + 2.25rem)' ?>; padding-bottom: 4.5rem;">
    <div class="container">
      <div class="article-editorial-shell">
        <div class="breadcrumb-nav" style="justify-content:flex-start; margin-bottom:1.25rem;">
          <a href="/">Home</a><span>/</span><a href="/blogs">Blogs</a><span>/</span><span><?= e((string) ($post['title'] ?? 'Article')) ?></span>
        </div>

        <!-- ROW 1: Article Header (Left) + Non-Sticky Consultation Form (Right) -->
        <div class="article-header-band <?= $sidebarEnabled ? '' : 'article-header-band--full' ?>">
          <header class="article-editorial-header">
            <div class="article-header-badges">
              <?php if (!empty($post['category_slug'])): ?>
                <a href="/blogs?category=<?= urlencode((string) $post['category_slug']) ?>" class="blog-category-tag"><?= e(($post['category_name'] ?? '') ?: 'Engineering') ?></a>
              <?php else: ?>
                <span class="blog-category-tag"><?= e(($post['category_name'] ?? '') ?: 'Engineering') ?></span>
              <?php endif; ?>
              <?php if (!empty($tags)): ?>
                <div class="article-tags-cloud">
                  <?php foreach ($tags as $t): ?>
                    <a href="/blogs?tag=<?= urlencode((string) ($t['name'] ?? '')) ?>" class="article-tag">#<?= e((string) ($t['name'] ?? '')) ?></a>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>

            <h1 class="article-main-title"><?= e((string) ($post['title'] ?? 'Untitled Article')) ?></h1>
            <p class="article-lead-excerpt"><?= e((string) ($post['excerpt'] ?? '')) ?></p>

            <div class="article-byline-strip">
              <?php if ($authorName !== ''): ?>
                <div class="author-profile-pill">
                  <?php if ($authorImage !== ''): ?>
                    <img src="<?= e($authorImage) ?>" alt="<?= e($authorName) ?>" class="author-avatar-img">
                  <?php else: ?>
                    <div class="author-avatar-chip"><?= e($authorInitial) ?></div>
                  <?php endif; ?>
                  <div class="author-byline-text">
                    <div class="author-name-row"><?= e($authorName) ?></div>
                    <?php if ($authorDesignation !== ''): ?>
                      <div class="author-role-sub"><?= e($authorDesignation) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endif; ?>

              <div class="article-byline-right">
                <div class="article-byline-meta">
                  <span class="byline-meta-item">Published <?= e($pubDateHuman) ?></span>
                  <?php if ($updatedHuman !== ''): ?>
                    <span class="byline-meta-item">Updated <?= e($updatedHuman) ?></span>
                  <?php endif; ?>
                  <span class="byline-meta-item"><?= $readMins ?> min read</span>
                </div>
                <button type="button" class="share-icon-btn copy-link-btn" title="Copy Article URL" aria-label="Copy Article URL">🔗</button>
              </div>
            </div>
          </header>

          <?php if ($sidebarEnabled): ?>
            <aside class="article-sidebar-form-slot" aria-label="Quick Consultation">
              <div class="article-sidebar-form-card">
                <div class="article-sidebar-cta-kicker">Direct Consultation</div>
                <h3><?= e($sidebarHeading) ?></h3>
                <p><?= e($sidebarDesc) ?></p>
                <form id="blogSidebarLeadForm" class="sidebar-lead-form" novalidate>
                  <input type="text" name="_hp" tabindex="-1" autocomplete="off" style="display:none;" aria-hidden="true">
                  <input type="hidden" name="form_type" value="blog_sidebar">
                  <input type="hidden" name="source_url" value="<?= e($canonicalUrl) ?>">
                  <input type="hidden" name="message" value="Blog Sidebar Inquiry: <?= e((string) ($post['title'] ?? '')) ?>">
                  <div class="sidebar-form-field">
                    <label for="sbName" class="sr-only">Full Name</label>
                    <input type="text" id="sbName" name="name" class="form-input" placeholder="Full Name *" required>
                  </div>
                  <div class="sidebar-form-field">
                    <label for="sbEmail" class="sr-only">Email Address</label>
                    <input type="email" id="sbEmail" name="email" class="form-input" placeholder="Email Address *" required>
                  </div>
                  <div class="sidebar-form-field">
                    <label for="sbPhone" class="sr-only">Contact Number</label>
                    <input type="tel" id="sbPhone" name="phone" class="form-input" placeholder="Contact / WhatsApp Number *" required>
                  </div>
                  <button type="submit" class="btn-primary" style="width:100%;" id="sbSubmitBtn"><?= e($sidebarBtn) ?></button>
                  <div id="sbFormStatus" class="sidebar-form-status" role="status" aria-live="polite"></div>
                </form>
              </div>
            </aside>
          <?php endif; ?>
        </div>

        <!-- ROW 2: Featured Image + Main Article Body (Left) + Bounded Sticky TOC (Right) -->
        <div class="article-body-band">
          <div class="article-editorial-main">
            <figure class="article-featured-figure">
              <img src="<?= e($featuredImg) ?>" alt="<?= e($featuredAlt) ?>" class="article-featured-image">
              <?php if ($featuredCaption !== ''): ?>
                <figcaption class="article-featured-caption"><?= e($featuredCaption) ?></figcaption>
              <?php endif; ?>
            </figure>

            <!-- Mobile-only compact expandable TOC (normal flow, never overlaps content) -->
            <div class="mobile-toc-accordion" id="mobileFloatingToc">
              <button type="button" class="mobile-toc-accordion-btn" id="mobileTocToggle" aria-expanded="false" aria-controls="mobileTocPanel">
                <span>Table of Contents</span>
                <span aria-hidden="true">▾</span>
              </button>
              <div class="mobile-toc-accordion-panel" id="mobileTocPanel">
                <ul class="toc-list" id="mobileTocList"></ul>
              </div>
            </div>

            <article class="article-prose" id="articleBodyContainer">
              <?= $sanitizedContent ?>
            </article>
          </div>

          <aside class="article-toc-rail" aria-label="Table of Contents">
            <nav class="article-toc-nav article-toc-sticky" id="articleTocCard" aria-label="Table of Contents">
              <div class="toc-header">
                <span>Table of Contents</span>
              </div>
              <ul class="toc-list" id="articleTocList"></ul>
            </nav>
          </aside>
        </div>

        <!-- Below Article Content: Author Bio, Related Articles, Consultation CTA -->
        <?php if ($authorName !== ''): ?>
          <div class="article-founder-card" style="margin-top:2.75rem;">
            <div class="founder-card-inner">
              <?php if ($authorImage !== ''): ?>
                <img src="<?= e($authorImage) ?>" alt="<?= e($authorName) ?>" class="author-avatar-large-img">
              <?php else: ?>
                <div class="author-avatar-large"><?= e($authorInitial) ?></div>
              <?php endif; ?>
              <div>
                <?php if ($authorDesignation !== ''): ?>
                  <div class="founder-tag-strip">
                    <span class="verified-founder-pill"><?= e($authorDesignation) ?></span>
                  </div>
                <?php endif; ?>
                <h2 class="founder-card-name"><?= e($authorName) ?></h2>
                <?php if ($authorBio !== ''): ?>
                  <p style="color:var(--text-secondary); margin-bottom:0;"><?= e($authorBio) ?></p>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!$isPreview && !empty($relatedArticles)): ?>
          <section class="related-articles-section" aria-label="Related Articles">
            <div class="related-articles-head">
              <h2 class="section-title" style="font-size:1.5rem; margin:0;">Related Technical Articles</h2>
              <a href="/blogs" class="btn-secondary" style="padding:0.55rem 1rem; font-size:0.86rem;">View All Blogs →</a>
            </div>
            <div class="related-articles-grid">
              <?php foreach ($relatedArticles as $rel): ?>
                <a href="/blogs/<?= e((string) $rel['slug']) ?>" class="related-article-card">
                  <div class="related-article-thumb">
                    <img src="<?= e(($rel['featured_image'] ?? '') ?: '/assets/images/Web-Development.webp') ?>" alt="<?= e((string) $rel['title']) ?>" loading="lazy">
                  </div>
                  <div class="related-article-body">
                    <span class="blog-category-tag" style="align-self:flex-start;"><?= e(($rel['category_name'] ?? '') ?: 'Engineering') ?></span>
                    <h3><?= e((string) $rel['title']) ?></h3>
                    <p><?= e((string) $rel['excerpt']) ?></p>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>

        <?php if (!$isPreview): ?>
        <section class="article-bottom-cta" aria-label="Architecture Consultation">
          <div>
            <span class="ed-kicker" style="margin-bottom:0.65rem;">1:1 Engineering Advisory</span>
            <h2 style="font-size:clamp(1.4rem,2.4vw,1.9rem); margin-bottom:0.5rem;">Ready to Build or Optimize Your Platform?</h2>
            <p style="color:var(--text-secondary); margin:0; max-width:60ch;">Book a founder consultation with Sanjeev Kumar Malik for a technical architecture review and fixed-scope roadmap.</p>
          </div>
          <a href="/contact-us" class="btn-primary">Book Founder Session →</a>
        </section>
        <?php endif; ?>
      </div>
    </div>
  </section>
</main>
<script src="/js/article-editorial.js" defer></script>
<?php if (!$isPreview): ?>
<?php require __DIR__ . '/public-footer.php'; ?>
<?php else: ?>
<script type="module" src="/js/main.js"></script>
</body>
</html>
<?php endif; ?>
