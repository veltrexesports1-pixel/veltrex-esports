<?php
/** VELTREX ADMIN — dashboard overview. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('dashboard.view');

function acount(string $sql, array $params=[]): int { try{return VeltrexDatabase::count($sql,$params);}catch(Throwable $e){return 0;} }
function arecent(string $sql, array $params=[]): array { try{return VeltrexDatabase::fetchAll($sql,$params);}catch(Throwable $e){return [];} }
function ascalar(string $sql, array $params=[]): float { try{return (float)VeltrexDatabase::scalar($sql,$params);}catch(Throwable $e){return 0.0;} }

$totalUsers   = acount('SELECT COUNT(*) FROM admins');
$totalTeams   = acount('SELECT COUNT(*) FROM teams');
$totalPlayers = acount('SELECT COUNT(*) FROM players');
$totalCreators= acount('SELECT COUNT(*) FROM creators');
$totalStaff   = acount('SELECT COUNT(*) FROM staff');
$newApps      = acount("SELECT COUNT(*) FROM creator_applications WHERE status='new'") + acount("SELECT COUNT(*) FROM staff_applications WHERE status='new' AND archived=0");
$pendingApps  = acount("SELECT COUNT(*) FROM creator_applications WHERE status IN ('new','reviewing','shortlisted','more_info')") + acount("SELECT COUNT(*) FROM staff_applications WHERE status IN ('new','reviewing','shortlisted','interview') AND archived=0");
$storeOrders  = acount('SELECT COUNT(*) FROM orders');
$totalProducts= acount('SELECT COUNT(*) FROM products');
$totalApps    = acount('SELECT COUNT(*) FROM creator_applications') + acount('SELECT COUNT(*) FROM staff_applications');
$revenue      = ascalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('Cancelled')");
$monthRevenue = ascalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('Cancelled') AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$newContact   = acount("SELECT COUNT(*) FROM contact_messages WHERE is_read=0");
$emailFailed  = acount("SELECT COUNT(*) FROM email_logs WHERE status='failed'");

$recentOrders = arecent('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6');
$recentApps   = arecent("SELECT 'creator' src, reference, full_name name, email, created_at FROM creator_applications UNION ALL SELECT 'staff', reference, full_name, email, created_at FROM staff_applications ORDER BY created_at DESC LIMIT 8");
$recentEmails = arecent('SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 6');

$base=vtx_base_path();
$adminTitle='Dashboard';$admin_nav='dashboard';
require __DIR__.'/includes/header.php';
?>

<div class="panel-head"><h1 class="mt-0">Welcome back, <?= e(admin_user()['name'] ?? 'Admin') ?></h1><span class="muted" style="font-size:13px"><?= e(date('l, F j, Y')) ?></span></div>

<div class="stat-grid">
    <div class="admin-stat"><span class="ico">👤</span><div class="num"><?= $totalUsers ?></div><div class="lbl">Total users</div></div>
    <div class="admin-stat"><span class="ico">🛡</span><div class="num"><?= $totalTeams ?></div><div class="lbl">Total teams</div></div>
    <div class="admin-stat"><span class="ico">🎮</span><div class="num"><?= $totalPlayers ?></div><div class="lbl">Total players</div></div>
    <div class="admin-stat"><span class="ico">📹</span><div class="num"><?= $totalCreators ?></div><div class="lbl">Total creators</div></div>
    <div class="admin-stat"><span class="ico">👥</span><div class="num"><?= $totalStaff ?></div><div class="lbl">Total staff</div></div>
    <div class="admin-stat"><span class="ico">📨</span><div class="num"><?= $newApps ?></div><div class="lbl">New applications</div></div>
    <div class="admin-stat"><span class="ico">🕒</span><div class="num"><?= $pendingApps ?></div><div class="lbl">Pending applications</div></div>
    <div class="admin-stat"><span class="ico">📦</span><div class="num"><?= $storeOrders ?></div><div class="lbl">Store orders</div></div>
    <div class="admin-stat"><span class="ico">🛍</span><div class="num"><?= $totalProducts ?></div><div class="lbl">Total products</div></div>
    <div class="admin-stat"><span class="ico">🗂</span><div class="num"><?= $totalApps ?></div><div class="lbl">Total applications</div></div>
    <div class="admin-stat"><span class="ico">💰</span><div class="num"><?= e(format_money($revenue)) ?></div><div class="lbl">Revenue (excl. cancelled)</div></div>
    <div class="admin-stat"><span class="ico">📈</span><div class="num"><?= e(format_money($monthRevenue)) ?></div><div class="lbl">Revenue (30 days)</div></div>
    <div class="admin-stat"><span class="ico">✉</span><div class="num"><?= $newContact ?></div><div class="lbl">Unread messages</div></div>
    <div class="admin-stat"><span class="ico">⚠</span><div class="num"><?= $emailFailed ?></div><div class="lbl">Failed emails</div></div>
</div>

<div class="grid grid-2">
    <div class="panel"><h3>Recent orders</h3>
        <?php if(!$recentOrders): ?><p class="muted">No orders yet.</p><?php else: ?>
        <div class="table-wrap"><table class="data"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Status</th></tr></thead><tbody>
        <?php foreach($recentOrders as $o): ?><tr><td><?= e($o['order_number']) ?></td><td><?= e($o['full_name']) ?></td><td><?= e(format_money((float)$o['total'],$o['currency'])) ?></td><td><span class="status status-<?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
    <div class="panel"><h3>Recent applications</h3>
        <?php if(!$recentApps): ?><p class="muted">No applications yet.</p><?php else: ?>
        <div class="table-wrap"><table class="data"><thead><tr><th>Type</th><th>Ref</th><th>Name</th><th>When</th></tr></thead><tbody>
        <?php foreach($recentApps as $a): ?><tr><td><span class="badge"><?= e($a['src']) ?></span></td><td><?= e($a['reference']) ?></td><td><?= e($a['name']) ?></td><td class="muted" style="font-size:12.5px"><?= e(human_date($a['created_at'],'M j, H:i')) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
</div>

<div class="panel"><h3>Recent email activity</h3>
    <?php if(!$recentEmails): ?><p class="muted">No email activity yet. Configure SMTP to send notifications.</p><?php else: ?>
    <div class="table-wrap"><table class="data"><thead><tr><th>Event</th><th>Recipient</th><th>Subject</th><th>Status</th><th>When</th></tr></thead><tbody>
    <?php foreach($recentEmails as $m): ?><tr><td><?= e($m['event']) ?></td><td class="muted" style="font-size:12.5px"><?= e(truncate($m['recipient'],40)) ?></td><td><?= e(truncate((string)$m['subject'],50)) ?></td><td><span class="status status-<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td><td class="muted" style="font-size:12.5px"><?= e(human_date($m['created_at'],'M j, H:i')) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</div>

<?php require __DIR__.'/includes/footer.php'; ?>
