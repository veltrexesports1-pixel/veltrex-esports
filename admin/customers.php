<?php
/** VELTREX ADMIN — Customer management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('customers.view');
$base=vtx_base_path();

// CRUD via generic engine but customers have no admin form needs beyond edit; provide search + edit notes + delete.
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php';csrf_verify();
    $id=(int)($_POST['id'] ?? 0);$action=(string)($_POST['_action'] ?? '');
    if($action==='create'){
        admin_require('customers.create');
        $emailIn=input_email($_POST,'email');
        if($emailIn===''){flash('error','Valid email required.');redirect($base.'/admin/customers.php?action=create');}
        try{
            VeltrexDatabase::insert('INSERT INTO customers (full_name,email,phone,city,address,postal_code,country,notes,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())',
                [input_string($_POST,'full_name',150),$emailIn,input_string($_POST,'phone',50)?:null,input_string($_POST,'city',120)?:null,input_string($_POST,'address',300)?:null,input_string($_POST,'postal_code',30)?:null,input_string($_POST,'country',100)?:null,input_string($_POST,'notes',4000)?:null]);
            flash('success','Customer created.');
        }catch(Throwable $e){flash('error','Could not create (email may already exist).');}
        redirect($base.'/admin/customers.php');
    }
    if($action==='update'){
        admin_require('customers.update');
        VeltrexDatabase::query('UPDATE customers SET full_name=?,email=?,phone=?,city=?,address=?,postal_code=?,country=?,notes=?,updated_at=NOW() WHERE id=?',
            [input_string($_POST,'full_name',150),input_email($_POST,'email') ?: (string)($_POST['email'] ?? ''),input_string($_POST,'phone',50),input_string($_POST,'city',120),input_string($_POST,'address',300),input_string($_POST,'postal_code',30),input_string($_POST,'country',100),input_string($_POST,'notes',4000),$id]);
        flash('success','Customer updated.');redirect($base.'/admin/customers.php');
    } elseif($action==='delete'){
        admin_require('customers.delete');
        VeltrexDatabase::query('DELETE FROM customers WHERE id=?',[$id]);flash('success','Customer removed.');redirect($base.'/admin/customers.php');
    }
}

$q=trim((string)($_GET['q'] ?? ''));$page=max(1,(int)($_GET['page'] ?? 1));$per=25;
$where='1=1';$params=[];
if($q!==''){$where.=' AND (full_name LIKE ? OR email LIKE ? OR city LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
try{$total=VeltrexDatabase::count("SELECT COUNT(*) FROM customers WHERE {$where}",$params);$customers=VeltrexDatabase::fetchAll("SELECT * FROM customers WHERE {$where} ORDER BY created_at DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);}catch(Throwable $e){$total=0;$customers=[];}
$pg=paginate($total,$per,$page,$base.'/admin/customers.php'.($q?'?q='.urlencode($q):''));

$edit=null;
if(($_GET['action'] ?? '')==='edit'){$editId=(int)($_GET['id'] ?? 0);try{$edit=VeltrexDatabase::fetch('SELECT * FROM customers WHERE id=?',[$editId]);}catch(Throwable $e){}}

// ---- Individual customer profile + orders + contact ----
if(($_GET['action'] ?? '')==='view'){
    $viewId=(int)($_GET['id'] ?? 0);
    try{$customer=VeltrexDatabase::fetch('SELECT * FROM customers WHERE id=?',[$viewId]);}catch(Throwable $e){$customer=null;}
    if(!$customer){flash('error','Customer not found.');redirect($base.'/admin/customers.php');}
    try{$customerOrders=VeltrexDatabase::fetchAll('SELECT * FROM orders WHERE customer_id=? OR email=? ORDER BY created_at DESC LIMIT 50',[$viewId,$customer['email']]);}catch(Throwable $e){$customerOrders=[];}
    $adminTitle='Customer profile';$admin_nav='customers';require __DIR__.'/includes/header.php';?>
    <div class="panel"><div class="panel-head"><h3 class="mt-0"><?= e($customer['full_name']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/customers.php">← Back</a></div>
    <div class="grid grid-2">
        <div>
            <h4>Contact</h4><p class="muted" style="font-size:14px">
                <?= e($customer['email']) ?><br><?= e($customer['phone'] ?? '') ?><br><?= e($customer['address'] ?? '') ?><br><?= e($customer['city'] ?? '') ?> <?= e($customer['postal_code'] ?? '') ?><br><?= e($customer['country'] ?: '') ?></p>
            <h4>Details</h4><p class="muted" style="font-size:13.5px">Customer ID: <?= (int)$customer['id'] ?><br>Orders: <?= (int)$customer['total_orders'] ?><br>Spent: <?= e(format_money((float)$customer['total_spent'])) ?><br>Since: <?= e(human_date($customer['created_at'],'M j, Y')) ?></p>
            <?= !empty($customer['notes']) ? '<h4>Notes</h4><p style="font-size:14px;white-space:pre-line">'.e($customer['notes']).'</p>' : '' ?>
        </div>
        <div><h4>Orders</h4>
            <?php if(!$customerOrders): ?><p class="muted">No orders.</p><?php else: ?><div class="table-wrap"><table class="data"><thead><tr><th>Order</th><th>Total</th><th>Status</th><th>When</th></tr></thead><tbody><?php foreach($customerOrders as $o): ?><tr><td><a href="<?= e($base) ?>/admin/orders.php?id=<?= (int)$o['id'] ?>"><?= e($o['order_number']) ?></a></td><td><?= e(format_money((float)$o['total'],$o['currency'])) ?></td><td><span class="status status-<?= e(strtolower($o['status'])) ?>"><?= e($o['status']) ?></span></td><td class="muted" style="font-size:12px"><?= e(human_date($o['created_at'],'M j, Y')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        </div>
    </div></div>
    <?php require __DIR__.'/includes/footer.php'; return; }

if(($_GET['action'] ?? '')==='create'){
    $adminTitle='Add customer';$admin_nav='customers';require __DIR__.'/includes/header.php';?>
    <div class="panel"><div class="panel-head"><h3 class="mt-0">Add customer</h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/customers.php">← Back</a></div>
    <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="_action" value="create">
        <div class="field"><label>Full name</label><input type="text" name="full_name" required></div><div class="field"><label>Email</label><input type="email" name="email" required></div>
        <div class="field"><label>Phone</label><input type="text" name="phone"></div><div class="field"><label>City</label><input type="text" name="city"></div>
        <div class="field"><label>Address</label><input type="text" name="address"></div><div class="field"><label>Postal code</label><input type="text" name="postal_code"></div>
        <div class="field"><label>Country</label><input type="text" name="country"></div><div class="field full"><label>Notes</label><textarea name="notes" rows="3"></textarea></div>
        <div class="form-actions full"><button class="btn btn-primary btn-sm" type="submit">Create</button></div></form></div>
    <?php require __DIR__.'/includes/footer.php'; return; }

$adminTitle='Customers';$admin_nav='customers';
require __DIR__.'/includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Customers <span class="muted">(<?= $total ?>)</span></h3><a class="btn btn-primary btn-sm" href="<?= e($base) ?>/admin/customers.php?action=create">+ Add customer</a></div>
    <form class="admin-toolbar" method="get"><div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, city…"></div><button class="btn btn-ghost btn-sm">Filter</button></form>
    <div class="table-wrap"><table class="data"><thead><tr><th>Name</th><th>Email</th><th>City</th><th>Orders</th><th>Spent</th><th></th></tr></thead><tbody>
    <?php if(!$customers): ?><tr><td colspan="6"><div class="empty-state">No customers yet.</div></td></tr><?php endif; ?>
    <?php foreach($customers as $c): ?><tr><td><?= e($c['full_name']) ?></td><td class="muted" style="font-size:12.5px"><?= e($c['email']) ?></td><td><?= e($c['city'] ?? '') ?></td><td><?= (int)$c['total_orders'] ?></td><td><?= e(format_money((float)$c['total_spent'])) ?></td><td><div class="actions">
        <a class="btn-xs" href="<?= e($base) ?>/admin/customers.php?action=view&id=<?= (int)$c['id'] ?>">View</a>
        <a class="btn-xs" href="<?= e($base) ?>/admin/customers.php?action=edit&id=<?= (int)$c['id'] ?>">Edit</a>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>"><button class="btn-xs" data-confirm="Remove customer?">Delete</button></form></div></td></tr><?php endforeach; ?>
    </tbody></table></div><?= render_pagination($pg) ?>
</div>

<?php if($edit): ?>
<div class="panel reveal"><div class="panel-head"><h3 class="mt-0">Edit customer</h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/customers.php">Close</a></div>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="_action" value="update"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
    <div class="field"><label>Full name</label><input type="text" name="full_name" value="<?= e($edit['full_name']) ?>" required></div>
    <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($edit['email']) ?>" required></div>
    <div class="field"><label>Phone</label><input type="text" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
    <div class="field"><label>City</label><input type="text" name="city" value="<?= e($edit['city'] ?? '') ?>"></div>
    <div class="field"><label>Address</label><input type="text" name="address" value="<?= e($edit['address'] ?? '') ?>"></div>
    <div class="field"><label>Postal code</label><input type="text" name="postal_code" value="<?= e($edit['postal_code'] ?? '') ?>"></div>
    <div class="field"><label>Country</label><input type="text" name="country" value="<?= e($edit['country'] ?? '') ?>"></div>
    <div class="field full"><label>Notes</label><textarea name="notes" rows="3"><?= e($edit['notes'] ?? '') ?></textarea></div>
    <div class="form-actions full"><button class="btn btn-primary btn-sm" type="submit">Save</button></div>
</form></div>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
