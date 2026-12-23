<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/blog-functions.php';

/**
 * Validate a blog slug for safe URL and filesystem usage.
 */
function blog_sync_is_valid_slug(string $slug): bool
{
    return (bool) preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) && strlen($slug) <= 180;
}

/**
 * Repair known UTF-8 mojibake sequences, strip UTF-8 BOM, normalize newlines,
 * and validate strict UTF-8 encoding.
 */
function blog_sync_ensure_utf8(string $text): string
{
    if (str_starts_with($text, "\xEF\xBB\xBF")) {
        $text = substr($text, 3);
    }
    $text = str_replace(["\r\n", "\r"], "\n", $text);

    static $mojibakeMap = [
        "\xC3\xA2\xE2\x82\xAC\xE2\x80\x9D" => "\xE2\x80\x94", // â€” -> —
        "\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C" => "\xE2\x80\x93", // â€“ -> –
        "\xC3\xA2\xE2\x82\xAC\xE2\x84\xA2" => "\xE2\x80\x99", // â€™ -> ’
        "\xC3\xA2\xE2\x82\xAC\xCB\x9C"     => "\xE2\x80\x98", // â€˜ -> ‘
        "\xC3\xA2\xE2\x82\xAC\xC5\x93"     => "\xE2\x80\x9C", // â€œ -> “
        "\xC3\xA2\xE2\x82\xAC\xC2\x9D"     => "\xE2\x80\x9D", // â€ -> ”
        "\xC3\xA2\xE2\x82\xAC\xC2\xA6"     => "\xE2\x80\xA6", // â€¦ -> …
        "\xC3\xA2\xE2\x82\xAC\xC2\xA2"     => "\xE2\x80\xA2", // â€¢ -> •
        "\xC3\xA2\xE2\x80\x9A\xC2\xB9"     => "\xE2\x82\xB9", // â‚¹ -> ₹
        "\xC3\xA2\xE2\x80\x9E\xC2\xA2"     => "\xE2\x84\xA2", // â„¢ -> ™
        "\xC3\x82\xC2\xA9"                 => "\xC2\xA9",     // Â© -> ©
        "\xC3\x82\xC2\xAE"                 => "\xC2\xAE",     // Â® -> ®
        "\xC3\x82\xC2\xB7"                 => "\xC2\xB7",     // Â· -> ·
        "\xC3\x82\xC2\xA0"                 => ' ',            // Â  -> space
    ];
    $text = strtr($text, $mojibakeMap);

    if (!mb_check_encoding($text, 'UTF-8')) {
        throw new RuntimeException('Generated output is not valid UTF-8.');
    }

    return $text;
}

/**
 * Write file contents atomically via a temporary file + rename.
 */
function blog_sync_write_atomic(string $targetPath, string $contents, ?string $failTarget = null): void
{
    $contents = blog_sync_ensure_utf8($contents);

    $normalizedTarget = str_replace('\\', '/', $targetPath);
    if ($failTarget !== null && $failTarget !== '' && str_ends_with($normalizedTarget, str_replace('\\', '/', $failTarget))) {
        throw new RuntimeException('Simulated write failure for ' . basename($targetPath));
    }

    $dir = dirname($targetPath);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('Unable to create directory: ' . $dir);
    }

    $tmpPath = $targetPath . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
    $bytes = @file_put_contents($tmpPath, $contents, LOCK_EX);
    if ($bytes === false || $bytes !== strlen($contents)) {
        @unlink($tmpPath);
        throw new RuntimeException('Failed writing temporary file for ' . basename($targetPath));
    }

    if (!@rename($tmpPath, $targetPath)) {
        @unlink($tmpPath);
        throw new RuntimeException('Failed atomically replacing ' . basename($targetPath));
    }
}

/**
 * Log synchronization errors safely.
 */
function blog_sync_log_error(string $rootDir, string $message): void
{
    $logDir = $rootDir . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $line = sprintf("[%s] %s\n", date('Y-m-d H:i:s'), $message);
    @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'blog-sync.log', $line, FILE_APPEND | LOCK_EX);
}

/**
 * Convert inline HTML child nodes to Markdown.
 */
