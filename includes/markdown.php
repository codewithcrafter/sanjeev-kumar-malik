<?php
declare(strict_types=1);

/**
 * Lightweight, secure UTF-8 Markdown parser and route resolver.
 * Zero external dependencies; compatible with PHP 8.x.
 */

function md_base_dir(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'markdown';
}

function md_routes(): array
{
    static $routes = null;
    if ($routes === null) {
        $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'markdown-routes.php';
        $routes = is_file($file) ? (require $file) : ['pages' => [], 'services' => [], 'blogs' => []];
    }
    return $routes;
}

function md_resolve_path(string $group, string $key): ?string
{
    $routes = md_routes();
    $rel = $routes[$group][$key] ?? null;
    if (!is_string($rel) || $rel === '') {
        return null;
    }
    $base = realpath(md_base_dir());
    if ($base === false) {
        return null;
    }
    $full = realpath($base . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel));
    if ($full === false || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }
    return $full;
}

function md_is_safe_url(string $url): bool
{
    $u = trim($url);
    if ($u === '') {
        return false;
    }
    if ($u[0] === '/' || $u[0] === '#') {
        return !str_starts_with($u, '//');
    }
    if (preg_match('/^(https?:|mailto:|tel:)/i', $u)) {
        return true;
    }
    return !preg_match('/^[a-z0-9+.-]+:/i', $u);
}

