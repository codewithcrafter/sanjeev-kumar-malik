<?php
declare(strict_types=1);

/**
 * Non-destructive migration adding Author Management, Featured Image metadata,
 * and Sidebar Consultation CTA configuration columns to `blogs`.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/database.php';

$pdo = get_db();

$columnsToAdd = [
    'featured_image_alt'     => 'VARCHAR(255) NULL DEFAULT NULL AFTER featured_image',
    'featured_image_caption' => 'VARCHAR(500) NULL DEFAULT NULL AFTER featured_image_alt',
    'author_name'            => "VARCHAR(150) NOT NULL DEFAULT '' AFTER category_id",
    'author_image'           => 'VARCHAR(500) NULL DEFAULT NULL AFTER author_name',
    'author_designation'     => 'VARCHAR(200) NULL DEFAULT NULL AFTER author_image',
    'author_bio'             => 'TEXT NULL DEFAULT NULL AFTER author_designation',
    'sidebar_cta_enabled'    => 'TINYINT(1) NOT NULL DEFAULT 1 AFTER schema_json',
    'sidebar_cta_heading'    => 'VARCHAR(255) NULL DEFAULT NULL AFTER sidebar_cta_enabled',
    'sidebar_cta_desc'       => 'VARCHAR(500) NULL DEFAULT NULL AFTER sidebar_cta_heading',
    'sidebar_cta_btn'        => 'VARCHAR(100) NULL DEFAULT NULL AFTER sidebar_cta_desc',
];

$checkStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = "blogs" AND COLUMN_NAME = :col'
);

foreach ($columnsToAdd as $col => $definition) {
    $checkStmt->execute([':col' => $col]);
    if ((int) $checkStmt->fetchColumn() === 0) {
        $pdo->exec("ALTER TABLE blogs ADD COLUMN `{$col}` {$definition}");
        echo "[ADDED] blogs.{$col}\n";
    } else {
        echo "[OK] blogs.{$col} already exists\n";
    }
}

// Backfill original author for legacy migrated articles where author_name is still empty
$updated = $pdo->exec(
    "UPDATE blogs
     SET author_name = 'Sanjeev Kumar Malik',
         author_designation = COALESCE(NULLIF(author_designation, ''), 'Principal Web Architect • Delhi NCR & Global'),
         author_bio = COALESCE(NULLIF(author_bio, ''), 'Sanjeev Kumar Malik has architected 1,700+ high-converting websites, custom web applications, and enterprise WordPress & e-commerce platforms for founders and growth teams.')
     WHERE author_name = ''"
);
echo "Backfilled author info on {$updated} existing blog row(s).\n";