function blog_sync_inline_to_md(DOMNode $node): string
{
    if ($node->nodeType === XML_TEXT_NODE) {
        return preg_replace('/[ \t\r\n]+/', ' ', $node->nodeValue ?? '');
    }
    if (!($node instanceof DOMElement)) {
        return '';
    }

    $tag = strtolower($node->tagName);
    if ($tag === 'br') {
        return "\n";
    }
    if ($tag === 'img') {
        $src = trim($node->getAttribute('src'));
        $alt = trim($node->getAttribute('alt'));
        return $src !== '' ? '![' . $alt . '](' . $src . ')' : '';
    }

    $inner = '';
    foreach ($node->childNodes as $child) {
        $inner .= blog_sync_inline_to_md($child);
    }

    return match ($tag) {
        'strong', 'b' => trim($inner) !== '' ? '**' . trim($inner) . '**' : '',
        'em', 'i'     => trim($inner) !== '' ? '*' . trim($inner) . '*' : '',
        'code'        => trim($inner) !== '' ? '`' . trim($inner) . '`' : '',
        'a'           => (static function () use ($node, $inner): string {
            $href = trim($node->getAttribute('href'));
            $label = trim($inner) !== '' ? trim($inner) : $href;
            return $href !== '' ? '[' . $label . '](' . $href . ')' : $label;
        })(),
        default       => $inner,
    };
}

/**
 * Convert an HTML table element to a GitHub-flavored Markdown table.
 */
function blog_sync_table_to_md(DOMElement $table): string
{
    $rows = [];
    $xpath = new DOMXPath($table->ownerDocument);
    $trNodes = $xpath->query('.//tr', $table);
    if (!$trNodes || $trNodes->length === 0) {
        return '';
    }

    foreach ($trNodes as $tr) {
        $cells = [];
        foreach ($tr->childNodes as $cell) {
            if (!($cell instanceof DOMElement)) {
                continue;
            }
            $ctag = strtolower($cell->tagName);
            if ($ctag !== 'th' && $ctag !== 'td') {
                continue;
            }
            $txt = '';
            foreach ($cell->childNodes as $c) {
                $txt .= blog_sync_inline_to_md($c);
            }
            $txt = trim(preg_replace('/\s+/', ' ', str_replace('|', '\\|', $txt)));
            $cells[] = $txt !== '' ? $txt : ' ';
        }
        if (!empty($cells)) {
            $rows[] = $cells;
        }
    }

    if (empty($rows)) {
        return '';
    }

    $colCount = max(array_map('count', $rows));
    $lines = [];
    foreach ($rows as $idx => $cells) {
        while (count($cells) < $colCount) {
            $cells[] = ' ';
        }
        $lines[] = '| ' . implode(' | ', $cells) . ' |';
        if ($idx === 0) {
            $lines[] = '| ' . implode(' | ', array_fill(0, $colCount, '---')) . ' |';
        }
    }

    return implode("\n", $lines);
}

/**
 * Convert block HTML nodes into clean Markdown.
 */
