<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/security.php';

/**
 * Generate URL-safe lowercase slug.
 */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'post-' . time();
}

/**
 * Send JSON response and exit.
 */
function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Redirect helper.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Flash message helpers for admin UI.
 */
function set_flash(string $type, string $message): void
{
    start_secure_session();
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    start_secure_session();
    if (!empty($_SESSION['_flash']) && is_array($_SESSION['_flash'])) {
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
    return null;
}

/**
 * Securely validate and store uploaded blog featured image.
 * Returns relative web URL (/uploads/blogs/<random>.<ext>) or null if no upload.
 *
 * @throws RuntimeException on validation/storage error.
 */
function handle_blog_image_upload(array $file, ?string $existingImage = null): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return $existingImage;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed with error code ' . (int) $file['error'] . '.');
    }

    if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > MAX_IMAGE_BYTES) {
        throw new RuntimeException('Image must be under 3 MB.');
    }

    $tmpPath = (string) ($file['tmp_name'] ?? '');
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        throw new RuntimeException('Invalid uploaded file.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file($tmpPath);
    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowedMimes[$mime])) {
        throw new RuntimeException('Only JPG, PNG, and WebP images are allowed.');
    }

    if (!is_dir(UPLOAD_BLOG_DIR) && !mkdir(UPLOAD_BLOG_DIR, 0755, true) && !is_dir(UPLOAD_BLOG_DIR)) {
        throw new RuntimeException('Upload directory could not be created.');
    }

    $filename = bin2hex(random_bytes(12)) . '.' . $allowedMimes[$mime];
    $destPath = UPLOAD_BLOG_DIR . '/' . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        throw new RuntimeException('Could not save uploaded image.');
    }

    if ($existingImage && $existingImage !== '') {
        delete_uploaded_blog_image($existingImage);
    }

    return UPLOAD_BLOG_URL . '/' . $filename;
}

/**
 * Safely delete an uploaded blog image ONLY if it resides inside /uploads/blogs/.
 */
function delete_uploaded_blog_image(?string $webPath): void
{
    if (!$webPath || !str_starts_with($webPath, UPLOAD_BLOG_URL . '/')) {
        return;
    }
    $basename = basename($webPath);
    if ($basename === '' || str_contains($basename, '..')) {
        return;
    }
    $fullPath = UPLOAD_BLOG_DIR . '/' . $basename;
    if (is_file($fullPath)) {
        @unlink($fullPath);
    }
}
