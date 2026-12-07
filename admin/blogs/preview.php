<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    http_response_code(403);
    echo 'Invalid or unauthorized preview request.';
    exit;
}

$title = trim((string) ($_POST['title'] ?? '')) ?: 'Untitled Draft Article';
$slug = slugify(trim((string) ($_POST['slug'] ?? '')) ?: $title);
$excerpt = trim((string) ($_POST['excerpt'] ?? ''));
$content = sanitize_blog_html((string) ($_POST['content'] ?? ''));
$categoryId = (int) ($_POST['category_id'] ?? 0);
$tagsCsv = trim((string) ($_POST['tags'] ?? ''));

$categoryName = 'Engineering';
if ($categoryId > 0) {
    foreach (get_blog_categories($pdo) as $cat) {
        if ((int) $cat['id'] === $categoryId) {
            $categoryName = (string) $cat['name'];
            break;
        }
    }
}

$tags = [];
foreach (array_filter(array_unique(array_map('trim', explode(',', $tagsCsv)))) as $tName) {
    $tags[] = ['name' => $tName];
}

$featuredImage = trim((string) ($_POST['existing_featured_image'] ?? ''));
$previewDataUrl = trim((string) ($_POST['featured_image_data'] ?? ''));
if ($previewDataUrl !== '' && preg_match('/^data:image\/(?:jpeg|png|webp);base64,[a-zA-Z0-9+\/=]+$/', $previewDataUrl)) {
    $featuredImage = $previewDataUrl;
}
if ($featuredImage === '') {
    $featuredImage = '/assets/images/Web-Development.webp';
}

$authorImage = trim((string) ($_POST['existing_author_image'] ?? ''));
$authorImgDataUrl = trim((string) ($_POST['author_image_data'] ?? ''));
if ($authorImgDataUrl !== '' && preg_match('/^data:image\/(?:jpeg|png|webp);base64,[a-zA-Z0-9+\/=]+$/', $authorImgDataUrl)) {
    $authorImage = $authorImgDataUrl;
}

$post = [
    'title'                  => $title,
    'slug'                   => $slug,
    'excerpt'                => $excerpt,
    'content'                => $content,
    'category_name'          => $categoryName,
    'featured_image'         => $featuredImage,
    'featured_image_alt'     => trim((string) ($_POST['featured_image_alt'] ?? '')),
    'featured_image_caption' => trim((string) ($_POST['featured_image_caption'] ?? '')),
    'author_name'            => trim((string) ($_POST['author_name'] ?? '')),
    'author_image'           => $authorImage,
    'author_designation'     => trim((string) ($_POST['author_designation'] ?? '')),
    'author_bio'             => trim((string) ($_POST['author_bio'] ?? '')),
    'meta_title'             => trim((string) ($_POST['meta_title'] ?? '')),
    'meta_description'       => trim((string) ($_POST['meta_description'] ?? '')),
    'meta_keywords'          => trim((string) ($_POST['meta_keywords'] ?? '')),
    'schema_type'            => trim((string) ($_POST['schema_type'] ?? '')),
    'custom_schema_name'     => trim((string) ($_POST['custom_schema_name'] ?? '')),
    'schema_json'            => trim((string) ($_POST['schema_json'] ?? '')),
    'sidebar_cta_enabled'    => (int) ($_POST['sidebar_cta_enabled'] ?? 1),
    'sidebar_cta_heading'    => trim((string) ($_POST['sidebar_cta_heading'] ?? '')),
    'sidebar_cta_desc'       => trim((string) ($_POST['sidebar_cta_desc'] ?? '')),
    'sidebar_cta_btn'        => trim((string) ($_POST['sidebar_cta_btn'] ?? '')),
    'published_at'           => date('Y-m-d H:i:s'),
    'updated_at'             => null,
];

$relatedArticles = [];
try {
    foreach (get_published_blogs($pdo) as $item) {
        if ($item['slug'] !== $slug) {
            $relatedArticles[] = $item;
            if (count($relatedArticles) >= 3) {
                break;
            }
        }
    }
} catch (Throwable $ex) {
    $relatedArticles = [];
}

$isPreview = true;
require __DIR__ . '/../../includes/blog-article-template.php';
