<?php
/**
 * VELTREX ADMIN — layout header. Requires admin_require*() called first.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/auth.php';

$admin  = admin_user();
$base   = vtx_base_path();
$adminActive = (string) ($admin_nav ?? '');
$adminTitle  = (string) ($adminTitle ?? $admin_title ?? 'Dashboard');

// Navigation modules (filtered by permission).
$adminModules = [
    ['key' => 'dashboard',   'label' => 'Dashboard',    'url' => '/admin/dashboard.php',   'ico' => '⌂', 'perm' => 'dashboard.view', 'group' => 'Overview'],
    ['key' => 'teams',       'label' => 'Teams',        'url' => '/admin/teams.php',       'ico' => '🛡', 'perm' => 'teams.view', 'group' => 'Esports'],
    ['key' => 'players',     'label' => 'Players',      'url' => '/admin/players.php',     'ico' => '🎮', 'perm' => 'players.view', 'group' => 'Esports'],
    ['key' => 'creators',    'label' => 'Creators',     'url' => '/admin/creators.php',    'ico' => '📹', 'perm' => 'creators.view', 'group' => 'Esports'],
    ['key' => 'staff',       'label' => 'Staff',        'url' => '/admin/staff.php',       'ico' => '👤', 'perm' => 'staff.view', 'group' => 'Esports'],
    ['key' => 'creator-apps','label' => 'Creator Apps', 'url' => '/admin/applications.php','ico' => '📨', 'perm' => 'applications.view', 'group' => 'Recruitment'],
    ['key' => 'staff-apps',  'label' => 'Staff Apps',   'url' => '/admin/staff-applications.php','ico' => '📋', 'perm' => 'applications.view', 'group' => 'Recruitment'],
    ['key' => 'recruitment', 'label' => 'Recruitment',  'url' => '/admin/recruitment.php', 'ico' => '🧭', 'perm' => 'recruitment.view', 'group' => 'Recruitment'],
    ['key' => 'news',        'label' => 'News',         'url' => '/admin/news.php',        'ico' => '📰', 'perm' => 'news.view', 'group' => 'Content'],
    ['key' => 'tournaments', 'label' => 'Tournaments',  'url' => '/admin/tournaments.php', 'ico' => '🏆', 'perm' => 'tournaments.view', 'group' => 'Content'],
    ['key' => 'achievements','label' => 'Achievements', 'url' => '/admin/achievements.php','ico' => '🎖', 'perm' => 'achievements.view', 'group' => 'Content'],
    ['key' => 'partners',    'label' => 'Partners',     'url' => '/admin/partners.php',    'ico' => '🤝', 'perm' => 'partners.view', 'group' => 'Content'],
    ['key' => 'gallery',     'label' => 'Gallery',      'url' => '/admin/gallery.php',     'ico' => '🖼', 'perm' => 'gallery.view', 'group' => 'Content'],
    ['key' => 'media',       'label' => 'Media Library','url' => '/admin/media.php',       'ico' => '🗂', 'perm' => 'gallery.view', 'group' => 'Content'],
    ['key' => 'products',    'label' => 'Store Products','url' => '/admin/products.php',   'ico' => '🛍', 'perm' => 'store.view', 'group' => 'Store'],
    ['key' => 'categories',  'label' => 'Categories',   'url' => '/admin/categories.php',  'ico' => '🏷', 'perm' => 'categories.view', 'group' => 'Store'],
    ['key' => 'orders',      'label' => 'Orders',       'url' => '/admin/orders.php',      'ico' => '📦', 'perm' => 'orders.view', 'group' => 'Store'],
    ['key' => 'customers',   'label' => 'Customers',    'url' => '/admin/customers.php',   'ico' => '🧑', 'perm' => 'customers.view', 'group' => 'Store'],
    ['key' => 'contact',     'label' => 'Contact Messages','url' => '/admin/contact.php','ico' => '✉', 'perm' => 'applications.view', 'group' => 'Content'],
    ['key' => 'emails',      'label' => 'Email Logs',   'url' => '/admin/email-logs.php',  'ico' => '📧', 'perm' => 'emails.view', 'group' => 'System'],
    ['key' => 'users',       'label' => 'Admin Users',  'url' => '/admin/users.php',       'ico' => '🔐', 'perm' => 'users.view', 'group' => 'System'],
    ['key' => 'settings',    'label' => 'Settings',     'url' => '/admin/settings.php',    'ico' => '⚙', 'perm' => 'settings.view', 'group' => 'System'],
];

$groups = [];
foreach ($adminModules as $m) {
    if (!admin_can($m['perm'])) { continue; }
    $groups[$m['group']][] = $m;
}
?><!doctype html>
<html lang="en" dir="ltr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($adminTitle) ?> — VELTREX Admin</title>
<link rel="icon" type="image/png" href="<?= e(logo_url(64)) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/animations.min.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a class="brand" href="<?= e($base) ?>/admin/dashboard.php">
            <img src="<?= e(logo_url(64)) ?>" alt="VELTREX" width="38" height="38" class="brand-logo">
            <span class="brand-text"><span class="brand-name">VELTREX</span><span class="brand-sub">ADMIN</span></span>
        </a>
        <nav class="admin-nav">
            <?php foreach ($groups as $groupName => $navItems): ?>
            <div class="admin-nav-group">
                <h5><?= e($groupName) ?></h5>
                <?php foreach ($navItems as $m): ?>
                <a href="<?= e($base . $m['url']) ?>" class="<?= $adminActive === $m['key'] ? 'active' : '' ?>">
                    <span class="ico" aria-hidden="true"><?= $m['ico'] ?></span><?= e($m['label']) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endforeach; ?>
            <div class="admin-nav-group">
                <a href="<?= e($base) ?>/" target="_blank" rel="noopener"><span class="ico" aria-hidden="true">↗</span>View site</a>
                <a href="<?= e($base) ?>/admin/logout.php"><span class="ico" aria-hidden="true">⎋</span>Logout</a>
            </div>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="flex items-center gap-2">
                <button class="btn btn-ghost btn-sm admin-mobile-toggle" id="admin-mobile-toggle" aria-label="Menu">☰</button>
                <strong><?= e($adminTitle) ?></strong>
            </div>
            <div class="flex items-center gap-2">
                <span class="muted" style="font-size:13px"><?= e($admin['name'] ?? '') ?> · <?= e($admin['role_name'] ?? $admin['role_slug'] ?? '') ?></span>
            </div>
        </header>
        <div class="admin-content">
            <?= render_flash() ?>
