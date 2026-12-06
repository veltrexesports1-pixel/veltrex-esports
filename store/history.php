<?php
/** VELTREX STORE — order history (lookup by email + verification order number). */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/session.php';

$base=vtx_base_path();
$email=trim((string)($_POST['email'] ?? $_GET['email'] ?? ''));
$orders=[];$searched=false;

if($email!=='' && filter_var($email,FILTER_VALIDATE_EMAIL)){
    $searched=true;
    try{$orders=VeltrexDatabase::fetchAll("SELECT * FROM orders WHERE email=? ORDER BY created_at DESC LIMIT 50",[$email]);}catch(Throwable $e){$orders=[];}
}

$page_title='Order history';$page_description='Your VeltRex order history.';$page_nav='store';$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Store</span><h1>Order <span class="text-gradient">History</span></h1></section>
<section class="section section-sm"><div class="container" style="max-width:880px">
    <form method="post" class="card reveal" style="margin-bottom:24px">
        <div class="field"><label for="h-email">Enter your email to view order history</label><input id="h-email" type="email" name="email" value="<?= e($email) ?>" required></div>
        <button type="submit" class="btn btn-primary btn-sm mt-3">View orders</button>
    </form>
    <?php if($searched && !$orders): ?><div class="empty-state"><p>No orders found for that email.</p></div><?php endif; ?>
    <?php if($orders): ?>
    <div class="table-wrap reveal"><table class="data"><thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th>Payment</th><th></th></tr></thead><tbody>
        <?php foreach($orders as $o): ?><tr><td><strong><?= e($o['order_number']) ?></strong></td><td><?= e(human_date($o['created_at'],'M j, Y')) ?></td><td><?= e(format_money((float)$o['total'],$o['currency'])) ?></td><td><span class="status status-<?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span></td><td><?= e($o['payment_method']) ?></td><td><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/store/track.php?order=<?= e(urlencode($o['order_number'])) ?>">Track</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php endif; ?>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
