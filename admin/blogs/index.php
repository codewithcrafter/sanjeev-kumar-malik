<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../../includes/blog-functions.php';

$pageTitle = 'Blog Management';
$breadcrumbs = [['label' => 'Blog Management']];
$activeNav = 'blogs';

$search = trim((string) ($_GET['q'] ?? ''));
$catFilter = (int) ($_GET['category'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 12;
$offset = ($page - 1) * $perPage;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'b.title LIKE :q';
    $params[':q'] = '%' . $search . '%';
}
if ($catFilter > 0) {
    $where[] = 'b.category_id = :cat';
    $params[':cat'] = $catFilter;
}
if (in_array($statusFilter, ['draft', 'published'], true)) {
    $where[] = 'b.status = :status';
    $params[':status'] = $statusFilter;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM blogs b $whereSql");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$sql = "SELECT b.id, b.title, b.slug, b.status, b.is_featured, b.featured_image, b.author_name, b.created_at, b.updated_at, b.published_at,
               c.name AS category_name
        FROM blogs b
        LEFT JOIN blog_categories c ON c.id = b.category_id
        $whereSql
        ORDER BY b.updated_at DESC, b.id DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$blogs = $stmt->fetchAll();

$categories = get_blog_categories($pdo);

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">All Blog Articles (<?= $totalRows ?>)</h2>
    <a href="/admin/blogs/create.php" class="admin-btn-primary">+ Create New Blog</a>
  </div>

  <form method="get" action="/admin/blogs/index.php" class="admin-filter-bar">
    <div class="admin-form-group">
      <label for="blogSearch">Search Title</label>
      <input type="text" id="blogSearch" name="q" class="admin-input" value="<?= e($search) ?>" placeholder="Search by title...">
    </div>
    <div class="admin-form-group">
      <label for="blogCat">Category</label>
      <select id="blogCat" name="category" class="admin-select">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>" <?= $catFilter === (int) $cat['id'] ? 'selected' : '' ?>>
            <?= e($cat['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="admin-form-group">
      <label for="blogStatus">Publication Status</label>
      <select id="blogStatus" name="status" class="admin-select">
        <option value="">All Statuses</option>
        <option value="published" <?= $statusFilter === 'published' ? 'selected' : '' ?>>Published</option>
        <option value="draft" <?= $statusFilter === 'draft' ? 'selected' : '' ?>>Draft</option>
      </select>
    </div>
    <button type="submit" class="admin-btn-primary">Apply Filter</button>
    <a href="/admin/blogs/index.php" class="admin-btn-ghost">Reset</a>
  </form>

  <?php if (empty($blogs)): ?>
    <div class="admin-empty-state">
      No blog articles match your current filter. <a href="/admin/blogs/create.php">Create a new blog post →</a>
    </div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Thumbnail</th>
            <th>Blog Title</th>
            <th>Category</th>
            <th>Author</th>
            <th>Published</th>
            <th>Updated</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($blogs as $b): ?>
            <?php
              $pubDate = $b['published_at'] ?: $b['created_at'];
              $updDate = $b['updated_at'] ?: $pubDate;
            ?>
            <tr>
              <td>
                <?php if (!empty($b['featured_image'])): ?>
                  <img src="<?= e($b['featured_image']) ?>" alt="" class="table-thumb">
                <?php else: ?>
                  <div class="table-thumb-placeholder">IMG</div>
                <?php endif; ?>
              </td>
              <td>
                <strong><?= e($b['title']) ?></strong><br>
                <small>/blogs/<?= e($b['slug']) ?></small>
              </td>
              <td><span class="admin-cat-badge"><?= e($b['category_name'] ?? 'Uncategorized') ?></span></td>
              <td><?= e(($b['author_name'] ?? '') ?: 'Unassigned') ?></td>
              <td><?= e(date('d M Y', strtotime($pubDate))) ?></td>
              <td><?= e(date('d M Y', strtotime($updDate))) ?></td>
              <td><span class="badge badge-<?= e($b['status']) ?>"><?= e($b['status']) ?></span></td>
              <td>
                <?php $isFeat = (int) ($b['is_featured'] ?? 0) === 1; ?>
                <?php $returnTo = $_SERVER['REQUEST_URI'] ?? '/admin/blogs/index.php'; ?>
                <div class="admin-actions-row">
                  <a href="/admin/blogs/edit.php?id=<?= (int) $b['id'] ?>&preview=1"
                     class="admin-action-icon"
                     title="Preview Article"
                     aria-label="Preview <?= e($b['title']) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                  </a>
                  <?php if ($b['status'] === 'published'): ?>
                    <a href="/blogs/<?= e($b['slug']) ?>"
                       target="_blank"
                       rel="noopener"
                       class="admin-action-icon"
                       title="View Live Page"
                       aria-label="View Live Page for <?= e($b['title']) ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                        <polyline points="15 3 21 3 21 9"/>
                        <line x1="10" y1="14" x2="21" y2="3"/>
                      </svg>
                    </a>
                  <?php endif; ?>
                  <a href="/admin/blogs/edit.php?id=<?= (int) $b['id'] ?>"
                     class="admin-action-icon"
                     title="Edit Article"
                     aria-label="Edit <?= e($b['title']) ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M12 20h9"/>
                      <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                  </a>
                  <?php if ($b['status'] === 'published'): ?>
                    <form method="post" action="/admin/blogs/toggle-featured.php" class="admin-action-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                      <input type="hidden" name="featured" value="<?= $isFeat ? '0' : '1' ?>">
                      <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                      <button type="submit"
                              class="admin-action-icon admin-action-icon--star <?= $isFeat ? 'is-active' : '' ?>"
                              title="<?= $isFeat ? 'Remove Featured Status' : 'Mark as Featured Article' ?>"
                              aria-label="<?= $isFeat ? 'Remove Featured Status for ' : 'Mark as Featured Article: ' ?><?= e($b['title']) ?>">
                        <svg viewBox="0 0 24 24" fill="<?= $isFeat ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                          <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                      </button>
                    </form>
                  <?php else: ?>
                    <button type="button"
                            class="admin-action-icon admin-action-icon--disabled"
                            disabled
                            title="Publish this blog to feature it"
                            aria-label="Publish this blog to feature it">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                      </svg>
                    </button>
                  <?php endif; ?>
                  <form method="post" action="/admin/blogs/delete.php" data-confirm="Delete '<?= e($b['title']) ?>' permanently?" class="admin-action-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                    <button type="submit"
                            class="admin-action-icon admin-action-icon--danger"
                            title="Delete Article"
                            aria-label="Delete <?= e($b['title']) ?>">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6"/>
                        <path d="M14 11v6"/>
                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                      </svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>

  <?php if ($totalPages > 1): ?>
    <div class="admin-pagination">
      <?php for ($p = 1; $p <= $totalPages; $p++): ?>
        <?php $qs = http_build_query(['q' => $search, 'category' => $catFilter, 'status' => $statusFilter, 'page' => $p]); ?>
        <?php if ($p === $page): ?>
          <span class="active"><?= $p ?></span>
        <?php else: ?>
          <a href="?<?= e($qs) ?>"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>

<script>
(function () {
  var key = 'adm_blogs_scroll_y';
  try {
    var savedY = sessionStorage.getItem(key);
    if (savedY !== null) {
      sessionStorage.removeItem(key);
      var y = parseInt(savedY, 10);
      if (!isNaN(y) && y > 0) window.scrollTo(0, y);
    }
    document.querySelectorAll('form[action="/admin/blogs/toggle-featured.php"]').forEach(function (form) {
      form.addEventListener('submit', function () {
        sessionStorage.setItem(key, String(window.scrollY || 0));
      });
    });
  } catch (e) {}
})();
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
