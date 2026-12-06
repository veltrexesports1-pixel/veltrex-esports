<?php
/** VELTREX — Individual team page. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$slug = trim((string) ($_GET['slug'] ?? ''));

try {
    $team = VeltrexDatabase::fetch("SELECT * FROM teams WHERE slug = ? AND is_active = 1 LIMIT 1", [$slug]);
} catch (Throwable $e) { $team = null; }

if (!$team) { http_response_code(404); require __DIR__ . '/404.php'; exit; }

$roster = [];
$teamNews = [];
$teamTournaments = [];
try {
    $roster = VeltrexDatabase::fetchAll("SELECT * FROM players WHERE team_id = ? AND status='active' AND publish_state='published' ORDER BY sort_order, role, nickname", [$team['id']]);
    $teamTournaments = VeltrexDatabase::fetchAll("SELECT * FROM tournaments WHERE team_id = ? ORDER BY COALESCE(start_date, created_at) DESC LIMIT 6", [$team['id']]);
} catch (Throwable $e) {}

$socials = [
    'Instagram' => $team['social_instagram'] ?? null, 'X' => $team['social_twitter'] ?? null,
    'TikTok' => $team['social_tiktok'] ?? null, 'YouTube' => $team['social_youtube'] ?? null,
    'Discord' => $team['social_discord'] ?? null, 'Kick' => $team['social_kick'] ?? null, 'Facebook' => $team['social_facebook'] ?? null,
];

$page_title = $team['name'];
$page_description = truncate((string)($team['description'] ?? ''), 155) ?: ($team['name'] . ' — VELTREX ESPORTS ' . $team['game'] . ' team.');
$page_og_image = $team['logo'] ? upload_url($team['logo']) : logo_url(512);
$page_nav = 'teams';
$page_jsonld = ['@context' => 'https://schema.org', '@type' => 'SportsTeam', 'name' => $team['name'], 'sport' => $team['game'], 'member' => array_map(fn($p)=>['@type'=>'Person','name'=>$p['nickname']], $roster)];
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container">
    <nav class="breadcrumbs"><a href="<?= e($base) ?>/teams.php">Teams</a> › <?= e($team['name']) ?></nav>
</section>

<section class="section section-sm">
    <div class="container">
        <div class="card reveal" style="margin-bottom:28px">
            <div style="display:flex;gap:24px;align-items:center;flex-wrap:wrap">
                <img src="<?= e($team['logo'] ? upload_url($team['logo']) : logo_url(256)) ?>" alt="<?= e($team['name']) ?> logo" width="120" height="120" style="border-radius:14px;background:var(--vtx-bg-2);padding:10px;border:1px solid var(--vtx-border-soft)">
                <div style="flex:1;min-width:220px">
                    <span class="eyebrow"><?= e($team['game']) ?></span>
                    <h1 class="mt-0"><?= e($team['name']) ?></h1>
                    <div class="flex gap-2 flex-wrap items-center">
                        <span class="badge <?= $team['competitive_status']==='Active'?'badge-green':'badge-muted' ?>"><?= e($team['competitive_status']) ?></span>
                        <?php if ($team['region']): ?><span class="badge badge-blue"><?= e($team['region']) ?></span><?php endif; ?>
                        <?php if ($team['founded_year']): ?><span class="badge badge-muted">Est. <?= (int)$team['founded_year'] ?></span><?php endif; ?>
                    </div>
                </div>
            </div>
            <p class="muted mt-3"><?= e($team['description'] ?? '') ?></p>
            <div class="grid grid-2 mt-3" style="gap:12px">
                <div><span class="muted" style="font-size:12px;text-transform:uppercase;letter-spacing:.1em">Team Manager</span><div><?= e($team['team_manager'] ?: '—') ?></div></div>
                <div><span class="muted" style="font-size:12px;text-transform:uppercase;letter-spacing:.1em">Coach</span><div><?= e($team['coach'] ?: '—') ?></div></div>
            </div>
            <div class="social-row mt-3">
                <?php foreach ($socials as $label => $url): if (!$url) continue; ?>
                <a href="<?= e(safe_url($url)) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($label) ?>"><?= e($label[0]) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <h2 class="reveal">Active Roster</h2>
        <div class="grid grid-auto stagger">
            <?php if (!$roster): ?><p class="muted">Roster is being finalized. Check back soon.</p><?php endif; ?>
            <?php foreach ($roster as $p): ?>
            <a class="card person-card reveal" href="<?= e($base) ?>/player.php?slug=<?= e(urlencode($p['slug'])) ?>" style="color:inherit">
                <img class="avatar" src="<?= e($p['photo'] ? upload_url($p['photo']) : logo_url(128)) ?>" alt="<?= e($p['nickname']) ?>" loading="lazy" width="64" height="64">
                <h3 class="mt-2 mb-0" style="font-size:1.05rem"><?= e($p['nickname']) ?></h3>
                <p class="muted mb-0" style="font-size:13px"><?= e($p['real_name']) ?></p>
                <p class="muted mb-0" style="font-size:12.5px"><?= e($p['role']) ?><?= $p['country'] ? ' · '.e($p['country']) : '' ?></p>
            </a>
            <?php endforeach; ?>
        </div>

        <?php if ($teamTournaments): ?>
        <h2 class="reveal mt-4">Tournaments</h2>
        <div class="grid grid-2 stagger">
            <?php foreach ($teamTournaments as $t): ?>
            <article class="card reveal"><h3 class="mt-0"><?= e($t['name']) ?></h3><p class="muted" style="font-size:13.5px"><?= e($t['game']) ?> · <?= e(human_date($t['start_date'],'M j, Y')) ?></p><span class="badge"><?= e($t['status']) ?></span><?= $t['result'] ? '<p class="mt-2 mb-0">'.e($t['result']).'</p>' : '' ?></article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
