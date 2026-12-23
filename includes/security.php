<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';

/**
 * Start PHP session with hardened cookie parameters.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (($_SERVER['SERVER_PORT'] ?? '') === '443') ||
        (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * HTML-escape output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Get or generate CSRF token for current session.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

/**
 * Render hidden CSRF input field.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify submitted CSRF token.
 */
function verify_csrf(?string $submittedToken = null): bool
{
    start_secure_session();
    $token = $submittedToken ?? ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || empty($_SESSION['_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['_csrf_token'], $token);
}

/**
 * Extract client IP address safely.
 */
function get_client_ip(): string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? '',
    ];
    foreach ($candidates as $ip) {
        $ip = trim((string) $ip);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return '0.0.0.0';
}

/**
 * Check if IP or email has exceeded login attempt threshold.
 */
function is_login_rate_limited(PDO $pdo, string $ip, string $email = ''): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM login_attempts
         WHERE (ip_address = :ip OR (email <> "" AND email = :email))
           AND attempted_at >= (NOW() - INTERVAL :window SECOND)'
    );
    $stmt->bindValue(':ip', $ip, PDO::PARAM_STR);
    $stmt->bindValue(':email', strtolower(trim($email)), PDO::PARAM_STR);
    $stmt->bindValue(':window', LOGIN_LOCKOUT_SECONDS, PDO::PARAM_INT);
    $stmt->execute();

    return (int) $stmt->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}

/**
 * Record failed login attempt.
 */
function record_login_attempt(PDO $pdo, string $ip, string $email = ''): void
{
    $stmt = $pdo->prepare('INSERT INTO login_attempts (ip_address, email) VALUES (:ip, :email)');
    $stmt->execute([
        ':ip'    => $ip,
        ':email' => strtolower(trim($email)),
    ]);
}

/**
 * Clear login attempts upon valid authentication.
 */
function clear_login_attempts(PDO $pdo, string $ip, string $email = ''): void
{
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip OR email = :email');
    $stmt->execute([
        ':ip'    => $ip,
        ':email' => strtolower(trim($email)),
    ]);
}

/**
 * Normalize and validate source_url from inquiry submission.
 */
function normalize_source_url(string $clientUrl, string $httpReferer = ''): string
{
    $raw = trim($clientUrl) !== '' ? trim($clientUrl) : trim($httpReferer);
    if ($raw === '') {
        return rtrim(BASE_URL, '/') . '/';
    }

    $parts = parse_url($raw);
    if ($parts === false) {
        return rtrim(BASE_URL, '/') . '/';
    }

    $path = $parts['path'] ?? '/';
    if ($path === '' || $path[0] !== '/') {
        $path = '/' . ltrim($path, '/');
    }
    // Strip traversal or dangerous characters
    $path = preg_replace('#/+#', '/', str_replace(['..', "\0", "\r", "\n"], '', $path)) ?: '/';

    $base = rtrim(BASE_URL, '/');
    return $base . $path;
}

/**
 * Derive clean human-readable source page name from normalized URL path.
 */
function derive_source_page(string $normalizedUrl): string
{
    $path = parse_url($normalizedUrl, PHP_URL_PATH) ?: '/';
    $trimmed = trim($path, '/');
    if ($trimmed === '') {
        return 'Homepage';
    }

    $map = [
        'about-sanjeev-kumar-malik'                 => 'About Sanjeev Kumar Malik',
        'services'                                  => 'Services Hub',
        'services/wordpress-web-development'        => 'WordPress Web Development',
        'services/ecommerce-website-development'    => 'E-commerce Website Development',
        'services/custom-web-application-development' => 'Custom Web Applications',
        'services/website-redesign-speed-optimization' => 'Website Redesign & Speed',
        'services/landing-page-design-development'  => 'Landing Page Design & Dev',
        'services/ui-ux-design-services'            => 'UI/UX Design Services',
        'services/web-development-for-startups-smes' => 'Startups & SMEs Development',
        'blogs'                                     => 'Technical Blogs',
        'contact-us'                                => 'Contact Us',
    ];

    if (isset($map[$trimmed])) {
        return $map[$trimmed];
    }

    if (str_starts_with($trimmed, 'blogs/')) {
        $slug = substr($trimmed, 6);
        return 'Blog: ' . ucwords(str_replace('-', ' ', $slug));
    }

    return ucwords(str_replace(['/', '-'], [' — ', ' '], $trimmed));
}

/**
 * Sanitize rich blog HTML using DOMDocument allowlist while stripping scripts,
 * event handlers, unsafe URLs, and disallowed markup.
 */
