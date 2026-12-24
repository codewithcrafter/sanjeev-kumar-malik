<?php
declare(strict_types=1);

/**
 * Database Configuration (Local XAMPP & Hostinger MySQL / MariaDB via PDO)
 *
 * Resolution priority:
 * 1. Explicit server environment variables (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, DB_CHARSET)
 * 2. Private production config file outside public_html (../database.production.php)
 * 3. Local XAMPP fallback configuration (local environments only)
 *
 * Never commit real production credentials to version control.
 */

function resolve_production_db_config_path(?string $configDir = null): string
{
    $overrideFile = getenv('DB_CONFIG_FILE');
    if ($overrideFile !== false && $overrideFile !== '') {
        return $overrideFile;
    }

    $baseDir = $configDir ?? __DIR__;
    $projectRoot = dirname($baseDir);

    // Walk ancestors to locate public_html and always resolve one level above it
    $cursor = $projectRoot;
    while ($cursor !== '' && $cursor !== dirname($cursor)) {
        if (strtolower(basename($cursor)) === 'public_html') {
            return dirname($cursor) . DIRECTORY_SEPARATOR . 'database.production.php';
        }
        $cursor = dirname($cursor);
    }

    // Fallback when project root is not inside a public_html directory
    return dirname($projectRoot) . DIRECTORY_SEPARATOR . 'database.production.php';
}

function is_inside_public_html(?string $configDir = null): bool
{
    $cursor = dirname($configDir ?? __DIR__);
    while ($cursor !== '' && $cursor !== dirname($cursor)) {
        if (strtolower(basename($cursor)) === 'public_html') {
            return true;
        }
        $cursor = dirname($cursor);
    }
    return false;
}

function resolve_db_config(): array
{
    $envHost = getenv('DB_HOST');
    $envPort = getenv('DB_PORT');
    $envName = getenv('DB_NAME');
    $envUser = getenv('DB_USER');
    $envPass = getenv('DB_PASS');
    $envCharset = getenv('DB_CHARSET');

    // 1. Explicit server environment variables (all core vars provided)
    if (
        $envHost !== false && $envHost !== '' &&
        $envName !== false && $envName !== '' &&
        $envUser !== false && $envUser !== '' &&
        $envPass !== false
    ) {
        return [
            'ok'      => true,
            'source'  => 'env',
            'host'    => $envHost,
            'port'    => ($envPort !== false && $envPort !== '') ? $envPort : '3306',
            'name'    => $envName,
            'user'    => $envUser,
            'pass'    => $envPass,
            'charset' => ($envCharset !== false && $envCharset !== '') ? $envCharset : 'utf8mb4',
        ];
    }

    // 2. Private production configuration file outside public_html
    $prodConfigPath = resolve_production_db_config_path(__DIR__);

    if (is_file($prodConfigPath)) {
        if (!is_readable($prodConfigPath)) {
            return ['ok' => false, 'error' => 'Production database configuration file is not readable.'];
        }
        $cfg = require $prodConfigPath;
        if (
            !is_array($cfg) ||
            empty($cfg['host']) ||
            empty($cfg['name']) ||
            empty($cfg['user']) ||
            !array_key_exists('pass', $cfg) ||
            $cfg['pass'] === 'YOUR_DATABASE_PASSWORD'
        ) {
            return ['ok' => false, 'error' => 'Production database configuration file is invalid or incomplete.'];
        }

        return [
            'ok'      => true,
            'source'  => 'production_file',
            'host'    => (string) $cfg['host'],
            'port'    => (string) (($cfg['port'] ?? '') !== '' ? $cfg['port'] : '3306'),
            'name'    => (string) $cfg['name'],
            'user'    => (string) $cfg['user'],
            'pass'    => (string) $cfg['pass'],
            'charset' => (string) (($cfg['charset'] ?? '') !== '' ? $cfg['charset'] : 'utf8mb4'),
        ];
    }

    // Detect whether current runtime is local development vs production (Web + CLI safe)
    $appEnv = strtolower((string) (getenv('APP_ENV') ?: ''));
    $httpHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $httpHostNoPort = explode(':', $httpHost)[0];
    $isLocalHttp = in_array($httpHostNoPort, ['localhost', '127.0.0.1', '::1'], true)
        || str_ends_with($httpHostNoPort, '.local');
    $isLocalCli = PHP_SAPI === 'cli'
        && (DIRECTORY_SEPARATOR === '\\' || stripos(__DIR__, 'xampp') !== false)
        && !is_inside_public_html(__DIR__);

    $isLocalEnv = $appEnv === 'local'
        || ($appEnv !== 'production' && $appEnv !== 'prod' && ($isLocalHttp || $isLocalCli));

    // 3. Local XAMPP fallback (never used in production)
    if ($isLocalEnv) {
        return [
            'ok'      => true,
            'source'  => 'local_fallback',
            'host'    => ($envHost !== false && $envHost !== '') ? $envHost : '127.0.0.1',
            'port'    => ($envPort !== false && $envPort !== '') ? $envPort : '3306',
            'name'    => ($envName !== false && $envName !== '') ? $envName : 'sanjeev_cms',
            'user'    => ($envUser !== false && $envUser !== '') ? $envUser : 'root',
            'pass'    => $envPass !== false ? $envPass : '',
            'charset' => ($envCharset !== false && $envCharset !== '') ? $envCharset : 'utf8mb4',
        ];
    }

    return [
        'ok'    => false,
        'error' => 'Production database configuration is missing. Create database.production.php outside public_html.',
    ];
}

$__dbResolved = resolve_db_config();
if ($__dbResolved['ok']) {
    define('DB_HOST', $__dbResolved['host']);
    define('DB_PORT', $__dbResolved['port']);
    define('DB_NAME', $__dbResolved['name']);
    define('DB_USER', $__dbResolved['user']);
    define('DB_PASS', $__dbResolved['pass']);
    define('DB_CHARSET', $__dbResolved['charset']);
    define('DB_CONFIG_ERROR', '');
} else {
    define('DB_CHARSET', 'utf8mb4');
    define('DB_CONFIG_ERROR', (string) $__dbResolved['error']);
}
unset($__dbResolved);

/**
 * Returns a shared PDO instance.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (DB_CONFIG_ERROR !== '' || !defined('DB_HOST')) {
        throw new RuntimeException(DB_CONFIG_ERROR !== '' ? DB_CONFIG_ERROR : 'Database configuration unavailable.');
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    return $pdo;
}
