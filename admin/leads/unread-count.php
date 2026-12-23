<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/security.php';
require_once __DIR__ . '/../../includes/functions.php';

start_secure_session();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

if (empty($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../includes/auth-check.php';

try {
    $count = (int) $pdo->query('SELECT COUNT(*) FROM leads WHERE is_read = 0')->fetchColumn();
    $badgeText = $count > 99 ? '99+' : (string) $count;
    echo json_encode([
        'ok'           => true,
        'unread_count' => $count,
        'badge_text'   => $badgeText,
    ]);
} catch (Throwable $ex) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Failed to fetch unread lead count.']);
}