function blog_sync_blocks_to_md(DOMNode $container, int $listDepth = 0): string
{
    $parts = [];
    foreach ($container->childNodes as $node) {
        if ($node->nodeType === XML_TEXT_NODE) {
            $txt = trim(preg_replace('/\s+/', ' ', $node->nodeValue ?? ''));
            if ($txt !== '') {
                $parts[] = $txt;
            }
            continue;
        }
        if (!($node instanceof DOMElement)) {
            continue;
        }

        $tag = strtolower($node->tagName);
        $idAttr = $node->getAttribute('id');
        $classAttr = $node->getAttribute('class');

        if ($idAttr === 'articleFaqSection' || str_contains($classAttr, 'article-faq-section')) {
            $faqLines = ['## Frequently Asked Questions'];
            $xpath = new DOMXPath($node->ownerDocument);
            $items = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-item ")]', $node);
            if ($items) {
                foreach ($items as $item) {
                    $qNode = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-question-btn ")]//span', $item)->item(0);
                    $aNode = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-answer ")]', $item)->item(0);
                    $qText = $qNode ? trim(preg_replace('/\s+/', ' ', $qNode->textContent)) : '';
                    $aText = $aNode ? trim(blog_sync_blocks_to_md($aNode)) : '';
                    if ($qText !== '' && $aText !== '') {
                        $faqLines[] = '### ' . $qText;
                        $faqLines[] = $aText;
                    }
                }
            }
            if (count($faqLines) > 1) {
                $parts[] = implode("\n\n", $faqLines);
            }
            continue;
        }

        if (str_contains($classAttr, 'key-takeaway')) {
            $inner = trim(blog_sync_blocks_to_md($node, $listDepth));
            if ($inner !== '') {
                $parts[] = $inner;
            }
            continue;
        }

        if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
            $level = (int) substr($tag, 1);
            $txt = '';
            foreach ($node->childNodes as $c) {
                $txt .= blog_sync_inline_to_md($c);
            }
            $txt = trim(preg_replace('/\s+/', ' ', $txt));
            if ($txt !== '') {
                $parts[] = str_repeat('#', $level) . ' ' . $txt;
            }
        } elseif ($tag === 'p') {
            $txt = '';
            foreach ($node->childNodes as $c) {
                $txt .= blog_sync_inline_to_md($c);
            }
            $txt = trim($txt);
            if ($txt !== '') {
                $parts[] = $txt;
            }
        } elseif ($tag === 'hr') {
            $parts[] = '---';
        } elseif ($tag === 'pre') {
            $code = trim((string) $node->textContent, "\r\n");
            if ($code !== '') {
                $parts[] = "```\n" . $code . "\n```";
            }
        } elseif ($tag === 'blockquote') {
            $qMd = trim(blog_sync_blocks_to_md($node, $listDepth));
            if ($qMd !== '') {
                $qLines = array_map(static fn(string $l): string => $l === '' ? '>' : '> ' . $l, explode("\n", $qMd));
                $parts[] = implode("\n", $qLines);
            }
        } elseif ($tag === 'ul' || $tag === 'ol') {
            $listLines = [];
            $num = 1;
            $indent = str_repeat('  ', $listDepth);
            foreach ($node->childNodes as $li) {
                if (!($li instanceof DOMElement) || strtolower($li->tagName) !== 'li') {
                    continue;
                }
                $prefix = $tag === 'ol' ? ($num++) . '. ' : '- ';
                $liText = '';
                $nested = [];
                foreach ($li->childNodes as $c) {
                    if ($c instanceof DOMElement && in_array(strtolower($c->tagName), ['ul', 'ol'], true)) {
                        $nested[] = blog_sync_blocks_to_md($c, $listDepth + 1);
                    } else {
                        $liText .= blog_sync_inline_to_md($c);
                    }
                }
                $liText = trim(preg_replace('/\s+/', ' ', $liText));
                if ($liText !== '') {
                    $listLines[] = $indent . $prefix . $liText;
                }
                foreach ($nested as $n) {
                    if ($n !== '') {
                        $listLines[] = $n;
                    }
                }
            }
            if (!empty($listLines)) {
                $parts[] = implode("\n", $listLines);
            }
        } elseif ($tag === 'table') {
            $tbl = blog_sync_table_to_md($node);
            if ($tbl !== '') {
                $parts[] = $tbl;
            }
        } elseif ($tag === 'figure') {
            $img = $node->getElementsByTagName('img')->item(0);
            $cap = $node->getElementsByTagName('figcaption')->item(0);
            $figParts = [];
            if ($img instanceof DOMElement) {
                $figParts[] = blog_sync_inline_to_md($img);
            }
            if ($cap instanceof DOMElement && trim($cap->textContent) !== '') {
                $figParts[] = '*' . trim(preg_replace('/\s+/', ' ', $cap->textContent)) . '*';
            }
            $figStr = trim(implode("\n", array_filter($figParts)));
            if ($figStr !== '') {
                $parts[] = $figStr;
            }
        } elseif ($tag === 'img') {
            $imgMd = blog_sync_inline_to_md($node);
            if ($imgMd !== '') {
                $parts[] = $imgMd;
            }
        } else {
            $nested = trim(blog_sync_blocks_to_md($node, $listDepth));
            if ($nested !== '') {
                $parts[] = $nested;
            }
        }
    }

    return implode("\n\n", array_filter($parts, static fn(string $p): bool => $p !== ''));
}

/**
 * Convert full blog HTML content into clean Markdown.
 */
function blog_sync_html_to_markdown(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><div id="sync-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $dom->getElementById('sync-root');
    if (!$root) {
        return trim(strip_tags($html));
    }
    $md = blog_sync_blocks_to_md($root);
    $md = blog_sync_ensure_utf8($md);
    return trim((string) preg_replace("/\n{3,}/", "\n\n", $md));
}

/**
 * Render the complete Markdown file matching existing markdown/blogs/*.md conventions.
 */
