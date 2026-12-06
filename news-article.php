<?php
/** VELTREX — single news article. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();$slug=trim((string)($_GET['slug'] ?? ''));
try{$n=VeltrexDatabase::fetch("SELECT * FROM news WHERE slug=? AND status='published' AND (scheduled_at IS NULL OR scheduled_at <= NOW()) LIMIT 1",[$slug]);}catch(Throwable $e){$n=null;}
if(!$n){http_response_code(404);require __DIR__.'/404.php';exit;}

$page_title=$n['meta_title'] ?: $n['title'];
$page_description=$n['meta_description'] ?: ($n['excerpt'] ?: truncate((string)$n['body'],155));
$page_og_image=$n['image'] ? upload_url($n['image']) : logo_url(512);
$page_nav='news';
$page_jsonld=['@context'=>'https://schema.org','@type'=>'NewsArticle','headline'=>$n['title'],'datePublished'=>$n['published_at'] ?: $n['created_at'],'author'=>['@type'=>'Organization','name'=>$n['author'] ?: 'VELTREX ESPORTS'],'image'=>$page_og_image];
require __DIR__.'/includes/header.php';
?>
<section class="section section-sm"><div class="container" style="max-width:820px">
    <nav class="breadcrumbs"><a href="<?= e($base) ?>/news.php">News</a> › <?= e($n['title']) ?></nav>
    <article class="reveal">
        <div class="news-meta"><span class="badge"><?= e($n['category'] ?: 'News') ?></span><span><?= e(human_date($n['published_at'] ?: $n['created_at'],'M j, Y')) ?></span><?php if($n['author']): ?><span>by <?= e($n['author']) ?></span><?php endif; ?></div>
        <h1><?= e($n['title']) ?></h1>
        <?php if($n['image']): ?><img src="<?= e(upload_url($n['image'])) ?>" alt="" style="border-radius:14px;margin:18px 0;width:100%" loading="lazy"><?php endif; ?>
        <div class="prose"><?= nl2br(e($n['body'])) ?></div>
    </article>
    <p class="mt-4"><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/news.php">← All news</a></p>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
