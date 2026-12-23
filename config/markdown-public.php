<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/markdown.php';

// The URL path is only used as a key into the centralized allowlist. The file
// path always comes from that registry and is checked beneath /markdown.
$requestPath = (string) ($_GET['path'] ?? '');
$publicPath = '/' . ltrim($requestPath, '/');
$routes = md_routes();
$relativePath = null;

foreach (['pages', 'services'] as $group) {
    if (isset($routes[$group][$publicPath]) && is_string($routes[$group][$publicPath])) {
        $relativePath = $routes[$group][$publicPath];
        break;
    }
}

if ($relativePath === null && str_starts_with($publicPath, '/blogs/')) {
    $slug = substr($publicPath, strlen('/blogs/'));
    if ($slug !== '' && !str_contains($slug, '/')) {
        $relativePath = $routes['blogs'][$slug] ?? null;
    }
}

if (!is_string($relativePath) || $relativePath === '') {
    http_response_code(404);
    exit('Not Found');
}

$file = md_resolve_path_from_relative($relativePath);
if ($file === null || !is_readable($file)) {
    http_response_code(404);
    exit('Not Found');
}

$contents = file_get_contents($file);
if ($contents === false) {
    http_response_code(404);
    exit('Not Found');
}

header('Content-Type: text/markdown; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . strlen($contents));
echo $contents;

function md_resolve_path_from_relative(string $relativePath): ?string
{
    $base = realpath(md_base_dir());
    if ($base === false || $relativePath === '' || str_contains($relativePath, '\\')) {
        return null;
    }
    $full = realpath($base . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    if ($full === false || !str_starts_with($full, $base . DIRECTORY_SEPARATOR) || !is_file($full)) {
        return null;
    }
    return $full;
}
