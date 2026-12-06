<?php
/** VELTREX — Content Creators hub. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$platform = trim((string)($_GET['platform'] ?? ''));
try {
    $where='status=\'active\''; $params=[];
    if ($platform!=='') { $where.=' AND main_platform = ?'; $params[]=$platform; }
    $creators = VeltrexDatabase::fetchAll("SELECT * FROM creators WHERE {$where} ORDER BY name", $params);
} catch (Throwable $e) { $creators=[]; }

$page_title = 'Content Creators';
$page_description = 'Meet the VELTREX ESPORTS content creators. Apply as a creator and join the family.';
$page_nav='creators';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Community</span><h1>Content <span class="text-gradient">Creators</span></h1><p class="lead">Creators who amplify VeltRex across every platform.</p></section>

<section class="section section-sm"><div class="container">
    <div class="grid grid-auto stagger">
        <?php if (!$creators): ?><p class="muted text-center" style="grid-column:1/-1">No creators published yet.</p><?php endif; ?>
        <?php foreach ($creators as $c): ?>
        <article class="card person-card reveal">
            <div class="person-top">
                <img class="avatar avatar-lg" src="<?= e($c['profile_image'] ? upload_url($c['profile_image']) : logo_url(128)) ?>" alt="<?= e($c['name']) ?>" loading="lazy" width="110" height="110">
                <div><h3 class="mt-0 mb-0" style="font-size:1.1rem"><?= e($c['name']) ?></h3><p class="muted mb-0" style="font-size:13px">@<?= e($c['username']) ?></p></div>
            </div>
            <div class="flex gap-2 flex-wrap items-center mb-2"><span class="badge badge-blue"><?= e($c['main_platform']) ?></span><?php if ($c['main_game']): ?><span class="badge badge-muted"><?= e($c['main_game']) ?></span><?php endif; ?></div>
            <p class="muted" style="font-size:13.5px"><?= e(truncate((string)($c['biography'] ?? ''), 100)) ?></p>
            <div class="social-row mb-2">
                <?php foreach (['platform_tiktok'=>'TikTok','platform_youtube'=>'YouTube','platform_kick'=>'Kick','platform_instagram'=>'Instagram'] as $k=>$label): if(!$c[$k]) continue; ?><a href="<?= e(safe_url($c[$k])) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($label) ?>"><?= e($label[0]) ?></a><?php endforeach; ?>
            </div>
            <a class="btn btn-primary btn-sm btn-block" href="<?= e($base) ?>/creator.php?slug=<?= e(urlencode($c['slug'])) ?>">View Profile</a>
        </article>
        <?php endforeach; ?>
    </div>
</div></section>

<!-- APPLY AS CREATOR -->
<section class="section section-alt" id="apply" aria-label="Apply as creator"><div class="container" style="max-width:900px">
    <div class="section-head reveal"><span class="eyebrow">Creator program</span><h2>Apply as a Creator</h2><p class="lead">Got an audience and a passion for esports? Join the VeltRex creator network.</p></div>
    <?= render_flash() ?>
    <div class="reveal"><?php require __DIR__ . '/includes/creator-application-form.php'; ?></div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
