<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

if (!verify_csrf()) {
    json_response(['ok' => false, 'error' => 'Invalid security token.'], 403);
}

try {
    if (empty($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new RuntimeException('No image file selected.');
    }
    $url = handle_blog_image_upload($_FILES['image']);
    if (!$url) {
        throw new RuntimeException('Failed to store image.');
    }
    json_response(['ok' => true, 'url' => $url]);
} catch (Throwable $ex) {
    $msg = $ex instanceof RuntimeException ? $ex->getMessage() : 'Could not upload image.';
    json_response(['ok' => false, 'error' => $msg], 400);
}