function blog_sync_render_markdown(array $blog, array $tags, string $baseUrl): string
{
    $slug = (string) $blog['slug'];
    $canonical = rtrim($baseUrl, '/') . '/blogs/' . $slug;
    $pubRaw = (string) (($blog['published_at'] ?? '') ?: ($blog['created_at'] ?? ''));
    $updRaw = (string) (($blog['updated_at'] ?? '') ?: $pubRaw);
    $pubDate = $pubRaw !== '' ? date('Y-m-d', strtotime($pubRaw)) : date('Y-m-d');
    $updDate = $updRaw !== '' ? date('Y-m-d', strtotime($updRaw)) : $pubDate;

    $cleanLine = static fn(string $v): string => trim((string) preg_replace('/\s+/', ' ', $v));

    $title = $cleanLine((string) $blog['title']);
    $author = $cleanLine((string) (($blog['author_name'] ?? '') ?: 'Sanjeev Kumar Malik'));
    $authorDesig = $cleanLine((string) (($blog['author_designation'] ?? '') ?: 'Principal Web Architect • Delhi NCR & Global'));
    $featuredImg = $cleanLine((string) (($blog['featured_image'] ?? '') ?: '/assets/images/Web-Development.webp'));
    $imgDesc = $cleanLine((string) (($blog['featured_image_alt'] ?? '') ?: $title));
    $catName = $cleanLine((string) (($blog['category_name'] ?? '') ?: 'Engineering'));
    $catSlug = $cleanLine((string) (($blog['category_slug'] ?? '') ?: 'engineering'));
    $tagList = implode(', ', array_map(static fn(array $t): string => $cleanLine((string) $t['name']), $tags));
    $metaTitle = $cleanLine((string) (($blog['meta_title'] ?? '') ?: $title));
    $metaDesc = $cleanLine((string) (($blog['meta_description'] ?? '') ?: ($blog['excerpt'] ?? '')));
    $metaKeywords = $cleanLine((string) ($blog['meta_keywords'] ?? ''));
    $summary = trim((string) ($blog['excerpt'] ?? $metaDesc));
    $bodyMd = blog_sync_html_to_markdown((string) ($blog['content'] ?? ''));

    $lines = [
        '# ' . $title,
        '',
        '- **Original Page URL:** ' . $canonical,
        '- **Page Type:** Blog Article',
        '- **Canonical URL:** ' . $canonical,
        '- **Published Date:** ' . $pubDate,
        '- **Updated Date:** ' . $updDate,
        '- **Author:** ' . $author,
        '- **Author Designation:** ' . $authorDesig,
        '- **Featured Image:** ' . $featuredImg,
        '- **Image Description:** ' . $imgDesc,
        '- **Category:** ' . $catName,
        '- **Category Slug:** ' . $catSlug,
        '- **Tags:** ' . ($tagList !== '' ? $tagList : 'Web Architecture'),
        '- **Meta Title:** ' . $metaTitle,
        '- **Meta Description:** ' . $metaDesc,
        '- **Meta Keywords:** ' . ($metaKeywords !== '' ? $metaKeywords : 'web engineering, sanjeev kumar malik'),
        '',
        '## Summary',
        '',
        $summary,
        '',
        '---',
        '',
        '## Content',
        '',
        $bodyMd !== '' ? $bodyMd : $summary,
        '',
    ];

    return implode("\n", $lines);
}

/**
 * Rebuild sitemap.xml preserving all non-blog URLs and namespaces.
 */
