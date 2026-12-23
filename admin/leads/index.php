<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';

$pageTitle = 'Leads Management';
$breadcrumbs = [['label' => 'Leads Management']];
$activeNav = 'leads';

$q = trim((string) ($_GET['q'] ?? ''));
$sourceFilter = trim((string) ($_GET['source_page'] ?? ''));
$formFilter = trim((string) ($_GET['form_type'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

// Summary metrics
$summary = ['total' => 0, 'new' => 0, 'contacted' => 0, 'qualified' => 0, 'converted' => 0, 'closed' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS cnt FROM leads GROUP BY status')->fetchAll() as $r) {
    $summary[$r['status']] = (int) $r['cnt'];
    $summary['total'] += (int) $r['cnt'];
}

$where = [];
$params = [];

if ($q !== '') {
    $where[] = '(name LIKE :q1 OR email LIKE :q2 OR phone LIKE :q3)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}
if ($sourceFilter !== '') {
    $where[] = 'source_page = :sp';
    $params[':sp'] = $sourceFilter;
}
if ($formFilter !== '') {
    $where[] = 'form_type = :ft';
    $params[':ft'] = $formFilter;
}
if (in_array($statusFilter, ['new', 'contacted', 'qualified', 'converted', 'closed'], true)) {
    $where[] = 'status = :st';
    $params[':st'] = $statusFilter;
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'created_at >= :df';
    $params[':df'] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'created_at <= :dt';
    $params[':dt'] = $dateTo . ' 23:59:59';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM leads $whereSql");
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRows / $perPage));

$stmt = $pdo->prepare("SELECT * FROM leads $whereSql ORDER BY created_at DESC, id DESC LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$leads = $stmt->fetchAll();

$sourcePages = $pdo->query('SELECT DISTINCT source_page FROM leads ORDER BY source_page ASC')->fetchAll(PDO::FETCH_COLUMN);
$formTypes = $pdo->query('SELECT DISTINCT form_type FROM leads ORDER BY form_type ASC')->fetchAll(PDO::FETCH_COLUMN);

$exportQuery = http_build_query([
    'q'           => $q,
    'source_page' => $sourceFilter,
    'form_type'   => $formFilter,
    'status'      => $statusFilter,
    'date_from'   => $dateFrom,
    'date_to'     => $dateTo,
]);

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(165px, 1fr));">
  <div class="admin-stat-card"><div><div class="admin-stat-label">Total Leads</div><div class="admin-stat-value"><?= $summary['total'] ?></div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-label">New</div><div class="admin-stat-value"><?= $summary['new'] ?></div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-label">Contacted</div><div class="admin-stat-value"><?= $summary['contacted'] ?></div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-label">Qualified</div><div class="admin-stat-value"><?= $summary['qualified'] ?></div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-label">Converted</div><div class="admin-stat-value"><?= $summary['converted'] ?></div></div></div>
  <div class="admin-stat-card"><div><div class="admin-stat-label">Closed</div><div class="admin-stat-value"><?= $summary['closed'] ?></div></div></div>
</div>

<div class="admin-card">
  <div class="admin-card-head">
    <h2 class="admin-card-title">Inquiries &amp; Leads (<?= $totalRows ?>)</h2>
    <a href="/admin/leads/export.php?<?= e($exportQuery) ?>" class="admin-btn-primary admin-btn-sm">Export Filtered CSV ↓</a>
  </div>

  <form method="get" action="/admin/leads/index.php" class="admin-filter-bar">
    <div class="admin-form-group">
      <label for="leadQ">Search</label>
      <input type="text" id="leadQ" name="q" class="admin-input" value="<?= e($q) ?>" placeholder="Name, email, or phone...">
    </div>
    <div class="admin-form-group">
      <label for="leadStatus">Status</label>
      <select id="leadStatus" name="status" class="admin-select">
        <option value="">All Statuses</option>
        <?php foreach (['new', 'contacted', 'qualified', 'converted', 'closed'] as $st): ?>
          <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="admin-form-group">
      <label for="leadSource">Source Page</label>
      <select id="leadSource" name="source_page" class="admin-select">
        <option value="">All Sources</option>
        <?php foreach ($sourcePages as $sp): ?>
          <option value="<?= e($sp) ?>" <?= $sourceFilter === $sp ? 'selected' : '' ?>><?= e($sp) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="admin-form-group">
      <label for="leadForm">Form Type</label>
      <select id="leadForm" name="form_type" class="admin-select">
        <option value="">All Forms</option>
        <?php foreach ($formTypes as $ft): ?>
          <option value="<?= e($ft) ?>" <?= $formFilter === $ft ? 'selected' : '' ?>><?= e($ft) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="admin-form-group">
      <label for="dateFrom">From Date</label>
      <input type="date" id="dateFrom" name="date_from" class="admin-input" value="<?= e($dateFrom) ?>">
    </div>
    <div class="admin-form-group">
      <label for="dateTo">To Date</label>
      <input type="date" id="dateTo" name="date_to" class="admin-input" value="<?= e($dateTo) ?>">
    </div>
    <button type="submit" class="admin-btn-primary">Filter</button>
    <a href="/admin/leads/index.php" class="admin-btn-ghost">Clear Filters</a>
  </form>

  <?php if (empty($leads)): ?>
    <div class="admin-empty-state">No leads match your selected filters.</div>
  <?php else: ?>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Phone</th>
            <th>Source Page</th>
            <th>Form Type</th>
            <th>Submitted Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($leads as $lead): ?>
            <tr>
              <td><strong><?= e($lead['name']) ?></strong></td>
              <td><a href="mailto:<?= e($lead['email']) ?>"><?= e($lead['email']) ?></a></td>
              <td><a href="tel:<?= e($lead['phone']) ?>"><?= e($lead['phone']) ?></a></td>
              <td>
                <a href="<?= e($lead['source_url']) ?>" target="_blank" rel="noopener" title="Open originating page">
                  <?= e($lead['source_page']) ?> ↗
                </a>
              </td>
              <td><code><?= e($lead['form_type']) ?></code></td>
              <td><?= e(date('d M Y, H:i', strtotime($lead['created_at']))) ?></td>
              <td><span class="badge badge-<?= e($lead['status']) ?>"><?= e($lead['status']) ?></span></td>
              <td>
                <?php $returnTo = $_SERVER['REQUEST_URI'] ?? '/admin/leads/index.php'; ?>
                <div class="admin-actions-row">
                  <a href="/admin/leads/view.php?id=<?= (int) $lead['id'] ?>" class="admin-btn-ghost admin-btn-sm">View</a>
                  <form method="post"
                        action="/admin/leads/delete.php"
                        class="admin-action-form"
                        data-confirm="Are you sure you want to delete this lead? This action cannot be undone."
                        data-confirm-btn="Delete Lead">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $lead['id'] ?>">
                    <input type="hidden" name="return_to" value="<?= e($returnTo) ?>">
                    <button type="submit"
                            class="admin-action-icon admin-action-icon--danger"
                            title="Delete Lead"
                            aria-label="Delete Lead">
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
        <?php $qs = http_build_query(['q' => $q, 'source_page' => $sourceFilter, 'form_type' => $formFilter, 'status' => $statusFilter, 'date_from' => $dateFrom, 'date_to' => $dateTo, 'page' => $p]); ?>
        <?php if ($p === $page): ?>
          <span class="active"><?= $p ?></span>
        <?php else: ?>
          <a href="?<?= e($qs) ?>"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
