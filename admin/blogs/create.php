<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-functions.php';
require_once __DIR__ . '/../../includes/blog-sync.php';

$pageTitle = 'Create Blog Article';
$breadcrumbs = [['label' => 'Blog Management', 'url' => '/admin/blogs/index.php'], ['label' => 'Create']];
$activeNav = 'blogs_create';

$categories = get_blog_categories($pdo);
$error = '';
$form = [
    'title'                  => '',
    'slug'                   => '',
    'excerpt'                => '',
    'content'                => '',
    'featured_image_alt'     => '',
    'featured_image_caption' => '',
    'category_id'            => '',
    'tags'                   => '',
    'author_name'            => '',
    'author_designation'     => '',
    'author_bio'             => '',
    'meta_title'             => '',
    'meta_description'       => '',
    'meta_keywords'          => '',
    'schema_type'            => 'BlogPosting',
    'custom_schema_name'     => '',
    'schema_json'            => '',
    'sidebar_cta_enabled'    => '1',
    'sidebar_cta_heading'    => 'Quick Technical Consultation',
    'sidebar_cta_desc'       => 'Need help implementing this architecture? Get a 1:1 roadmap from our engineering desk.',
    'sidebar_cta_btn'        => 'Request Consultation →',
    'status'                 => 'draft',
    'published_at'           => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($form as $k => $v) {
        if ($k === 'sidebar_cta_enabled') {
            $form[$k] = isset($_POST['sidebar_cta_enabled']) ? '1' : '0';
        } else {
            $form[$k] = trim((string) ($_POST[$k] ?? $v));
        }
    }

    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } elseif (mb_strlen($form['title']) < 3) {
        $error = 'Blog title must be at least 3 characters.';
    } elseif (mb_strlen($form['author_name']) < 2) {
        $error = 'Author Name is required (at least 2 characters).';
    } elseif (mb_strlen($form['excerpt']) < 10) {
        $error = 'Short excerpt must be at least 10 characters.';
    } elseif (mb_strlen(strip_tags($form['content'])) < 20) {
        $error = 'Blog content must be at least 20 characters.';
    } else {
        $schemaCheck = validate_blog_schema_json($form['schema_json'], $form['schema_type'], $form['custom_schema_name']);
        if (!$schemaCheck['valid']) {
            $error = $schemaCheck['error'];
        } else {
            try {
                $slug = ensure_unique_slug($pdo, $form['slug'] !== '' ? $form['slug'] : $form['title']);
                $featuredImage = handle_blog_image_upload($_FILES['featured_image'] ?? []);
                $authorImage = handle_blog_image_upload($_FILES['author_image'] ?? []);
                $status = in_array($form['status'], ['draft', 'published'], true) ? $form['status'] : 'draft';
                $rawPubAt = trim((string) ($form['published_at'] ?? ''));
                $parsedPubTs = $rawPubAt !== '' ? strtotime($rawPubAt) : false;
                $publishedAt = $parsedPubTs ? date('Y-m-d H:i:s', $parsedPubTs) : ($status === 'published' ? date('Y-m-d H:i:s') : null);
                $catId = (int) $form['category_id'] > 0 ? (int) $form['category_id'] : null;

                $stmt = $pdo->prepare(
                    'INSERT INTO blogs (
                        title, slug, excerpt, content, featured_image, featured_image_alt, featured_image_caption,
                        category_id, author_name, author_image, author_designation, author_bio,
                        meta_title, meta_description, meta_keywords, schema_json, custom_schema_name,
                        sidebar_cta_enabled, sidebar_cta_heading, sidebar_cta_desc, sidebar_cta_btn,
                        status, published_at
                     ) VALUES (
                        :title, :slug, :excerpt, :content, :featured_image, :featured_image_alt, :featured_image_caption,
                        :category_id, :author_name, :author_image, :author_designation, :author_bio,
                        :meta_title, :meta_description, :meta_keywords, :schema_json, :custom_schema_name,
                        :sidebar_cta_enabled, :sidebar_cta_heading, :sidebar_cta_desc, :sidebar_cta_btn,
                        :status, :published_at
                     )'
                );
                $stmt->execute([
                    ':title'                  => $form['title'],
                    ':slug'                   => $slug,
                    ':excerpt'                => $form['excerpt'],
                    ':content'                => sanitize_blog_html($form['content']),
                    ':featured_image'         => $featuredImage,
                    ':featured_image_alt'     => $form['featured_image_alt'] !== '' ? $form['featured_image_alt'] : null,
                    ':featured_image_caption' => $form['featured_image_caption'] !== '' ? $form['featured_image_caption'] : null,
                    ':category_id'            => $catId,
                    ':author_name'            => $form['author_name'],
                    ':author_image'           => $authorImage,
                    ':author_designation'     => $form['author_designation'] !== '' ? $form['author_designation'] : null,
                    ':author_bio'             => $form['author_bio'] !== '' ? $form['author_bio'] : null,
                    ':meta_title'             => $form['meta_title'] !== '' ? $form['meta_title'] : $form['title'],
                    ':meta_description'       => $form['meta_description'] !== '' ? $form['meta_description'] : $form['excerpt'],
                    ':meta_keywords'          => $form['meta_keywords'],
                    ':schema_json'            => $schemaCheck['normalized'],
                    ':custom_schema_name'     => $form['schema_type'] === 'Custom' ? $form['custom_schema_name'] : null,
                    ':sidebar_cta_enabled'    => $form['sidebar_cta_enabled'] === '1' ? 1 : 0,
                    ':sidebar_cta_heading'    => $form['sidebar_cta_heading'] !== '' ? $form['sidebar_cta_heading'] : null,
                    ':sidebar_cta_desc'       => $form['sidebar_cta_desc'] !== '' ? $form['sidebar_cta_desc'] : null,
                    ':sidebar_cta_btn'        => $form['sidebar_cta_btn'] !== '' ? $form['sidebar_cta_btn'] : null,
                    ':status'                 => $status,
                    ':published_at'           => $publishedAt,
                ]);

                $blogId = (int) $pdo->lastInsertId();
                sync_blog_tags($pdo, $blogId, $form['tags']);

                if ($status === 'published') {
                    $syncRes = sync_all_blog_artifacts($pdo);
                    if (!$syncRes['ok']) {
                        $_SESSION['_sync_error'] = $syncRes['error'] ?? 'Synchronization failed.';
                        set_flash('error', 'Blog published, but sitemap/llms/Markdown sync failed: ' . $_SESSION['_sync_error']);
                    } else {
                        unset($_SESSION['_sync_error']);
                        set_flash('success', 'Blog article published and synchronized.');
                    }
                } else {
                    set_flash('success', 'Blog draft created successfully.');
                }
                redirect('/admin/blogs/edit.php?id=' . $blogId);
            } catch (Throwable $ex) {
                $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not save blog article.';
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
$isEdit = false;
$id = null;
$blog = null;
require __DIR__ . '/_editor_form.php';
require __DIR__ . '/../includes/footer.php';
