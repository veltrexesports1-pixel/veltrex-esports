<?php
/**
 * VELTREX ESPORTS — CSRF protection.
 *
 * Per-session token, timing-safe comparison, token refresh helpers.
 * Every state-changing request (POST/PUT/DELETE) MUST call csrf_verify().
 */

declare(strict_types=1);

require_once __DIR__ . '/session.php';

const CSRF_SESSION_KEY = '_vtx_csrf';

/** Get (or create) the CSRF token for this session. */
function csrf_token(): string
{
    vtx_session_start();
    $token = $_SESSION[CSRF_SESSION_KEY] ?? null;
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        $_SESSION[CSRF_SESSION_KEY] = $token;
    }
    return $token;
}

/** Hidden form field. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/** Rotate token (e.g. after successful auth). */
function csrf_rotate(): void
{
    vtx_session_start();
    $_SESSION[CSRF_SESSION_KEY] = bin2hex(random_bytes(32));
}

/**
 * Verify the submitted token. Accepts form field or X-CSRF-Token header.
 * Halts with 403 on failure unless $throw is true.
 */
function csrf_verify(bool $throw = false): bool
{
    vtx_session_start();
    $expected = $_SESSION[CSRF_SESSION_KEY] ?? '';

    $provided = '';
    if (isset($_POST['_csrf']) && is_string($_POST['_csrf'])) {
        $provided = $_POST['_csrf'];
    } elseif (isset($_SERVER['HTTP_X_CSRF_TOKEN']) && is_string($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $provided = $_SERVER['HTTP_X_CSRF_TOKEN'];
    }

    $valid = is_string($expected) && $expected !== '' && hash_equals($expected, $provided);

    if (!$valid) {
        if ($throw) {
            throw new RuntimeException('CSRF token validation failed.');
        }
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Forbidden</title>'
            . '<body style="background:#08080D;color:#fff;font-family:sans-serif;text-align:center;padding:4rem">'
            . '<h1>403 — Invalid security token</h1><p>Your session security token is missing or expired. '
            . 'Please go back, refresh the page and try again.</p></body></html>';
        exit;
    }
    return true;
}
