<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth-check.php';

$pageTitle = 'Dashboard';
$breadcrumbs = [['label' => 'Dashboard']];
$activeNav = 'dashboard';

$leadCounts = ['total' => 0, 'new' => 0, 'contacted' => 0, 'qualified' => 0, 'converted' => 0, 'closed' => 0];
$rows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM leads GROUP BY status')->fetchAll();
foreach ($rows as $r) {
    $leadCounts[$r['status']] = (int) $r['cnt'];
    $leadCounts['total'] += (int) $r['cnt'];
}

$blogCounts = ['total' => 0, 'published' => 0, 'draft' => 0];
$bRows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM blogs GROUP BY status')->fetchAll();
foreach ($bRows as $r) {
    $blogCounts[$r['status']] = (int) $r['cnt'];
    $blogCounts['total'] += (int) $r['cnt'];
}

$recentLeads = $pdo->query(
    'SELECT id, name, email, phone, source_url, source_page, form_type, status, created_at
     FROM leads ORDER BY created_at DESC, id DESC LIMIT 6'
)->fetchAll();

$recentCreatedBlogs = $pdo->query(
    'SELECT b.id, b.title, b.slug, b.status, b.created_at, c.name AS category_name
     FROM blogs b LEFT JOIN blog_categories c ON c.id = b.category_id
     ORDER BY b.created_at DESC, b.id DESC LIMIT 5'
)->fetchAll();

$recentPublishedBlogs = $pdo->query(
    'SELECT b.id, b.title, b.slug, b.published_at, c.name AS category_name
     FROM blogs b LEFT JOIN blog_categories c ON c.id = b.category_id
     WHERE b.status = "published"
     ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC LIMIT 5'
)->fetchAll();

require __DIR__ . '/includes/header.php';
?>

<div class="admin-quick-actions">
  <a href="/admin/blogs/create.php" class="admin-btn-primary">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    <span>Create New Blog</span>
  </a>
  <a href="/admin/blogs/index.php" class="admin-btn-ghost">View All Blogs</a>
  <a href="/admin/leads/index.php" class="admin-btn-ghost">View All Leads</a>
</div>

<div class="admin-stats-grid">
  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-label">Total Blogs</div>
      <div class="admin-stat-value"><?= $blogCounts['total'] ?></div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/></svg>
    </div>
  </div>

  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-label">Published Blogs</div>
      <div class="admin-stat-value"><?= $blogCounts['published'] ?></div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    </div>
  </div>

  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-label">Draft Blogs</div>
      <div class="admin-stat-value"><?= $blogCounts['draft'] ?></div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
    </div>
  </div>

  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-label">Total Leads</div>
      <div class="admin-stat-value"><?= $leadCounts['total'] ?></div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/></svg>
    </div>
  </div>

  <div class="admin-stat-card">
    <div>
      <div class="admin-stat-label">New Leads</div>
      <div class="admin-stat-value"><?= $leadCounts['new'] ?></div>
    </div>
    <div class="admin-stat-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
    </div>
  </div>
</div>

<div class="admin-dashboard-split">
  <div>
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Latest Website Inquiries</h2>
        <a href="/admin/leads/index.php" class="admin-btn-ghost admin-btn-sm">Manage Leads →</a>
      </div>
      <?php if (empty($recentLeads)): ?>
        <div class="admin-empty-state">No inquiries received yet. Public form submissions will appear here automatically.</div>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Visitor</th>
                <th>Source Page</th>
                <th>Status</th>
                <th>Received</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentLeads as $lead): ?>
                <tr>
                  <td>
                    <strong><?= e($lead['name']) ?></strong><br>
                    <small><?= e($lead['email']) ?></small>
                  </td>
                  <td>
                    <a href="<?= e($lead['source_url']) ?>" target="_blank" rel="noopener"><?= e($lead['source_page']) ?> ↗</a><br>
                    <small><?= e($lead['form_type']) ?></small>
                  </td>
                  <td><span class="badge badge-<?= e($lead['status']) ?>"><?= e($lead['status']) ?></span></td>
                  <td><?= e(date('d M Y, H:i', strtotime($lead['created_at']))) ?></td>
                  <td><a href="/admin/leads/view.php?id=<?= (int) $lead['id'] ?>" class="admin-btn-ghost admin-btn-sm">View</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Recently Created Blogs</h2>
        <a href="/admin/blogs/index.php" class="admin-btn-ghost admin-btn-sm">All Blogs →</a>
      </div>
      <?php if (empty($recentCreatedBlogs)): ?>
        <div class="admin-empty-state">No database blog articles yet. <a href="/admin/blogs/create.php">Create your first blog →</a></div>
      <?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Title</th>
                <th>Category</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentCreatedBlogs as $blog): ?>
                <tr>
                  <td><strong><?= e($blog['title']) ?></strong><br><small>/blogs/<?= e($blog['slug']) ?></small></td>
                  <td><?= e($blog['category_name'] ?? 'Uncategorized') ?></td>
                  <td><span class="badge badge-<?= e($blog['status']) ?>"><?= e($blog['status']) ?></span></td>
                  <td><a href="/admin/blogs/edit.php?id=<?= (int) $blog['id'] ?>" class="admin-btn-ghost admin-btn-sm">Edit</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div>
    <div class="admin-card admin-card-surface">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Lead Status Breakdown</h2>
      </div>
      <div class="status-breakdown-list">
        <?php foreach (['new', 'contacted', 'qualified', 'converted', 'closed'] as $st): ?>
          <div class="status-breakdown-row">
            <span class="badge badge-<?= $st ?>"><?= ucfirst($st) ?></span>
            <strong><?= $leadCounts[$st] ?></strong>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Recently Published</h2>
      </div>
      <?php if (empty($recentPublishedBlogs)): ?>
        <div class="admin-empty-state">No published database articles yet.</div>
      <?php else: ?>
        <div class="status-breakdown-list">
          <?php foreach ($recentPublishedBlogs as $pub): ?>
            <div class="status-breakdown-row">
              <div>
                <strong style="display:block; color:var(--adm-heading); font-size:0.86rem;"><?= e($pub['title']) ?></strong>
                <small style="color:var(--adm-muted);"><?= e($pub['category_name'] ?? 'General') ?> · <?= e(date('d M Y', strtotime($pub['published_at']))) ?></small>
              </div>
              <a href="/blogs/<?= e($pub['slug']) ?>" target="_blank" rel="noopener" class="admin-btn-ghost admin-btn-sm">Live ↗</a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
