<?php
/**
 * VELTREX ESPORTS — global header.
 *
 * Set before including:
 *   $page_title, $page_description, $page_og_image, $page_canonical,
 *   $page_jsonld (array), $body_class, $page_nav (active key)
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

$siteName   = setting('site_name', 'VELTREX ESPORTS') ?? 'VELTREX ESPORTS';
$pageTitle  = isset($page_title) ? (string) $page_title : '';
$pageDesc   = (string) ($page_description ?? setting('meta_description', 'VELTREX ESPORTS — premium esports organization. One Team. One Vision. One Goal.') ?? '');
$pageTitle  = vtx_meta_title($pageTitle);
$canonical  = (string) ($page_canonical ?? current_url());
$ogImage    = (string) ($page_og_image ?? asset(setting('og_image', 'public/logo.png') ?? 'public/logo.png'));
if (!str_starts_with($ogImage, 'http')) {
    $ogImage = vtx_config('app.url', '') . '/' . ltrim($ogImage, '/');
}
$locale     = vtx_locale();
$htmlDir    = vtx_is_rtl() ? 'rtl' : 'ltr';
$htmlLang   = $locale;
$base       = vtx_base_path();
$activeNav  = (string) ($page_nav ?? '');

$instagram  = setting('instagram_url', 'https://www.instagram.com/veltrex_esports/') ?? '';
$discord    = setting('discord_url', 'https://discord.gg/hcPXGVucka') ?? '';
$contactEmail = setting('contact_email', 'contact@veltrex.esports') ?? '';

// Structured data: organization + website.
$jsonLdOrg = [
    '@context' => 'https://schema.org',
    '@type'    => 'SportsOrganization',
    'name'     => $siteName,
    'url'      => vtx_config('app.url', current_url()),
    'logo'     => vtx_config('app.url', '') . '/public/logo.png',
    'slogan'   => setting('tagline', 'ONE TEAM. ONE VISION. ONE GOAL.'),
    'sport'    => 'Esports',
    'sameAs'   => array_values(array_filter([$instagram, $discord, setting('twitter_url'), setting('tiktok_url'), setting('youtube_url'), setting('kick_url'), setting('facebook_url')])),
    'email'    => $contactEmail,
];

// Primary nav structure with dropdowns.
$nav = [
    ['key' => 'home',      'label' => __('nav.home'),      'url' => $base . '/index.php'],
    ['key' => 'teams',     'label' => __('nav.teams'),     'url' => $base . '/teams.php',
     'children' => [
        ['label' => 'All Teams', 'url' => $base . '/teams.php'],
        ['label' => 'Players',   'url' => $base . '/players.php'],
        ['label' => 'Achievements','url' => $base . '/achievements.php'],
        ['label' => 'Tournaments','url' => $base . '/tournaments.php'],
     ]],
    ['key' => 'creators',  'label' => __('nav.creators'),  'url' => $base . '/creators.php',
     'children' => [
        ['label' => 'All Creators', 'url' => $base . '/creators.php'],
        ['label' => 'Apply as Creator', 'url' => $base . '/creators.php#apply'],
     ]],
    ['key' => 'staff',     'label' => __('nav.staff'),     'url' => $base . '/staff.php',
     'children' => [
        ['label' => 'Our Staff', 'url' => $base . '/staff.php'],
        ['label' => 'Recruitment', 'url' => $base . '/recruitment.php'],
        ['label' => 'About Us', 'url' => $base . '/about.php'],
     ]],
    ['key' => 'news',      'label' => __('nav.news'),      'url' => $base . '/news.php'],
    ['key' => 'partners',  'label' => __('nav.partners'),  'url' => $base . '/partners.php'],
    ['key' => 'store',     'label' => __('nav.store'),     'url' => $base . '/store/index.php',
     'children' => [
        ['label' => 'All Products', 'url' => $base . '/store/index.php'],
        ['label' => 'Cart', 'url' => $base . '/store/cart.php'],
     ]],
];
?><!doctype html>
<html lang="<?= e($htmlLang) ?>" dir="<?= e($htmlDir) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#08080D">
<meta name="color-scheme" content="dark">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<meta name="robots" content="index,follow">
<meta name="generator" content="VELTREX ESPORTS">
<meta name="application-name" content="<?= e($siteName) ?>">

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($siteName) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:locale" content="<?= e(match($locale){'fr'=>'fr_FR','ar'=>'ar_AR',default=>'en_US'}) ?>">

<!-- Twitter Card -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($pageDesc) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">

<link rel="icon" type="image/png" href="<?= e(logo_url(64)) ?>">
<link rel="apple-touch-icon" href="<?= e(logo_url(128)) ?>">

<!-- Premium typography with system fallback -->
<link rel="preconnect" href="https://fonts.googleapis.com" crossorigin>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" media="print" onload="this.media='all'">
<noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap"></noscript>

<link rel="stylesheet" href="<?= e(asset('assets/css/style.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/responsive.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/animations.min.css')) ?>">

<?= json_ld($jsonLdOrg) ?>
<?php if (!empty($page_jsonld)) { echo json_ld($page_jsonld); } ?>

<?php if (setting('analytics_id')): ?>
<script defer src="<?= e(asset('assets/js/analytics.js')) ?>" data-id="<?= e(setting('analytics_id')) ?>"></script>
<?php endif; ?>
</head>
<body class="<?= e((string) ($body_class ?? '')) ?>" data-base="<?= e($base) ?>">
<a class="skip-link" href="#main">Skip to content</a>

<!-- Animated background layers -->
<div class="bg-grid" aria-hidden="true"></div>
<div class="bg-glow bg-glow-1" aria-hidden="true"></div>
<div class="bg-glow bg-glow-2" aria-hidden="true"></div>
<canvas id="particle-canvas" aria-hidden="true"></canvas>

<header class="site-header" id="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e($base . '/index.php') ?>" aria-label="<?= e($siteName) ?> home">
            <img src="<?= e(logo_url(128)) ?>" alt="<?= e($siteName) ?> logo" class="brand-logo" width="44" height="44" loading="eager">
            <span class="brand-text">
                <span class="brand-name">VELTREX</span>
                <span class="brand-sub">ESPORTS</span>
            </span>
        </a>

        <nav class="main-nav" id="main-nav" aria-label="Primary">
            <ul class="nav-list">
                <?php foreach ($nav as $item): ?>
                <li class="nav-item<?= !empty($item['children']) ? ' has-dropdown' : '' ?><?= $activeNav === $item['key'] ? ' is-active' : '' ?>">
                    <a class="nav-link" href="<?= e($item['url']) ?>"<?= !empty($item['children']) ? ' aria-haspopup="true" aria-expanded="false"' : '' ?>>
                        <?= e($item['label']) ?>
                        <?php if (!empty($item['children'])): ?><span class="caret" aria-hidden="true">▾</span><?php endif; ?>
                    </a>
                    <?php if (!empty($item['children'])): ?>
                    <ul class="dropdown">
                        <?php foreach ($item['children'] as $child): ?>
                        <li><a href="<?= e($child['url']) ?>"><?= e($child['label']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <div class="header-actions">
            <div class="lang-switch" aria-label="Language">
                <a href="?lang=en" class="<?= vtx_locale()==='en'?'active':'' ?>" title="English">EN</a>
                <a href="?lang=fr" class="<?= vtx_locale()==='fr'?'active':'' ?>" title="Français">FR</a>
                <a href="?lang=ar" class="<?= vtx_locale()==='ar'?'active':'' ?>" title="العربية">AR</a>
            </div>
            <a class="btn btn-primary btn-sm header-cta" href="<?= e($base . '/recruitment.php') ?>">Join the Family</a>
            <a class="cart-link" href="<?= e($base . '/store/cart.php') ?>" aria-label="Shopping cart">
                <span class="cart-icon" aria-hidden="true">🛒</span>
                <span class="cart-count" id="cart-count">0</span>
            </a>
            <button class="nav-toggle" id="nav-toggle" aria-label="Open menu" aria-expanded="false" aria-controls="main-nav">
                <span></span><span></span><span></span>
            </button>
        </div>
    </div>
</header>

<main id="main">
<?= render_flash() ?>
