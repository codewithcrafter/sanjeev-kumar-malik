<?php
declare(strict_types=1);

/**
 * Application Configuration
 */

define('APP_NAME', 'Sanjeev Kumar Malik — Admin CMS');
define('SITE_NAME', 'Sanjeev Kumar Malik');
define('BASE_URL', getenv('APP_BASE_URL') ?: 'http://demo.sanjeevkumarmalik.in');
define('ADMIN_PATH', '/admin');

define('ROOT_DIR', dirname(__DIR__));
define('UPLOAD_BLOG_DIR', ROOT_DIR . '/uploads/blogs');
define('UPLOAD_BLOG_URL', '/uploads/blogs');
define('MAX_IMAGE_BYTES', 3 * 1024 * 1024); // 3 MB

// Rate limits
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_SECONDS', 900); // 15 minutes
define('LEAD_RATE_LIMIT_MAX', 5);
define('LEAD_RATE_LIMIT_WINDOW_SECONDS', 600); // 10 minutes
