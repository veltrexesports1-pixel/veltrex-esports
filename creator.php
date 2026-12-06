<?php
/** VELTREX — Individual creator profile. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$slug = trim((string)($_GET['slug'] ?? ''));
try { $c = VeltrexDatabase::fetch("SELECT * FROM creators WHERE slug = ? LIMIT 1", [$slug]); } catch (Throwable $e) { $c = null; }
if (!$c) { http_response_code(404); require __DIR__ . '/404.php'; exit; }

$platforms = ['TikTok'=>$c['platform_tiktok'],'YouTube'=>$c['platform_youtube'],'Kick'=>$c['platform_kick'],'Instagram'=>$c['platform_instagram']];
$socials = ['Instagram'=>$c['social_instagram'],'YouTube'=>$c['social_youtube'],'TikTok'=>$c['social_tiktok'],'Kick'=>$c['social_kick'],'X'=>$c['social_twitter'],'Discord'=>$c['social_discord']];

$page_title = $c['name'];
$page_description = truncate(($c['name'].' (@'.$c['username'].') — '.($c['main_platform'] ?? '').' creator').' — VELTREX ESPORTS.',155);
$page_og_image = $c['profile_image'] ? upload_url($c['profile_image']) : logo_url(512);
$page_nav='creators';
$page_jsonld=['@context'=>'https://schema.org','@type'=>'Person','name'=>$c['name'],'alternateName'=>$c['username']];
require __DIR__ . '/includes/header.php';
?>
<section class="section section-sm"><div class="container" style="max-width:880px">
    <nav class="breadcrumbs"><a href="<?= e($base) ?>/creators.php">Creators</a> › <?= e($c['name']) ?></nav>
    <div class="card reveal" style="text-align:center">
        <img class="avatar" style="width:150px;height:150px;margin:0 auto" src="<?= e($c['profile_image'] ? upload_url($c['profile_image']) : logo_url(256)) ?>" alt="<?= e($c['name']) ?>" width="150" height="150">
        <h1 class="mt-3 mb-0"><?= e($c['name']) ?></h1>
        <p class="muted">@<?= e($c['username']) ?><?= $c['country'] ? ' · '.e($c['country']):'' ?></p>
        <div class="flex gap-2 flex-wrap items-center" style="justify-content:center;margin:12px 0">
            <span class="badge badge-blue"><?= e($c['main_platform']) ?></span>
            <?php if ($c['main_game']): ?><span class="badge badge-muted"><?= e($c['main_game']) ?></span><?php endif; ?>
        </div>
        <?php if ($c['biography']): ?><p class="muted" style="max-width:600px;margin:12px auto"><?= e($c['biography']) ?></p><?php endif; ?>
    </div>

    <h2 class="reveal mt-4">Platforms</h2>
    <div class="grid grid-2 stagger">
        <?php $any=false; foreach ($platforms as $label=>$url): if(!$url) continue; $any=true; ?>
        <a class="card reveal" href="<?= e(safe_url($url)) ?>" target="_blank" rel="noopener noreferrer"><h3 class="mt-0"><?= e($label) ?></h3><span class="muted" style="font-size:13px"><?= e($url) ?></span></a>
        <?php endforeach; ?>
        <?php foreach ($socials as $label=>$url): if(!$url) continue; $any=true; ?>
        <a class="card reveal" href="<?= e(safe_url($url)) ?>" target="_blank" rel="noopener noreferrer"><h3 class="mt-0"><?= e($label) ?></h3><span class="muted" style="font-size:13px"><?= e($url) ?></span></a>
        <?php endforeach; ?>
        <?php if(!$any): ?><p class="muted">No linked platforms yet.</p><?php endif; ?>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
