<?php
declare(strict_types=1);

/**
 * Safe, repeatable migration script for importing the 10 existing static HTML
 * blog articles into the `sanjeev_cms` MySQL database.
 *
 * Usage:
 *   php database/migrate_existing_blogs.php --dry-run
 *   php database/migrate_existing_blogs.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/blog-functions.php';

$dryRun = in_array('--dry-run', $argv ?? [], true);
$blogsRoot = realpath(__DIR__ . '/../blogs');
if (!$blogsRoot || !is_dir($blogsRoot)) {
    fwrite(STDERR, "Blogs directory not found.\n");
    exit(1);
}

$pdo = get_db();

$categories = get_blog_categories($pdo);
$catBySlug = [];
foreach ($categories as $cat) {
    $catBySlug[$cat['slug']] = (int) $cat['id'];
}

$mapCategoryId = static function (string $catLabel) use ($catBySlug): ?int {
    $l = strtolower($catLabel);
    if (str_contains($l, 'wordpress')) return $catBySlug['wordpress'] ?? null;
    if (str_contains($l, 'e-commerce') || str_contains($l, 'ecommerce')) return $catBySlug['ecommerce'] ?? null;
    if (str_contains($l, 'ui/ux') || str_contains($l, 'design') || str_contains($l, 'accessibility')) return $catBySlug['uiux'] ?? null;
    return $catBySlug['webapps'] ?? null;
};

$dirs = glob($blogsRoot . '/*', GLOB_ONLYDIR) ?: [];
sort($dirs);

$discovered = 0;
$migrated = 0;
$skipped = 0;
$reviewItems = [];

echo ($dryRun ? "[DRY RUN] " : "") . "Scanning static blog folders in {$blogsRoot}\n";
echo str_repeat('-', 72) . "\n";

foreach ($dirs as $dir) {
    $slug = basename($dir);
    $htmlFile = $dir . '/index.html';
    if (!is_file($htmlFile)) {
        continue;
    }
    $discovered++;

    // Duplicate check by unique slug
    $chk = $pdo->prepare('SELECT id FROM blogs WHERE slug = :slug LIMIT 1');
    $chk->execute([':slug' => $slug]);
    if ($chk->fetch()) {
        $skipped++;
        echo "[SKIP] {$slug} (already exists in database)\n";
        continue;
    }

    $rawHtml = file_get_contents($htmlFile);
    if ($rawHtml === false) {
        $reviewItems[] = "{$slug}: could not read index.html";
        continue;
    }

    $prevErr = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $rawHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErr);

    $xp = new DOMXPath($dom);

    // Title
    $titleNode = $xp->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' article-main-title ')]")->item(0);
    $title = $titleNode ? trim($titleNode->textContent) : '';
    if ($title === '') {
        $tNode = $xp->query('//title')->item(0);
        $title = $tNode ? trim(preg_replace('/\s*\|\s*Sanjeev Kumar Malik.*$/i', '', $tNode->textContent) ?? '') : $slug;
    }

    // Excerpt
    $excerptNode = $xp->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' article-lead-excerpt ')]")->item(0);
    $excerpt = $excerptNode ? trim($excerptNode->textContent) : '';
    $metaDescNode = $xp->query("//meta[@name='description']/@content")->item(0);
    $metaDesc = $metaDescNode ? trim((string) $metaDescNode->nodeValue) : '';
    if ($excerpt === '') {
        $excerpt = $metaDesc;
    }

    // Meta Title & Keywords
    $headTitleNode = $xp->query('//title')->item(0);
    $metaTitle = $headTitleNode ? trim(preg_replace('/\s*\|\s*Sanjeev Kumar Malik.*$/i', '', $headTitleNode->textContent) ?? '') : $title;
    $metaKwNode = $xp->query("//meta[@name='keywords']/@content")->item(0);
    $metaKeywords = $metaKwNode ? trim((string) $metaKwNode->nodeValue) : '';

    // Category
    $catNode = $xp->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' blog-category-tag ')]")->item(0);
    $catLabel = $catNode ? trim($catNode->textContent) : '';
    $categoryId = $mapCategoryId($catLabel);

    // Tags
    $tagNodes = $xp->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' article-tags-cloud ')]//*[contains(concat(' ', normalize-space(@class), ' '), ' article-tag ')]");
    $tagList = [];
    foreach ($tagNodes as $tn) {
        $t = ltrim(trim($tn->textContent), '#');
        if ($t !== '') {
            $tagList[] = $t;
        }
    }
    $tagsCsv = implode(', ', $tagList);

    // Publication date
    $dateNode = $xp->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' article-date-badge ')]")->item(0);
    $rawDate = $dateNode ? trim(preg_replace('/^[^\w]+/u', '', trim($dateNode->textContent)) ?? '') : '';
    $publishedAt = null;
    if ($rawDate !== '') {
        $ts = strtotime($rawDate);
        if ($ts !== false) {
            $publishedAt = date('Y-m-d 00:00:00', $ts);
        } else {
            $reviewItems[] = "{$slug}: ambiguous publication date '{$rawDate}'";
        }
    } else {
        $reviewItems[] = "{$slug}: missing publication date";
    }

    // Featured image
    $imgNode = $xp->query("//img[contains(concat(' ', normalize-space(@class), ' '), ' article-featured-image ')]")->item(0);
    $featuredImage = $imgNode instanceof DOMElement ? trim($imgNode->getAttribute('src')) : '';

    // Article body prose
    $bodyNode = $xp->query("//*[@id='articleBody']")->item(0);
    $bodyHtml = '';
    if ($bodyNode) {
        foreach ($bodyNode->childNodes as $child) {
            $bodyHtml .= $dom->saveHTML($child);
        }
    }
    $bodyHtml = sanitize_blog_html($bodyHtml);
    if (stripos($bodyHtml, '<h2') === false && preg_match('/^##\s+/m', $bodyHtml)) {
        $bodyHtml = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $bodyHtml) ?? $bodyHtml;
    }

    // JSON-LD Schema
    $schemaJson = null;
    $schemaNodes = $xp->query("//script[@type='application/ld+json']");
    foreach ($schemaNodes as $sn) {
        $decoded = json_decode(trim($sn->textContent), true);
        if (is_array($decoded)) {
            $type = $decoded['@type'] ?? '';
            if (in_array($type, ['BlogPosting', 'Article', 'NewsArticle'], true)) {
                $schemaJson = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                break;
            }
            if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
                foreach ($decoded['@graph'] as $gItem) {
                    if (is_array($gItem) && in_array($gItem['@type'] ?? '', ['BlogPosting', 'Article', 'NewsArticle'], true)) {
                        $gItem['@context'] = $gItem['@context'] ?? 'https://schema.org';
                        $schemaJson = json_encode($gItem, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
                        break 2;
                    }
                }
            }
        }
    }

    if (mb_strlen(strip_tags($bodyHtml)) < 50) {
        $reviewItems[] = "{$slug}: extracted body shorter than expected";
    }

    if ($dryRun) {
        echo "[PREVIEW] {$slug} | title=\"{$title}\" | catId=" . ($categoryId ?? 'NULL') . " | date=" . ($publishedAt ?? 'NULL') . " | img={$featuredImage}\n";
        $migrated++;
        continue;
    }

    $ins = $pdo->prepare(
        'INSERT INTO blogs (title, slug, excerpt, content, featured_image, category_id, meta_title, meta_description, meta_keywords, schema_json, status, published_at)
         VALUES (:title, :slug, :excerpt, :content, :featured_image, :category_id, :meta_title, :meta_description, :meta_keywords, :schema_json, "published", :published_at)'
    );
    $ins->execute([
        ':title'            => $title,
        ':slug'             => $slug,
        ':excerpt'          => $excerpt,
        ':content'          => $bodyHtml,
        ':featured_image'   => $featuredImage !== '' ? $featuredImage : null,
        ':category_id'      => $categoryId,
        ':meta_title'       => $metaTitle,
        ':meta_description' => $metaDesc !== '' ? $metaDesc : $excerpt,
        ':meta_keywords'    => $metaKeywords,
        ':schema_json'      => $schemaJson,
        ':published_at'     => $publishedAt,
    ]);

    $newId = (int) $pdo->lastInsertId();
    if ($tagsCsv !== '') {
        sync_blog_tags($pdo, $newId, $tagsCsv);
    }

    $migrated++;
    echo "[MIGRATED] #{$newId} {$slug} ({$publishedAt})\n";
}

echo str_repeat('-', 72) . "\n";
echo "Discovered: {$discovered} | Migrated: {$migrated} | Skipped: {$skipped} | Review needed: " . count($reviewItems) . "\n";
if ($reviewItems) {
    echo "Review notes:\n - " . implode("\n - ", $reviewItems) . "\n";
}
