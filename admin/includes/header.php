<?php
declare(strict_types=1);

$pageTitle = $pageTitle ?? 'Dashboard';
$breadcrumbs = $breadcrumbs ?? [['label' => $pageTitle]];
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><defs><linearGradient id='g' x1='0' y1='0' x2='1' y2='1'><stop offset='0%25' stop-color='%23BE185D'/><stop offset='65%25' stop-color='%239333EA'/><stop offset='100%25' stop-color='%23A21CAF'/></linearGradient></defs><rect width='100' height='100' rx='22' fill='url(%23g)'/><text x='50' y='66' font-size='48' font-family='sans-serif' font-weight='bold' fill='white' text-anchor='middle'>S</text></svg>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap">
  <link rel="stylesheet" href="/admin/css/admin.css">
</head>
<body class="admin-body">
  <div class="admin-shell" id="adminShell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="admin-main">
      <header class="admin-topbar">
        <div class="admin-topbar-left">
          <button type="button" class="admin-sidebar-btn" id="adminSidebarToggle" aria-label="Toggle Sidebar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          </button>
          <div>
            <nav class="admin-breadcrumb" aria-label="Breadcrumb">
              <a href="/admin/dashboard.php">Admin</a>
              <?php foreach ($breadcrumbs as $bc): ?>
                <span> / </span>
                <?php if (!empty($bc['url'])): ?>
                  <a href="<?= e($bc['url']) ?>"><?= e($bc['label']) ?></a>
                <?php else: ?>
                  <span><?= e($bc['label']) ?></span>
                <?php endif; ?>
              <?php endforeach; ?>
            </nav>
            <h1 class="admin-page-title"><?= e($pageTitle) ?></h1>
          </div>
        </div>
        <div class="admin-topbar-right">
          <a href="/admin/blogs/create.php" class="admin-btn-primary admin-btn-sm">+ New Blog</a>
          <a href="/" target="_blank" rel="noopener" class="admin-btn-ghost admin-btn-sm">Live Site ↗</a>
        </div>
      </header>
      <main class="admin-content">
        <?php if ($flash): ?>
          <div class="admin-alert admin-alert-<?= e($flash['type']) ?>" role="alert">
            <?= e($flash['message']) ?>
          </div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['_sync_error'])): ?>
          <div class="admin-alert admin-alert-error" role="alert" style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap;">
            <span><strong>Sync Warning:</strong> <?= e((string) $_SESSION['_sync_error']) ?></span>
            <form method="post" action="/admin/blogs/sync.php" style="margin:0;">
              <?= csrf_field() ?>
              <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/admin/blogs/index.php') ?>">
              <button type="submit" class="admin-btn-primary admin-btn-sm">Retry Sync</button>
            </form>
          </div>
        <?php endif; ?>
