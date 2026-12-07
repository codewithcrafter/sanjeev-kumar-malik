<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf()) {
    set_flash('error', 'Invalid request or security token.');
    redirect('/admin/leads/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
$status = trim((string) ($_POST['status'] ?? ''));
$notes = trim((string) ($_POST['admin_notes'] ?? ''));

if ($id <= 0 || !in_array($status, ['new', 'contacted', 'qualified', 'converted', 'closed'], true)) {
    set_flash('error', 'Invalid lead ID or status.');
    redirect('/admin/leads/index.php');
}

$stmt = $pdo->prepare('UPDATE leads SET status = :status, admin_notes = :notes WHERE id = :id');
$stmt->execute([
    ':status' => $status,
    ':notes'  => $notes,
    ':id'     => $id,
]);

set_flash('success', 'Lead status and notes updated.');
redirect('/admin/leads/view.php?id=' . $id);
