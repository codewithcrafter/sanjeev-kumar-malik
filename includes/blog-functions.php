<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Fetch all blog categories ordered alphabetically.
 */
function get_blog_categories(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT id, name, slug FROM blog_categories ORDER BY name ASC');
    return $stmt->fetchAll();
}

/**
 * Ensure blog slug is unique across the blogs table.
 */
function ensure_unique_slug(PDO $pdo, string $rawSlug, ?int $excludeBlogId = null): string
{
    $base = slugify($rawSlug);
    $slug = $base;
    $suffix = 2;

    while (true) {
        if ($excludeBlogId !== null) {
            $stmt = $pdo->prepare('SELECT id FROM blogs WHERE slug = :slug AND id <> :id LIMIT 1');
            $stmt->execute([':slug' => $slug, ':id' => $excludeBlogId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM blogs WHERE slug = :slug LIMIT 1');
            $stmt->execute([':slug' => $slug]);
        }

        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

/**
 * Sync comma-separated tags for a blog post.
 */
function sync_blog_tags(PDO $pdo, int $blogId, string $tagsCsv): void
{
    $pdo->prepare('DELETE FROM blog_tag_relations WHERE blog_id = :id')->execute([':id' => $blogId]);

    $parts = array_filter(array_unique(array_map('trim', explode(',', $tagsCsv))));
    if (empty($parts)) {
        return;
    }

    $findTag = $pdo->prepare('SELECT id FROM blog_tags WHERE slug = :slug LIMIT 1');
    $insertTag = $pdo->prepare('INSERT INTO blog_tags (name, slug) VALUES (:name, :slug)');
    $linkTag = $pdo->prepare('INSERT IGNORE INTO blog_tag_relations (blog_id, tag_id) VALUES (:blog_id, :tag_id)');

    foreach ($parts as $tagName) {
        $tagSlug = slugify($tagName);
        $findTag->execute([':slug' => $tagSlug]);
        $row = $findTag->fetch();
        if ($row) {
            $tagId = (int) $row['id'];
        } else {
            $insertTag->execute([':name' => mb_substr($tagName, 0, 100), ':slug' => $tagSlug]);
            $tagId = (int) $pdo->lastInsertId();
        }
        $linkTag->execute([':blog_id' => $blogId, ':tag_id' => $tagId]);
    }
}

/**
 * Fetch tags associated with a blog post.
 */
function get_blog_tags(PDO $pdo, int $blogId): array
{
    $stmt = $pdo->prepare(
        'SELECT t.id, t.name, t.slug
         FROM blog_tags t
         INNER JOIN blog_tag_relations r ON r.tag_id = t.id
         WHERE r.blog_id = :blog_id
         ORDER BY t.name ASC'
    );
    $stmt->execute([':blog_id' => $blogId]);
    return $stmt->fetchAll();
}

/**
 * Fetch published blogs for public listing.
 */
function get_published_blogs(PDO $pdo, ?string $categorySlug = null): array
{
    $sql = 'SELECT b.id, b.title, b.slug, b.excerpt, b.featured_image, b.published_at, b.created_at,
                   c.name AS category_name, c.slug AS category_slug
            FROM blogs b
            LEFT JOIN blog_categories c ON c.id = b.category_id
            WHERE b.status = "published"';
    $params = [];

    if ($categorySlug !== null && $categorySlug !== '' && $categorySlug !== 'all') {
        $sql .= ' AND c.slug = :cat';
        $params[':cat'] = $categorySlug;
    }

    $sql .= ' ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/**
 * Fetch a single published blog by slug.
 */
function get_published_blog_by_slug(PDO $pdo, string $slug): ?array
{
    $stmt = $pdo->prepare(
        'SELECT b.*, c.name AS category_name, c.slug AS category_slug
         FROM blogs b
         LEFT JOIN blog_categories c ON c.id = b.category_id
         WHERE b.slug = :slug AND b.status = "published"
         LIMIT 1'
    );
    $stmt->execute([':slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}


/**
 * Fetch tags for multiple blog IDs in a single query.
 *
 * @param int[] $blogIds
 * @return array<int, array<int, array{id:int, name:string, slug:string}>>
 */
function get_tags_for_blogs(PDO $pdo, array $blogIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $blogIds), static fn (int $v): bool => $v > 0)));
    if (empty($ids)) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT r.blog_id, t.id, t.name, t.slug
         FROM blog_tag_relations r
         INNER JOIN blog_tags t ON t.id = r.tag_id
         WHERE r.blog_id IN ({$placeholders})
         ORDER BY t.name ASC"
    );
    $stmt->execute($ids);
    $grouped = [];
    foreach ($stmt->fetchAll() as $row) {
        $bid = (int) $row['blog_id'];
        $grouped[$bid][] = [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'slug' => (string) $row['slug'],
        ];
    }
    return $grouped;
}

/**
 * Fetch published blogs with optional tag, category, search, and pagination filters.
 *
 * @return array{rows:array, total:int, total_pages:int, page:int}
 */
function get_published_blogs_filtered(PDO $pdo, array $opts = []): array
{
    $tag = trim((string) ($opts['tag'] ?? ''));
    $category = trim((string) ($opts['category'] ?? ''));
    $search = trim((string) ($opts['q'] ?? ''));
    $page = max(1, (int) ($opts['page'] ?? 1));
    $perPage = max(1, min(36, (int) ($opts['per_page'] ?? 9)));
    $offset = ($page - 1) * $perPage;

    $joins = 'LEFT JOIN blog_categories c ON c.id = b.category_id';
    $where = ['b.status = "published"'];
    $params = [];

    $excludeId = (int) ($opts['exclude_id'] ?? 0);
    if ($excludeId > 0) {
        $where[] = 'b.id <> :exclude_id';
        $params[':exclude_id'] = $excludeId;
    }

    if ($tag !== '') {
        $joins .= ' INNER JOIN blog_tag_relations tr ON tr.blog_id = b.id INNER JOIN blog_tags bt ON bt.id = tr.tag_id';
        $where[] = '(LOWER(bt.name) = LOWER(:tag_name) OR bt.slug = :tag_slug)';
        $params[':tag_name'] = $tag;
        $params[':tag_slug'] = slugify($tag);
    }

    if ($category !== '' && $category !== 'all') {
        $where[] = 'c.slug = :cat_slug';
        $params[':cat_slug'] = $category;
    }

    if ($search !== '') {
        $where[] = '(b.title LIKE :q_title OR b.excerpt LIKE :q_excerpt)';
        $params[':q_title'] = '%' . $search . '%';
        $params[':q_excerpt'] = '%' . $search . '%';
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $countStmt = $pdo->prepare("SELECT COUNT(DISTINCT b.id) FROM blogs b {$joins} {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $sql = "SELECT DISTINCT b.id, b.title, b.slug, b.excerpt, b.content, b.featured_image, b.published_at, b.created_at,
                   c.name AS category_name, c.slug AS category_slug
            FROM blogs b
            {$joins}
            {$whereSql}
            ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, $k === ':exclude_id' ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'rows' => $stmt->fetchAll(),
        'total' => $total,
        'total_pages' => $totalPages,
        'page' => $page,
    ];
}

/**
 * Fetch the single published featured blog (if any).
 *
 * @return array<string, mixed>|null
 */
function get_featured_blog(PDO $pdo): ?array
{
    $sql = "SELECT b.id, b.title, b.slug, b.excerpt, b.content, b.featured_image, b.author_name,
                   b.published_at, b.created_at,
                   c.name AS category_name, c.slug AS category_slug
            FROM blogs b
            LEFT JOIN blog_categories c ON c.id = b.category_id
            WHERE b.status = 'published' AND b.is_featured = 1
            ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC
            LIMIT 1";

    $row = $pdo->query($sql)->fetch();
    return $row ?: null;
}

/**
 * Mark or unmark a blog as the single featured blog.
 * Automatically unfeatures any previously featured blog inside a transaction.
 *
 * @return array{ok:bool, message:string}
 */
function set_featured_blog(PDO $pdo, int $blogId, bool $featured): array
{
    if ($blogId <= 0) {
        return ['ok' => false, 'message' => 'Invalid blog ID.'];
    }

    $check = $pdo->prepare('SELECT id, title, status FROM blogs WHERE id = :id LIMIT 1');
    $check->execute([':id' => $blogId]);
    $row = $check->fetch();
    if (!$row) {
        return ['ok' => false, 'message' => 'Blog article not found.'];
    }

    if ($featured && ($row['status'] ?? '') !== 'published') {
        return ['ok' => false, 'message' => 'Only published blogs can be marked as featured.'];
    }

    try {
        $pdo->beginTransaction();
        if ($featured) {
            $pdo->exec('UPDATE blogs SET is_featured = 0, updated_at = updated_at WHERE is_featured = 1');
            $upd = $pdo->prepare('UPDATE blogs SET is_featured = 1, updated_at = updated_at WHERE id = :id');
            $upd->execute([':id' => $blogId]);
        } else {
            $upd = $pdo->prepare('UPDATE blogs SET is_featured = 0, updated_at = updated_at WHERE id = :id');
            $upd->execute([':id' => $blogId]);
        }
        $pdo->commit();
        return [
            'ok' => true,
            'message' => $featured
                ? '"' . $row['title'] . '" is now the featured article.'
                : 'Featured status removed from "' . $row['title'] . '".',
        ];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'message' => 'Failed to update featured status.'];
    }
}
