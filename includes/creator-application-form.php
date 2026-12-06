<?php
/**
 * VELTREX — reusable creator application form (submits to actions/creator-application.php).
 */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
?>
<form method="post" action="<?= e(vtx_base_path()) ?>/actions/creator-application.php" enctype="multipart/form-data" class="creator-app-form" novalidate id="apply">
    <?= csrf_field() ?>
    <?php /* Honeypot */ ?>
    <div class="sr-only" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <input type="hidden" name="form_started" value="<?= time() ?>">

    <fieldset class="panel" style="border:1px solid var(--vtx-border-soft)"><legend>Personal Information</legend>
    <div class="form-grid">
        <div class="field"><label for="ca-name">Full name <span class="req">*</span></label><input id="ca-name" type="text" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
        <div class="field"><label for="ca-gaming">Gaming name <span class="req">*</span></label><input id="ca-gaming" type="text" name="gaming_name" required maxlength="100" value="<?= e(old('gaming_name')) ?>"></div>
        <div class="field"><label for="ca-email">Email <span class="req">*</span></label><input id="ca-email" type="email" name="email" required maxlength="190" value="<?= e(old('email')) ?>"></div>
        <div class="field"><label for="ca-discord">Discord username</label><input id="ca-discord" type="text" name="discord_username" maxlength="100" value="<?= e(old('discord_username')) ?>"></div>
        <div class="field"><label for="ca-age">Age <span class="req">*</span></label><input id="ca-age" type="number" name="age" required min="13" max="99" value="<?= e(old('age')) ?>"></div>
        <div class="field"><label for="ca-country">Country <span class="req">*</span></label><input id="ca-country" type="text" name="country" required maxlength="100" value="<?= e(old('country')) ?>"></div>
    </div></fieldset>

    <fieldset class="panel" style="border:1px solid var(--vtx-border-soft)"><legend>Content Details</legend>
    <div class="form-grid">
        <div class="field"><label for="ca-game">Main game <span class="req">*</span></label><input id="ca-game" type="text" name="main_game" required maxlength="120" value="<?= e(old('main_game')) ?>"></div>
        <div class="field"><label for="ca-platform">Main platform <span class="req">*</span></label>
            <select id="ca-platform" name="main_platform" required>
                <option value="">Select…</option>
                <?php foreach (['TikTok','YouTube','Kick','Instagram','Twitch','Facebook','Other'] as $pl): ?><option value="<?= e($pl) ?>" <?= old('main_platform')===$pl?'selected':'' ?>><?= e($pl) ?></option><?php endforeach; ?>
            </select></div>
        <div class="field full"><label>Content platforms <span class="req">*</span></label>
            <div class="flex gap-2 flex-wrap">
                <?php foreach (['TikTok','YouTube','Kick','Instagram','Twitch','Facebook','Other'] as $pl): ?>
                <label class="checkbox"><input type="checkbox" name="content_platforms[]" value="<?= e($pl) ?>"> <?= e($pl) ?></label>
                <?php endforeach; ?>
            </div></div>
        <div class="field full"><label for="ca-social">Social media links</label><textarea id="ca-social" name="social_links" rows="3" placeholder="One URL per line"><?= e(old('social_links')) ?></textarea></div>
        <div class="field"><label for="ca-followers">Followers / subscribers</label><input id="ca-followers" type="number" name="followers" min="0" value="<?= e(old('followers','0')) ?>"></div>
        <div class="field"><label for="ca-views">Average views</label><input id="ca-views" type="number" name="average_views" min="0" value="<?= e(old('average_views','0')) ?>"></div>
        <div class="field full"><label for="ca-exp">Content experience</label><textarea id="ca-exp" name="content_experience" rows="4" maxlength="3000"><?= e(old('content_experience')) ?></textarea></div>
        <div class="field full"><label for="ca-why">Why do you want to join VeltRex? <span class="req">*</span></label><textarea id="ca-why" name="why_join" required rows="4" maxlength="3000"><?= e(old('why_join')) ?></textarea></div>
    </div></fieldset>

    <fieldset class="panel" style="border:1px solid var(--vtx-border-soft)"><legend>Media</legend>
    <div class="form-grid">
        <div class="field"><label for="ca-pic">Upload profile picture</label><input id="ca-pic" type="file" name="profile_picture" accept="image/png,image/jpeg,image/webp"><span class="hint">PNG/JPG/WEBP, max 5 MB.</span></div>
        <div class="field"><label for="ca-port">Upload portfolio or media examples</label><input id="ca-port" type="file" name="portfolio" accept="image/png,image/jpeg,image/webp,application/pdf"><span class="hint">Image or PDF, max 10 MB.</span></div>
        <div class="field full"><label for="ca-porturl">Portfolio URL</label><input id="ca-porturl" type="url" name="portfolio_url" maxlength="500" value="<?= e(old('portfolio_url')) ?>"></div>
    </div></fieldset>

    <label class="checkbox" style="margin:16px 0"><input type="checkbox" name="terms_accepted" value="1" required> I accept the <a href="<?= e(vtx_base_path()) ?>/terms.php" target="_blank">terms &amp; conditions</a> and <a href="<?= e(vtx_base_path()) ?>/privacy.php" target="_blank">privacy policy</a>. <span class="req">*</span></label>

    <button type="submit" class="btn btn-primary btn-lg">Submit application</button>
</form>
