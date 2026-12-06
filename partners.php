<?php
/** VELTREX — Partners & Sponsors. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();
try{$partners=VeltrexDatabase::fetchAll("SELECT * FROM partners WHERE status='active' ORDER BY FIELD(tier,'title','sponsor','partner','community'), sort_order, name");}catch(Throwable $e){$partners=[];}
$tierLabels=['title'=>'Title Sponsor','sponsor'=>'Sponsor','partner'=>'Partner','community'=>'Community'];

$page_title='Partners & Sponsors';$page_description='VELTREX ESPORTS partners and sponsors. Partnership enquiries welcome.';$page_nav='partners';
require __DIR__.'/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Together</span><h1>Partners &amp; <span class="text-gradient">Sponsors</span></h1><p class="lead">Organizations backing VeltRex.</p></section>
<section class="section section-sm"><div class="container">
    <?php if(!$partners): ?><div class="empty-state"><div class="big">🤝</div><p>Partnerships are managed by administration. No sponsors listed yet.</p></div><?php endif; ?>
    <?php
    $grouped=[];foreach($partners as $p){$grouped[$p['tier']][]=$p;}
    foreach($grouped as $tier=>$items): ?>
    <h2 class="reveal"><?= e($tierLabels[$tier] ?? ucfirst($tier)) ?></h2>
    <div class="grid grid-auto stagger" style="margin-bottom:32px">
        <?php foreach($items as $p): ?>
        <article class="card reveal" style="text-align:center">
            <div style="height:80px;display:flex;align-items:center;justify-content:center;margin-bottom:12px"><img src="<?= e($p['logo'] ? upload_url($p['logo']) : logo_url(128)) ?>" alt="<?= e($p['name']) ?>" style="max-height:72px;max-width:80%;object-fit:contain" loading="lazy"></div>
            <h3 class="mt-0 mb-1"><?= e($p['name']) ?></h3>
            <?= $p['description'] ? '<p class="muted" style="font-size:13.5px">'.e(truncate((string)$p['description'],100)).'</p>' : '' ?>
            <?php if($p['website']): ?><a class="btn btn-ghost btn-sm" href="<?= e(safe_url($p['website'])) ?>" target="_blank" rel="noopener noreferrer">Visit</a><?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="recruit-banner reveal mt-4">
        <div><span class="eyebrow">Partnership</span><h2 class="mb-0">Partner with VeltRex</h2><p class="muted mb-0" style="max-width:520px">Reach an engaged esports audience. Tell us about your brand.</p></div>
        <a class="btn btn-primary" href="<?= e($base) ?>/contact.php">Partnership enquiry</a>
    </div>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
