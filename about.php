<?php
/** VELTREX — About Us. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$page_title='About Us';
$page_description='About VELTREX ESPORTS — a premium esports organization built on one team, one vision, one goal.';
$page_nav='staff';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Our story</span><h1>About <span class="text-gradient">VeltRex</span></h1></section>
<section class="section section-sm"><div class="container prose reveal">
    <p class="lead">VELTREX ESPORTS is a premium esports organization competing across the biggest mobile and PC titles — Free Fire, VALORANT, FC 26, PUBG Mobile, FC Mobile, eFootball and Blood Strike.</p>
    <h2>Our vision</h2>
    <p><strong>ONE TEAM. ONE VISION. ONE GOAL.</strong> We build a complete organization — competitive players, content creators, staff and community — united around excellence and glory.</p>
    <h2>What we stand for</h2>
    <ul>
        <li><strong>THE NEXT GENERATION STARTS HERE.</strong> We develop talent from the ground up.</li>
        <li><strong>YOUR TALENT. YOUR AMBITION. OUR LEGACY.</strong> Our athletes and creators drive everything we do.</li>
        <li><strong>JOIN THE FAMILY. COMPETE FOR GLORY.</strong> An open, professional community.</li>
    </ul>
    <h2>Structure</h2>
    <p>VeltRex fields competitive rosters, runs a creator network, recruits professional staff, hosts and participates in tournaments, and operates an independent merchandise store. Everything — teams, players, creators, staff, news, tournaments, achievements, partners, gallery, store and recruitment — is managed through our secure administration platform.</p>
    <h2>Get involved</h2>
    <p><a class="btn btn-primary btn-sm" href="<?= e($base) ?>/recruitment.php">Apply for staff</a> <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/creators.php#apply">Apply as creator</a> <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/contact.php">Contact us</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
