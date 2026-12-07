<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth-check.php';

$q = trim((string) ($_GET['q'] ?? ''));
$sourceFilter = trim((string) ($_GET['source_page'] ?? ''));
$formFilter = trim((string) ($_GET['form_type'] ?? ''));
$statusFilter = trim((string) ($_GET['status'] ?? ''));
$dateFrom = trim((string) ($_GET['date_from'] ?? ''));
$dateTo = trim((string) ($_GET['date_to'] ?? ''));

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
$stmt = $pdo->prepare("SELECT id, name, email, phone, message, source_page, source_url, form_type, status, admin_notes, ip_address, created_at FROM leads $whereSql ORDER BY created_at DESC, id DESC");
$stmt->execute($params);

/**
 * Neutralize spreadsheet formula injection characters (=, +, -, @).
 */
function csv_safe(?string $value): string
{
    $s = (string) $value;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="leads-export-' . date('Y-m-d') . '.csv"');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, ['ID', 'Name', 'Email', 'Phone', 'Message', 'Source Page', 'Source URL', 'Form Type', 'Status', 'Admin Notes', 'IP Address', 'Submitted At']);

while ($row = $stmt->fetch()) {
    fputcsv($out, [
        $row['id'],
        csv_safe($row['name']),
        csv_safe($row['email']),
        csv_safe($row['phone']),
        csv_safe($row['message']),
        csv_safe($row['source_page']),
        csv_safe($row['source_url']),
        csv_safe($row['form_type']),
        csv_safe($row['status']),
        csv_safe($row['admin_notes']),
        csv_safe($row['ip_address']),
        $row['created_at'],
    ]);
}
fclose($out);
exit;
