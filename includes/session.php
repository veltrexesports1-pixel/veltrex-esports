<?php
/**
 * VELTREX ESPORTS — secure session bootstrap.
 *
 * Secure cookies, HttpOnly, SameSite=Lax, strict mode, no URL sessions,
 * regenerated IDs at privilege changes (see auth.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function vtx_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $name = (string) vtx_config('security.session_name', 'VTXSESSID');
    session_name($name);

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    session_set_cookie_params([
        'lifetime' => 0, // session cookie
        'path'     => '/',
        'domain'   => '',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
    }

    // Server-side session storage inside project storage if writable.
    $sessDir = VTX_ROOT . '/storage/sessions';
    if (is_dir($sessDir) && is_writable($sessDir)) {
        session_save_path($sessDir);
    }

    session_start();

    // Harden: no caching of authenticated pages by shared caches.
    if (!headers_sent()) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    }
}

/** Flash message set. */
function flash(string $type, string $message): void
{
    vtx_session_start();
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Pull and clear flash messages. */
function flash_pull(): array
{
    vtx_session_start();
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return is_array($items) ? $items : [];
}

/** Client IP (proxy-aware, safe fallback). */
function vtx_client_ip(): string
{
    // Only trust forwarded headers if explicitly configured.
    if (filter_var(vtx_env('TRUST_PROXY', 'false'), FILTER_VALIDATE_BOOL)) {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP'] as $h) {
            if (!empty($_SERVER[$h]) && is_string($_SERVER[$h])) {
                $ip = trim(explode(',', $_SERVER[$h])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}
