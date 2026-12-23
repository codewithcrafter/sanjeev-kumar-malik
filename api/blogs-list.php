<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/blog-functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['ok' => false, 'error' => 'Method not allowed.'], 405);
}

$tag = trim((string) ($_GET['tag'] ?? ''));
$category = trim((string) ($_GET['category'] ?? 'all'));
if ($category === '') {
    $category = 'all';
}
$search = trim((string) ($_GET['q'] ?? ''));
$excludeId = max(0, (int) ($_GET['exclude_id'] ?? 0));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = max(1, min(24, (int) ($_GET['per_page'] ?? 6)));

try {
    $pdo = get_db();
    $res = get_published_blogs_filtered($pdo, [
        'tag'        => $tag,
        'category'   => $category,
        'q'          => $search,
        'exclude_id' => $excludeId,
        'page'       => $page,
        'per_page'   => $perPage,
    ]);

    $blogIds = array_column($res['rows'], 'id');
    $tagsByBlog = get_tags_for_blogs($pdo, $blogIds);

    $items = [];
    foreach ($res['rows'] as $row) {
        $bid = (int) $row['id'];
        $wordCount = max(200, str_word_count(strip_tags((string) ($row['content'] ?? $row['excerpt'] ?? ''))));
        $tags = array_slice($tagsByBlog[$bid] ?? [], 0, 3);
        $items[] = [
            'id'             => $bid,
            'slug'           => (string) $row['slug'],
            'title'          => (string) $row['title'],
            'excerpt'        => (string) $row['excerpt'],
            'featured_image' => ($row['featured_image'] ?? '') ?: '/assets/images/Web-Development.webp',
            'category_name'  => ($row['category_name'] ?? '') ?: 'Engineering',
            'category_slug'  => ($row['category_slug'] ?? '') ?: 'webapps',
            'date_label'     => date('M j, Y', strtotime((string) ($row['published_at'] ?: $row['created_at']))),
            'read_time'      => max(3, (int) ceil($wordCount / 200)) . ' min read',
            'tags'           => array_map(static fn (array $t): array => ['name' => $t['name'], 'url' => '/blogs?tag=' . urlencode($t['name'])], $tags),
        ];
    }

    json_response([
        'ok'        => true,
        'items'     => $items,
        'page'      => $res['page'],
        'total'     => $res['total'],
        'has_more'  => $res['page'] < $res['total_pages'],
        'next_page' => $res['page'] + 1,
    ]);
} catch (Throwable $ex) {
    json_response(['ok' => false, 'error' => 'Could not load more articles.'], 500);
}
