<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-functions.php';

$returnUrl = '/admin/blogs/index.php';
$rawReturn = trim((string) ($_POST['return_to'] ?? ''));
if ($rawReturn !== '' && str_starts_with($rawReturn, '/admin/blogs/index.php')) {
    $returnUrl = $rawReturn;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    set_flash('error', 'Invalid request method.');
    redirect($returnUrl);
}

if (!verify_csrf()) {
    set_flash('error', 'Invalid security token. Please refresh and try again.');
    redirect($returnUrl);
}

$blogId = (int) ($_POST['id'] ?? 0);
$featured = ((int) ($_POST['featured'] ?? 0)) === 1;

$result = set_featured_blog($pdo, $blogId, $featured);
set_flash($result['ok'] ? 'success' : 'error', $result['message']);
redirect($returnUrl);