function md_render_inline(string $text): string
{
    $tokens = [];
    // Protect inline code spans first
    $text = preg_replace_callback('/`([^`]+)`/', static function (array $m) use (&$tokens): string {
        $key = '%%MD_CODE_' . count($tokens) . '%%';
        $tokens[$key] = '<code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>';
        return $key;
    }, $text);

    // Images ![alt](src)
    $text = preg_replace_callback('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', static function (array $m) use (&$tokens): string {
        $src = trim($m[2]);
        if (!md_is_safe_url($src)) {
            return htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        $alt = htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $srcEsc = htmlspecialchars($src, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $title = isset($m[3]) && $m[3] !== '' ? ' title="' . htmlspecialchars($m[3], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' : '';
        $key = '%%MD_IMG_' . count($tokens) . '%%';
        $tokens[$key] = '<img src="' . $srcEsc . '" alt="' . $alt . '"' . $title . ' loading="lazy">';
        return $key;
    }, $text);

    // Links [label](url)
    $text = preg_replace_callback('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', static function (array $m) use (&$tokens): string {
        $href = trim($m[2]);
        $label = md_render_inline_formatting($m[1]);
        if (!md_is_safe_url($href)) {
            return $label;
        }
        $hrefEsc = htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $isExternal = preg_match('/^https?:\/\//i', $href) && !str_contains($href, 'sanjeevkumarmalik.in');
        $rel = $isExternal ? ' target="_blank" rel="noopener noreferrer"' : '';
        $title = isset($m[3]) && $m[3] !== '' ? ' title="' . htmlspecialchars($m[3], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' : '';
        $key = '%%MD_LINK_' . count($tokens) . '%%';
        $tokens[$key] = '<a href="' . $hrefEsc . '"' . $title . $rel . '>' . $label . '</a>';
        return $key;
    }, $text);

    $escaped = md_render_inline_formatting($text);
    return strtr($escaped, $tokens);
}

function md_render_inline_formatting(string $text): string
{
    $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    // Bold + italic
    $escaped = preg_replace('/\*\*\*([^*\n]+)\*\*\*/', '<strong><em>$1</em></strong>', $escaped);
    // Bold
    $escaped = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $escaped);
    $escaped = preg_replace('/__([^_\n]+)__/', '<strong>$1</strong>', $escaped);
    // Italic
    $escaped = preg_replace('/(?<!\*)\*([^*\n]+)\*(?!\*)/', '<em>$1</em>', $escaped);
    $escaped = preg_replace('/(?<!\w)_([^_\n]+)_(?!\w)/', '<em>$1</em>', $escaped);
    return $escaped;
}

function md_to_html(string $markdown): string
{
    $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
    $lines = explode("\n", $markdown);
    $out = [];
    $i = 0;
    $n = count($lines);

    while ($i < $n) {
        $line = $lines[$i];
        $trimmed = trim($line);

        if ($trimmed === '') {
            $i++;
            continue;
        }

        // Fenced code block
        if (preg_match('/^```([a-zA-Z0-9_-]*)/', $trimmed, $m)) {
            $lang = $m[1] !== '' ? ' class="language-' . htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8') . '"' : '';
            $codeLines = [];
            $i++;
            while ($i < $n && !preg_match('/^```\s*$/', trim($lines[$i]))) {
                $codeLines[] = htmlspecialchars($lines[$i], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $i++;
            }
            $i++;
            $out[] = '<pre><code' . $lang . '>' . implode("\n", $codeLines) . '</code></pre>';
            continue;
        }

        // Horizontal rule
        if (preg_match('/^(?:---|\*\*\*|___)\s*$/', $trimmed)) {
            $out[] = '<hr>';
            $i++;
            continue;
        }

        // Heading
        if (preg_match('/^(#{1,6})\s+(.+)$/', $trimmed, $m)) {
            $level = strlen($m[1]);
            $out[] = '<h' . $level . '>' . md_render_inline(trim($m[2])) . '</h' . $level . '>';
            $i++;
            continue;
        }

        // Blockquote
        if (str_starts_with($trimmed, '>')) {
            $quoteLines = [];
            while ($i < $n && str_starts_with(trim($lines[$i]), '>')) {
                $quoteLines[] = preg_replace('/^>\s?/', '', trim($lines[$i]));
                $i++;
            }
            $out[] = '<blockquote>' . md_to_html(implode("\n", $quoteLines)) . '</blockquote>';
            continue;
        }

        // Unordered list
        if (preg_match('/^[-*+]\s+(.+)$/', $trimmed)) {
            $items = [];
            while ($i < $n && preg_match('/^[-*+]\s+(.+)$/', trim($lines[$i]), $lm)) {
                $items[] = '<li>' . md_render_inline(trim($lm[1])) . '</li>';
                $i++;
            }
            $out[] = '<ul>' . implode('', $items) . '</ul>';
            continue;
        }

        // Ordered list
        if (preg_match('/^\d+\.\s+(.+)$/', $trimmed)) {
            $items = [];
            while ($i < $n && preg_match('/^\d+\.\s+(.+)$/', trim($lines[$i]), $lm)) {
                $items[] = '<li>' . md_render_inline(trim($lm[1])) . '</li>';
                $i++;
            }
            $out[] = '<ol>' . implode('', $items) . '</ol>';
            continue;
        }

        // Paragraph
        $paraLines = [];
        while ($i < $n) {
            $cur = trim($lines[$i]);
            if (
                $cur === '' ||
                preg_match('/^(#{1,6})\s+/', $cur) ||
                preg_match('/^```/', $cur) ||
                preg_match('/^(?:---|\*\*\*|___)\s*$/', $cur) ||
                str_starts_with($cur, '>') ||
                preg_match('/^[-*+]\s+/', $cur) ||
                preg_match('/^\d+\.\s+/', $cur)
            ) {
                break;
            }
            $paraLines[] = $cur;
            $i++;
        }
        $out[] = '<p>' . md_render_inline(implode(' ', $paraLines)) . '</p>';
    }

    return implode("\n", $out);
}

/**
 * Parse a structured Markdown file with Title, Key-Value metadata, Summary, and Content.
 */
function md_parse_file(string $filePath): ?array
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        return null;
    }
    $raw = file_get_contents($filePath);
    if ($raw === false || trim($raw) === '') {
        return null;
    }
    // Strip UTF-8 BOM if present
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $raw = str_replace(["\r\n", "\r"], "\n", $raw);
    $lines = explode("\n", $raw);

    $title = '';
    $meta = [];
    $summary = '';
    $contentLines = [];

    $mode = 'header';
    $summaryLines = [];

    foreach ($lines as $line) {
        $trimmed = trim($line);

        if ($mode === 'header') {
            if ($title === '' && preg_match('/^#\s+(.+)$/', $trimmed, $m)) {
                $title = trim($m[1]);
                continue;
            }
            if (preg_match('/^(?:[-*]\s*)?(?:\*\*([^*:]+):\*\*|([A-Za-z0-9 _-]+):)\s*(.*)$/', $trimmed, $m)) {
                $keyRaw = trim($m[1] !== '' ? $m[1] : $m[2]);
                $val = trim($m[3]);
                $normKey = strtolower(str_replace([' ', '-'], '_', $keyRaw));
                $meta[$normKey] = $val;
                continue;
            }
            if (preg_match('/^##\s+Summary\s*$/i', $trimmed)) {
                $mode = 'summary';
                continue;
            }
            if (preg_match('/^##\s+Content\s*$/i', $trimmed) || $trimmed === '---') {
                $mode = 'content';
                continue;
            }
            if ($trimmed !== '') {
                $mode = 'content';
                $contentLines[] = $line;
            }
            continue;
        }

        if ($mode === 'summary') {
            if (preg_match('/^##\s+Content\s*$/i', $trimmed) || $trimmed === '---') {
                $mode = 'content';
                continue;
            }
            $summaryLines[] = $line;
            continue;
        }

        $contentLines[] = $line;
    }

    // If ## Content appears right after ---, strip leading ## Content heading
    while (!empty($contentLines) && trim($contentLines[0]) === '') {
        array_shift($contentLines);
    }
    if (!empty($contentLines) && preg_match('/^##\s+Content\s*$/i', trim($contentLines[0]))) {
        array_shift($contentLines);
    }

    $summary = trim(implode("\n", $summaryLines));
    $contentMd = trim(implode("\n", $contentLines));

    return [
        'title'        => $title,
        'meta'         => $meta,
        'summary'      => $summary,
        'content_md'   => $contentMd,
        'content_html' => md_to_html($contentMd),
    ];
}