function blog_sync_build_sitemap(string $sitemapPath, array $publishedBlogs, string $baseUrl): string
{
    if (!is_file($sitemapPath) || !is_readable($sitemapPath)) {
        throw new RuntimeException('sitemap.xml not found.');
    }

    $rawXml = (string) file_get_contents($sitemapPath);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    libxml_use_internal_errors(true);
    $loaded = $dom->loadXML($rawXml);
    $errs = libxml_get_errors();
    libxml_clear_errors();
    if (!$loaded || !$dom->documentElement) {
        throw new RuntimeException('Existing sitemap.xml is invalid XML: ' . ($errs[0]->message ?? 'parse error'));
    }

    $ns = $dom->documentElement->namespaceURI ?: 'http://www.sitemaps.org/schemas/sitemap/0.9';
    $xpath = new DOMXPath($dom);
    $xpath->registerNamespace('sm', $ns);

    $urlNodes = $xpath->query('/sm:urlset/sm:url');
    $contactNode = null;
    $toRemove = [];
    if ($urlNodes) {
        foreach ($urlNodes as $uNode) {
            $locNode = $xpath->query('sm:loc', $uNode)->item(0);
            $loc = $locNode ? trim($locNode->textContent) : '';
            if (preg_match('~^https?://[^/]+/blogs/[^/\s?#]+$~i', $loc)) {
                $toRemove[] = $uNode;
            } elseif (preg_match('~^https?://[^/]+/contact-us/?$~i', $loc)) {
                $contactNode = $uNode;
            }
        }
    }
    foreach ($toRemove as $rem) {
        $dom->documentElement->removeChild($rem);
    }

    $seenLocs = [];
    foreach ($publishedBlogs as $b) {
        $slug = (string) $b['slug'];
        $loc = rtrim($baseUrl, '/') . '/blogs/' . $slug;
        if (isset($seenLocs[$loc])) {
            continue;
        }
        $seenLocs[$loc] = true;

        $lastmodRaw = (string) (($b['updated_at'] ?? '') ?: (($b['published_at'] ?? '') ?: ($b['created_at'] ?? '')));
        $lastmod = $lastmodRaw !== '' ? date('Y-m-d', strtotime($lastmodRaw)) : date('Y-m-d');

        $urlEl = $dom->createElementNS($ns, 'url');
        $urlEl->appendChild($dom->createElementNS($ns, 'loc', $loc));
        $urlEl->appendChild($dom->createElementNS($ns, 'lastmod', $lastmod));
        $urlEl->appendChild($dom->createElementNS($ns, 'changefreq', 'weekly'));
        $urlEl->appendChild($dom->createElementNS($ns, 'priority', '0.80'));

        if ($contactNode && $contactNode->parentNode === $dom->documentElement) {
            $dom->documentElement->insertBefore($urlEl, $contactNode);
        } else {
            $dom->documentElement->appendChild($urlEl);
        }
    }

    $outXml = $dom->saveXML();
    if ($outXml === false) {
        throw new RuntimeException('Failed serializing sitemap.xml.');
    }

    $verify = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $ok = $verify->loadXML($outXml);
    libxml_clear_errors();
    if (!$ok) {
        throw new RuntimeException('Generated sitemap.xml failed XML validation.');
    }

    return $outXml;
}

/**
 * Rebuild llms.txt ## Blogs section preserving all non-blog sections,
 * the static blog listing entry, and relative ordering of existing blog entries.
 */
