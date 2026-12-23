<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Forbidden: CLI only.');
}

require_once __DIR__ . '/../config/database.php';

$pdo = get_db();

$colExists = $pdo->query("SHOW COLUMNS FROM `leads` LIKE 'is_read'")->fetch();
if ($colExists) {
    echo "ALREADY_MIGRATED: leads.is_read already exists; no rows modified.\n";
    exit(0);
}

$pdo->exec("
    ALTER TABLE `leads`
      ADD COLUMN `is_read` TINYINT(1) NOT NULL DEFAULT 0 AFTER `status`,
      ADD KEY `idx_leads_is_read` (`is_read`)
");

// One-time initial backfill: mark non-new workflow leads as read; keep 'new' leads unread
$backfilled = $pdo->exec("UPDATE `leads` SET `is_read` = 1 WHERE `status` <> 'new'");

echo "MIGRATION_APPLIED: added leads.is_read + idx_leads_is_read; backfilled={$backfilled}\n";
