<?php
/**
 * VELTREX ESPORTS — central configuration loader.
 *
 * Security model:
 *  - Real secrets NEVER live in public files. They are read from environment
 *    variables or from a NON-PUBLIC `includes/config.local.php` file which
 *    is excluded from version control and blocked from direct web access.
 *  - A safe `.env` file placed in the project root is parsed if present.
 *  - Nothing here is ever echoed to the browser.
 */

declare(strict_types=1);

if (!defined('VTX_BOOTSTRAPPED')) {
    define('VTX_BOOTSTRAPPED', true);

    define('VTX_ROOT', dirname(__DIR__));

    // ------------------------------------------------------------------
    // Tiny .env parser (KEY=VALUE lines, # comments, optional quotes).
    // ------------------------------------------------------------------
    $envFile = VTX_ROOT . '/.env';
    if (is_file($envFile) && is_readable($envFile)) {
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value);
            if ($name === '') {
                continue;
            }
            // Strip surrounding quotes.
            if (strlen($value) >= 2) {
                $first = $value[0];
                $last  = substr($value, -1);
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }
            // Real environment always wins over .env file.
            if (getenv($name) === false && !array_key_exists($name, $_ENV)) {
                $_ENV[$name] = $value;
                putenv($name . '=' . $value);
            }
        }
    }

    /** Read a configuration value: environment first, then local overrides. */
    function vtx_env(string $key, ?string $default = null): ?string
    {
        $v = getenv($key);
        if ($v !== false && $v !== '') {
            return $v;
        }
        if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
            return (string) $_ENV[$key];
        }
        if (isset($_SERVER[$key]) && is_string($_SERVER[$key]) && $_SERVER[$key] !== '') {
            return $_SERVER[$key];
        }
        return $default;
    }

    // ------------------------------------------------------------------
    // Optional non-public local overrides file (never web-accessible).
    // ------------------------------------------------------------------
    $localConfig = [];
    $localFile   = __DIR__ . '/config.local.php';
    if (is_file($localFile)) {
        $candidate = require $localFile;
        if (is_array($candidate)) {
            $localConfig = $candidate;
        }
    }

    /** VELTREX configuration registry. */
    $GLOBALS['VTX_CONFIG'] = [
        // ---- Database -------------------------------------------------
        'db' => [
            'host'    => $localConfig['db']['host']    ?? vtx_env('DB_HOST', '127.0.0.1'),
            'port'    => (int) ($localConfig['db']['port'] ?? vtx_env('DB_PORT', '3306')),
            'name'    => $localConfig['db']['name']    ?? vtx_env('DB_DATABASE', 'veltrex_esports'),
            'user'    => $localConfig['db']['user']    ?? vtx_env('DB_USERNAME', 'veltrex'),
            'pass'    => $localConfig['db']['pass']    ?? vtx_env('DB_PASSWORD', ''),
            'charset' => 'utf8mb4',
        ],

        // ---- Application ----------------------------------------------
        'app' => [
            'name'    => 'VELTREX ESPORTS',
            'env'     => vtx_env('APP_ENV', 'production'),
            'debug'   => filter_var(vtx_env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
            'url'     => rtrim((string) vtx_env('APP_URL', 'http://localhost'), '/'),
            'locale'  => vtx_env('APP_LOCALE', 'en'),
            'timezone'=> vtx_env('APP_TIMEZONE', 'UTC'),
        ],

        // ---- Mail (SMTP via PHPMailer) --------------------------------
        'mail' => [
            'enabled'   => filter_var(vtx_env('MAIL_ENABLED', 'true'), FILTER_VALIDATE_BOOL),
            'transport' => vtx_env('MAIL_TRANSPORT', 'smtp'), // smtp | sendmail | phpmail
            'host'      => $localConfig['mail']['host']      ?? vtx_env('SMTP_HOST', ''),
            'port'      => (int) ($localConfig['mail']['port'] ?? vtx_env('SMTP_PORT', '587')),
            'username'  => $localConfig['mail']['username']  ?? vtx_env('SMTP_USERNAME', ''),
            'password'  => $localConfig['mail']['password']  ?? vtx_env('SMTP_PASSWORD', ''),
            'encryption'=> vtx_env('SMTP_ENCRYPTION', 'tls'), // tls | ssl | none
            'from_email'=> vtx_env('MAIL_FROM_ADDRESS', 'no-reply@veltrex.esports'),
            'from_name' => vtx_env('MAIL_FROM_NAME', 'VELTREX ESPORTS'),
            'admin_to'  => vtx_env('MAIL_ADMIN_ADDRESS', ''),  // admin notifications go here
            'timeout'   => (int) vtx_env('SMTP_TIMEOUT', '15'),
        ],

        // ---- Security -------------------------------------------------
        'security' => [
            'session_name'      => vtx_env('SESSION_NAME', 'VTXSESSID'),
            'session_lifetime'  => (int) vtx_env('SESSION_LIFETIME', '7200'),
            'max_login_attempts'=> (int) vtx_env('MAX_LOGIN_ATTEMPTS', '5'),
            'login_lockout'     => (int) vtx_env('LOGIN_LOCKOUT_SECONDS', '900'),
            'form_rate_limit'   => (int) vtx_env('FORM_RATE_LIMIT', '10'),      // submissions per window
            'form_rate_window'  => (int) vtx_env('FORM_RATE_WINDOW', '300'),    // seconds
            'max_upload_bytes'  => (int) vtx_env('MAX_UPLOAD_BYTES', (string) (10 * 1024 * 1024)),
            'password_reset_ttl'=> (int) vtx_env('PASSWORD_RESET_TTL', '3600'),
        ],
    ];

    // PHP runtime hardening.
    date_default_timezone_set($GLOBALS['VTX_CONFIG']['app']['timezone']);
    ini_set('expose_php', '0');
    ini_set('display_errors', $GLOBALS['VTX_CONFIG']['app']['debug'] ? '1' : '0');
    ini_set('log_errors', '1');
    // Session hardening (only meaningful before session start; safe-guarded).
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');
        ini_set('session.gc_maxlifetime', (string) $GLOBALS['VTX_CONFIG']['security']['session_lifetime']);
    }

    error_reporting(E_ALL);
}

/** Read a config value from the VELTREX registry. */
function vtx_config(string $path, mixed $default = null): mixed
{
    $node = $GLOBALS['VTX_CONFIG'] ?? [];
    foreach (explode('.', $path) as $segment) {
        if (!is_array($node) || !array_key_exists($segment, $node)) {
            return $default;
        }
        $node = $node[$segment];
    }
    return $node;
}

/**
 * Build an absolute application URL for a path.
 */
function vtx_url(string $path = ''): string
{
    $base = vtx_config('app.url', '');
    $base = rtrim(is_string($base) ? $base : '', '/');
    $path = '/' . ltrim($path, '/');
    return $base . $path;
}

/** Current site base path (for subdirectory installs), without trailing slash. */
function vtx_base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $base   = rtrim(str_replace('\\', '/', dirname($script)), '/');
    // When served from project root or /admin or /store, climb back.
    $base = preg_replace('#/(admin|store|actions|api)$#', '', $base) ?? $base;
    return $base === '.' ? '' : $base;
}
