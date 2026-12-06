<?php
/**
 * VELTREX ESPORTS — admin authentication & role-based authorization.
 *
 * - password_hash()/password_verify() (bcrypt, rehash-on-login).
 * - Session regeneration after login + session fixation defense.
 * - Login attempt throttling (DB-backed lockout).
 * - CSRF required on login & state changes (callers use csrf_verify()).
 * - Role-based permissions: admins.role_id -> admin_roles + admin_permissions.
 * - Secure password reset via single-use hashed tokens.
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/functions.php';

const ADMIN_SESSION_KEY = '_vtx_admin';

// ---------------------------------------------------------------------
// Permissions model
// ---------------------------------------------------------------------
/** All known permissions (module.action). '*' = superadmin. */
function vtx_permissions(): array
{
    $modules = [
        'dashboard','teams','players','creators','staff','applications','recruitment',
        'news','tournaments','achievements','partners','gallery',
        'store','categories','orders','customers','emails','users','settings',
    ];
    $actions = ['view','create','update','delete','manage'];
    $perms   = ['*'];
    foreach ($modules as $m) {
        foreach ($actions as $a) {
            $perms[] = $m . '.' . $a;
        }
    }
    return $perms;
}

/** Current logged-in admin array or null. */
function admin_user(): ?array
{
    vtx_session_start();
    $admin = $_SESSION[ADMIN_SESSION_KEY] ?? null;
    return is_array($admin) ? $admin : null;
}

function admin_id(): ?int
{
    $u = admin_user();
    return $u ? (int) $u['id'] : null;
}

/** Re-fetch current admin fresh from DB (role/status changes apply immediately). */
function admin_refresh(): ?array
{
    $u = admin_user();
    if (!$u) {
        return null;
    }
    try {
        $row = VeltrexDatabase::fetch(
            'SELECT a.*, r.slug AS role_slug, r.name AS role_name
             FROM admins a LEFT JOIN admin_roles r ON r.id = a.role_id
             WHERE a.id = ? LIMIT 1',
            [(int) $u['id']]
        );
    } catch (Throwable $e) {
        return null;
    }
    if (!$row || (($row['status'] ?? 'active') !== 'active')) {
        admin_logout();
        return null;
    }
    $_SESSION[ADMIN_SESSION_KEY] = [
        'id'         => (int) $row['id'],
        'name'       => (string) $row['name'],
        'email'      => (string) $row['email'],
        'role_id'    => (int) ($row['role_id'] ?? 0),
        'role_slug'  => (string) ($row['role_slug'] ?? ''),
        'role_name'  => (string) ($row['role_name'] ?? ''),
    ];
    return $_SESSION[ADMIN_SESSION_KEY];
}

/** Does current admin have a permission? */
function admin_can(string $permission): bool
{
    $u = admin_user();
    if (!$u) {
        return false;
    }
    // Super admins / wildcard.
    if (($u['role_slug'] ?? '') === 'super_admin') {
        return true;
    }
    try {
        $wildcard = VeltrexDatabase::scalar(
            'SELECT COUNT(*) FROM admin_permissions WHERE role_id = ? AND permission IN (\'*\', ?)',
            [(int) $u['role_id'], $permission]
        );
        if ((int) $wildcard > 0) {
            return true;
        }
        // module-level wildcard e.g. teams.*
        [$module] = explode('.', $permission, 2);
        $moduleWild = VeltrexDatabase::scalar(
            'SELECT COUNT(*) FROM admin_permissions WHERE role_id = ? AND permission = ?',
            [(int) $u['role_id'], $module . '.*']
        );
        return (int) $moduleWild > 0;
    } catch (Throwable $e) {
        return false;
    }
}

/** Require login; redirect to admin login when unauthenticated. */
function admin_require_login(): array
{
    $u = admin_refresh();
    if (!$u) {
        vtx_session_start();
        $_SESSION['_admin_redirect'] = $_SERVER['REQUEST_URI'] ?? '/admin';
        redirect(vtx_base_path() . '/admin/login.php');
    }
    return $u;
}

/** Require a permission; 403 when lacking. */
function admin_require(string $permission): array
{
    $u = admin_require_login();
    if (!admin_can($permission)) {
        http_response_code(403);
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Forbidden</title>'
            . '<body style="background:#08080D;color:#fff;font-family:sans-serif;text-align:center;padding:4rem">'
            . '<h1>403 — Access denied</h1><p>You do not have permission to access this area.</p>'
            . '<p><a style="color:#B45CFF" href="' . e(vtx_base_path() . '/admin/dashboard.php') . '">Back to dashboard</a></p></body></html>';
        exit;
    }
    return $u;
}

// ---------------------------------------------------------------------
// Login throttling
// ---------------------------------------------------------------------
function admin_login_locked(string $email, string $ip): bool
{
    $max    = (int) vtx_config('security.max_login_attempts', 5);
    $window = (int) vtx_config('security.login_lockout', 900);
    $since  = date('Y-m-d H:i:s', time() - $window);
    try {
        $count = VeltrexDatabase::count(
            'SELECT COUNT(*) FROM admin_login_attempts WHERE success = 0 AND attempted_at > ? AND (email = ? OR ip = ?)',
            [$since, $email, $ip]
        );
    } catch (Throwable $e) {
        return false;
    }
    return $count >= $max;
}

function admin_record_attempt(string $email, string $ip, bool $success): void
{
    try {
        VeltrexDatabase::insert(
            'INSERT INTO admin_login_attempts (email, ip, success, attempted_at) VALUES (?, ?, ?, NOW())',
            [$email, $ip, $success ? 1 : 0]
        );
    } catch (Throwable $e) { /* table may not exist yet */ }
}

