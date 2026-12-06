<?php
/** VELTREX — Players directory. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$game = trim((string)($_GET['game'] ?? ''));
$status = trim((string)($_GET['status'] ?? 'active'));
$q = trim((string)($_GET['q'] ?? ''));

try {
    $games = VeltrexDatabase::fetchAll("SELECT DISTINCT game FROM players ORDER BY game");
    $where = "1=1 AND p.publish_state = 'published'"; $params = [];
    if ($status === 'active' || $status === 'inactive') { $where .= " AND p.status = ?"; $params[] = $status; }
    if ($game !== '') { $where .= " AND game = ?"; $params[] = $game; }
    if ($q !== '') { $where .= " AND (nickname LIKE ? OR real_name LIKE ? OR country LIKE ?)"; $like='%'.$q.'%'; array_push($params,$like,$like,$like); }
    $sql = "SELECT p.*, t.name AS team_name, t.slug AS team_slug FROM players p LEFT JOIN teams t ON t.id=p.team_id WHERE {$where} ORDER BY p.sort_order, p.nickname";
    $players = VeltrexDatabase::fetchAll($sql, $params);
} catch (Throwable $e) { $games=[]; $players=[]; }

$page_title = 'Players';
$page_description = 'Meet every VELTREX ESPORTS player — real name, nickname, role, country, team and socials.';
$page_nav = 'teams';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Roster</span><h1>Our <span class="text-gradient">Players</span></h1><p class="lead">The talent competing for VeltRex.</p></section>
<section class="section section-sm"><div class="container">
    <form class="admin-toolbar" method="get" style="margin-bottom:24px">
        <div class="search" style="flex:1;min-width:200px"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search players…"></div>
        <select name="game" onchange="this.form.submit()"><option value="">All games</option><?php foreach ($games as $g): ?><option value="<?= e($g['game']) ?>" <?= $game===$g['game']?'selected':'' ?>><?= e($g['game']) ?></option><?php endforeach; ?></select>
        <select name="status" onchange="this.form.submit()"><option value="active" <?= $status==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $status==='inactive'?'selected':'' ?>>Inactive</option><option value="" <?= $status===''?'selected':'' ?>>All</option></select>
        <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
    </form>
    <div class="grid grid-auto stagger">
        <?php if (!$players): ?><p class="muted text-center" style="grid-column:1/-1">No players found.</p><?php endif; ?>
        <?php foreach ($players as $p): ?>
        <a class="card person-card reveal" href="<?= e($base) ?>/player.php?slug=<?= e(urlencode($p['slug'])) ?>" style="color:inherit">
            <div class="person-top">
                <img class="avatar avatar-lg" src="<?= e($p['photo'] ? upload_url($p['photo']) : logo_url(128)) ?>" alt="<?= e($p['nickname']) ?>" loading="lazy" width="110" height="110">
                <div><h3 class="mt-0 mb-0" style="font-size:1.1rem"><?= e($p['nickname']) ?></h3><p class="muted mb-0" style="font-size:13px"><?= e($p['real_name']) ?></p></div>
            </div>
            <p class="muted" style="font-size:13px"><?= e($p['role']) ?><?= $p['country'] ? ' · '.e($p['country']):'' ?></p>
            <div class="flex gap-2 flex-wrap items-center">
                <span class="badge badge-blue"><?= e($p['game']) ?></span>
                <?php if ($p['team_name']): ?><span class="badge badge-muted"><?= e($p['team_name']) ?></span><?php endif; ?>
                <span class="badge <?= $p['status']==='active'?'badge-green':'badge-muted' ?>"><?= e($p['status']) ?></span>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