function sanitize_blog_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    $allowedTags = [
        'h2' => ['id'],
        'h3' => ['id'],
        'h4' => ['id'],
        'p' => [],
        'br' => [],
        'ul' => [],
        'ol' => [],
        'li' => [],
        'strong' => [],
        'b' => [],
        'em' => [],
        'i' => [],
        'u' => [],
        'a' => ['href', 'title', 'target', 'rel'],
        'blockquote' => [],
        'code' => [],
        'pre' => [],
        'hr' => [],
        'img' => ['src', 'alt', 'title', 'loading'],
        'figure' => ['class'],
        'figcaption' => [],
        'table' => ['class'],
        'thead' => [],
        'tbody' => [],
        'tr' => [],
        'th' => ['scope', 'colspan', 'rowspan'],
        'td' => ['colspan', 'rowspan'],
        'div' => ['class'],
        'span' => ['class'],
    ];

    $dropWithContent = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select'];

    $prevErrors = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $wrapped = '<!DOCTYPE html><html><body><div id="__sanitized_root__">' . $html . '</div></body></html>';
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prevErrors);

    $root = $dom->getElementById('__sanitized_root__');
    if (!$root) {
        return strip_tags($html, '<h2><h3><h4><p><br><ul><ol><li><strong><b><em><i><u><a><blockquote><code><pre><hr><img><figure><figcaption><table><thead><tbody><tr><th><td>');
    }

    $walk = static function (DOMNode $node) use (&$walk, $allowedTags, $dropWithContent, $dom): void {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }
            if (!($child instanceof DOMElement)) {
                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, $dropWithContent, true)) {
                $node->removeChild($child);
                continue;
            }

            $walk($child);

            if (!isset($allowedTags[$tag])) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }
                $node->removeChild($child);
                continue;
            }

            $allowedAttrs = $allowedTags[$tag];
            $attrNames = [];
            foreach ($child->attributes as $attr) {
                $attrNames[] = $attr->name;
            }
            foreach ($attrNames as $attrName) {
                $lower = strtolower($attrName);
                if (str_starts_with($lower, 'on') || !in_array($lower, $allowedAttrs, true)) {
                    $child->removeAttribute($attrName);
                    continue;
                }
                $val = trim((string) $child->getAttribute($attrName));
                if ($lower === 'href' || $lower === 'src') {
                    $decoded = html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    $norm = preg_replace('/[\x00-\x20]+/', '', strtolower($decoded)) ?? '';
                    if ($norm === '' || str_starts_with($norm, 'javascript:') || str_starts_with($norm, 'vbscript:') || str_starts_with($norm, 'data:')) {
                        $child->setAttribute($attrName, '#');
                    }
                } elseif ($lower === 'class') {
                    $safeClasses = [];
                    foreach (preg_split('/\s+/', $val) ?: [] as $cls) {
                        if (in_array($cls, ['key-takeaway', 'key-takeaway-title', 'article-figure', 'article-table-wrap', 'article-table'], true)) {
                            $safeClasses[] = $cls;
                        }
                    }
                    if ($safeClasses) {
                        $child->setAttribute('class', implode(' ', $safeClasses));
                    } else {
                        $child->removeAttribute('class');
                    }
                } elseif ($lower === 'target') {
                    if ($val === '_blank') {
                        $child->setAttribute('rel', 'noopener noreferrer');
                    } else {
                        $child->removeAttribute('target');
                    }
                }
            }
        }
    };

    $walk($root);

    $out = '';
    foreach ($root->childNodes as $child) {
        $out .= $dom->saveHTML($child);
    }
    return $out;
}


/**
 * Validate and normalize Blog JSON-LD Schema Markup.
 *
 * @return array{valid:bool, normalized:?string, error:string}
 */
function validate_blog_schema_json(string $raw, string $schemaType = '', string $customSchemaName = ''): array
{
    $trimmed = trim($raw);
    $customName = trim($customSchemaName);

    if ($schemaType === 'Custom') {
        if ($customName === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{1,80}$/', $customName)) {
            return ['valid' => false, 'normalized' => null, 'error' => 'Custom Schema Name is required (e.g. Service, Product, FAQPage).'];
        }
        if ($trimmed === '') {
            return ['valid' => false, 'normalized' => null, 'error' => 'JSON-LD Payload is required when Schema Type is Custom.'];
        }
    }

    if ($trimmed === '') {
        return ['valid' => true, 'normalized' => null, 'error' => ''];
    }

    $decoded = json_decode($trimmed, true);
    if (!is_array($decoded) || array_is_list($decoded)) {
        return ['valid' => false, 'normalized' => null, 'error' => 'Schema Markup must be a valid JSON object.'];
    }

    $ctx = strtolower(trim((string) ($decoded['@context'] ?? '')));
    if ($ctx === '' || !str_contains($ctx, 'schema.org')) {
        return ['valid' => false, 'normalized' => null, 'error' => 'Schema @context must reference https://schema.org.'];
    }

    if (isset($decoded['@graph']) && is_array($decoded['@graph'])) {
        if (empty($decoded['@graph'])) {
            return ['valid' => false, 'normalized' => null, 'error' => 'Schema @graph cannot be empty.'];
        }
        foreach ($decoded['@graph'] as $node) {
            if (!is_array($node) || empty($node['@type']) || !is_string($node['@type'])) {
                return ['valid' => false, 'normalized' => null, 'error' => 'Each @graph entity must define a valid @type.'];
            }
        }
        $normalized = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        return ['valid' => true, 'normalized' => $normalized ?: $trimmed, 'error' => ''];
    }

    $type = trim((string) ($decoded['@type'] ?? ''));
    if ($type === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{1,80}$/', $type)) {
        return ['valid' => false, 'normalized' => null, 'error' => 'Schema @type must be a valid Schema.org type (e.g. BlogPosting, Article, NewsArticle, Service).'];
    }

    if ($schemaType === 'Custom' && $type !== $customName) {
        return [
            'valid' => false,
            'normalized' => null,
            'error' => "Custom Schema Name ('{$customName}') must match JSON-LD @type ('{$type}').",
        ];
    }

    $normalized = json_encode($decoded, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return ['valid' => true, 'normalized' => $normalized ?: $trimmed, 'error' => ''];
}
