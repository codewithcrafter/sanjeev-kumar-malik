<?php
declare(strict_types=1);

require_once __DIR__ . '/markdown.php';

/**
 * Extract ordered editable slots (h1..h4, p, li) from a <main> HTML fragment.
 * Skips pure-UI containers (svg, script, style) and empty nodes.
 */
function md_extract_main_slots(DOMDocument $dom, DOMElement $main): array
{
    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('.//h1 | .//h2 | .//h3 | .//h4 | .//p | .//li', $main);
    $slots = [];
    if (!$nodes) {
        return $slots;
    }
    foreach ($nodes as $node) {
        if (!($node instanceof DOMElement)) {
            continue;
        }
        // Skip breadcrumb or nav lists
        if ($node->parentNode instanceof DOMElement && str_contains($node->parentNode->getAttribute('class'), 'breadcrumb')) {
            continue;
        }
        $text = trim(preg_replace('/\s+/', ' ', $node->textContent));
        if ($text === '') {
            continue;
        }
        $slots[] = $node;
    }
    return $slots;
}

/**
 * Parse Markdown content into flat ordered blocks matching heading/paragraph/list-item slots.
 */
function md_parse_blocks_for_slots(string $contentHtml): array
{
    if (trim($contentHtml) === '') {
        return [];
    }
    $dom = new DOMDocument('1.0', 'UTF-8');
    libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><div id="md-root">' . $contentHtml . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $dom->getElementById('md-root');
    if (!$root) {
        return [];
    }
    $xpath = new DOMXPath($dom);
    $nodes = $xpath->query('.//h1 | .//h2 | .//h3 | .//h4 | .//p | .//li', $root);
    $blocks = [];
    if (!$nodes) {
        return $blocks;
    }
    foreach ($nodes as $node) {
        if (!($node instanceof DOMElement)) {
            continue;
        }
        $tag = strtolower($node->tagName);
        $inner = '';
        foreach ($node->childNodes as $c) {
            $inner .= $dom->saveHTML($c);
        }
        $text = trim(preg_replace('/\s+/', ' ', $node->textContent));
        if ($text === '') {
            continue;
        }
        // Skip synthetic section separator labels like "Section 1" if added by exporter
        $blocks[] = [
            'tag'   => $tag,
            'text'  => $text,
            'inner' => $inner,
        ];
    }
    return $blocks;
}

function md_replace_meta_tag(string $html, string $pattern, string $replacement): string
{
    $updated = preg_replace($pattern, $replacement, $html, 1, $count);
    return ($count > 0 && is_string($updated)) ? $updated : $html;
}

/**
 * Render an existing static HTML page hydrated from its mapped Markdown file.
 * Falls back gracefully to the original HTML file if Markdown is missing or invalid.
 */
function render_markdown_page(string $group, string $routeKey, string $htmlTemplatePath): void
{
    if (!is_file($htmlTemplatePath) || !is_readable($htmlTemplatePath)) {
        http_response_code(404);
        echo 'Page template not found.';
        return;
    }

    $html = file_get_contents($htmlTemplatePath);
    if ($html === false) {
        http_response_code(500);
        return;
    }

    $mdPath = md_resolve_path($group, $routeKey);
    $mdDoc = $mdPath ? md_parse_file($mdPath) : null;
    if (!$mdDoc) {
        echo $html;
        return;
    }

    $meta = $mdDoc['meta'];
    $metaTitle = trim((string) ($meta['meta_title'] ?? $mdDoc['title'] ?? ''));
    $metaDesc = trim((string) ($meta['meta_description'] ?? $mdDoc['summary'] ?? ''));
    $canonical = trim((string) ($meta['canonical_url'] ?? ''));

    if ($metaTitle !== '') {
        preg_match('/<title>(.*?)<\/title>/is', $html, $tm);
        $curTitle = html_entity_decode(trim((string) ($tm[1] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($curTitle !== $metaTitle) {
            $esc = htmlspecialchars($metaTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = md_replace_meta_tag($html, '/<title>.*?<\/title>/is', '<title>' . $esc . '</title>');
        }
    }
    if ($metaDesc !== '') {
        preg_match('/<meta\s+name=["\']description["\']\s+content=["\']([^"\']*)["\']/i', $html, $dm);
        $curDesc = html_entity_decode(trim((string) ($dm[1] ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if ($curDesc !== $metaDesc) {
            $esc = htmlspecialchars($metaDesc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = md_replace_meta_tag($html, '/(<meta\s+name=["\']description["\']\s+content=["\'])[^"\']*(["\'])/i', '$1' . $esc . '$2');
        }
    }
    if ($canonical !== '' && md_is_safe_url($canonical)) {
        preg_match('/<link\s+rel=["\']canonical["\']\s+href=["\']([^"\']*)["\']/i', $html, $cm);
        $curCan = trim((string) ($cm[1] ?? ''));
        if ($curCan !== $canonical) {
            $esc = htmlspecialchars($canonical, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $html = md_replace_meta_tag($html, '/(<link\s+rel=["\']canonical["\']\s+href=["\'])[^"\']*(["\'])/i', '$1' . $esc . '$2');
        }
    }

    // Hydrate <main> slots only when blocks differ from existing slots
    if (preg_match('/(<main\b[^>]*>)(.*?)(<\/main>)/is', $html, $mainMatch, PREG_OFFSET_CAPTURE)) {
        $mainFull = $mainMatch[0][0];
        $mainStart = $mainMatch[0][1];
        $mainLen = strlen($mainFull);

        $blocks = md_parse_blocks_for_slots($mdDoc['content_html']);
        if (!empty($blocks)) {
            $dom = new DOMDocument('1.0', 'UTF-8');
            libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $mainFull, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();
            $mainEl = $dom->getElementsByTagName('main')->item(0);

            if ($mainEl instanceof DOMElement) {
                $slots = md_extract_main_slots($dom, $mainEl);
                $changed = false;
                $limit = min(count($slots), count($blocks));
                for ($i = 0; $i < $limit; $i++) {
                    $slotText = trim(preg_replace('/\s+/', ' ', $slots[$i]->textContent));
                    if ($slotText !== $blocks[$i]['text']) {
                        $frag = $dom->createDocumentFragment();
                        if (@$frag->appendXML($blocks[$i]['inner'])) {
                            while ($slots[$i]->firstChild) {
                                $slots[$i]->removeChild($slots[$i]->firstChild);
                            }
                            $slots[$i]->appendChild($frag);
                            $changed = true;
                        } else {
                            $slots[$i]->textContent = $blocks[$i]['text'];
                            $changed = true;
                        }
                    }
                }
                if ($changed) {
                    $newMain = $dom->saveHTML($mainEl);
                    if (is_string($newMain) && $newMain !== '') {
                        $html = substr($html, 0, $mainStart) . $newMain . substr($html, $mainStart + $mainLen);
                    }
                }
            }
        }
    }

    echo $html;
}
