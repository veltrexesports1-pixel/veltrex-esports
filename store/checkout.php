<?php
/** VELTREX STORE — checkout. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$base=vtx_base_path();
$lines=cart_lines();
if(!$lines){ redirect($base.'/store/cart.php'); }
$shipping=(float)(setting('shipping_fee','0') ?? '0');
$totals=cart_totals($lines,$shipping);
$currency=cart_currency($lines);
$bankDetails=setting('bank_transfer_details','') ?? '';

$page_title='Checkout';$page_description='Checkout your VeltRex Store order.';$page_nav='store';$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Store</span><h1>Checkout</h1></section>
<section class="section section-sm"><div class="container checkout-layout">
    <div class="card reveal">
        <h2>Customer information</h2>
        <?= render_flash() ?>
        <form method="post" action="<?= e($base) ?>/actions/order.php" novalidate>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="co-name">Full name <span class="req">*</span></label><input id="co-name" type="text" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
                <div class="field"><label for="co-email">Email <span class="req">*</span></label><input id="co-email" type="email" name="email" required maxlength="190" value="<?= e(old('email')) ?>"></div>
                <div class="field"><label for="co-phone">Phone <span class="req">*</span></label><input id="co-phone" type="tel" name="phone" required maxlength="50" value="<?= e(old('phone')) ?>"></div>
                <div class="field"><label for="co-city">City <span class="req">*</span></label><input id="co-city" type="text" name="city" required maxlength="120" value="<?= e(old('city')) ?>"></div>
                <div class="field full"><label for="co-address">Address <span class="req">*</span></label><input id="co-address" type="text" name="address" required maxlength="300" value="<?= e(old('address')) ?>"></div>
                <div class="field"><label for="co-postal">Postal code <span class="req">*</span></label><input id="co-postal" type="text" name="postal_code" required maxlength="30" value="<?= e(old('postal_code')) ?>"></div>
                <div class="field"><label for="co-country">Country</label><input id="co-country" type="text" name="country" maxlength="100" value="<?= e(old('country')) ?>"></div>
                <div class="field full"><label for="co-notes">Order notes</label><textarea id="co-notes" name="notes" rows="3" maxlength="1000"><?= e(old('notes')) ?></textarea></div>

                <div class="field full"><label>Payment method <span class="req">*</span></label>
                    <label class="radio"><input type="radio" name="payment_method" value="Cash on Delivery" required checked> Cash on Delivery</label>
                    <label class="radio"><input type="radio" name="payment_method" value="Bank Transfer" required> Bank Transfer</label>
                </div>
            </div>

            <div class="card" id="bank-details" style="background:var(--vtx-bg-2);margin-top:12px;display:none">
                <h3>Bank transfer instructions</h3>
                <?= $bankDetails ? nl2br(e($bankDetails)) : '<p class="muted">Bank details will be provided with your order confirmation. Our administration will contact you.</p>' ?>
            </div>

            <button type="submit" class="btn btn-primary btn-lg btn-block mt-3">Place order</button>
            <p class="muted" style="font-size:12.5px;text-align:center;margin-top:10px">No fake payment gateways. Pay by Cash on Delivery or Bank Transfer.</p>
        </form>
    </div>

    <aside class="card reveal">
        <h3>Your order</h3>
        <?php foreach($lines as $l): ?>
        <div class="order-line"><div><div style="font-weight:600"><?= e($l['name']) ?></div><div class="muted"><?= e($l['size']) ?><?= $l['size']&&$l['color']?' · ':'' ?><?= e($l['color']) ?> · ×<?= (int)$l['quantity'] ?></div></div><div><?= e(format_money($l['total'],$currency)) ?></div></div>
        <?php endforeach; ?>
        <div class="summary-row"><span>Subtotal</span><span><?= e(format_money($totals['subtotal'],$currency)) ?></span></div>
        <div class="summary-row"><span>Shipping</span><span><?= $totals['shipping']>0?e(format_money($totals['shipping'],$currency)):'Free' ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= e(format_money($totals['total'],$currency)) ?></span></div>
    </aside>
</div></section>

<script>
(function(){
    var bank=document.getElementById('bank-details');
    function toggle(){ var r=document.querySelector('input[name="payment_method"][value="Bank Transfer"]'); if(bank) bank.style.display=(r&&r.checked)?'block':'none'; }
    document.querySelectorAll('input[name="payment_method"]').forEach(function(r){ r.addEventListener('change',toggle); });
    toggle();
})();
</script>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
