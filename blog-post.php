<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/blog-functions.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$post = null;
$tags = [];
$relatedArticles = [];

if ($slug !== '') {
    try {
        $pdo = get_db();
        $post = get_published_blog_by_slug($pdo, $slug);
        if ($post) {
            $tags = get_blog_tags($pdo, (int) $post['id']);
            $allPublished = get_published_blogs($pdo);
            foreach ($allPublished as $item) {
                if ((int) $item['id'] !== (int) $post['id']) {
                    $relatedArticles[] = $item;
                    if (count($relatedArticles) >= 3) {
                        break;
                    }
                }
            }
        }
    } catch (Throwable $ex) {
        $post = null;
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
