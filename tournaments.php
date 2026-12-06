<?php
/** VELTREX — Tournaments. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();
$status=trim((string)($_GET['status'] ?? ''));
try {
    $where='1=1';$params=[];
    if(in_array($status,['upcoming','ongoing','completed','cancelled'],true)){$where.=' AND status=?';$params[]=$status;}
    $tournaments=VeltrexDatabase::fetchAll("SELECT * FROM tournaments WHERE {$where} ORDER BY COALESCE(start_date, created_at) DESC",$params);
} catch(Throwable $e){$tournaments=[];}

$page_title='Tournaments';$page_description='VELTREX ESPORTS tournaments — upcoming events, ongoing competitions and results.';$page_nav='teams';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Compete</span><h1><span class="text-gradient">Tournaments</span></h1><p class="lead">Events our teams are in, and results from the past.</p></section>
<section class="section section-sm"><div class="container">
    <div class="filter-chips" style="margin-bottom:24px">
        <a href="<?= e($base) ?>/tournaments.php" class="<?= $status===''?'active':'' ?>">All</a>
        <?php foreach(['upcoming'=>'Upcoming','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'] as $v=>$l): ?><a href="<?= e($base) ?>/tournaments.php?status=<?= e($v) ?>" class="<?= $status===$v?'active':'' ?>"><?= e($l) ?></a><?php endforeach; ?>
    </div>
    <?php if(!$tournaments): ?><div class="empty-state"><div class="big">📅</div><p>No tournaments match. Check back soon.</p></div><?php endif; ?>
    <div class="grid grid-2 stagger">
        <?php foreach($tournaments as $t): ?>
        <article class="card tournament-card reveal">
            <div class="t-head"><h3 class="mt-0"><?= e($t['name']) ?></h3><span class="badge <?= $t['status']==='upcoming'?'badge-blue':($t['status']==='completed'?'badge-green':'') ?>"><?= e($t['status']) ?></span></div>
            <p class="muted" style="font-size:13.5px"><?= e($t['game']) ?></p>
            <div class="tournament-meta"><span>📅 <?= e(human_date($t['start_date'],'M j, Y H:i')) ?></span><span>📍 <?= e($t['is_online']?'Online':($t['location']?:'TBA')) ?></span><?php if($t['prize_pool']): ?><span>🏆 <?= e($t['prize_pool']) ?></span><?php endif; ?></div>
            <?= $t['description'] ? '<p class="muted" style="font-size:13.5px">'.e(truncate((string)$t['description'],160)).'</p>' : '' ?>
            <?php if($t['result']): ?><p class="mt-2 mb-0"><strong><?= e($t['result']) ?></strong></p><?php endif; ?>
            <?php if($t['external_url']): ?><a class="btn btn-ghost btn-sm mt-2" href="<?= e(safe_url($t['external_url'])) ?>" target="_blank" rel="noopener noreferrer">Details</a><?php endif; ?>
        </article>
        <?php endforeach; ?>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
