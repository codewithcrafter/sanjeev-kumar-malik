<?php
declare(strict_types=1);

$activeNav = $activeNav ?? 'dashboard';
$isBlogs = str_starts_with($activeNav, 'blogs');
$isLeads = str_starts_with($activeNav, 'leads');

$unreadLeadCount = 0;
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $unreadLeadCount = (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE is_read = 0')->fetchColumn();
    } catch (Throwable $ex) {
        $unreadLeadCount = 0;
    }
}
$unreadBadgeText = $unreadLeadCount > 99 ? '99+' : (string) $unreadLeadCount;
?>
<aside class="admin-sidebar" id="adminSidebar">
  <div class="admin-brand">
    <span class="admin-brand-logo">S</span>
    <div class="admin-brand-text">
      <div class="admin-brand-title">Sanjeev CMS</div>
      <div class="admin-brand-sub">Executive Console</div>
    </div>
    <button type="button" class="admin-sidebar-close" id="adminSidebarClose" aria-label="Close navigation menu">&times;</button>
  </div>

  <nav class="admin-nav" aria-label="Admin Navigation">
    <a href="/admin/dashboard.php" class="admin-nav-link <?= $activeNav === 'dashboard' ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/></svg>
      <span class="admin-nav-label">Dashboard</span>
    </a>
    <a href="/admin/blogs/index.php" class="admin-nav-link <?= $isBlogs ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
      <span class="admin-nav-label">Blog Management</span>
    </a>
    <a href="/admin/leads/index.php" class="admin-nav-link <?= $isLeads ? 'active' : '' ?>">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <span class="admin-nav-label">Leads Management</span>
      <span class="admin-nav-badge" id="leadsUnreadBadge" <?= $unreadLeadCount <= 0 ? 'hidden' : '' ?> aria-label="<?= (int) $unreadLeadCount ?> unread leads"><?= e($unreadBadgeText) ?></span>
    </a>
  </nav>

  <div class="admin-sidebar-footer">
    <div class="admin-profile-box">
      <span class="admin-avatar"><?= e(strtoupper(substr($currentAdmin['name'] ?? 'A', 0, 1))) ?></span>
      <div class="admin-profile-meta">
        <div class="admin-profile-name"><?= e($currentAdmin['name']) ?></div>
        <div class="admin-profile-email"><?= e($currentAdmin['email']) ?></div>
      </div>
    </div>
    <a href="/admin/logout.php" class="admin-logout-link">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      <span class="admin-nav-label">Logout</span>
    </a>
  </div>
</aside>
<div class="admin-sidebar-backdrop" id="adminSidebarBackdrop"></div>
