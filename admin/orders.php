<?php
/** VELTREX ADMIN — Orders management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

admin_require('orders.view');
$base=vtx_base_path();
$statuses=['Pending','Confirmed','Processing','Shipped','Delivered','Cancelled'];
$paymentStatuses=['Unpaid','Paid','Partially Paid','Refunded','Failed'];

// status change + notes + tracking
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php';csrf_verify();
    admin_require('orders.update');
    $id=(int)($_POST['id'] ?? 0);
    $action=(string)($_POST['_action'] ?? '');
    $order=null;try{$order=VeltrexDatabase::fetch('SELECT * FROM orders WHERE id=?',[$id]);}catch(Throwable $e){}
    if($order){
        if($action==='set_status'){
            $status=(string)($_POST['status'] ?? '');
            if(in_array($status,$statuses,true)){
                $prev=$order['status'];
                VeltrexDatabase::query('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?',[$status,$id]);
                admin_audit(admin_id(),'order.status','orders',$id,$status);
                // restock inventory when cancelling a non-cancelled order
                if($status==='Cancelled' && $prev!=='Cancelled'){
                    try{
                        foreach(VeltrexDatabase::fetchAll('SELECT * FROM order_items WHERE order_id=?',[$id]) as $it){
                            if(!empty($it['product_id'])){
                                VeltrexDatabase::query('UPDATE products SET stock_quantity=stock_quantity+? WHERE id=?',[(int)$it['quantity'],(int)$it['product_id']]);
                                VeltrexDatabase::query("UPDATE products SET status='active' WHERE id=? AND status='out_of_stock'",[(int)$it['product_id']]);
                                if(($it['size'] ?? '')!==''){VeltrexDatabase::query('UPDATE product_sizes SET stock=stock+? WHERE product_id=? AND size=?',[(int)$it['quantity'],(int)$it['product_id'],$it['size']]);}
                                if(($it['color'] ?? '')!==''){VeltrexDatabase::query('UPDATE product_colors SET stock=stock+? WHERE product_id=? AND color=?',[(int)$it['quantity'],(int)$it['product_id'],$it['color']]);}
                            }
                        }
                    }catch(Throwable $e){error_log('[VELTREX restock] '.$e->getMessage());}
                }
                // notify customer + admin
                $fresh=VeltrexDatabase::fetch('SELECT * FROM orders WHERE id=?',[$id]);
                notify_order_status($fresh,$status);
                flash('success','Order status updated; customer notified.');
            }
        } elseif($action==='set_payment_status'){
            // Payment status updates require explicit orders.update permission (already checked above)
            $paymentStatus=(string)($_POST['payment_status'] ?? '');
            if(in_array($paymentStatus,$paymentStatuses,true)){
                VeltrexDatabase::query('UPDATE orders SET payment_status=?, updated_at=NOW() WHERE id=?',[$paymentStatus,$id]);
                admin_audit(admin_id(),'order.payment_status','orders',$id,$paymentStatus);
                flash('success','Payment status updated.');
            }
        } elseif($action==='set_tracking'){
            VeltrexDatabase::query('UPDATE orders SET tracking_number=?, updated_at=NOW() WHERE id=?',[trim((string)($_POST['tracking_number'] ?? '')) ?: null,$id]);
            flash('success','Tracking number saved.');
        } elseif($action==='set_admin_notes'){
            VeltrexDatabase::query('UPDATE orders SET admin_notes=?, updated_at=NOW() WHERE id=?',[mb_substr((string)($_POST['admin_notes'] ?? ''),0,4000),$id]);
            flash('success','Notes saved.');
        } elseif($action==='delete'){
            admin_require('orders.delete');
            VeltrexDatabase::query('DELETE FROM orders WHERE id=?',[$id]);admin_audit(admin_id(),'order.delete','orders',$id,null);
            flash('success','Order deleted.');redirect($base.'/admin/orders.php');
        }
    }
    redirect($base.'/admin/orders.php?id='.$id);
}

$status=trim((string)($_GET['status'] ?? ''));$payment=trim((string)($_GET['payment'] ?? ''));$paymentStatus=trim((string)($_GET['payment_status'] ?? ''));$q=trim((string)($_GET['q'] ?? ''));$page=max(1,(int)($_GET['page'] ?? 1));$per=20;$viewId=(int)($_GET['id'] ?? 0);
$where='1=1';$params=[];
if($status!==''&&in_array($status,$statuses,true)){$where.=' AND status=?';$params[]=$status;}
if($payment!==''){$where.=' AND payment_method=?';$params[]=$payment;}
if($paymentStatus!==''&&in_array($paymentStatus,$paymentStatuses,true)){$where.=' AND payment_status=?';$params[]=$paymentStatus;}
if($q!==''){$where.=' AND (order_number LIKE ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like,$like);}
try{$total=VeltrexDatabase::count("SELECT COUNT(*) FROM orders WHERE {$where}",$params);$orders=VeltrexDatabase::fetchAll("SELECT * FROM orders WHERE {$where} ORDER BY created_at DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);}catch(Throwable $e){$total=0;$orders=[];}
$filterQs=http_build_query(array_filter(['status'=>$status,'payment'=>$payment,'payment_status'=>$paymentStatus,'q'=>$q]));
$pg=paginate($total,$per,$page,$base.'/admin/orders.php'.($filterQs?'?'.$filterQs:''));

$view=null;$items=[];
if($viewId){try{$view=VeltrexDatabase::fetch('SELECT * FROM orders WHERE id=?',[$viewId]);if($view)$items=VeltrexDatabase::fetchAll('SELECT * FROM order_items WHERE order_id=?',[$viewId]);}catch(Throwable $e){}}

$adminTitle='Orders';$admin_nav='orders';
require __DIR__.'/includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Orders <span class="muted">(<?= $total ?>)</span></h3></div>
    <form class="admin-toolbar" method="get"><div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Order #, name, email…"></div>
        <select name="status"><option value="">All statuses</option><?php foreach($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select>
        <select name="payment"><option value="">All payment methods</option><option value="Cash on Delivery" <?= $payment==='Cash on Delivery'?'selected':'' ?>>Cash on Delivery</option><option value="Bank Transfer" <?= $payment==='Bank Transfer'?'selected':'' ?>>Bank Transfer</option></select>
        <select name="payment_status"><option value="">All payment statuses</option><?php foreach($paymentStatuses as $ps): ?><option value="<?= e($ps) ?>" <?= $paymentStatus===$ps?'selected':'' ?>><?= e($ps) ?></option><?php endforeach; ?></select>
        <button class="btn btn-ghost btn-sm">Filter</button></form>
    <div class="table-wrap"><table class="data"><thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Payment status</th><th>Status</th><th>When</th><th></th></tr></thead><tbody>
    <?php if(!$orders): ?><tr><td colspan="8"><div class="empty-state">No orders.</div></td></tr><?php endif; ?>
    <?php foreach($orders as $o): ?><tr><td><strong><?= e($o['order_number']) ?></strong><div class="muted" style="font-size:11px">#<?= (int)$o['id'] ?></div></td><td><?= e($o['full_name']) ?><div class="muted" style="font-size:12px"><?= e($o['email']) ?></div></td><td><?= e(format_money((float)$o['total'],$o['currency'])) ?></td><td><?= e($o['payment_method']) ?></td><td><span class="status status-<?= e(strtolower(str_replace(' ','-',(string)($o['payment_status'] ?? 'Unpaid')))) ?>"><?= e($o['payment_status'] ?? 'Unpaid') ?></span></td><td><span class="status status-<?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span></td><td class="muted" style="font-size:12.5px"><?= e(human_date($o['created_at'],'M j, Y')) ?></td><td><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/orders.php?id=<?= (int)$o['id'] ?>">View</a> <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/orders.php?id=<?= (int)$o['id'] ?>">Open</a></td></tr><?php endforeach; ?>
    </tbody></table></div><?= render_pagination($pg) ?>
</div>

<?php if($view): $currency=$view['currency'];
    $orderEvents=[];try{$orderEvents=VeltrexDatabase::fetchAll("SELECT * FROM admin_audit_log WHERE entity='orders' AND entity_id=? ORDER BY created_at DESC LIMIT 50",[(int)$view['id']]);}catch(Throwable $e){}
    $viewPaymentStatus=(string)($view['payment_status'] ?? 'Unpaid'); ?>
<div class="panel reveal" id="order-detail">
    <div class="panel-head">
        <h3 class="mt-0">Order <?= e($view['order_number']) ?> <span class="muted" style="font-size:12px">(#<?= (int)$view['id'] ?>)</span></h3>
        <div class="flex gap-2 items-center"><span class="status status-<?= e(strtolower($view['status'])) ?>"><?= e($view['status']) ?></span><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/orders.php">Close</a></div>
    </div>

    <div class="grid grid-2" style="margin-bottom:14px">
        <div class="muted" style="font-size:13.5px">
            <div><strong style="color:#fff">Order ID:</strong> <?= (int)$view['id'] ?> · <?= e($view['order_number']) ?></div>
            <div><strong style="color:#fff">Date:</strong> <?= e(human_date($view['created_at'],'M j, Y H:i')) ?></div>
            <div><strong style="color:#fff">Last update:</strong> <?= e(human_date($view['updated_at'] ?? $view['created_at'],'M j, Y H:i')) ?></div>
        </div>
        <div class="muted" style="font-size:13.5px">
            <div><strong style="color:#fff">Payment method:</strong> <?= e($view['payment_method']) ?></div>
            <div><strong style="color:#fff">Payment status:</strong> <span class="status status-<?= e(strtolower(str_replace(' ','-',$viewPaymentStatus))) ?>"><?= e($viewPaymentStatus) ?></span></div>
            <div><strong style="color:#fff">Order status:</strong> <?= e($view['status']) ?></div>
        </div>
    </div>

    <div class="grid grid-2"><div>
        <h4>Customer</h4>
        <p class="muted" style="font-size:14px">
            <?= e($view['full_name']) ?><br><?= e($view['email']) ?><br><?= e($view['phone'] ?: '') ?></p>
        <h4>Delivery address</h4>
        <p class="muted" style="font-size:14px">
            <?= e($view['address'] ?? '') ?><br><?= e($view['city'] ?? '') ?> <?= e($view['postal_code'] ?? '') ?><br><?= e($view['country'] ?: '') ?></p>
        <?php if(!empty($view['notes'])): ?><h4>Customer notes</h4><p class="muted" style="font-size:14px;white-space:pre-line"><?= e($view['notes']) ?></p><?php endif; ?>

        <h4>Items</h4>
        <div class="table-wrap"><table class="data"><thead><tr><th></th><th>Product</th><th>Size/Color</th><th>Qty</th><th>Unit</th><th>Price</th></tr></thead><tbody>
        <?php if(!$items): ?><tr><td colspan="6" class="muted">No items.</td></tr><?php endif; ?>
        <?php foreach($items as $it): ?><tr>
            <td><img class="thumb" src="<?= e(order_item_image_url($it)) ?>" alt="" loading="lazy" width="40" height="40"></td>
            <td><?= e($it['product_name'] ?? '') ?><?= !empty($it['product_sku'])?'<div class="muted" style="font-size:11px">SKU '.e($it['product_sku']).'</div>':'' ?></td>
            <td class="muted"><?= e($it['size'] ?? '') ?><?= (($it['size']??'')&&($it['color']??''))?' · ':'' ?><?= e($it['color'] ?? '') ?></td>
            <td><?= (int)($it['quantity'] ?? 0) ?></td>
            <td><?= e(format_money((float)($it['unit_price'] ?? 0),$currency)) ?></td>
            <td><?= e(format_money((float)($it['total_price'] ?? 0),$currency)) ?></td>
        </tr><?php endforeach; ?></tbody></table></div>
        <div class="summary-row"><span>Subtotal</span><span><?= e(format_money((float)$view['subtotal'],$currency)) ?></span></div>
        <div class="summary-row"><span>Shipping</span><span><?= e(format_money((float)$view['shipping'],$currency)) ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= e(format_money((float)$view['total'],$currency)) ?></span></div>
    </div><div>
        <form method="post" class="card" style="background:var(--vtx-bg-2);margin-bottom:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status">
            <div class="field"><label>Order status</label><select name="status"><?php foreach($statuses as $s): ?><option value="<?= e($s) ?>" <?= $view['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-primary btn-sm" type="submit">Update order status</button><p class="hint" style="margin-top:6px">Notifies the customer by email.</p></form>
        <form method="post" class="card" style="background:var(--vtx-bg-2);margin-bottom:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_payment_status">
            <div class="field"><label>Payment status</label><select name="payment_status"><?php foreach($paymentStatuses as $ps): ?><option value="<?= e($ps) ?>" <?= $viewPaymentStatus===$ps?'selected':'' ?>><?= e($ps) ?></option><?php endforeach; ?></select></div>
            <button class="btn btn-ghost btn-sm" type="submit">Update payment status</button><p class="hint" style="margin-top:6px">Authorized administrators only (orders.update).</p></form>
        <form method="post" class="card" style="background:var(--vtx-bg-2);margin-bottom:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_tracking">
            <div class="field"><label>Tracking number</label><input type="text" name="tracking_number" value="<?= e($view['tracking_number'] ?? '') ?>"></div><button class="btn btn-ghost btn-sm">Save</button></form>
        <form method="post" class="card" style="background:var(--vtx-bg-2);margin-bottom:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_admin_notes">
            <div class="field"><label>Admin notes</label><textarea name="admin_notes" rows="3"><?= e($view['admin_notes'] ?? '') ?></textarea></div><button class="btn btn-ghost btn-sm">Save</button></form>
        <form method="post" onsubmit="return confirm('Delete this order permanently?')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="delete"><button class="btn btn-danger btn-sm">Delete order</button></form>
    </div></div>

    <h4 class="mt-4">Order history</h4>
    <?php if(!$orderEvents): ?><p class="muted" style="font-size:13px">No recorded changes yet.</p><?php else: ?>
    <div class="notes-list"><?php foreach($orderEvents as $ev): ?><div class="note-item"><strong><?= e($ev['action']) ?></strong><?= $ev['detail']?' · '.e($ev['detail']):'' ?><div class="meta"><?= e(human_date($ev['created_at'],'M j, Y H:i')) ?></div></div><?php endforeach; ?></div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
