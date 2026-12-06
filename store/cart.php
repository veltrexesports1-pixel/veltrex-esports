<?php
/** VELTREX STORE — shopping cart. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$base=vtx_base_path();

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    $action=(string)($_POST['_action'] ?? '');
    if($action==='update'){
        foreach(($_POST['qty'] ?? []) as $key=>$val){ cart_update((string)$key,(int)$val); }
    } elseif($action==='remove'){
        cart_remove((string)($_POST['key'] ?? ''));
    } elseif($action==='clear'){
        cart_clear();
    } elseif($action==='add_to_cart'){
        cart_add((int)($_POST['product_id'] ?? 0),trim((string)($_POST['size'] ?? '')),trim((string)($_POST['color'] ?? '')),max(1,(int)($_POST['quantity'] ?? 1)));
    }
    redirect($base.'/store/cart.php');
}

$lines=cart_lines();
$shipping=(float)(setting('shipping_fee','0') ?? '0');
$totals=cart_totals($lines,$shipping);
$currency=cart_currency($lines);

$page_title='Cart';$page_description='Your VeltRex Store shopping cart.';$page_nav='store';$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Store</span><h1>Shopping <span class="text-gradient">Cart</span></h1></section>
<section class="section section-sm"><div class="container">
<?= render_flash() ?>
<?php if(!$lines): ?>
    <div class="empty-state"><div class="big">🛒</div><h3>Your cart is empty</h3><p>Browse official VeltRex merchandise.</p><a class="btn btn-primary" href="<?= e($base) ?>/store/index.php">Shop now</a></div>
<?php else: ?>
<div class="cart-layout">
    <div>
        <form method="post">
            <?= csrf_field() ?><input type="hidden" name="_action" value="update">
            <div class="table-wrap"><table class="data cart-table"><thead><tr><th>Product</th><th>Details</th><th>Qty</th><th>Price</th><th></th></tr></thead><tbody>
            <?php foreach($lines as $l): ?>
            <tr>
                <td><div class="flex gap-2 items-center"><img class="cart-item-img" src="<?= e($l['image']) ?>" alt=""><div><a href="<?= e($base) ?>/store/product.php?slug=<?= e(urlencode($l['slug'])) ?>" style="color:inherit;font-weight:600"><?= e($l['name']) ?></a><?php if($l['sku']): ?><div class="muted" style="font-size:12px"><?= e($l['sku']) ?></div><?php endif; ?></div></div></td>
                <td class="muted"><?= e($l['size']) ?><?= $l['size']&&$l['color']?' · ':'' ?><?= e($l['color']) ?></td>
                <td><div class="qty" data-qty data-qty-max="99"><button type="button" data-qty-dec aria-label="Decrease">−</button><input type="number" name="qty[<?= e($l['key']) ?>]" value="<?= (int)$l['quantity'] ?>" min="0" aria-label="Quantity"><button type="button" data-qty-inc aria-label="Increase">+</button></div></td>
                <td><?= e(format_money($l['total'],$currency)) ?><div class="muted" style="font-size:12px"><?= e(format_money($l['unit_price'],$currency)) ?> each</div></td>
                <td></td>
            </tr>
            <?php endforeach; ?>
            </tbody></table></div>
            <div class="flex gap-2 flex-wrap mt-3">
                <button type="submit" class="btn btn-ghost btn-sm">Update quantities</button>
            </div>
        </form>
        <?php /* Remove buttons are separate forms (no nested forms) */ ?>
        <div class="mt-3 flex gap-2 flex-wrap">
            <?php foreach($lines as $l): ?>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="_action" value="remove"><input type="hidden" name="key" value="<?= e($l['key']) ?>"><button class="btn btn-ghost btn-sm" type="submit">Remove <?= e(truncate($l['name'],24)) ?></button></form>
            <?php endforeach; ?>
            <form method="post" style="display:inline" data-confirm="Clear the entire cart?"><?= csrf_field() ?><input type="hidden" name="_action" value="clear"><button class="btn btn-danger btn-sm" type="submit">Clear cart</button></form>
        </div>
    </div>

    <aside class="cart-summary">
        <h3>Order summary</h3>
        <div class="summary-row"><span>Subtotal</span><span><?= e(format_money($totals['subtotal'],$currency)) ?></span></div>
        <div class="summary-row"><span>Shipping</span><span><?= $totals['shipping']>0 ? e(format_money($totals['shipping'],$currency)) : 'Free' ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= e(format_money($totals['total'],$currency)) ?></span></div>
        <a class="btn btn-primary btn-block mt-3" href="<?= e($base) ?>/store/checkout.php">Proceed to checkout</a>
        <a class="btn btn-ghost btn-block mt-2" href="<?= e($base) ?>/store/index.php">Continue shopping</a>
    </aside>
</div>
<?php endif; ?>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
