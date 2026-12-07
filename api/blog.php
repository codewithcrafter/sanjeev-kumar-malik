<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/blog-functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

try {
    $pdo = get_db();
    $slug = trim((string) ($_GET['slug'] ?? ''));

    if ($slug !== '') {
        $post = get_published_blog_by_slug($pdo, $slug);
        if (!$post) {
            json_response(['ok' => false, 'error' => 'Blog post not found.'], 404);
        }
        $post['tags'] = get_blog_tags($pdo, (int) $post['id']);
        json_response(['ok' => true, 'post' => $post]);
    }

    $category = trim((string) ($_GET['category'] ?? ''));
    $posts = get_published_blogs($pdo, $category !== '' ? $category : null);
    json_response(['ok' => true, 'posts' => $posts]);
} catch (Throwable $ex) {
    json_response(['ok' => false, 'error' => 'Could not fetch blog articles.'], 500);
}
