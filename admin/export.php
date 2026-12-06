<?php
/**
 * VELTREX ADMIN — secure CSV export (admin-only, permission-checked, no secrets).
 * type=orders|creator_applications|staff_applications|players|customers|products
 */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

$type = (string)($_GET['type'] ?? '');

$configs = [
    'orders' => ['perm' => 'orders.view', 'file' => 'veltrex-orders',
        'sql' => 'SELECT order_number, full_name, email, phone, city, address, postal_code, country, payment_method, status, subtotal, shipping, total, currency, tracking_number, created_at FROM orders ORDER BY created_at DESC',
        'cols' => ['order_number','full_name','email','phone','city','address','postal_code','country','payment_method','status','subtotal','shipping','total','currency','tracking_number','created_at']],
    'customers' => ['perm' => 'customers.view', 'file' => 'veltrex-customers',
        'sql' => 'SELECT full_name, email, phone, city, address, postal_code, country, total_orders, total_spent, created_at FROM customers ORDER BY created_at DESC',
        'cols' => ['full_name','email','phone','city','address','postal_code','country','total_orders','total_spent','created_at']],
    'products' => ['perm' => 'store.view', 'file' => 'veltrex-products',
        'sql' => 'SELECT name, slug, sku, price, discount_price, stock_quantity, status, is_featured, currency FROM products ORDER BY name',
        'cols' => ['name','slug','sku','price','discount_price','stock_quantity','status','is_featured','currency']],
    'players' => ['perm' => 'players.view', 'file' => 'veltrex-players',
        'sql' => 'SELECT nickname, real_name, game, role, country, status, publish_state FROM players ORDER BY nickname',
        'cols' => ['nickname','real_name','game','role','country','status','publish_state']],
    'creator_applications' => ['perm' => 'applications.view', 'file' => 'veltrex-creator-applications',
        'sql' => 'SELECT reference, full_name, gaming_name, email, discord_username, age, country, main_game, main_platform, followers, average_views, status, created_at FROM creator_applications ORDER BY created_at DESC',
        'cols' => ['reference','full_name','gaming_name','email','discord_username','age','country','main_game','main_platform','followers','average_views','status','created_at']],
    'staff_applications' => ['perm' => 'applications.view', 'file' => 'veltrex-staff-applications',
        'sql' => 'SELECT reference, full_name, email, phone, age, country, discord_username, position, category, status, created_at FROM staff_applications ORDER BY created_at DESC',
        'cols' => ['reference','full_name','email','phone','age','country','discord_username','position','category','status','created_at']],
];

if (!isset($configs[$type])) { http_response_code(400); exit('Unknown export type.'); }
$cfg = $configs[$type];
admin_require($cfg['perm']);

// audit
admin_audit(admin_id(), 'export', $type, null, null);

try { $rows = VeltrexDatabase::fetchAll($cfg['sql']); } catch (Throwable $e) { $rows = []; }

$csvSafe = function ($v): string {
    $v = (string)$v;
    // CSV formula injection protection
    if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) { $v = "'" . $v; }
    return $v;
};

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $cfg['file'] . '-' . date('Ymd-His') . '.csv"');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

$out = fopen('php://output', 'w');
// UTF-8 BOM for Excel
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, $cfg['cols']);
foreach ($rows as $row) {
    $line = [];
    foreach ($cfg['cols'] as $col) { $line[] = $csvSafe($row[$col] ?? ''); }
    fputcsv($out, $line);
}
fclose($out);
exit;
