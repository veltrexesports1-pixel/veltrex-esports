<?php
/** VELTREX — News. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();
$category=trim((string)($_GET['category'] ?? ''));
$q=trim((string)($_GET['q'] ?? ''));
$page=max(1,(int)($_GET['page'] ?? 1)); $per=9;

try {
    $where="status='published' AND (scheduled_at IS NULL OR scheduled_at <= NOW())";$params=[];
    if($category!==''){$where.=' AND category=?';$params[]=$category;}
    if($q!==''){$where.=' AND (title LIKE ? OR excerpt LIKE ? OR body LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
    $total=VeltrexDatabase::count("SELECT COUNT(*) FROM news WHERE {$where}",$params);
    $news=VeltrexDatabase::fetchAll("SELECT * FROM news WHERE {$where} ORDER BY COALESCE(published_at,created_at) DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);
    $categories=VeltrexDatabase::fetchAll("SELECT DISTINCT category FROM news WHERE status='published' AND category IS NOT NULL AND category<>'' ORDER BY category");
} catch(Throwable $e){$news=[];$total=0;$categories=[];}

$qs=http_build_query(array_filter(['category'=>$category,'q'=>$q]));
$pg=paginate($total,$per,$page,$base.'/news.php'.($qs?'?'.$qs:''));

$page_title='News';$page_description='Latest VELTREX ESPORTS news, announcements and tournament updates.';$page_nav='news';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Updates</span><h1><span class="text-gradient">News</span></h1><p class="lead">Announcements, results and stories from VeltRex.</p></section>
<section class="section section-sm"><div class="container">
    <form method="get" class="admin-toolbar" style="margin-bottom:22px">
        <div class="search" style="flex:1;min-width:200px"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search news…"></div>
        <?php if($categories): ?><select name="category" onchange="this.form.submit()"><option value="">All categories</option><?php foreach($categories as $c): ?><option value="<?= e($c['category']) ?>" <?= $category===$c['category']?'selected':'' ?>><?= e($c['category']) ?></option><?php endforeach; ?></select><?php endif; ?>
        <button class="btn btn-ghost btn-sm" type="submit">Search</button>
    </form>
    <div class="grid grid-3 stagger">
        <?php if(!$news): ?><p class="muted text-center" style="grid-column:1/-1">No news found.</p><?php endif; ?>
        <?php foreach($news as $n): ?>
        <article class="card news-card reveal">
            <div class="news-media"><img src="<?= e($n['image'] ? upload_url($n['image']) : logo_url(256)) ?>" alt="" loading="lazy"></div>
            <div class="news-body">
                <div class="news-meta"><span class="badge"><?= e($n['category'] ?: 'News') ?></span><span><?= e(human_date($n['published_at'] ?: $n['created_at'])) ?></span></div>
                <h3><?= e($n['title']) ?></h3><p class="muted"><?= e($n['excerpt'] ?: truncate((string)$n['body'],120)) ?></p>
                <a class="btn btn-ghost btn-sm mt-2" href="<?= e($base) ?>/news-article.php?slug=<?= e(urlencode($n['slug'])) ?>">Read more</a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?= render_pagination($pg) ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
