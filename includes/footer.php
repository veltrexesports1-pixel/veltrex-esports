<?php
/**
 * VELTREX ESPORTS — global footer.
 */
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$siteName   = setting('site_name', 'VELTREX ESPORTS') ?? 'VELTREX ESPORTS';
$base       = vtx_base_path();
$instagram  = setting('instagram_url', 'https://www.instagram.com/veltrex_esports/') ?? '';
$discord    = setting('discord_url', 'https://discord.gg/hcPXGVucka') ?? '';
$twitter    = setting('twitter_url') ?? '';
$tiktok     = setting('tiktok_url') ?? '';
$youtube    = setting('youtube_url') ?? '';
$kick       = setting('kick_url') ?? '';
$email      = setting('contact_email', 'contact@veltrex.esports') ?? '';
$year       = date('Y');
?>
</main>

<footer class="site-footer">
    <div class="footer-glow" aria-hidden="true"></div>
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand" href="<?= e($base . '/index.php') ?>" aria-label="<?= e($siteName) ?> home">
                <img src="<?= e(logo_url(128)) ?>" alt="<?= e($siteName) ?> logo" class="brand-logo" width="48" height="48" loading="lazy">
                <span class="brand-text"><span class="brand-name">VELTREX</span><span class="brand-sub">ESPORTS</span></span>
            </a>
            <p class="footer-tagline"><?= e(setting('tagline', 'ONE TEAM. ONE VISION. ONE GOAL.')) ?></p>
            <p class="footer-desc">Premium esports organization. The next generation starts here. Your talent. Your ambition. Our legacy.</p>
            <?php if ($discord): ?>
            <a class="btn btn-primary btn-sm discord-btn" href="<?= e(safe_url($discord)) ?>" target="_blank" rel="noopener noreferrer">Join our Discord</a>
            <?php endif; ?>
        </div>

        <div class="footer-col">
            <h4>Navigate</h4>
            <ul>
                <li><a href="<?= e($base) ?>/index.php">Home</a></li>
                <li><a href="<?= e($base) ?>/about.php">About Us</a></li>
                <li><a href="<?= e($base) ?>/teams.php">Teams</a></li>
                <li><a href="<?= e($base) ?>/players.php">Players</a></li>
                <li><a href="<?= e($base) ?>/creators.php">Content Creators</a></li>
                <li><a href="<?= e($base) ?>/staff.php">Staff</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Organization</h4>
            <ul>
                <li><a href="<?= e($base) ?>/achievements.php">Achievements</a></li>
                <li><a href="<?= e($base) ?>/tournaments.php">Tournaments</a></li>
                <li><a href="<?= e($base) ?>/news.php">News</a></li>
                <li><a href="<?= e($base) ?>/partners.php">Partners &amp; Sponsors</a></li>
                <li><a href="<?= e($base) ?>/gallery.php">Gallery</a></li>
                <li><a href="<?= e($base) ?>/recruitment.php">Recruitment</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Store &amp; Support</h4>
            <ul>
                <li><a href="<?= e($base) ?>/store/index.php">VeltRex Store</a></li>
                <li><a href="<?= e($base) ?>/store/cart.php">Cart</a></li>
                <li><a href="<?= e($base) ?>/store/track.php">Order Tracking</a></li>
                <li><a href="<?= e($base) ?>/contact.php">Contact Us</a></li>
                <li><a href="<?= e($base) ?>/privacy.php">Privacy Policy</a></li>
                <li><a href="<?= e($base) ?>/terms.php">Terms &amp; Conditions</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>Connect</h4>
            <ul class="social-list">
                <?php if ($instagram): ?><li><a href="<?= e(safe_url($instagram)) ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram">Instagram</a></li><?php endif; ?>
                <?php if ($discord): ?><li><a href="<?= e(safe_url($discord)) ?>" target="_blank" rel="noopener noreferrer" aria-label="Discord">Discord</a></li><?php endif; ?>
                <?php if ($twitter): ?><li><a href="<?= e(safe_url($twitter)) ?>" target="_blank" rel="noopener noreferrer" aria-label="X / Twitter">X / Twitter</a></li><?php endif; ?>
                <?php if ($tiktok): ?><li><a href="<?= e(safe_url($tiktok)) ?>" target="_blank" rel="noopener noreferrer" aria-label="TikTok">TikTok</a></li><?php endif; ?>
                <?php if ($youtube): ?><li><a href="<?= e(safe_url($youtube)) ?>" target="_blank" rel="noopener noreferrer" aria-label="YouTube">YouTube</a></li><?php endif; ?>
                <?php if ($kick): ?><li><a href="<?= e(safe_url($kick)) ?>" target="_blank" rel="noopener noreferrer" aria-label="Kick">Kick</a></li><?php endif; ?>
            </ul>
            <p class="footer-contact">
                <span class="muted">Email</span><br>
                <a href="mailto:<?= e(header_safe($email)) ?>"><?= e($email) ?></a>
            </p>
        </div>
    </div>

    <div class="footer-bottom container">
        <p>&copy; <?= e((string) $year) ?> <?= e($siteName) ?>. All rights reserved. <span class="muted">Built for glory.</span></p>
        <p class="footer-legal">
            <a href="<?= e($base) ?>/privacy.php">Privacy</a>
            <a href="<?= e($base) ?>/terms.php">Terms</a>
        </p>
    </div>
</footer>

<script src="<?= e(asset('assets/js/animations.min.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/main.min.js')) ?>" defer></script>
<script src="<?= e(asset('assets/js/store.min.js')) ?>" defer></script>
</body>
</html>
