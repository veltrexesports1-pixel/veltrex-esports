<?php
/** VELTREX — Teams directory. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$game = trim((string) ($_GET['game'] ?? ''));

try {
    $games = VeltrexDatabase::fetchAll("SELECT DISTINCT game FROM teams WHERE is_active = 1 AND publish_state='published' ORDER BY game");
    $where = "is_active = 1 AND publish_state='published'";
    $params = [];
    if ($game !== '') { $where .= " AND game = ?"; $params[] = $game; }
    $teams = VeltrexDatabase::fetchAll("SELECT * FROM teams WHERE {$where} ORDER BY sort_order, name", $params);
} catch (Throwable $e) { $games = []; $teams = []; }

// roster counts
foreach ($teams as &$t) {
    try { $t['roster'] = VeltrexDatabase::count("SELECT COUNT(*) FROM players WHERE team_id = ? AND status='active' AND publish_state='published'", [$t['id']]); }
    catch (Throwable $e) { $t['roster'] = 0; }
}
unset($t);

$page_title = 'Teams';
$page_description = 'Explore every VELTREX ESPORTS competitive team — Free Fire, VALORANT, FC 26, PUBG Mobile, FC Mobile, eFootball and Blood Strike.';
$page_nav = 'teams';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container">
    <span class="eyebrow" style="justify-content:center">Competitive divisions</span>
    <h1>Our <span class="text-gradient">Teams</span></h1>
    <p class="lead">One organization. Seven games. A complete roster built for glory.</p>
</section>

<section class="section section-sm">
    <div class="container">
        <div class="filter-chips reveal" style="margin-bottom:24px">
            <a href="<?= e($base) ?>/teams.php" class="<?= $game===''?'active':'' ?>">All</a>
            <?php foreach ($games as $g): ?><a href="<?= e($base) ?>/teams.php?game=<?= e(urlencode($g['game'])) ?>" class="<?= $game===$g['game']?'active':'' ?>"><?= e($g['game']) ?></a><?php endforeach; ?>
        </div>
        <div class="grid grid-auto stagger">
            <?php if (!$teams): ?><p class="muted text-center" style="grid-column:1/-1">No teams match. Try clearing filters.</p><?php endif; ?>
            <?php foreach ($teams as $team): ?>
            <article class="card team-card reveal">
                <div class="team-logo-wrap"><img class="team-logo" src="<?= e($team['logo'] ? upload_url($team['logo']) : logo_url(256)) ?>" alt="<?= e($team['name']) ?> logo" loading="lazy" width="120" height="120"></div>
                <h3 class="team-name"><?= e($team['name']) ?></h3>
                <p class="team-game"><?= e($team['game']) ?></p>
                <p class="muted" style="font-size:13.5px"><?= e(truncate((string)$team['description'], 110)) ?></p>
                <div class="tournament-meta">
                    <span class="badge <?= $team['competitive_status']==='Active'?'badge-green':'badge-muted' ?>"><?= e($team['competitive_status']) ?></span>
                    <span class="muted">👥 <?= (int)$team['roster'] ?> roster</span>
                </div>
                <div class="card-footer">
                    <span class="muted" style="font-size:12.5px"><?= $team['team_manager'] ? 'MGR: '.e($team['team_manager']) : '' ?></span>
                    <a class="btn btn-primary btn-sm" href="<?= e($base) ?>/team.php?slug=<?= e(urlencode($team['slug'])) ?>">View team</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