// ---------------------------------------------------------------------
// Login / logout
// ---------------------------------------------------------------------
function admin_login(string $email, string $password, string $ip): bool
{
    $email = mb_strtolower(trim($email));

    if ($email === '' || $password === '') {
        return false;
    }
    if (admin_login_locked($email, $ip)) {
        return false;
    }

    try {
        $row = VeltrexDatabase::fetch('SELECT * FROM admins WHERE email = ? LIMIT 1', [$email]);
    } catch (Throwable $e) {
        return false;
    }

    $ok = $row
        && (($row['status'] ?? 'active') === 'active')
        && password_verify($password, (string) $row['password_hash']);

    admin_record_attempt($email, $ip, $ok);

    if (!$ok) {
        return false;
    }

    // Rehash if algorithm/options changed.
    if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
        try {
            VeltrexDatabase::query(
                'UPDATE admins SET password_hash = ? WHERE id = ?',
                [password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]
            );
        } catch (Throwable $e) { /* ignore */ }
    }

    vtx_session_start();
    // Session fixation defense: brand-new ID at privilege change.
    session_regenerate_id(true);
    csrf_rotate();

    $roleSlug = '';
    $roleName = '';
    try {
        $role = VeltrexDatabase::fetch('SELECT slug, name FROM admin_roles WHERE id = ? LIMIT 1', [(int) ($row['role_id'] ?? 0)]);
        $roleSlug = (string) ($role['slug'] ?? '');
        $roleName = (string) ($role['name'] ?? '');
    } catch (Throwable $e) { /* ignore */ }

    $_SESSION[ADMIN_SESSION_KEY] = [
        'id'        => (int) $row['id'],
        'name'      => (string) $row['name'],
        'email'     => (string) $row['email'],
        'role_id'   => (int) ($row['role_id'] ?? 0),
        'role_slug' => $roleSlug,
        'role_name' => $roleName,
    ];

    try {
        VeltrexDatabase::query('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [(int) $row['id']]);
    } catch (Throwable $e) { /* ignore */ }

    admin_audit((int) $row['id'], 'login', 'admin', (int) $row['id'], null);
    return true;
}

function admin_logout(): void
{
    vtx_session_start();
    $id = admin_id();
    if ($id) {
        admin_audit($id, 'logout', 'admin', $id, null);
    }
    unset($_SESSION[ADMIN_SESSION_KEY]);
    session_regenerate_id(true);
}

/** Lightweight audit trail (table created in schema; fails silently). */
function admin_audit(?int $adminId, string $action, ?string $entity, ?int $entityId, ?string $detail): void
{
    try {
        VeltrexDatabase::insert(
            'INSERT INTO admin_audit_log (admin_id, action, entity, entity_id, detail, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$adminId, $action, $entity, $entityId, $detail, vtx_client_ip()]
        );
    } catch (Throwable $e) { /* table may not exist */ }
    // mirror into activity_logs (CMS activity feed)
    try {
        $actor = null;
        if ($adminId) { $actor = VeltrexDatabase::scalar('SELECT email FROM admins WHERE id = ?', [$adminId]); }
        VeltrexDatabase::insert(
            'INSERT INTO activity_logs (admin_id, actor, action, entity, entity_id, detail, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
            [$adminId, $actor, $action, $entity, $entityId, $detail, vtx_client_ip()]
        );
    } catch (Throwable $e) { /* table may not exist */ }
}

// ---------------------------------------------------------------------
// Password reset
// ---------------------------------------------------------------------
/** Create a reset token; returns plain token (send via email), stores hash. */
function admin_create_reset_token(int $adminId): string
{
    $token = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $token);
    $ttl   = (int) vtx_config('security.password_reset_ttl', 3600);
    try {
        VeltrexDatabase::query('DELETE FROM password_reset_tokens WHERE admin_id = ?', [$adminId]);
        VeltrexDatabase::insert(
            'INSERT INTO password_reset_tokens (admin_id, token_hash, expires_at, created_at) VALUES (?, ?, ?, NOW())',
            [$adminId, $hash, date('Y-m-d H:i:s', time() + $ttl)]
        );
    } catch (Throwable $e) { /* table may not exist yet */ }
    return $token;
}

/** Validate + consume a reset token; returns admin id or null. */
function admin_consume_reset_token(string $token): ?int
{
    $hash = hash('sha256', $token);
    try {
        $row = VeltrexDatabase::fetch(
            'SELECT * FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1',
            [$hash]
        );
    } catch (Throwable $e) {
        return null;
    }
    if (!$row) {
        return null;
    }
    VeltrexDatabase::query('UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?', [(int) $row['id']]);
    return (int) $row['admin_id'];
}

function admin_set_password(int $adminId, string $newPassword): void
{
    VeltrexDatabase::query(
        'UPDATE admins SET password_hash = ?, updated_at = NOW() WHERE id = ?',
        [password_hash($newPassword, PASSWORD_DEFAULT), $adminId]
    );
    try {
        VeltrexDatabase::query('DELETE FROM password_reset_tokens WHERE admin_id = ?', [$adminId]);
    } catch (Throwable $e) { /* ignore */ }
}

/** Password policy: >=10 chars, mixed case + number. Returns error or null. */
function validate_password_strength(string $password): ?string
{
    if (mb_strlen($password) < 10) {
        return 'Password must be at least 10 characters long.';
    }
    if (!preg_match('/[a-z]/', $password) || !preg_match('/[A-Z]/', $password)) {
        return 'Password must contain both lowercase and uppercase letters.';
    }
    if (!preg_match('/[0-9]/', $password)) {
        return 'Password must contain at least one number.';
    }
    return null;
}
