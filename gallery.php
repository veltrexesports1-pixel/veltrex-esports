<?php
/** VELTREX — Gallery. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();$category=trim((string)($_GET['category'] ?? ''));
try{
    $where="status='active'";$params=[];
    if($category!==''){$where.=' AND category=?';$params[]=$category;}
    $items=VeltrexDatabase::fetchAll("SELECT * FROM gallery WHERE {$where} ORDER BY sort_order, created_at DESC",$params);
    $cats=VeltrexDatabase::fetchAll("SELECT DISTINCT category FROM gallery WHERE status='active' AND category IS NOT NULL AND category<>'' ORDER BY category");
}catch(Throwable $e){$items=[];$cats=[];}

$page_title='Gallery';$page_description='VELTREX ESPORTS photo gallery.';$page_nav='';
require __DIR__.'/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Moments</span><h1><span class="text-gradient">Gallery</span></h1><p class="lead">Highlights from events, training and the community.</p></section>
<section class="section section-sm"><div class="container">
    <?php if($cats): ?><div class="filter-chips" style="margin-bottom:24px"><a href="<?= e($base) ?>/gallery.php" class="<?= $category===''?'active':'' ?>">All</a><?php foreach($cats as $c): ?><a href="<?= e($base) ?>/gallery.php?category=<?= e(urlencode($c['category'])) ?>" class="<?= $category===$c['category']?'active':'' ?>"><?= e($c['category']) ?></a><?php endforeach; ?></div><?php endif; ?>
    <?php if(!$items): ?><div class="empty-state"><div class="big">🖼️</div><p>No gallery items yet. Media is added by administration.</p></div><?php endif; ?>
    <div class="grid grid-3 stagger">
        <?php foreach($items as $g): ?>
        <figure class="card reveal" style="padding:0;overflow:hidden;margin:0">
            <img src="<?= e(upload_url($g['image'])) ?>" alt="<?= e($g['caption'] ?: $g['title'] ?: '') ?>" loading="lazy" style="width:100%;aspect-ratio:4/3;object-fit:cover">
            <?php if($g['caption'] || $g['title']): ?><figcaption style="padding:12px 14px;color:var(--vtx-muted);font-size:13px"><?= e($g['caption'] ?: $g['title']) ?></figcaption><?php endif; ?>
        </figure>
        <?php endforeach; ?>
    </div>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
