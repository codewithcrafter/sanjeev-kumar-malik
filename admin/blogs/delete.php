<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-sync.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Invalid request or security token.');
    redirect('/admin/blogs/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid blog ID.');
    redirect('/admin/blogs/index.php');
}

$stmt = $pdo->prepare('SELECT id, featured_image, status FROM blogs WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$blog = $stmt->fetch();

if ($blog) {
    $pdo->prepare('DELETE FROM blogs WHERE id = :id')->execute([':id' => $id]);
    delete_uploaded_blog_image($blog['featured_image']);
    if (($blog['status'] ?? '') === 'published') {
        $syncRes = sync_all_blog_artifacts($pdo);
        if (!$syncRes['ok']) {
            $_SESSION['_sync_error'] = $syncRes['error'] ?? 'Synchronization failed.';
            set_flash('error', 'Blog deleted, but sitemap/llms/Markdown sync failed: ' . $_SESSION['_sync_error']);
        } else {
            unset($_SESSION['_sync_error']);
            set_flash('success', 'Blog article deleted and synchronized.');
        }
    } else {
        set_flash('success', 'Blog draft deleted.');
    }
} else {
    set_flash('error', 'Blog article not found.');
}

redirect('/admin/blogs/index.php');