function blog_sync_build_llms(string $llmsPath, array $publishedBlogs, string $baseUrl): string
{
    if (!is_file($llmsPath) || !is_readable($llmsPath)) {
        throw new RuntimeException('llms.txt not found.');
    }

    $raw = blog_sync_ensure_utf8((string) file_get_contents($llmsPath));
    $lines = explode("\n", $raw);

    $blogsHeadingIndices = [];
    foreach ($lines as $idx => $line) {
        if (preg_match('/^##\s+Blogs\s*$/i', $line)) {
            $blogsHeadingIndices[] = $idx;
        }
    }

    if (count($blogsHeadingIndices) === 0) {
        throw new RuntimeException('Could not locate "## Blogs" section in llms.txt.');
    }
    if (count($blogsHeadingIndices) > 1) {
        throw new RuntimeException('Ambiguous llms.txt structure: multiple "## Blogs" sections found.');
    }

    $sectionStart = $blogsHeadingIndices[0];
    $sectionEnd = count($lines);
    for ($idx = $sectionStart + 1; $idx < count($lines); $idx++) {
        if (preg_match('/^##\s+/', $lines[$idx])) {
            $sectionEnd = $idx;
            break;
        }
    }

    $before = array_slice($lines, 0, $sectionStart + 1);
    $sectionBody = array_slice($lines, $sectionStart + 1, $sectionEnd - ($sectionStart + 1));
    $after = array_slice($lines, $sectionEnd);

    $keptNonBlogLines = [];
    $existingOrder = [];
    $seenExisting = [];
    foreach ($sectionBody as $line) {
        if (preg_match('~^- \[[^\]]*\]\(https?://[^)]+/blogs/([^)\s/#?]+)\):~i', trim($line), $m)) {
            $existingSlug = $m[1];
            if (!isset($seenExisting[$existingSlug])) {
                $seenExisting[$existingSlug] = true;
                $existingOrder[] = $existingSlug;
            }
            continue;
        }
        $keptNonBlogLines[] = $line;
    }

    while (!empty($keptNonBlogLines) && trim((string) end($keptNonBlogLines)) === '') {
        array_pop($keptNonBlogLines);
    }

    $publishedBySlug = [];
    foreach ($publishedBlogs as $b) {
        $slug = (string) ($b['slug'] ?? '');
        if ($slug !== '' && !isset($publishedBySlug[$slug])) {
            $publishedBySlug[$slug] = $b;
        }
    }

    // Preserve relative order of existing published entries, then append newly published ones
    $orderedSlugs = [];
    foreach ($existingOrder as $exSlug) {
        if (isset($publishedBySlug[$exSlug])) {
            $orderedSlugs[] = $exSlug;
        }
    }
    foreach (array_keys($publishedBySlug) as $pubSlug) {
        if (!in_array($pubSlug, $orderedSlugs, true)) {
            $orderedSlugs[] = $pubSlug;
        }
    }

    $blogLines = [];
    foreach ($orderedSlugs as $slug) {
        $b = $publishedBySlug[$slug];
        $rawTitle = trim((string) preg_replace('/\s+/', ' ', (string) $b['title']));
        $title = str_replace(['[', ']'], ['\\[', '\\]'], $rawTitle);

        $descSource = trim((string) ($b['meta_description'] ?? ''));
        if ($descSource === '') {
            $descSource = trim((string) ($b['excerpt'] ?? ''));
        }
        if ($descSource === '') {
            $plain = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($b['content'] ?? ''))));
            if (mb_strlen($plain) > 160) {
                $plain = rtrim((string) mb_substr($plain, 0, 157), " \t\n\r\0\x0B.,;:") . '...';
            }
            $descSource = $plain !== '' ? $plain : $rawTitle;
        }
        $desc = trim((string) preg_replace('/\s+/', ' ', $descSource));
        $desc = (string) preg_replace('/([.!?])[.!?]+$/', '$1', $desc);
        if ($desc !== '' && !preg_match('/[.!?]$/', $desc)) {
            $desc .= '.';
        }

        $url = rtrim($baseUrl, '/') . '/blogs/' . $slug;
        $blogLines[] = "- [{$title}]({$url}): {$desc}";
    }

    $rebuiltSection = !empty($after)
        ? array_merge($keptNonBlogLines, $blogLines, [''])
        : array_merge($keptNonBlogLines, $blogLines);
    $allLines = array_merge($before, $rebuiltSection, $after);
    return implode("\n", $allLines);
}

/**
 * Rebuild config/markdown-routes.php preserving pages and services routes.
 */
function blog_sync_build_routes(string $routesPath, array $publishedSlugs): string
{
    $existing = is_file($routesPath) ? (require $routesPath) : [];
    if (!is_array($existing)) {
        $existing = [];
    }
    $pages = is_array($existing['pages'] ?? null) ? $existing['pages'] : [];
    $services = is_array($existing['services'] ?? null) ? $existing['services'] : [];

    sort($publishedSlugs, SORT_STRING);
    $blogsMap = [];
    foreach ($publishedSlugs as $slug) {
        $blogsMap[$slug] = 'blogs/' . $slug . '.md';
    }

    $exportMap = static function (array $map): string {
        if (empty($map)) {
            return "    [],\n";
        }
        $out = '';
        foreach ($map as $k => $v) {
            $out .= '        ' . var_export((string) $k, true) . ' => ' . var_export((string) $v, true) . ",\n";
        }
        return $out;
    };

    return "<?php\n"
        . "declare(strict_types=1);\n\n"
        . "return [\n"
        . "    'pages' => [\n" . $exportMap($pages) . "    ],\n"
        . "    'services' => [\n" . $exportMap($services) . "    ],\n"
        . "    'blogs' => [\n" . $exportMap($blogsMap) . "    ],\n"
        . "];\n";
}

/**
 * Centralized synchronization of sitemap.xml, llms.txt, config/markdown-routes.php,
 * and markdown/blogs/*.md from the database (source of truth).
 *
 * @return array{ok:bool, error:?string, published_count?:int, written_md?:int, removed_md?:int}
 */
