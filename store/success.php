<?php
/** VELTREX STORE — order confirmation. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';

$base=vtx_base_path();
$num=preg_replace('/[^A-Za-z0-9\-]/','',(string)($_GET['order'] ?? ''));
try{$order=VeltrexDatabase::fetch("SELECT * FROM orders WHERE order_number=? LIMIT 1",[$num]);$items=$order?VeltrexDatabase::fetchAll("SELECT * FROM order_items WHERE order_id=?",[$order['id']]):[];}catch(Throwable $e){$order=null;$items=[];}
if(!$order){http_response_code(404);require dirname(__DIR__).'/404.php';exit;}

$currency=$order['currency'] ?? 'USD';
$page_title='Order confirmation';$page_description='Your VeltRex order is confirmed.';$page_nav='store';$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="section"><div class="container" style="max-width:720px">
    <div class="card reveal success-panel" style="text-align:center;margin-bottom:24px">
        <div class="success-icon">✓</div>
        <h1>Order confirmed</h1>
        <p class="lead">Thank you! Your order has been received.</p>
        <div class="card" style="background:var(--vtx-bg-2);margin:18px 0"><p class="muted mb-1" style="font-size:12px;text-transform:uppercase;letter-spacing:.12em">Order number</p><p style="font-size:1.4rem;font-weight:800;color:var(--vtx-neon);margin:0"><?= e($order['order_number']) ?></p></div>
        <p class="muted" style="font-size:13.5px">A confirmation email has been sent to <?= e($order['email']) ?>. Payment method: <strong><?= e($order['payment_method']) ?></strong>.</p>
        <?php if($order['payment_method']==='Bank Transfer'): ?><div class="card" style="background:var(--vtx-bg-2);text-align:left;margin-top:14px"><h3>Bank transfer instructions</h3><?= $order['bank_details'] ? nl2br(e($order['bank_details'])) : '<p class="muted">Our team will share bank details with you by email.</p>' ?></div><?php endif; ?>
    </div>

    <div class="card reveal">
        <h2>Order summary</h2>
        <?php foreach($items as $it): ?><div class="order-line"><div><div style="font-weight:600"><?= e($it['product_name']) ?></div><div class="muted"><?= e($it['size'] ?? '') ?><?= ($it['size']&&$it['color'])?' · ':'' ?><?= e($it['color'] ?? '') ?> · ×<?= (int)$it['quantity'] ?></div></div><div><?= e(format_money((float)$it['total_price'],$currency)) ?></div></div><?php endforeach; ?>
        <div class="summary-row"><span>Subtotal</span><span><?= e(format_money((float)$order['subtotal'],$currency)) ?></span></div>
        <div class="summary-row"><span>Shipping</span><span><?= (float)$order['shipping']>0?e(format_money((float)$order['shipping'],$currency)):'Free' ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= e(format_money((float)$order['total'],$currency)) ?></span></div>
        <p class="muted mt-3" style="font-size:13px">Ship to: <?= e($order['address']) ?>, <?= e($order['city']) ?> <?= e($order['postal_code']) ?><?= $order['country']?', '.e($order['country']):'' ?></p>
    </div>

    <div class="flex gap-2 flex-wrap mt-4" style="justify-content:center">
        <a class="btn btn-primary" href="<?= e($base) ?>/store/track.php?order=<?= e(urlencode($order['order_number'])) ?>">Track order</a>
        <a class="btn btn-ghost" href="<?= e($base) ?>/store/index.php">Continue shopping</a>
        <a class="btn btn-ghost" href="<?= e($base) ?>/store/history.php">Order history</a>
    </div>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
