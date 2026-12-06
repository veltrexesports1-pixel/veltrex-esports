<?php
/**
 * VELTREX — self-test harness (CLI).
 * Usage: php tools/test.php
 * Checks: PHP syntax of every file, required files, DB connection + schema tables,
 * required routes exist, minified assets, security posture basics.
 * Exit code 0 on success, 1 on failure.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$failures = [];
$checks = 0;

function ok(string $label, bool $cond, ?string $bucket = null, ?array &$failures = null): void {
    global $checks; $checks++;
    if (!$cond && $failures !== null) { $failures[] = $label; }
}

// ---- 1. PHP syntax ----
$rii = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
$syntaxErrors = 0; $phpCount = 0;
foreach ($rii as $file) {
    if (!$file->isFile()) continue;
    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR)) continue;
    if (strtolower($file->getExtension()) !== 'php') continue;
    $phpCount++;
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    if ($code !== 0) { $syntaxErrors++; echo "SYNTAX: $path\n"; }
    $out = [];
}
ok('php syntax', $syntaxErrors === 0, null, $failures);
echo "[1] PHP syntax: $phpCount files, $syntaxErrors errors\n";

// ---- 2. Required files ----
$required = [
    'index.php','about.php','teams.php','players.php','creators.php','staff.php','achievements.php',
    'tournaments.php','news.php','partners.php','gallery.php','contact.php','recruitment.php','privacy.php','terms.php','404.php',
    'store/index.php','store/product.php','store/cart.php','store/checkout.php','store/success.php','store/track.php',
    'admin/index.php','admin/login.php','admin/dashboard.php','admin/teams.php','admin/players.php','admin/creators.php','admin/staff.php',
    'admin/applications.php','admin/products.php','admin/orders.php','admin/news.php','admin/tournaments.php','admin/partners.php','admin/settings.php','admin/logout.php',
    'actions/creator-application.php','actions/staff-application.php','actions/contact.php','actions/order.php','actions/update-application.php',
    'includes/config.php','includes/database.php','includes/auth.php','includes/functions.php','includes/csrf.php','includes/mailer.php','includes/header.php','includes/footer.php','includes/notifications.php',
    'assets/css/style.css','assets/css/responsive.css','assets/css/animations.css','assets/css/admin.css','assets/css/store.css',
    'assets/js/main.js','assets/js/animations.js','assets/js/store.js','assets/js/admin.js',
    'assets/css/style.min.css','assets/css/responsive.min.css','assets/css/animations.min.css','assets/js/main.min.js','assets/js/animations.min.js','assets/js/store.min.js','assets/js/admin.min.js',
    'database/schema.sql','database/seed.sql','database/create-admin.php',
    'public/logo.png','assets/images/logo.png','.htaccess','.env.example','composer.json','robots.txt','sitemap.xml','README.md',
];
foreach ($required as $rel) { ok("file $rel", is_file($root . '/' . $rel), null, $failures); }
echo '[2] Required files: ' . count($required) . ' checked, missing=' . count($failures) . "\n";

// ---- 3. Database ----
$requiredTables = [
    'admins','admin_roles','admin_permissions','teams','players','creators','creator_applications','staff','staff_positions','staff_applications',
    'application_notes','news','tournaments','achievements','partners','gallery','categories','products','product_images','product_sizes','product_colors',
    'inventory','customers','orders','order_items','contact_messages','email_logs','site_settings',
];
require_once $root . '/includes/config.php';
require_once $root . '/includes/database.php';
$dbOk = false; $tablesMissing = [];
try {
    VeltrexDatabase::scalar('SELECT 1');
    $dbOk = true;
    $present = array_column(VeltrexDatabase::fetchAll('SHOW TABLES'), 0);
    // SHOW TABLES returns numeric keys; fetch col name
    $present = [];
    $stmt = VeltrexDatabase::connection()->query('SHOW TABLES');
    while ($row = $stmt->fetch(PDO::FETCH_NUM)) { $present[] = $row[0]; }
    foreach ($requiredTables as $t) { if (!in_array($t, $present, true)) { $tablesMissing[] = $t; } }
} catch (Throwable $e) {
    echo "[3] DB connection FAILED: " . $e->getMessage() . "\n";
}
ok('db connection', $dbOk, null, $failures);
ok('required tables', $tablesMissing === [], null, $failures);
echo '[3] Database: ' . ($dbOk ? 'connected' : 'FAILED') . '; tables missing=' . count($tablesMissing) . "\n";
if ($tablesMissing) { echo '    missing: ' . implode(', ', $tablesMissing) . "\n"; }

// ---- 4. Security posture spot checks ----
$csrfSrc = (string) file_get_contents($root . '/includes/csrf.php');
ok('csrf token', str_contains($csrfSrc, 'hash_equals'), null, $failures);
$authSrc = (string) file_get_contents($root . '/includes/auth.php');
ok('password_hash', str_contains($authSrc, 'password_hash') && str_contains($authSrc, 'password_verify'), null, $failures);
ok('session regenerate', str_contains($authSrc, 'session_regenerate_id'), null, $failures);
$dbSrc = (string) file_get_contents($root . '/includes/database.php');
ok('PDO prepared', str_contains($dbSrc, 'ATTR_EMULATE_PREPARES') && str_contains($dbSrc, 'false'), null, $failures);
$upSrc = (string) file_get_contents($root . '/includes/uploads.php');
ok('upload mime + random name', str_contains($upSrc, 'finfo') && str_contains($upSrc, 'random_bytes'), null, $failures);
echo "[4] Security posture checks done\n";

// ---- summary ----
echo "\n";
if ($failures) {
    echo "FAILURES (" . count($failures) . "):\n - " . implode("\n - ", array_slice($failures, 0, 40)) . "\n";
    exit(1);
}
echo "ALL $checks CHECKS PASSED\n";
exit(0);
