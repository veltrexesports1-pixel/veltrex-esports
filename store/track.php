<?php
/** VELTREX STORE — order tracking. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';

$base=vtx_base_path();
$num=trim((string)($_GET['order'] ?? $_POST['order_number'] ?? ''));
$num=preg_replace('/[^A-Za-z0-9\-]/','',$num);
$email=trim((string)($_POST['email'] ?? ''));

$order=null;$items=[];
if($num!==''){
    try{
        $order=VeltrexDatabase::fetch("SELECT * FROM orders WHERE order_number=? LIMIT 1",[$num]);
        // require email match if provided (privacy); if email field submitted require match
        if($order && $email!=='' && strcasecmp($email,(string)$order['email'])!==0){ $order=null; $notMatch=true; }
        if($order){$items=VeltrexDatabase::fetchAll("SELECT * FROM order_items WHERE order_id=?",[$order['id']]);}
    }catch(Throwable $e){$order=null;}
}

$statuses=['Pending','Confirmed','Processing','Shipped','Delivered'];
$currentIdx=$order ? array_search($order['status'],$statuses,true) : false;
$cancelled=$order && $order['status']==='Cancelled';
$currency=$order['currency'] ?? 'USD';

$page_title='Order tracking';$page_description='Track your VeltRex order.';$page_nav='store';$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Store</span><h1>Order <span class="text-gradient">Tracking</span></h1></section>
<section class="section section-sm"><div class="container" style="max-width:820px">
    <form method="post" class="card reveal" style="margin-bottom:24px">
        <div class="form-grid">
            <div class="field"><label for="tr-num">Order number <span class="req">*</span></label><input id="tr-num" type="text" name="order_number" value="<?= e($num) ?>" required placeholder="VTX-…"></div>
            <div class="field"><label for="tr-email">Email (to verify)</label><input id="tr-email" type="email" name="email" value="<?= e($email) ?>"></div>
        </div>
        <button type="submit" class="btn btn-primary btn-sm mt-3">Track order</button>
    </form>

    <?php if($num!=='' && !$order): ?><div class="flash flash-error">No order found for that number<?= $email?' and email':'' ?>. Check the details and try again.</div><?php endif; ?>

    <?php if($order): ?>
    <div class="card reveal">
        <div class="panel-head"><h2 class="mt-0">Order <?= e($order['order_number']) ?></h2><span class="status status-<?= e(strtolower($order['status'])) ?>"><?= e($order['status']) ?></span></div>
        <p class="muted" style="font-size:13px"><?= e(human_date($order['created_at'],'M j, Y H:i')) ?> · <?= e($order['payment_method']) ?></p>
        <?php if($order['tracking_number']): ?><p>Tracking number: <strong><?= e($order['tracking_number']) ?></strong></p><?php endif; ?>

        <?php if(!$cancelled): ?>
        <div class="tracking-steps">
            <?php foreach($statuses as $i=>$s): $done=$currentIdx!==false && $i<=$currentIdx;$cur=$currentIdx===$i; ?>
            <div class="step <?= $done?'done':'' ?> <?= $cur?'current':'' ?>"><?= e($s) ?></div>
            <?php endforeach; ?>
        </div>
        <?php else: ?><div class="flash flash-error">This order was cancelled.</div><?php endif; ?>

        <div class="table-wrap"><table class="data"><thead><tr><th>Product</th><th>Size/Color</th><th>Qty</th><th>Price</th></tr></thead><tbody>
            <?php foreach($items as $it): ?><tr><td><?= e($it['product_name']) ?></td><td class="muted"><?= e($it['size'] ?? '') ?> <?= e($it['color'] ?? '') ?></td><td><?= (int)$it['quantity'] ?></td><td><?= e(format_money((float)$it['total_price'],$currency)) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <div class="summary-row total"><span>Total</span><span><?= e(format_money((float)$order['total'],$currency)) ?></span></div>
    </div>
    <?php endif; ?>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
