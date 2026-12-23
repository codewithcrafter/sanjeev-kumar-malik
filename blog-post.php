<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/blog-functions.php';
require_once __DIR__ . '/includes/markdown.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$post = null;
$tags = [];
$relatedArticles = [];

$mdPath = $slug !== '' ? md_resolve_path('blogs', $slug) : null;
$mdDoc = $mdPath ? md_parse_file($mdPath) : null;

if ($slug !== '') {
    try {
        $pdo = get_db();
        $dbPost = get_published_blog_by_slug($pdo, $slug);
        if ($mdDoc) {
            $meta = $mdDoc['meta'];
            $post = is_array($dbPost) ? $dbPost : [];
            $post['slug'] = $slug;
            $post['title'] = $mdDoc['title'] !== '' ? $mdDoc['title'] : ($post['title'] ?? 'Article');
            $post['excerpt'] = $mdDoc['summary'] !== '' ? $mdDoc['summary'] : ($post['excerpt'] ?? '');
            $post['content'] = $mdDoc['content_html'] !== '' ? $mdDoc['content_html'] : ($post['content'] ?? '');
            $post['meta_title'] = ($meta['meta_title'] ?? '') !== '' ? $meta['meta_title'] : ($post['meta_title'] ?? $post['title']);
            $post['meta_description'] = ($meta['meta_description'] ?? '') !== '' ? $meta['meta_description'] : ($post['meta_description'] ?? $post['excerpt']);
            $post['meta_keywords'] = $meta['meta_keywords'] ?? ($post['meta_keywords'] ?? '');
            $post['published_at'] = ($meta['published_date'] ?? '') !== '' ? $meta['published_date'] : ($post['published_at'] ?? '');
            $post['updated_at'] = ($meta['updated_date'] ?? '') !== '' ? $meta['updated_date'] : ($post['updated_at'] ?? '');
            $post['author_name'] = ($meta['author'] ?? '') !== '' ? $meta['author'] : ($post['author_name'] ?? 'Sanjeev Kumar Malik');
            $post['author_designation'] = ($meta['author_designation'] ?? '') !== '' ? $meta['author_designation'] : ($post['author_designation'] ?? 'Principal Web Architect • Delhi NCR & Global');
            $post['featured_image'] = ($meta['featured_image'] ?? '') !== '' ? $meta['featured_image'] : ($post['featured_image'] ?? '/assets/images/Web-Development.webp');
            $post['featured_image_alt'] = ($meta['image_description'] ?? '') !== '' ? $meta['image_description'] : ($post['featured_image_alt'] ?? $post['title']);
            $post['category_name'] = ($meta['category'] ?? '') !== '' ? $meta['category'] : ($post['category_name'] ?? 'Engineering');
            $post['category_slug'] = ($meta['category_slug'] ?? '') !== '' ? $meta['category_slug'] : ($post['category_slug'] ?? 'webapps');
            if (!empty($meta['tags'])) {
                foreach (array_filter(array_map('trim', explode(',', $meta['tags']))) as $tName) {
                    $tags[] = ['name' => $tName, 'slug' => slugify($tName)];
                }
            } elseif ($dbPost) {
                $tags = get_blog_tags($pdo, (int) $dbPost['id']);
            }
        } else {
            $post = $dbPost;
            if ($post) {
                $tags = get_blog_tags($pdo, (int) $post['id']);
            }
        }

        if ($post) {
            $allPublished = get_published_blogs($pdo);
            foreach ($allPublished as $item) {
                if (($item['slug'] ?? '') !== $slug) {
                    $relatedArticles[] = $item;
                    if (count($relatedArticles) >= 3) {
                        break;
                    }
                }
            }
        }
    } catch (Throwable $ex) {
        if ($mdDoc && !$post) {
            $meta = $mdDoc['meta'];
            $post = [
                'slug' => $slug,
                'title' => $mdDoc['title'] ?: 'Article',
                'excerpt' => $mdDoc['summary'],
                'content' => $mdDoc['content_html'],
                'meta_title' => $meta['meta_title'] ?? $mdDoc['title'],
                'meta_description' => $meta['meta_description'] ?? $mdDoc['summary'],
                'meta_keywords' => $meta['meta_keywords'] ?? '',
                'published_at' => $meta['published_date'] ?? date('Y-m-d'),
                'updated_at' => $meta['updated_date'] ?? '',
                'author_name' => $meta['author'] ?? 'Sanjeev Kumar Malik',
                'author_designation' => $meta['author_designation'] ?? 'Principal Web Architect • Delhi NCR & Global',
                'featured_image' => $meta['featured_image'] ?? '/assets/images/Web-Development.webp',
                'featured_image_alt' => $meta['image_description'] ?? $mdDoc['title'],
                'category_name' => $meta['category'] ?? 'Engineering',
                'category_slug' => $meta['category_slug'] ?? 'webapps',
            ];
        } else {
            $post = null;
        }
    }
}

if (!$post) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
      <meta charset="UTF-8">
      <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>Article Not Found | <?= e(SITE_NAME) ?></title>
      <meta name="robots" content="noindex">
      <link rel="stylesheet" href="/css/variables.css">
      <link rel="stylesheet" href="/css/reset.css">
      <link rel="stylesheet" href="/css/global.css">
      <link rel="stylesheet" href="/css/header.css">
      <link rel="stylesheet" href="/css/footer.css">
      <link rel="stylesheet" href="/css/editorial.css">
    </head>
    <body class="editorial-page">
      <?php require __DIR__ . '/includes/public-header.php'; ?>
      <main id="mainContent" class="section">
        <div class="container" style="text-align:center; padding-block:5rem;">
          <h1 class="section-title">Article Not Found</h1>
          <p class="section-description" style="margin-bottom:2rem;">This blog article is either unpublished or does not exist.</p>
          <a href="/blogs" class="btn-primary">← Back to All Blogs</a>
        </div>
      </main>
      <?php require __DIR__ . '/includes/public-footer.php'; ?>
    </body>
    </html>
    <?php
    exit;
}

if (count($relatedArticles) < 3) {
    $curatedFallback = [
        [
            'title' => 'Headless WordPress: When It Makes Sense and When It Doesn\'t',
            'slug' => 'headless-wordpress-when-it-makes-sense',
            'excerpt' => 'Evaluating Next.js App Router frontends decoupled from WP REST/GraphQL APIs versus high-performance custom PHP themes.',
            'featured_image' => '/assets/images/Web-Development.webp',
            'category_name' => 'WordPress Engineering',
        ],
        [
            'title' => 'E-commerce Checkout Flow Optimization for Indian Shoppers',
            'slug' => 'ecommerce-checkout-flow-indian-shoppers',
            'excerpt' => 'Reducing cart abandonment with UPI-first checkout, COD verification, and sub-second mobile interactions.',
            'featured_image' => '/assets/images/Ecommerce-Website-Development.webp',
            'category_name' => 'E-commerce',
        ],
        [
            'title' => 'WordPress Security Hardening Checklist for Business Sites',
            'slug' => 'wordpress-security-hardening-checklist',
            'excerpt' => 'Production security architecture: least-privilege database access, WAF rules, and zero-bloat plugin governance.',
            'featured_image' => '/assets/images/Website-Redesign-Speed-Optimization.webp',
            'category_name' => 'Security & Speed',
        ],
    ];
    foreach ($curatedFallback as $fb) {
        if ($fb['slug'] !== $post['slug']) {
            $relatedArticles[] = $fb;
            if (count($relatedArticles) >= 3) {
                break;
            }
        }
    }
}

$isPreview = false;
require __DIR__ . '/includes/blog-article-template.php';