function sync_all_blog_artifacts(PDO $pdo, array $options = []): array
{
    $rootDir = rtrim((string) ($options['root_dir'] ?? ROOT_DIR), '/\\');
    $baseUrl = rtrim((string) ($options['base_url'] ?? BASE_URL), '/');
    $failTarget = isset($options['fail_target']) ? (string) $options['fail_target'] : null;

    $lockDir = $rootDir . DIRECTORY_SEPARATOR . 'logs';
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, 0755, true);
    }
    $lockPath = $lockDir . DIRECTORY_SEPARATOR . 'blog-sync.lock';
    $lockFp = @fopen($lockPath, 'c+');
    if ($lockFp) {
        @flock($lockFp, LOCK_EX);
    }

    try {
        $sql = "SELECT b.*, c.name AS category_name, c.slug AS category_slug
                FROM blogs b
                LEFT JOIN blog_categories c ON c.id = b.category_id
                WHERE b.status = 'published'
                ORDER BY COALESCE(b.published_at, b.created_at) DESC, b.id DESC";
        $publishedBlogs = $pdo->query($sql)->fetchAll();

        $blogIds = array_map(static fn(array $r): int => (int) $r['id'], $publishedBlogs);
        $tagsByBlog = get_tags_for_blogs($pdo, $blogIds);

        $blogsMdDir = $rootDir . DIRECTORY_SEPARATOR . 'markdown' . DIRECTORY_SEPARATOR . 'blogs';
        if (!is_dir($blogsMdDir) && !@mkdir($blogsMdDir, 0755, true) && !is_dir($blogsMdDir)) {
            throw new RuntimeException('Unable to create markdown/blogs directory.');
        }

        $publishedSlugs = [];
        $mdContentsBySlug = [];
        foreach ($publishedBlogs as $b) {
            $slug = (string) ($b['slug'] ?? '');
            if (!blog_sync_is_valid_slug($slug)) {
                throw new RuntimeException('Invalid published blog slug encountered: ' . $slug);
            }
            $publishedSlugs[] = $slug;
            $mdContentsBySlug[$slug] = blog_sync_render_markdown($b, $tagsByBlog[(int) $b['id']] ?? [], $baseUrl);
        }

        $sitemapPath = $rootDir . DIRECTORY_SEPARATOR . 'sitemap.xml';
        $llmsPath = $rootDir . DIRECTORY_SEPARATOR . 'llms.txt';
        $routesPath = $rootDir . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'markdown-routes.php';

        $newSitemap = blog_sync_build_sitemap($sitemapPath, $publishedBlogs, $baseUrl);
        $newLlms = blog_sync_build_llms($llmsPath, $publishedBlogs, $baseUrl);
        $newRoutes = blog_sync_build_routes($routesPath, $publishedSlugs);

        $writtenMd = 0;
        $realMdDir = realpath($blogsMdDir);
        if ($realMdDir === false) {
            throw new RuntimeException('markdown/blogs directory could not be resolved.');
        }

        foreach ($mdContentsBySlug as $slug => $mdContent) {
            $targetMd = $realMdDir . DIRECTORY_SEPARATOR . $slug . '.md';
            blog_sync_write_atomic($targetMd, $mdContent, $failTarget);
            $writtenMd++;
        }

        $removedMd = 0;
        $slugSet = array_flip($publishedSlugs);
        $existingMdFiles = @glob($realMdDir . DIRECTORY_SEPARATOR . '*.md') ?: [];
        foreach ($existingMdFiles as $filePath) {
            $realFile = realpath($filePath);
            if ($realFile === false || !str_starts_with($realFile, $realMdDir . DIRECTORY_SEPARATOR)) {
                continue;
            }
            $slugName = basename($realFile, '.md');
            if (!isset($slugSet[$slugName])) {
                if (@unlink($realFile)) {
                    $removedMd++;
                }
            }
        }

        blog_sync_write_atomic($sitemapPath, $newSitemap, $failTarget);
        blog_sync_write_atomic($llmsPath, $newLlms, $failTarget);
        blog_sync_write_atomic($routesPath, $newRoutes, $failTarget);

        return [
            'ok'              => true,
            'error'           => null,
            'published_count' => count($publishedSlugs),
            'written_md'      => $writtenMd,
            'removed_md'      => $removedMd,
        ];
    } catch (Throwable $ex) {
        blog_sync_log_error($rootDir, $ex->getMessage());
        return [
            'ok'    => false,
            'error' => $ex->getMessage(),
        ];
    } finally {
        if ($lockFp) {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
    }
}
