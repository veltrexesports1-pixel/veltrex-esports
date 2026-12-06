<?php
/**
 * VELTREX ESPORTS — Homepage.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();

// ---- Data (never invent; pull from DB, fall back to honest empty states) ----
function safe_all(string $sql, array $params = []): array {
    try { return VeltrexDatabase::fetchAll($sql, $params); } catch (Throwable $e) { return []; }
}
function safe_count(string $sql, array $params = []): int {
    try { return VeltrexDatabase::count($sql, $params); } catch (Throwable $e) { return 0; }
}

$featuredTeams = safe_all("SELECT * FROM teams WHERE is_active = 1 AND publish_state='published' ORDER BY sort_order, name LIMIT 7");
$featuredCreators = safe_all("SELECT * FROM creators WHERE status = 'active' AND publish_state='published' ORDER BY id DESC LIMIT 8");
$latestNews = safe_all("SELECT * FROM news WHERE status = 'published' ORDER BY COALESCE(published_at, created_at) DESC LIMIT 3");
$upcomingTournaments = safe_all("SELECT * FROM tournaments WHERE status IN ('upcoming','ongoing') ORDER BY COALESCE(start_date, created_at) ASC LIMIT 3");
$partners = safe_all("SELECT * FROM partners WHERE status = 'active' ORDER BY sort_order, name LIMIT 24");

// ---- Organization statistics (admin-managed; computed fallbacks, no invented numbers) ----
$totalPlayers    = safe_count("SELECT COUNT(*) FROM players WHERE status = 'active' AND publish_state='published'");
$totalCreators   = safe_count("SELECT COUNT(*) FROM creators WHERE status = 'active' AND publish_state='published'");
$totalStaff      = safe_count("SELECT COUNT(*) FROM staff WHERE status = 'active' AND publish_state='published'");
$totalAchieve    = safe_count("SELECT COUNT(*) FROM achievements");
$community       = (int) (setting('community_members', '0') ?? '0');

// admin overrides
$statPlayers    = (int) (setting('stat_players', '0') ?? '0');    $totalPlayers    = $statPlayers ?: $totalPlayers;
$statCreators   = (int) (setting('stat_creators', '0') ?? '0');   $totalCreators   = $statCreators ?: $totalCreators;
$statStaff      = (int) (setting('stat_staff', '0') ?? '0');      $totalStaff      = $statStaff ?: $totalStaff;
$statAchieve    = (int) (setting('stat_achievements', '0') ?? '0');$totalAchieve    = $statAchieve ?: $totalAchieve;

$stats = [
    ['num' => $totalPlayers,  'label' => 'Total Players',        'setting' => 'stat_players'],
    ['num' => $totalCreators, 'label' => 'Content Creators',     'setting' => 'stat_creators'],
    ['num' => $totalStaff,    'label' => 'Staff Members',        'setting' => 'stat_staff'],
    ['num' => $totalAchieve,  'label' => 'Tournament Achievements','setting' => 'stat_achievements'],
    ['num' => $community,     'label' => 'Community Members',    'setting' => 'community_members'],
];

$page_title = 'One Team. One Vision. One Goal.';
$page_description = setting('meta_description', 'VELTREX ESPORTS — premium esports organization. One Team. One Vision. One Goal.');
$page_nav = 'home';
$body_class = 'home';
$page_jsonld = [
    '@context' => 'https://schema.org', '@type' => 'WebSite',
    'name' => setting('site_name', 'VELTREX ESPORTS'), 'url' => vtx_config('app.url', current_url()),
];
require __DIR__ . '/includes/header.php';
?>

<!-- ===================== HERO ===================== -->
<section class="hero" aria-label="Hero">
    <div class="hero-bg" aria-hidden="true">
        <img src="<?= e(logo_url(512)) ?>" alt="" width="512" height="512" loading="eager">
    </div>
    <div class="hero-ring" aria-hidden="true"></div>
    <div class="container hero-content reveal">
        <span class="eyebrow"><?= e(setting('tagline', 'ONE TEAM. ONE VISION. ONE GOAL.')) ?></span>
        <h1 class="hero-title">VELTREX <span class="text-gradient">ESPORTS</span></h1>
        <p class="hero-sub"><?= e(setting('tagline', 'ONE TEAM. ONE VISION. ONE GOAL.')) ?></p>
        <p class="lead" style="max-width:640px;margin:0 auto 1.8rem"><?= e(setting('brand_phrase_2', 'THE NEXT GENERATION STARTS HERE.')) ?></p>
        <div class="hero-ctas">
            <a class="btn btn-primary btn-lg" href="<?= e($base) ?>/recruitment.php">Join the Family</a>
            <a class="btn btn-ghost btn-lg" href="<?= e($base) ?>/teams.php">Discover Our Teams</a>
        </div>
    </div>
</section>

<!-- ===================== STATISTICS ===================== -->
<section class="section section-sm" aria-label="Organization statistics">
    <div class="container">
        <div class="grid grid-5 stagger" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr))">
            <?php foreach ($stats as $s): ?>
            <div class="card stat-card reveal">
                <div class="stat-number" data-count="<?= (int) $s['num'] ?>">0</div>
                <div class="stat-label"><?= e($s['label']) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        <p class="text-center muted" style="font-size:12.5px;margin-top:14px">Statistics are managed by administration and reflect current organization data.</p>
    </div>
</section>

<!-- ===================== FEATURED TEAMS ===================== -->
<section class="section section-alt" id="teams" aria-label="Featured teams">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Our roster</span>
            <h2>Featured Teams</h2>
            <p class="lead">Seven competitive divisions. One organization. Competing for glory across the biggest titles.</p>
        </div>
        <div class="grid grid-auto stagger">
            <?php if (!$featuredTeams): ?>
                <p class="muted text-center" style="grid-column:1/-1">No teams published yet. Check back soon.</p>
            <?php endif; ?>
            <?php foreach ($featuredTeams as $team): ?>
            <article class="card team-card reveal">
                <div class="team-logo-wrap">
                    <img class="team-logo" src="<?= e($team['logo'] ? upload_url($team['logo']) : logo_url(256)) ?>" alt="<?= e($team['name']) ?> logo" loading="lazy" width="120" height="120">
                </div>
                <h3 class="team-name"><?= e($team['name']) ?></h3>
                <p class="team-game"><?= e($team['game']) ?></p>
                <span class="badge <?= $team['competitive_status']==='Active'?'badge-green':'badge-muted' ?>"><?= e($team['competitive_status']) ?></span>
                <div class="card-footer">
                    <span class="muted" style="font-size:13px"><?= e(truncate((string)($team['description'] ?? ''), 70)) ?></span>
                    <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/team.php?slug=<?= e(urlencode($team['slug'])) ?>">View</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4 reveal"><a class="btn btn-ghost" href="<?= e($base) ?>/teams.php">View all teams</a></div>
    </div>
</section>

<!-- ===================== FEATURED CREATORS ===================== -->
<section class="section" aria-label="Featured content creators">
    <div class="container">
        <div class="section-head reveal">
            <span class="eyebrow">Community</span>
            <h2>Featured Content Creators</h2>
            <p class="lead">The voices amplifying VeltRex across TikTok, YouTube, Kick and Instagram.</p>
        </div>
        <div class="grid grid-auto stagger">
            <?php if (!$featuredCreators): ?>
                <p class="muted text-center" style="grid-column:1/-1">No creators published yet.</p>
            <?php endif; ?>
            <?php foreach ($featuredCreators as $c): ?>
            <article class="card person-card reveal">
                <div class="person-top">
                    <img class="avatar" src="<?= e($c['profile_image'] ? upload_url($c['profile_image']) : logo_url(128)) ?>" alt="<?= e($c['name']) ?>" loading="lazy" width="64" height="64">
                    <div><h3 class="mt-0 mb-0" style="font-size:1.05rem"><?= e($c['name']) ?></h3><p class="muted mb-0" style="font-size:13px">@<?= e($c['username']) ?></p></div>
                </div>
                <p class="muted" style="font-size:13.5px"><?= e(truncate((string)($c['biography'] ?? ''), 90)) ?></p>
                <div class="card-footer">
                    <span class="badge badge-blue"><?= e($c['main_platform']) ?></span>
                    <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/creator.php?slug=<?= e(urlencode($c['slug'])) ?>">View Profile</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4 reveal"><a class="btn btn-ghost" href="<?= e($base) ?>/creators.php">All creators</a></div>
    </div>
</section>

<!-- ===================== LATEST NEWS ===================== -->
<section class="section section-alt" aria-label="Latest news">
    <div class="container">
        <div class="section-head reveal"><span class="eyebrow">From the desk</span><h2>Latest News</h2></div>
        <div class="grid grid-3 stagger">
            <?php if (!$latestNews): ?><p class="muted text-center" style="grid-column:1/-1">No news published yet.</p><?php endif; ?>
            <?php foreach ($latestNews as $n): ?>
            <article class="card news-card reveal">
                <div class="news-media"><img src="<?= e($n['image'] ? upload_url($n['image']) : logo_url(256)) ?>" alt="" loading="lazy"></div>
                <div class="news-body">
                    <div class="news-meta"><span class="badge"><?= e($n['category'] ?: 'News') ?></span><span><?= e(human_date($n['published_at'] ?: $n['created_at'])) ?></span></div>
                    <h3><?= e($n['title']) ?></h3>
                    <p class="muted"><?= e($n['excerpt'] ?: truncate((string)$n['body'], 120)) ?></p>
                    <a class="btn btn-ghost btn-sm mt-2" href="<?= e($base) ?>/news-article.php?slug=<?= e(urlencode($n['slug'])) ?>">Read more</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4 reveal"><a class="btn btn-ghost" href="<?= e($base) ?>/news.php">All news</a></div>
    </div>
</section>

<!-- ===================== UPCOMING TOURNAMENTS ===================== -->
<section class="section" aria-label="Upcoming tournaments">
    <div class="container">
        <div class="section-head reveal"><span class="eyebrow">Compete</span><h2>Upcoming Tournaments</h2></div>
        <div class="grid grid-3 stagger">
            <?php if (!$upcomingTournaments): ?><p class="muted text-center" style="grid-column:1/-1">No upcoming tournaments scheduled. Check back soon.</p><?php endif; ?>
            <?php foreach ($upcomingTournaments as $t): ?>
            <article class="card tournament-card reveal">
                <div class="t-head"><h3 class="mt-0"><?= e($t['name']) ?></h3><span class="badge badge-blue"><?= e($t['status']) ?></span></div>
                <p class="muted" style="font-size:13.5px"><?= e($t['game']) ?></p>
                <div class="tournament-meta">
                    <span>📅 <?= e(human_date($t['start_date'], 'M j, Y')) ?></span>
                    <span>📍 <?= e($t['is_online'] ? 'Online' : ($t['location'] ?: 'TBA')) ?></span>
                    <?php if ($t['prize_pool']): ?><span>🏆 <?= e($t['prize_pool']) ?></span><?php endif; ?>
                </div>
                <?= $t['description'] ? '<p class="muted" style="font-size:13.5px">' . e(truncate((string)$t['description'], 110)) . '</p>' : '' ?>
            </article>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-4 reveal"><a class="btn btn-ghost" href="<?= e($base) ?>/tournaments.php">All tournaments</a></div>
    </div>
</section>

<!-- ===================== PARTNERS ===================== -->
<section class="section section-alt" aria-label="Partners and sponsors">
    <div class="container">
        <div class="section-head reveal"><span class="eyebrow">Backed by</span><h2>Partners &amp; Sponsors</h2></div>
        <?php if ($partners): ?>
        <div class="marquee reveal">
            <div class="marquee-track">
                <?php foreach ($partners as $p): ?>
                    <?php $inner = '<img src="' . e($p['logo'] ? upload_url($p['logo']) : logo_url(128)) . '" alt="' . e($p['name']) . '" loading="lazy">'; ?>
                    <?php echo $p['website'] ? '<a href="' . e(safe_url($p['website'])) . '" target="_blank" rel="noopener noreferrer">' . $inner . '</a>' : $inner; ?>
                <?php endforeach; ?>
                <?php foreach ($partners as $p): ?><span aria-hidden="true"><img src="<?= e($p['logo'] ? upload_url($p['logo']) : logo_url(128)) ?>" alt="" loading="lazy"></span><?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <p class="muted text-center">Partnerships are managed in admin. No sponsors listed yet.</p>
        <?php endif; ?>
        <div class="text-center mt-4 reveal"><a class="btn btn-ghost" href="<?= e($base) ?>/partners.php">All partners</a></div>
    </div>
</section>

<!-- ===================== DISCORD ===================== -->
<section class="section" aria-label="Discord community">
    <div class="container">
        <div class="discord-panel reveal">
            <span class="eyebrow" style="justify-content:center">Join the family</span>
            <h2>Discord Community</h2>
            <p class="lead" style="max-width:560px;margin:0 auto 1.6rem"><?= e(setting('brand_phrase_4', 'JOIN THE FAMILY. COMPETE FOR GLORY.')) ?> Connect with players, creators and staff in our Discord.</p>
            <a class="btn btn-primary btn-lg" href="<?= e(safe_url(setting('discord_url', 'https://discord.gg/hcPXGVucka') ?? 'https://discord.gg/hcPXGVucka')) ?>" target="_blank" rel="noopener noreferrer">Join our Discord</a>
        </div>
    </div>
</section>

<!-- ===================== RECRUITMENT BANNER ===================== -->
<section class="section section-sm" aria-label="Recruitment">
    <div class="container">
        <div class="recruit-banner reveal">
            <div>
                <span class="eyebrow">Careers</span>
                <h2 style="margin-bottom:.3em">Your Talent. Your Ambition. Our Legacy.</h2>
                <p class="muted mb-0" style="max-width:560px">We're recruiting players, coaches, creators and staff. <?= e(setting('brand_phrase_2', 'THE NEXT GENERATION STARTS HERE.')) ?></p>
            </div>
            <div class="flex gap-2 flex-wrap">
                <a class="btn btn-primary" href="<?= e($base) ?>/recruitment.php">Apply for Staff</a>
                <a class="btn btn-ghost" href="<?= e($base) ?>/creators.php#apply">Apply as Creator</a>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
