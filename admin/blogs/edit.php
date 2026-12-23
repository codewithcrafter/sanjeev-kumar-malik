<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-functions.php';
require_once __DIR__ . '/../../includes/blog-sync.php';

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid blog ID.');
    redirect('/admin/blogs/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM blogs WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$blog = $stmt->fetch();

if (!$blog) {
    set_flash('error', 'Blog article not found.');
    redirect('/admin/blogs/index.php');
}

$pageTitle = 'Edit Blog Article';
$breadcrumbs = [['label' => 'Blog Management', 'url' => '/admin/blogs/index.php'], ['label' => 'Edit #' . $id]];
$activeNav = 'blogs';

$categories = get_blog_categories($pdo);
$existingTags = implode(', ', array_column(get_blog_tags($pdo, $id), 'name'));
$error = '';

$form = [
    'title'                  => (string) $blog['title'],
    'slug'                   => (string) $blog['slug'],
    'excerpt'                => (string) $blog['excerpt'],
    'content'                => (string) $blog['content'],
    'featured_image_alt'     => (string) ($blog['featured_image_alt'] ?? ''),
    'featured_image_caption' => (string) ($blog['featured_image_caption'] ?? ''),
    'category_id'            => (string) ($blog['category_id'] ?? ''),
    'tags'                   => $existingTags,
    'author_name'            => (string) ($blog['author_name'] ?? ''),
    'author_designation'     => (string) ($blog['author_designation'] ?? ''),
    'author_bio'             => (string) ($blog['author_bio'] ?? ''),
    'meta_title'             => (string) ($blog['meta_title'] ?? ''),
    'meta_description'       => (string) ($blog['meta_description'] ?? ''),
    'meta_keywords'          => (string) ($blog['meta_keywords'] ?? ''),
    'schema_type'            => !empty($blog['custom_schema_name']) ? 'Custom' : 'BlogPosting',
    'custom_schema_name'     => (string) ($blog['custom_schema_name'] ?? ''),
    'schema_json'            => (string) ($blog['schema_json'] ?? ''),
    'sidebar_cta_enabled'    => isset($blog['sidebar_cta_enabled']) ? (string) (int) $blog['sidebar_cta_enabled'] : '1',
    'sidebar_cta_heading'    => (string) (($blog['sidebar_cta_heading'] ?? '') ?: 'Quick Technical Consultation'),
    'sidebar_cta_desc'       => (string) (($blog['sidebar_cta_desc'] ?? '') ?: 'Need help implementing this architecture? Get a 1:1 roadmap from our engineering desk.'),
    'sidebar_cta_btn'        => (string) (($blog['sidebar_cta_btn'] ?? '') ?: 'Request Consultation →'),
    'status'                 => (string) $blog['status'],
    'published_at'           => !empty($blog['published_at']) ? date('Y-m-d\TH:i', strtotime((string) $blog['published_at'])) : '',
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
                $slug = ensure_unique_slug($pdo, $form['slug'] !== '' ? $form['slug'] : $form['title'], $id);
                $featuredImage = handle_blog_image_upload($_FILES['featured_image'] ?? [], $blog['featured_image']);
                $authorImage = handle_blog_image_upload($_FILES['author_image'] ?? [], $blog['author_image'] ?? null);
                $status = in_array($form['status'], ['draft', 'published'], true) ? $form['status'] : 'draft';
                $rawPubAt = trim((string) ($form['published_at'] ?? ''));
                $parsedPubTs = $rawPubAt !== '' ? strtotime($rawPubAt) : false;
                $publishedAt = $parsedPubTs ? date('Y-m-d H:i:s', $parsedPubTs) : $blog['published_at'];
                if ($status === 'published' && empty($publishedAt)) {
                    $publishedAt = date('Y-m-d H:i:s');
                }
                $catId = (int) $form['category_id'] > 0 ? (int) $form['category_id'] : null;

                $upd = $pdo->prepare(
                    'UPDATE blogs
                     SET title = :title, slug = :slug, excerpt = :excerpt, content = :content,
                         featured_image = :featured_image, featured_image_alt = :featured_image_alt,
                         featured_image_caption = :featured_image_caption, category_id = :category_id,
                         author_name = :author_name, author_image = :author_image,
                         author_designation = :author_designation, author_bio = :author_bio,
                         meta_title = :meta_title, meta_description = :meta_description,
                         meta_keywords = :meta_keywords, schema_json = :schema_json, custom_schema_name = :custom_schema_name,
                         sidebar_cta_enabled = :sidebar_cta_enabled, sidebar_cta_heading = :sidebar_cta_heading,
                         sidebar_cta_desc = :sidebar_cta_desc, sidebar_cta_btn = :sidebar_cta_btn,
                         status = :status, published_at = :published_at
                     WHERE id = :id'
                );
                $upd->execute([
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
                    ':id'                     => $id,
                ]);

                if ($status !== 'published') {
                    $pdo->prepare('UPDATE blogs SET is_featured = 0 WHERE id = :id')->execute([':id' => $id]);
                }

                sync_blog_tags($pdo, $id, $form['tags']);
                if ($status === 'published' || ($blog['status'] ?? '') === 'published') {
                    $syncRes = sync_all_blog_artifacts($pdo);
                    if (!$syncRes['ok']) {
                        $_SESSION['_sync_error'] = $syncRes['error'] ?? 'Synchronization failed.';
                        set_flash('error', 'Blog saved, but sitemap/llms/Markdown sync failed: ' . $_SESSION['_sync_error']);
                    } else {
                        unset($_SESSION['_sync_error']);
                        set_flash('success', 'Blog article updated and synchronized.');
                    }
                } else {
                    set_flash('success', 'Blog article updated successfully.');
                }
                redirect('/admin/blogs/edit.php?id=' . $id);
            } catch (Throwable $ex) {
                $error = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not update blog article.';
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
$isEdit = true;
require __DIR__ . '/_editor_form.php';
require __DIR__ . '/../includes/footer.php';
