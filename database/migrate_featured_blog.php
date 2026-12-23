<?php
declare(strict_types=1);

/**
 * Idempotent migration: adds is_featured TINYINT(1) NOT NULL DEFAULT 0 to blogs table.
 */
require_once __DIR__ . '/../config/database.php';

$pdo = get_db();
$col = $pdo->query("SHOW COLUMNS FROM blogs LIKE 'is_featured'")->fetch();

if (!$col) {
    $pdo->exec("ALTER TABLE blogs ADD COLUMN is_featured TINYINT(1) NOT NULL DEFAULT 0 AFTER status");
    $pdo->exec("CREATE INDEX idx_blogs_featured ON blogs (is_featured, status)");
    echo "MIGRATION_APPLIED: added blogs.is_featured\n";
} else {
    echo "MIGRATION_SKIPPED: blogs.is_featured already exists\n";
}
