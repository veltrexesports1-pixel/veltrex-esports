<?php
/**
 * VELTREX ESPORTS — create / reset an admin account (CLI).
 *
 * Usage:
 *   php database/create-admin.php
 *   php database/create-admin.php --name="Your Name" --email=you@example.com --role=super_admin
 *
 * Interactive prompts are used when arguments are omitted.
 * Password is asked securely; a strong random one can be generated.
 * Passwords are stored with password_hash() (bcrypt). Never logged.
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo 'This script can only be run from the command line.';
    exit(1);
}

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';

function cli_prompt(string $label, string $default = ''): string
{
    echo $label . ($default !== '' ? " [{$default}]" : '') . ': ';
    $line = fgets(STDIN);
    if ($line === false) {
        return $default;
    }
    $line = trim($line);
    return $line === '' ? $default : $line;
}

$args = [];
foreach (array_slice($_SERVER['argv'] ?? [], 1) as $arg) {
    if (preg_match('/^--([a-z-]+)=(.*)$/', $arg, $m)) {
        $args[$m[1]] = $m[2];
    }
}

echo "VELTREX ESPORTS — admin account creation\n";
echo str_repeat('-', 46) . "\n";

$name  = $args['name']  ?? cli_prompt('Full name', 'VeltRex Admin');
$email = strtolower($args['email'] ?? cli_prompt('Email address'));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Invalid email address.\n");
    exit(1);
}

$roles = VeltrexDatabase::fetchAll('SELECT id, slug, name FROM admin_roles ORDER BY id');
echo "Available roles:\n";
foreach ($roles as $r) {
    echo '  - ' . $r['slug'] . ' (' . $r['name'] . ")\n";
}
$roleSlug = $args['role'] ?? cli_prompt('Role slug', 'super_admin');
$role = VeltrexDatabase::fetch('SELECT id FROM admin_roles WHERE slug = ? LIMIT 1', [$roleSlug]);
if (!$role) {
    fwrite(STDERR, "Unknown role '{$roleSlug}'.\n");
    exit(1);
}

if (isset($args['password'])) {
    $password = $args['password'];
} elseif (filter_var($args['generate-password'] ?? 'false', FILTER_VALIDATE_BOOL)) {
    $password = bin2hex(random_bytes(12));
    echo "Generated password: {$password}\n(shown once; copy it now)\n";
} else {
    // Read password without echo when possible.
    if (PHP_OS_FAMILY !== 'Windows' && function_exists('shell_exec') && shell_exec('which stty')) {
        echo 'Password (hidden): ';
        shell_exec('stty -echo');
        $password = trim((string) fgets(STDIN));
        shell_exec('stty echo');
        echo "\n";
    } else {
        $password = cli_prompt('Password (min 10 chars, upper+lower+number)');
    }
    $confirm = cli_prompt('Confirm password');
    if ($password !== $confirm) {
        fwrite(STDERR, "Passwords do not match.\n");
        exit(1);
    }
}

if (mb_strlen($password) < 10) {
    fwrite(STDERR, "Password must be at least 10 characters.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

$existing = VeltrexDatabase::fetch('SELECT id FROM admins WHERE email = ? LIMIT 1', [$email]);
if ($existing) {
    VeltrexDatabase::query('UPDATE admins SET name = ?, password_hash = ?, role_id = ?, status = \'active\', updated_at = NOW() WHERE id = ?',
        [$name, $hash, (int) $role['id'], (int) $existing['id']]);
    echo "Updated existing admin: {$email}\n";
} else {
    VeltrexDatabase::insert('INSERT INTO admins (name, email, password_hash, role_id, status, created_at) VALUES (?, ?, ?, ?, \'active\', NOW())',
        [$name, $email, $hash, (int) $role['id']]);
    echo "Created admin: {$email}\n";
}

echo "Log in at /admin/login.php\n";
