<?php
/** VELTREX STORE — product listing. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/cart.php';

$base=vtx_base_path();
$q=trim((string)($_GET['q'] ?? ''));
$category=trim((string)($_GET['category'] ?? ''));
$sort=trim((string)($_GET['sort'] ?? 'featured'));
$page=max(1,(int)($_GET['page'] ?? 1));$per=12;

$sortMap=['featured'=>'is_featured DESC, created_at DESC','price_asc'=>'price ASC','price_desc'=>'price DESC','name'=>'name ASC','newest'=>'created_at DESC'];
$orderBy=$sortMap[$sort] ?? $sortMap['featured'];

try{
    $categories=VeltrexDatabase::fetchAll("SELECT * FROM categories WHERE status='active' ORDER BY sort_order,name");
    $where="p.status NOT IN ('archived','draft')";$params=[];
    if($q!==''){$where.=" AND (p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";$like='%'.$q.'%';array_push($params,$like,$like,$like);}
    if($category!==''){$where.=" AND c.slug = ?";$params[]=$category;}
    $total=VeltrexDatabase::count("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE {$where}",$params);
    $products=VeltrexDatabase::fetchAll("SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE {$where} ORDER BY {$orderBy} LIMIT {$per} OFFSET ".(($page-1)*$per),$params);
    foreach($products as &$p){
        $p['image']=VeltrexDatabase::scalar("SELECT image FROM product_images WHERE product_id=? ORDER BY kind='front' DESC, sort_order LIMIT 1",[$p['id']]);
    }unset($p);
}catch(Throwable $e){$categories=[];$products=[];$total=0;}

$qs=http_build_query(array_filter(['q'=>$q,'category'=>$category,'sort'=>$sort]));
$pg=paginate($total,$per,$page,$base.'/store/index.php'.($qs?'?'.$qs:''));
$currency=setting('currency','USD') ?? 'USD';

$page_title='VeltRex Store';$page_description='Official VELTREX ESPORTS merchandise — jerseys, t-shirts, hoodies, pants, caps, accessories. Cash on Delivery & Bank Transfer.';$page_nav='store';
$body_class='store';
require dirname(__DIR__).'/includes/header.php';
?>
<link rel="stylesheet" href="<?= e(asset('assets/css/store.min.css')) ?>">
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Merch</span><h1>VeltRex <span class="text-gradient">Store</span></h1><p class="lead">Official esports merchandise. <?= e($currency) ?> · Cash on Delivery &amp; Bank Transfer.</p>
    <div style="margin-top:16px"><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/store/cart.php">🛒 View cart (<?= cart_count() ?>)</a></div>
</section>

<section class="section section-sm"><div class="container">
    <div class="store-toolbar">
        <form method="get" class="search" style="flex:1;min-width:200px"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products…"><?= $category?'<input type="hidden" name="category" value="'.e($category).'">':'' ?></form>
        <select name="sort" aria-label="Sort" onchange="location.href='<?= e($base) ?>/store/index.php?sort='+this.value+'<?= $category?'&category='.e(urlencode($category)):'' ?>'">
            <option value="featured" <?= $sort==='featured'?'selected':'' ?>>Featured</option>
            <option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option>
            <option value="price_asc" <?= $sort==='price_asc'?'selected':'' ?>>Price: low → high</option>
            <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price: high → low</option>
            <option value="name" <?= $sort==='name'?'selected':'' ?>>Name</option>
        </select>
    </div>
    <div class="filter-chips" style="margin-bottom:22px">
        <a href="<?= e($base) ?>/store/index.php" class="<?= $category===''?'active':'' ?>">All</a>
        <?php foreach($categories as $c): ?><a href="<?= e($base) ?>/store/index.php?category=<?= e(urlencode($c['slug'])) ?>" class="<?= $category===$c['slug']?'active':'' ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
    </div>

    <div class="grid grid-auto stagger">
        <?php if(!$products): ?><div class="empty-state" style="grid-column:1/-1"><div class="big">🛍️</div><p>No products found.</p></div><?php endif; ?>
        <?php foreach($products as $p):
            $price=(float)$p['price'];$disc=$p['discount_price']!==null?(float)$p['discount_price']:null;$hasDisc=$disc!==null&&$disc>0&&$disc<$price;
            $img=$p['image'] ? upload_url($p['image']) : logo_url(256);$isLogo=!$p['image']; ?>
        <article class="card product-card reveal">
            <div class="product-media"><a href="<?= e($base) ?>/store/product.php?slug=<?= e(urlencode($p['slug'])) ?>"><img class="<?= $isLogo?'is-logo':'' ?>" src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" loading="lazy"></a>
                <?php if($p['is_featured']): ?><span class="badge badge-blue product-flag">Featured</span><?php endif; ?>
                <?php if($p['status']==='out_of_stock' || $p['stock_quantity']<1): ?><span class="badge badge-red product-flag">Sold out</span><?php endif; ?>
            </div>
            <div class="product-body">
                <a href="<?= e($base) ?>/store/product.php?slug=<?= e(urlencode($p['slug'])) ?>" style="color:inherit"><h3 class="product-title"><?= e($p['name']) ?></h3></a>
                <?php if($p['category_name']): ?><p class="muted mb-1" style="font-size:12.5px"><?= e($p['category_name']) ?></p><?php endif; ?>
                <p class="muted" style="font-size:13.5px"><?= e(truncate((string)($p['short_description'] ?: $p['description']),80)) ?></p>
                <div class="product-foot">
                    <span class="product-price"><?= e(format_money($hasDisc?$disc:$price,$currency)) ?><?php if($hasDisc): ?><span class="old"><?= e(format_money($price,$currency)) ?></span><?php endif; ?></span>
                    <a class="btn btn-primary btn-sm" href="<?= e($base) ?>/store/product.php?slug=<?= e(urlencode($p['slug'])) ?>">View</a>
                </div>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?= render_pagination($pg) ?>
</div></section>
<?php require dirname(__DIR__).'/includes/footer.php'; ?>
