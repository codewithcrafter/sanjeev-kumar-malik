<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-sync.php';

$returnUrl = '/admin/blogs/index.php';
$rawReturn = trim((string) ($_POST['return_to'] ?? ''));
if ($rawReturn !== '' && str_starts_with($rawReturn, '/admin/')) {
    $returnUrl = $rawReturn;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Invalid synchronization request.');
    redirect($returnUrl);
}

$res = sync_all_blog_artifacts($pdo);
if ($res['ok']) {
    unset($_SESSION['_sync_error']);
    set_flash('success', sprintf('Blog synchronization completed (%d published articles synced).', (int) ($res['published_count'] ?? 0)));
} else {
    $_SESSION['_sync_error'] = $res['error'] ?? 'Unknown synchronization error.';
    set_flash('error', 'Blog synchronization failed: ' . $_SESSION['_sync_error']);
}

redirect($returnUrl);
