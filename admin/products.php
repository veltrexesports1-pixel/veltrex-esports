<?php
/** VELTREX ADMIN — Store products: CRUD + images + sizes + colors + inventory. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/uploads.php';

admin_require('store.view');
$base=vtx_base_path();
$currency=setting('currency','USD') ?? 'USD';

$categories=[];try{$categories=VeltrexDatabase::fetchAll("SELECT id,name FROM categories ORDER BY name");}catch(Throwable $e){}

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php';csrf_verify();
    $action=(string)($_POST['_action'] ?? '');$id=(int)($_POST['id'] ?? 0);
    $maxBytes=(int)vtx_config('security.max_upload_bytes',10*1024*1024);

    if($action==='save'){
        $isEdit=$id>0; admin_require($isEdit?'store.update':'store.create');
        $name=input_string($_POST,'name',200);
        if($name===''){flash('error','Product name is required.');redirect($base.'/admin/products.php'.($isEdit?'?action=edit&id='.$id:'?action=create'));}
        $slug=unique_slug('products','slug', input_string($_POST,'slug',240) ?: slugify($name), $id ?: null);
        $data=[
            'category_id'=>((int)($_POST['category_id'] ?? 0)) ?: null,
            'name'=>$name,'slug'=>$slug,
            'short_description'=>input_string($_POST,'short_description',500) ?: null,
            'description'=>input_string($_POST,'description',10000) ?: null,
            'sku'=>input_string($_POST,'sku',100) ?: null,
            'price'=>(float)($_POST['price'] ?? 0),
            'discount_price'=>(isset($_POST['discount_price'])&&$_POST['discount_price']!=='')?(float)$_POST['discount_price']:null,
            'stock_quantity'=>max(0,(int)($_POST['stock_quantity'] ?? 0)),
            'status'=>in_array(($_POST['status'] ?? 'draft'),['active','draft','out_of_stock','archived'],true)?$_POST['status']:'draft',
            'is_featured'=>!empty($_POST['is_featured'])?1:0,
            'currency'=>$currency,
        ];
        try{
            if($isEdit){
                $set=[];$params=[];foreach($data as $k=>$v){$set[]="`$k`=?";$params[]=$v;}$params[]=$id;
                VeltrexDatabase::query('UPDATE products SET '.implode(',',$set).',updated_at=NOW() WHERE id=?',$params);
            } else {
                $cols=implode(',',array_keys($data));$place=implode(',',array_fill(0,count($data),'?'));
                $id=(int)VeltrexDatabase::insert("INSERT INTO products ({$cols},created_at,updated_at) VALUES ({$place},NOW(),NOW())",array_values($data));
            }
            // sizes (replace)
            VeltrexDatabase::query('DELETE FROM product_sizes WHERE product_id=?',[$id]);
            $sizesRaw=trim((string)($_POST['sizes'] ?? ''));
            if($sizesRaw!==''){foreach(preg_split('/\r?\n|,/',$sizesRaw) as $line){$line=trim($line);if($line==='')continue;$parts=array_map('trim',explode(':',$line));$size=$parts[0];$stock=isset($parts[1])?max(0,(int)$parts[1]):0;VeltrexDatabase::insert('INSERT INTO product_sizes (product_id,size,stock) VALUES (?,?,?)',[$id,$size,$stock]);}}
            // colors (replace)
            VeltrexDatabase::query('DELETE FROM product_colors WHERE product_id=?',[$id]);
            $colorsRaw=trim((string)($_POST['colors'] ?? ''));
            if($colorsRaw!==''){foreach(preg_split('/\r?\n|,/',$colorsRaw) as $line){$line=trim($line);if($line==='')continue;$parts=array_map('trim',explode(':',$line));$color=$parts[0];$code=$parts[1] ?? null;VeltrexDatabase::insert('INSERT INTO product_colors (product_id,color,color_code) VALUES (?,?,?)',[$id,$color,$code]);}}
            // images uploads
            if(!empty($_FILES['images']['name'][0])){
                $count=count($_FILES['images']['name']);
                for($i=0;$i<$count;$i++){
                    $f=['name'=>$_FILES['images']['name'][$i],'type'=>$_FILES['images']['type'][$i],'tmp_name'=>$_FILES['images']['tmp_name'][$i],'error'=>$_FILES['images']['error'][$i],'size'=>$_FILES['images']['size'][$i]];
                    if(($f['error'] ?? UPLOAD_ERR_NO_FILE)===UPLOAD_ERR_NO_FILE)continue;
                    $kind=$_POST['image_kind'][$i] ?? 'gallery';
                    $kind=in_array($kind,['front','back','gallery'],true)?$kind:'gallery';
                    $r=vtx_handle_upload($f,VTX_ROOT.'/uploads/products',VTX_IMAGE_MIMES,$maxBytes,'uploads/products');
                    if($r->ok&&$r->relative){VeltrexDatabase::insert('INSERT INTO product_images (product_id,image,alt,kind,sort_order) VALUES (?,?,?,?,?)',[$id,$r->relative,$name,$kind,$i]);}
                    elseif(!$r->ok&&$r->message!=='No file uploaded.'){flash('error','Image: '.$r->message);}
                }
            }
            flash('success',$isEdit?'Product updated.':'Product created.');
        }catch(Throwable $e){error_log('[VELTREX products] '.$e->getMessage());flash('error','Could not save product. '.(vtx_config('app.debug')?$e->getMessage():''));}
        redirect($base.'/admin/products.php');
    }
    if($action==='delete_image'){
        admin_require('store.update');
        $imgId=(int)($_POST['image_id'] ?? 0);
        $path=VeltrexDatabase::scalar('SELECT image FROM product_images WHERE id=?',[$imgId]);
        VeltrexDatabase::query('DELETE FROM product_images WHERE id=?',[$imgId]);vtx_delete_upload(is_string($path)?$path:null);
        flash('success','Image removed.');redirect($base.'/admin/products.php?action=edit&id='.(int)($_POST['id'] ?? 0));
    }
    if($action==='delete'){
        admin_require('store.delete');
        // remove images
        try{foreach(VeltrexDatabase::fetchAll('SELECT image FROM product_images WHERE product_id=?',[$id]) as $im){vtx_delete_upload($im['image']);}}catch(Throwable $e){}
        VeltrexDatabase::query('DELETE FROM products WHERE id=?',[$id]);admin_audit(admin_id(),'product.delete','products',$id,null);
        flash('success','Product deleted.');redirect($base.'/admin/products.php');
    }
}

$mode=($_GET['action'] ?? 'list');
$edit=null;$images=[];$sizes=[];$colors=[];
if($mode==='edit'){$eid=(int)($_GET['id'] ?? 0);try{$edit=VeltrexDatabase::fetch('SELECT * FROM products WHERE id=?',[$eid]);if($edit){$images=VeltrexDatabase::fetchAll('SELECT * FROM product_images WHERE product_id=? ORDER BY kind,sort_order',[$eid]);$sizes=VeltrexDatabase::fetchAll('SELECT * FROM product_sizes WHERE product_id=? ORDER BY sort_order',[$eid]);$colors=VeltrexDatabase::fetchAll('SELECT * FROM product_colors WHERE product_id=?',[$eid]);}}catch(Throwable $e){}}
// ---- Individual product detail ----
if($mode==='view'){
    $vid=(int)($_GET['id'] ?? 0);
    try{$p=VeltrexDatabase::fetch("SELECT p.*,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?",[$vid]);}catch(Throwable $e){$p=null;}
    if(!$p){flash('error','Product not found.');redirect($base.'/admin/products.php');}
    try{$pImages=VeltrexDatabase::fetchAll('SELECT * FROM product_images WHERE product_id=? ORDER BY kind,sort_order',[$vid]);}catch(Throwable $e){$pImages=[];}
    try{$pSizes=VeltrexDatabase::fetchAll('SELECT * FROM product_sizes WHERE product_id=? ORDER BY sort_order',[$vid]);}catch(Throwable $e){$pSizes=[];}
    try{$pColors=VeltrexDatabase::fetchAll('SELECT * FROM product_colors WHERE product_id=? ORDER BY sort_order',[$vid]);}catch(Throwable $e){$pColors=[];}
    try{$pInv=VeltrexDatabase::fetchAll('SELECT * FROM inventory WHERE product_id=?',[$vid]);}catch(Throwable $e){$pInv=[];}
    $adminTitle='Product detail';$admin_nav='products';require __DIR__.'/includes/header.php';?>
    <div class="panel"><div class="panel-head"><h3 class="mt-0"><?= e($p['name']) ?></h3><div class="actions"><a class="btn btn-primary btn-sm" href="<?= e($base) ?>/admin/products.php?action=edit&id=<?= (int)$p['id'] ?>">Edit</a><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/products.php">← Back</a></div></div>
    <div class="grid grid-2"><div>
        <p class="muted" style="font-size:13.5px">ID <?= (int)$p['id'] ?> · SKU <?= e($p['sku'] ?? '') ?><br>Category: <?= e($p['category_name'] ?? '—') ?><br>Status: <span class="status"><?= e($p['status']) ?></span><br>Featured: <?= $p['is_featured']?'Yes':'No' ?></p>
        <p style="font-size:14px"><?= nl2br(e($p['description'] ?? '')) ?></p>
    </div><div>
        <div class="summary-row"><span>Price</span><span><?= e(format_money((float)$p['price'],$p['currency'])) ?></span></div>
        <?php if($p['discount_price']): ?><div class="summary-row"><span>Discount</span><span><?= e(format_money((float)$p['discount_price'],$p['currency'])) ?></span></div><?php endif; ?>
        <div class="summary-row total"><span>Stock</span><span><?= (int)$p['stock_quantity'] ?></span></div>
    </div></div>
    <h4 class="mt-4">Images</h4><div class="flex flex-wrap gap-2"><?php if(!$pImages): ?><p class="muted">No images.</p><?php endif; ?><?php foreach($pImages as $im): ?><div style="text-align:center"><img class="thumb" style="width:90px;height:90px" src="<?= e(upload_url($im['image'])) ?>" alt=""><div class="muted" style="font-size:11px"><?= e($im['kind']) ?></div></div><?php endforeach; ?></div>
    <h4 class="mt-4">Sizes</h4><?php if(!$pSizes): ?><p class="muted">No sizes.</p><?php else: ?><div class="table-wrap"><table class="data"><thead><tr><th>Size</th><th>Stock</th></tr></thead><tbody><?php foreach($pSizes as $sz): ?><tr><td><?= e($sz['size']) ?></td><td><?= (int)$sz['stock'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    <h4 class="mt-4">Colors</h4><?php if(!$pColors): ?><p class="muted">No colors.</p><?php else: ?><div class="flex gap-2 flex-wrap"><?php foreach($pColors as $cl): ?><span class="badge"><span class="color-swatch" style="background:<?= e($cl['color_code'] ?: '#888') ?>"></span> <?= e($cl['color']) ?> (<?= (int)$cl['stock'] ?>)</span><?php endforeach; ?></div><?php endif; ?>
    <h4 class="mt-4">Inventory ledger</h4><?php if(!$pInv): ?><p class="muted">No ledger entries.</p><?php else: ?><div class="table-wrap"><table class="data"><thead><tr><th>Size</th><th>Color</th><th>Qty</th></tr></thead><tbody><?php foreach($pInv as $iv): ?><tr><td><?= e($iv['size'] ?? '') ?></td><td><?= e($iv['color'] ?? '') ?></td><td><?= (int)$iv['quantity'] ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </div>
    <?php require __DIR__.'/includes/footer.php';return; }

if($mode==='create'||$mode==='edit'){$adminTitle=$mode==='edit'?'Edit product':'Add product';$admin_nav='products';require __DIR__.'/includes/header.php';?>
<div class="panel"><div class="panel-head"><h3 class="mt-0"><?= e($adminTitle) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/products.php">← Back</a></div>
<form method="post" enctype="multipart/form-data" class="admin-form"><?= csrf_field() ?><input type="hidden" name="_action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
<div class="form-grid">
    <div class="field full"><label>Product name <span class="req">*</span></label><input type="text" name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
    <div class="field"><label>Slug</label><input type="text" name="slug" value="<?= e($edit['slug'] ?? '') ?>"></div>
    <div class="field"><label>SKU</label><input type="text" name="sku" value="<?= e($edit['sku'] ?? '') ?>"></div>
    <div class="field"><label>Category</label><select name="category_id"><option value="0">—</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)($edit['category_id'] ?? 0)===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field full"><label>Short description</label><input type="text" name="short_description" maxlength="500" value="<?= e($edit['short_description'] ?? '') ?>"></div>
    <div class="field full"><label>Description</label><textarea name="description" rows="4"><?= e($edit['description'] ?? '') ?></textarea></div>
    <div class="field"><label>Price (<?= e($currency) ?>)</label><input type="number" step="0.01" min="0" name="price" value="<?= e((string)($edit['price'] ?? '0')) ?>"></div>
    <div class="field"><label>Discount price</label><input type="number" step="0.01" min="0" name="discount_price" value="<?= e((string)($edit['discount_price'] ?? '')) ?>"></div>
    <div class="field"><label>Stock quantity</label><input type="number" min="0" name="stock_quantity" value="<?= (int)($edit['stock_quantity'] ?? 0) ?>"></div>
    <div class="field"><label>Status</label><select name="status"><?php foreach(['active','draft','out_of_stock','archived'] as $s): ?><option value="<?= e($s) ?>" <?= ($edit['status'] ?? 'draft')===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <label class="checkbox"><input type="checkbox" name="is_featured" value="1" <?= !empty($edit['is_featured'])?'checked':'' ?>> Featured product</label>
    <div class="field full"><label>Available sizes <span class="hint">One per line or comma; optional ":stock". e.g. <code>S:10, M:8, L:6</code></span></label>
        <textarea name="sizes" rows="3"><?php foreach($sizes as $s): ?><?= e($s['size']) ?>:<?= (int)$s['stock'] ?>
<?php endforeach; ?></textarea></div>
    <div class="field full"><label>Available colors <span class="hint">One per line; optional ":hex". e.g. <code>Black:#000000, Purple:#8B35FF</code></span></label>
        <textarea name="colors" rows="3"><?php foreach($colors as $c): ?><?= e($c['color']) ?><?= $c['color_code']?':'.e($c['color_code']):'' ?>
<?php endforeach; ?></textarea></div>
    <div class="field full"><label>Upload product images</label><input type="file" name="images[]" multiple accept="image/png,image/jpeg,image/webp"><span class="hint">Front/back/gallery. PNG/JPG/WEBP, max 10 MB each. Re-encoded server-side.</span></div>
</div>
<div class="form-actions"><button class="btn btn-primary" type="submit"><?= $mode==='edit'?'Save changes':'Create product' ?></button><a class="btn btn-ghost" href="<?= e($base) ?>/admin/products.php">Cancel</a></div>
</form>

<?php if($mode==='edit' && $images): ?><h3 class="mt-4">Current images</h3><div class="flex flex-wrap gap-2">
<?php foreach($images as $im): ?><div style="text-align:center"><img class="thumb" style="width:90px;height:90px" src="<?= e(upload_url($im['image'])) ?>" alt=""><div class="muted" style="font-size:11px"><?= e($im['kind']) ?></div>
<form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="_action" value="delete_image"><input type="hidden" name="image_id" value="<?= (int)$im['id'] ?>"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><button class="btn-xs" data-confirm="Remove image?">Remove</button></form></div><?php endforeach; ?></div><?php endif; ?>
</div>
<?php require __DIR__.'/includes/footer.php';return; }

// LIST
$q=trim((string)($_GET['q'] ?? ''));$cat=(int)($_GET['category'] ?? 0);$page=max(1,(int)($_GET['page'] ?? 1));$per=20;
$where='1=1';$params=[];
if($q!==''){$where.=' AND (name LIKE ? OR sku LIKE ? OR slug LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
if($cat>0){$where.=' AND category_id=?';$params[]=$cat;}
try{$total=VeltrexDatabase::count("SELECT COUNT(*) FROM products WHERE {$where}",$params);$products=VeltrexDatabase::fetchAll("SELECT p.*,c.name AS category_name,(SELECT image FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.kind='front' DESC,pi.sort_order LIMIT 1) AS image FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE {$where} ORDER BY p.created_at DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);}catch(Throwable $e){$total=0;$products=[];}
$pg=paginate($total,$per,$page,$base.'/admin/products.php'.(http_build_query(array_filter(['q'=>$q,'category'=>$cat])) ? '?'.http_build_query(array_filter(['q'=>$q,'category'=>$cat])) : ''));

$adminTitle='Store Products';$admin_nav='products';require __DIR__.'/includes/header.php';
?>
<div class="panel"><div class="panel-head"><h3 class="mt-0">Products <span class="muted">(<?= $total ?>)</span></h3><a class="btn btn-primary btn-sm" href="<?= e($base) ?>/admin/products.php?action=create">+ Add product</a></div>
<form class="admin-toolbar" method="get"><div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search…"></div><select name="category"><option value="0">All categories</option><?php foreach($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $cat===(int)$c['id']?'selected':'' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><button class="btn btn-ghost btn-sm">Filter</button></form>
<div class="table-wrap"><table class="data"><thead><tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead><tbody>
<?php if(!$products): ?><tr><td colspan="7"><div class="empty-state">No products.</div></td></tr><?php endif; ?>
<?php foreach($products as $p): ?><tr><td><?= $p['image']?'<img class="thumb" src="'.e(upload_url($p['image'])).'" alt="">':'' ?></td><td><?= e($p['name']) ?><div class="muted" style="font-size:11.5px"><?= e($p['sku'] ?? '') ?></div></td><td><?= e($p['category_name'] ?? '') ?></td><td><?= e(format_money((float)$p['price'],$p['currency'])) ?><?= $p['discount_price']?'<div class="muted" style="font-size:11.5px">'.e(format_money((float)$p['discount_price'],$p['currency'])).'</div>':'' ?></td><td><?= (int)$p['stock_quantity'] ?></td><td><span class="status status-<?= e(str_replace('_','-',$p['status'])) ?>"><?= e($p['status']) ?></span><?= $p['is_featured']?' <span class="badge badge-blue">★</span>':'' ?></td>
<td><div class="actions"><a class="btn-xs" href="<?= e($base) ?>/admin/products.php?action=view&id=<?= (int)$p['id'] ?>">View</a><a class="btn-xs" href="<?= e($base) ?>/store/product.php?slug=<?= e(urlencode($p['slug'])) ?>" target="_blank">Public</a><a class="btn-xs" href="<?= e($base) ?>/admin/products.php?action=edit&id=<?= (int)$p['id'] ?>">Edit</a><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn-xs" data-confirm="Delete product permanently?">Delete</button></form></div></td></tr><?php endforeach; ?>
</tbody></table></div><?= render_pagination($pg) ?></div>
<?php require __DIR__.'/includes/footer.php'; ?>
