<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    set_flash('error', 'Invalid lead ID.');
    redirect('/admin/leads/index.php');
}

$stmt = $pdo->prepare('SELECT * FROM leads WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $id]);
$lead = $stmt->fetch();

if (!$lead) {
    set_flash('error', 'Lead not found.');
    redirect('/admin/leads/index.php');
}

// Mark unread lead as read when opened, preserving business workflow status
if ((int) ($lead['is_read'] ?? 0) === 0) {
    try {
        $markRead = $pdo->prepare('UPDATE leads SET is_read = 1 WHERE id = :id AND is_read = 0');
        $markRead->execute([':id' => $id]);
        $lead['is_read'] = 1;
    } catch (Throwable $ex) {
        // Non-fatal: continue rendering detail page
    }
}

$pageTitle = 'Lead #' . $id;
$breadcrumbs = [['label' => 'Leads Management', 'url' => '/admin/leads/index.php'], ['label' => 'Lead #' . $id]];
$activeNav = 'leads';

require __DIR__ . '/../includes/header.php';
?>

<div class="admin-editor-layout">
  <div>
    <div class="admin-card">
      <div class="admin-card-head">
        <div>
          <h2 class="admin-card-title"><?= e($lead['name']) ?></h2>
          <small style="color:var(--adm-muted);">Submitted <?= e(date('d M Y, H:i:s', strtotime($lead['created_at']))) ?></small>
        </div>
        <span class="badge badge-<?= e($lead['status']) ?>"><?= e($lead['status']) ?></span>
      </div>

      <div class="admin-form-grid">
        <div class="admin-form-group">
          <label>Email Address</label>
          <div class="admin-input"><a href="mailto:<?= e($lead['email']) ?>"><?= e($lead['email']) ?></a></div>
        </div>
        <div class="admin-form-group">
          <label>Phone / WhatsApp</label>
          <div class="admin-input"><a href="tel:<?= e($lead['phone']) ?>"><?= e($lead['phone']) ?></a></div>
        </div>
        <div class="admin-form-group">
          <label>Form Type</label>
          <div class="admin-input"><code><?= e($lead['form_type']) ?></code></div>
        </div>
        <div class="admin-form-group">
          <label>Visitor IP</label>
          <div class="admin-input"><?= e($lead['ip_address'] ?: '—') ?></div>
        </div>
      </div>

      <div class="admin-form-group">
        <label>Originating Page</label>
        <div style="display:flex; align-items:center; justify-content:space-between; gap:0.75rem; flex-wrap:wrap; background:var(--adm-bg); border:1px solid var(--adm-border-strong); border-radius:9px; padding:0.65rem 0.85rem;">
          <div>
            <strong style="color:var(--adm-heading); font-size:0.9rem;"><?= e($lead['source_page']) ?></strong><br>
            <small style="color:var(--adm-muted); word-break:break-all;"><?= e($lead['source_url']) ?></small>
          </div>
          <a href="<?= e($lead['source_url']) ?>" target="_blank" rel="noopener" class="admin-btn-ghost admin-btn-sm">Open Source Page ↗</a>
        </div>
      </div>

      <div class="admin-form-group" style="margin-bottom:0;">
        <label>Inquiry Message / Service Scope</label>
        <div class="admin-textarea" style="min-height:110px;"><?= nl2br(e($lead['message'] ?: '—')) ?></div>
      </div>
    </div>
  </div>

  <div>
    <div class="admin-card admin-card-surface">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Status &amp; Internal Notes</h2>
        <a href="/admin/leads/index.php" class="admin-btn-ghost admin-btn-sm">← All Leads</a>
      </div>

      <form method="post" action="/admin/leads/update-status.php">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="admin-form-group">
          <label for="leadStatusSelect">Lead Status</label>
          <select id="leadStatusSelect" name="status" class="admin-select">
            <?php foreach (['new', 'contacted', 'qualified', 'converted', 'closed'] as $st): ?>
              <option value="<?= $st ?>" <?= $lead['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="admin-form-group">
          <label for="adminNotes">Internal Notes</label>
          <textarea id="adminNotes" name="admin_notes" class="admin-textarea" style="min-height:160px;" placeholder="Add call summary, pricing notes, or next follow-up..."><?= e($lead['admin_notes'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="admin-btn-primary" style="width:100%;">Save Status &amp; Notes</button>
      </form>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
