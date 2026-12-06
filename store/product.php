<?php
/** VELTREX STORE — product detail + add to cart. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/cart.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$base=vtx_base_path();
$slug=trim((string)($_GET['slug'] ?? ''));

// Handle add-to-cart POST on this page too
if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['_action'] ?? '')==='add_to_cart') {
    csrf_verify();
    $pid=(int)($_POST['product_id'] ?? 0);
    $size=trim((string)($_POST['size'] ?? ''));
    $color=trim((string)($_POST['color'] ?? ''));
    $qty=max(1,(int)($_POST['quantity'] ?? 1));
    if (cart_add($pid,$size,$color,$qty)) { flash('success','Added to cart.'); redirect($base.'/store/cart.php'); }
    flash('error','Could not add product to cart.'); redirect($base.'/store/product.php?slug='.urlencode($slug));
}

try{$p=VeltrexDatabase::fetch("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status NOT IN ('archived','draft') LIMIT 1",[$slug]);}catch(Throwable $e){$p=null;}
if(!$p){http_response_code(404);require dirname(__DIR__).'/404.php';exit;}

$images=[];$sizes=[];$colors=[];$currency=$p['currency'] ?? (setting('currency','USD') ?? 'USD');
try{
    $images=VeltrexDatabase::fetchAll("SELECT * FROM product_images WHERE product_id=? ORDER BY kind='front' DESC, sort_order, id",[$p['id']]);
    $sizes=VeltrexDatabase::fetchAll("SELECT * FROM product_sizes WHERE product_id=? ORDER BY sort_order, size",[$p['id']]);
    $colors=VeltrexDatabase::fetchAll("SELECT * FROM product_colors WHERE product_id=? ORDER BY sort_order, color",[$p['id']]);
}catch(Throwable $e){}

if(!$images){$images=[['image'=>'public/logo.png','alt'=>$p['name'],'kind'=>'front','_logo'=>true]];}

$price=(float)$p['price'];$disc=$p['discount_price']!==null?(float)$p['discount_price']:null;$hasDisc=$disc!==null&&$disc>0&&$disc<$price;
$inStock=$p['status']!=='out_of_stock' && $p['stock_quantity']>=1 || count($sizes)>0; // sizes may carry stock
$maxQty=max(1,(int)$p['stock_quantity']);

$page_title=$p['name'];$page_description=truncate((string)($p['short_description'] ?: $p['description'] ?: $p['name']),155);$page_nav='store';
$page_og_image=!empty($images[0]['image']) && !isset($images[0]['_logo']) ? upload_url($images[0]['image']) : logo_url(512);
$page_jsonld=['@context'=>'https://schema.org','@type'=>'Product','name'=>$p['name'],'description'=>truncate((string)$p['description'],300),'sku'=>$p['sku'],'offers'=>['@type'=>'Offer','price'=>$hasDisc?$disc:$price,'priceCurrency'=>$currency,'availability'=>$inStock?'https://schema.org/InStock':'https://schema.org/OutOfStock']];
$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="section section-sm"><div class="container">
    <nav class="breadcrumbs"><a href="<?= e($base) ?>/store/index.php">Store</a><?php if($p['category_name']): ?> › <a href="<?= e($base) ?>/store/index.php?category=<?= e(urlencode($p['category_slug'])) ?>"><?= e($p['category_name']) ?></a><?php endif; ?> › <?= e($p['name']) ?></nav>

    <div class="product-detail reveal" data-gallery>
        <div>
            <?php $first=$images[0]; $firstUrl=!empty($first['_logo']) ? logo_url(256) : upload_url($first['image']); ?>
            <div class="gallery-main"><img data-gallery-main src="<?= e($firstUrl) ?>" alt="<?= e($first['alt'] ?? $p['name']) ?>" class="<?= !empty($first['_logo'])?'is-logo':'' ?>" width="600" height="600"></div>
            <?php if(count($images)>1): ?>
            <div class="gallery-thumbs">
                <?php foreach($images as $img): $u=!empty($img['_logo'])?logo_url(256):upload_url($img['image']); ?>
                <button type="button" data-gallery-thumb="<?= e($u) ?>" class="<?= !empty($img['_logo'])?'is-logo':'' ?>"><img src="<?= e($u) ?>" alt=""></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <div>
            <?php if($p['category_name']): ?><span class="badge badge-blue mb-2"><?= e($p['category_name']) ?></span><?php endif; ?>
            <h1><?= e($p['name']) ?></h1>
            <?php if($p['sku']): ?><p class="muted" style="font-size:12.5px">SKU: <?= e($p['sku']) ?></p><?php endif; ?>
            <p class="product-price" style="font-size:1.6rem;margin:12px 0"><?= e(format_money($hasDisc?$disc:$price,$currency)) ?><?php if($hasDisc): ?><span class="old"><?= e(format_money($price,$currency)) ?></span><?php endif; ?></p>
            <p class="muted"><?= nl2br(e($p['description'] ?? '')) ?></p>
            <?= $inStock ? '<span class="badge badge-green">In stock'.($maxQty>0?' · '.$maxQty.' available':'').'</span>' : '<span class="badge badge-red">Out of stock</span>' ?>

            <form method="post" data-require-option="<?= count($sizes)?'size,':'' ?><?= count($colors)?'color':'' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="add_to_cart">
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">

                <?php if($sizes): ?>
                <div class="option-group"><span class="opt-label">Size</span>
                    <input type="hidden" name="size" id="opt-size" value="" required>
                    <div class="size-options" data-option-group="#opt-size">
                        <?php foreach($sizes as $s): ?><button type="button" data-value="<?= e($s['size']) ?>" class="<?= (int)$s['stock']<1?'disabled':'' ?>"><?= e($s['size']) ?></button><?php endforeach; ?>
                    </div></div>
                <?php else: ?><input type="hidden" name="size" value=""><?php endif; ?>

                <?php if($colors): ?>
                <div class="option-group"><span class="opt-label">Color</span>
                    <input type="hidden" name="color" id="opt-color" value="" required>
                    <div class="color-options" data-option-group="#opt-color">
                        <?php foreach($colors as $c): ?><button type="button" data-value="<?= e($c['color']) ?>"><span class="color-swatch" style="background:<?= e($c['color_code'] ?: '#888') ?>"></span><?= e($c['color']) ?></button><?php endforeach; ?>
                    </div></div>
                <?php else: ?><input type="hidden" name="color" value=""><?php endif; ?>

                <div class="option-group"><span class="opt-label">Quantity</span>
                    <div class="qty" data-qty data-qty-max="<?= $maxQty ?>">
                        <button type="button" data-qty-dec aria-label="Decrease">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="<?= $maxQty ?>" aria-label="Quantity">
                        <button type="button" data-qty-inc aria-label="Increase">+</button>
                    </div></div>

                <button type="submit" class="btn btn-primary btn-lg btn-block mt-2" <?= $inStock?'':'disabled' ?>><?= $inStock?'Add to cart':'Out of stock' ?></button>
            </form>

            <p class="muted mt-3" style="font-size:13px">Secure checkout · Cash on Delivery &amp; Bank Transfer</p>
        </div>
    </div>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
