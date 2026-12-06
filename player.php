<?php
/** VELTREX — Individual player profile. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$slug = trim((string)($_GET['slug'] ?? ''));
try {
    $p = VeltrexDatabase::fetch("SELECT p.*, t.name AS team_name, t.slug AS team_slug FROM players p LEFT JOIN teams t ON t.id=p.team_id WHERE p.slug = ? LIMIT 1", [$slug]);
} catch (Throwable $e) { $p = null; }
if (!$p) { http_response_code(404); require __DIR__ . '/404.php'; exit; }

$socials = ['Instagram'=>$p['social_instagram'],'X'=>$p['social_twitter'],'TikTok'=>$p['social_tiktok'],'YouTube'=>$p['social_youtube'],'Kick'=>$p['social_kick'],'Discord'=>$p['social_discord']];

$page_title = $p['nickname'];
$page_description = truncate(($p['nickname'].' — '.$p['real_name'].' · '.$p['role'].' · '.$p['game']).' — VELTREX ESPORTS.', 155);
$page_og_image = $p['photo'] ? upload_url($p['photo']) : logo_url(512);
$page_nav='teams';
$page_jsonld = ['@context'=>'https://schema.org','@type'=>'Person','name'=>$p['nickname'],'alternateName'=>$p['real_name'],'nationality'=>$p['country'] ?? null,'memberOf'=>$p['team_name'] ? ['@type'=>'SportsTeam','name'=>$p['team_name']] : null];
require __DIR__ . '/includes/header.php';
?>
<section class="section section-sm"><div class="container">
    <nav class="breadcrumbs"><a href="<?= e($base) ?>/players.php">Players</a> › <?= e($p['nickname']) ?></nav>
    <div class="card reveal" style="display:flex;gap:28px;flex-wrap:wrap;align-items:center">
        <img class="avatar" style="width:150px;height:150px" src="<?= e($p['photo'] ? upload_url($p['photo']) : logo_url(256)) ?>" alt="<?= e($p['nickname']) ?>" width="150" height="150">
        <div style="flex:1;min-width:220px">
            <span class="eyebrow"><?= e($p['role']) ?></span>
            <h1 class="mt-0" style="font-size:2.4rem"><?= e($p['nickname']) ?></h1>
            <p class="muted mb-0"><?= e($p['real_name']) ?></p>
            <div class="flex gap-2 flex-wrap items-center mt-2">
                <span class="badge badge-blue"><?= e($p['game']) ?></span>
                <?php if ($p['country']): ?><span class="badge badge-muted"><?= e($p['country']) ?></span><?php endif; ?>
                <span class="badge <?= $p['status']==='active'?'badge-green':'badge-muted' ?>"><?= e($p['status']) ?></span>
                <?php if ($p['team_name']): ?><a class="badge badge-muted" href="<?= e($base) ?>/team.php?slug=<?= e(urlencode($p['team_slug'])) ?>"><?= e($p['team_name']) ?></a><?php endif; ?>
            </div>
            <div class="social-row mt-3"><?php foreach ($socials as $label=>$url): if(!$url) continue; ?><a href="<?= e(safe_url($url)) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($label) ?>"><?= e($label[0]) ?></a><?php endforeach; ?></div>
        </div>
    </div>
    <?php if ($p['biography']): ?><div class="prose mt-4 reveal"><h2>Biography</h2><p><?= e($p['biography']) ?></p></div><?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
