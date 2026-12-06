<?php
/** VELTREX — Achievements. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();
try {
    $achievements = VeltrexDatabase::fetchAll("SELECT a.*, t.name AS team_name FROM achievements a LEFT JOIN teams t ON t.id=a.team_id ORDER BY a.achieved_on DESC, a.id DESC");
} catch (Throwable $e) { $achievements=[]; }

$page_title='Achievements'; $page_description='VELTREX ESPORTS tournament achievements and titles.'; $page_nav='teams';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Hall of fame</span><h1>Our <span class="text-gradient">Achievements</span></h1><p class="lead">Tournament results and milestones. Verified entries are added by administration.</p></section>
<section class="section section-sm"><div class="container">
    <?php if(!$achievements): ?><div class="empty-state"><div class="big">🏆</div><p>No achievements recorded yet. Results will appear here as our teams compete.</p></div><?php endif; ?>
    <div class="grid grid-auto stagger">
        <?php foreach($achievements as $a): ?>
        <article class="card reveal">
            <div class="flex gap-2 flex-wrap items-center mb-2"><span class="badge badge-blue"><?= e($a['placement'] ?: 'Result') ?></span><?php if($a['game']): ?><span class="badge badge-muted"><?= e($a['game']) ?></span><?php endif; ?></div>
            <h3 class="mt-0"><?= e($a['title']) ?></h3>
            <?php if($a['tournament']): ?><p class="muted" style="font-size:13.5px"><?= e($a['tournament']) ?></p><?php endif; ?>
            <?php if($a['team_name']): ?><p class="muted" style="font-size:13px"><?= e($a['team_name']) ?></p><?php endif; ?>
            <?php if($a['achieved_on']): ?><p class="muted" style="font-size:12.5px"><?= e(human_date($a['achieved_on'])) ?></p><?php endif; ?>
            <?= $a['description'] ? '<p class="mt-2" style="font-size:14px">'.e($a['description']).'</p>' : '' ?>
        </article>
        <?php endforeach; ?>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
