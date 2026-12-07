<?php
/**
 * VELTREX ESPORTS — safe, idempotent migration runner (CLI).
 *
 * Applies additive CMS extensions WITHOUT destroying data. MySQL has no
 * `ADD COLUMN IF NOT EXISTS`, so we check information_schema first.
 *
 * Usage: php database/migrate.php
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(403); echo 'CLI only.'; exit(1); }

require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/database.php';

$pdo = VeltrexDatabase::connection();

function has_column(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $stmt->execute([$table, $column]);
    return (int)$stmt->fetchColumn() > 0;
}
function has_index(PDO $pdo, string $table, string $index): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?');
    $stmt->execute([$table, $index]);
    return (int)$stmt->fetchColumn() > 0;
}
function add_column(PDO $pdo, string $table, string $column, string $definition): void {
    if (has_column($pdo, $table, $column)) { echo "  = {$table}.{$column} exists\n"; return; }
    $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    echo "  + added {$table}.{$column}\n";
}
function add_index(PDO $pdo, string $table, string $index, string $cols): void {
    if (has_index($pdo, $table, $index)) { echo "  = index {$index} exists\n"; return; }
    $pdo->exec("CREATE INDEX `{$index}` ON `{$table}` ({$cols})");
    echo "  + index {$index}\n";
}
function q(string $s): string { return "'" . addslashes($s) . "'"; }

echo "VELTREX migration: CMS extensions\n";

// ---- roles ----
$roles = [
    ['Super Admin','super_admin','Full access to every module and setting.',1],
    ['Administrator','administrator','Day-to-day administration.',1],
    ['Recruitment Manager','recruitment_manager','Recruitment & applications.',1],
    ['Team Manager','team_manager','Teams, roster, players, staff.',1],
    ['Store Manager','store_manager','Store, products, orders, customers.',1],
    ['Content Manager','content_manager','News, creators, gallery, partners, homepage.',1],
    ['Admin','admin','Alias for Administrator.',1],['Editor','editor','Content editor.',1],
    ['Recruiter','recruiter','Alias for Recruitment Manager.',1],['Moderator','moderator','Read-only + contact.',1],
];
foreach ($roles as [$name,$slug,$desc,$sys]) {
    $pdo->exec('INSERT IGNORE INTO admin_roles (name,slug,description,is_system) VALUES (' . q($name).','.q($slug).','.q($desc).','.(int)$sys.')');
}

$permMap = [
    'recruitment_manager' => ['dashboard.view','applications.*','recruitment.*','staff.*','creators.view','emails.view'],
    'team_manager'        => ['dashboard.view','teams.*','players.*','staff.*'],
    'store_manager'       => ['dashboard.view','store.*','categories.*','orders.*','customers.*','emails.view'],
    'content_manager'     => ['dashboard.view','news.*','creators.*','gallery.*','partners.*','tournaments.*','achievements.*','settings.view'],
];
foreach ($permMap as $slug => $perms) {
    $rid = $pdo->query('SELECT id FROM admin_roles WHERE slug=' . q($slug))->fetchColumn();
    if (!$rid) continue;
    foreach ($perms as $p) { $pdo->exec('INSERT IGNORE INTO admin_permissions (role_id,permission) VALUES (' . (int)$rid . ',' . q($p) . ')'); }
}
foreach (['administrator','admin','super_admin'] as $slug) {
    $rid = $pdo->query('SELECT id FROM admin_roles WHERE slug=' . q($slug))->fetchColumn();
    if ($rid) { $pdo->exec('INSERT IGNORE INTO admin_permissions (role_id,permission) VALUES (' . (int)$rid . ',\'*\')'); }
}
echo " roles + permissions ok\n";

// ---- players ----
add_column($pdo,'players','social_twitch','VARCHAR(500) NULL');
add_column($pdo,'players','publish_state',"ENUM('draft','published','archived') NOT NULL DEFAULT 'published'");
add_column($pdo,'players','is_featured','TINYINT(1) NOT NULL DEFAULT 0');
add_column($pdo,'players','sort_order','INT NOT NULL DEFAULT 0');
add_index($pdo,'players','idx_player_publish','publish_state, status');
add_index($pdo,'players','idx_player_featured','is_featured');
add_index($pdo,'players','idx_player_sort','sort_order');
$pdo->exec("UPDATE players SET publish_state='published' WHERE publish_state IS NULL OR publish_state=''");

// ---- teams ----
add_column($pdo,'teams','publish_state',"ENUM('draft','published','archived') NOT NULL DEFAULT 'published'");
add_column($pdo,'teams','is_featured','TINYINT(1) NOT NULL DEFAULT 0');
add_index($pdo,'teams','idx_team_publish','publish_state, is_active');
$pdo->exec("UPDATE teams SET publish_state='published' WHERE publish_state IS NULL OR publish_state=''");

// ---- creators / staff ----
add_column($pdo,'creators','publish_state',"ENUM('draft','published','archived') NOT NULL DEFAULT 'published'");
add_index($pdo,'creators','idx_creator_publish','publish_state, status');
add_column($pdo,'staff','publish_state',"ENUM('draft','published','archived') NOT NULL DEFAULT 'published'");
add_index($pdo,'staff','idx_staff_publish','publish_state, status');

// ---- recruitment category ----
add_column($pdo,'staff_applications','category',"VARCHAR(80) NOT NULL DEFAULT 'Staff'");
add_index($pdo,'staff_applications','idx_staffapp_category','category');
add_column($pdo,'creator_applications','category',"VARCHAR(80) NOT NULL DEFAULT 'Content Creators'");
add_index($pdo,'creator_applications','idx_creatorapp_category','category');

// ---- news scheduling ----
add_column($pdo,'news','scheduled_at','TIMESTAMP NULL DEFAULT NULL');
add_index($pdo,'news','idx_news_scheduled','scheduled_at');

// ---- order payment + item image extensions (safe additive; no data loss) ----
add_column($pdo,'orders','payment_status',"ENUM('Unpaid','Paid','Partially Paid','Refunded','Failed') NOT NULL DEFAULT 'Unpaid'");
add_index($pdo,'orders','idx_order_payment','payment_status');
add_column($pdo,'order_items','product_image','VARCHAR(500) NULL');
// backfill payment_status sensible defaults
$pdo->exec("UPDATE orders SET payment_status='Unpaid' WHERE payment_status IS NULL OR payment_status=''");
// backfill order_items.product_image from current product images where possible
$pdo->exec("UPDATE order_items oi SET product_image = (SELECT pi.image FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.kind='front' DESC, pi.sort_order, pi.id LIMIT 1) WHERE oi.product_image IS NULL AND oi.product_id IS NOT NULL");

// ---- activity_logs ----
$pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    admin_id INT UNSIGNED NULL, actor VARCHAR(190) NULL,
    action VARCHAR(100) NOT NULL, entity VARCHAR(100) NULL, entity_id BIGINT UNSIGNED NULL,
    detail TEXT NULL, ip VARCHAR(45) NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_admin (admin_id, created_at), KEY idx_activity_entity (entity, entity_id), KEY idx_activity_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// ---- email_templates ----
$pdo->exec("CREATE TABLE IF NOT EXISTS email_templates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, `key` VARCHAR(100) NOT NULL UNIQUE, name VARCHAR(200) NOT NULL,
    subject VARCHAR(500) NOT NULL, body_html LONGTEXT NOT NULL, body_text LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// ---- non-secret SMTP settings (password NEVER stored) ----
foreach ([['mail_from_name','VELTREX ESPORTS','From name','text'],['mail_from_address','','From address','email'],['mail_admin_address','','Admin notification address','email']] as [$k,$v,$l,$t]) {
    $pdo->exec('INSERT IGNORE INTO site_settings (`key`,`value`,`group`,`label`,`type`) VALUES (' . q($k).','.q($v).','.q('email').','.q($l).','.q($t).')');
}

echo "done.\n";
