<?php
/** VELTREX — reusable staff application form. */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/csrf.php';

$positions = [];
try { $positions = VeltrexDatabase::fetchAll("SELECT id, title FROM staff_positions WHERE is_open=1 ORDER BY sort_order, title"); }
catch (Throwable $e) { $positions = []; }
$selectedPosition = old('position', (string)($_GET['position'] ?? ''));
?>
<form method="post" action="<?= e(vtx_base_path()) ?>/actions/staff-application.php" enctype="multipart/form-data" class="staff-app-form" novalidate>
    <?= csrf_field() ?>
    <div class="sr-only" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

    <fieldset class="panel" style="border:1px solid var(--vtx-border-soft)"><legend>Personal Information</legend>
    <div class="form-grid">
        <div class="field"><label for="sa-name">Full name <span class="req">*</span></label><input id="sa-name" type="text" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
        <div class="field"><label for="sa-email">Email <span class="req">*</span></label><input id="sa-email" type="email" name="email" required maxlength="190" value="<?= e(old('email')) ?>"></div>
        <div class="field"><label for="sa-phone">Phone number</label><input id="sa-phone" type="tel" name="phone" maxlength="50" value="<?= e(old('phone')) ?>"></div>
        <div class="field"><label for="sa-age">Age</label><input id="sa-age" type="number" name="age" min="16" max="99" value="<?= e(old('age')) ?>"></div>
        <div class="field"><label for="sa-country">Country</label><input id="sa-country" type="text" name="country" maxlength="100" value="<?= e(old('country')) ?>"></div>
        <div class="field"><label for="sa-discord">Discord username</label><input id="sa-discord" type="text" name="discord_username" maxlength="100" value="<?= e(old('discord_username')) ?>"></div>
    </div></fieldset>

    <fieldset class="panel" style="border:1px solid var(--vtx-border-soft)"><legend>Professional Information</legend>
    <div class="form-grid">
        <div class="field full"><label for="sa-position">Position applying for <span class="req">*</span></label>
            <select id="sa-position" name="position" required>
                <option value="">Select a position…</option>
                <?php foreach ($positions as $pos): ?><option value="<?= e($pos['title']) ?>" <?= $selectedPosition===$pos['title']?'selected':'' ?>><?= e($pos['title']) ?></option><?php endforeach; ?>
            </select></div>
        <div class="field full"><label for="sa-exp">Previous experience</label><textarea id="sa-exp" name="previous_experience" rows="4" maxlength="4000"><?= e(old('previous_experience')) ?></textarea></div>
        <div class="field full"><label for="sa-skills">Skills</label><textarea id="sa-skills" name="skills" rows="3" maxlength="2000"><?= e(old('skills')) ?></textarea></div>
        <div class="field"><label for="sa-porturl">Portfolio URL</label><input id="sa-porturl" type="url" name="portfolio_url" maxlength="500" value="<?= e(old('portfolio_url')) ?>"></div>
        <div class="field"><label for="sa-linkedin">LinkedIn URL</label><input id="sa-linkedin" type="url" name="linkedin_url" maxlength="500" value="<?= e(old('linkedin_url')) ?>"></div>
        <div class="field full"><label for="sa-prevorg">Previous organizations</label><textarea id="sa-prevorg" name="previous_organizations" rows="3" maxlength="2000"><?= e(old('previous_organizations')) ?></textarea></div>
        <div class="field"><label for="sa-avail">Availability</label><input id="sa-avail" type="text" name="availability" maxlength="150" value="<?= e(old('availability')) ?>" placeholder="e.g. Full-time, 20h/week"></div>
        <div class="field"><label for="sa-langs">Languages</label><input id="sa-langs" type="text" name="languages" maxlength="250" value="<?= e(old('languages')) ?>" placeholder="e.g. English, French, Arabic"></div>
    </div></fieldset>

    <fieldset class="panel" style="border:1px solid var(--vtx-border-soft)"><legend>Additional Information</legend>
    <div class="form-grid">
        <div class="field full"><label for="sa-why">Why do you want to join VeltRex? <span class="req">*</span></label><textarea id="sa-why" name="why_join" required rows="4" maxlength="4000"><?= e(old('why_join')) ?></textarea></div>
        <div class="field full"><label for="sa-bring">What can you bring to the organization?</label><textarea id="sa-bring" name="what_can_you_bring" rows="4" maxlength="4000"><?= e(old('what_can_you_bring')) ?></textarea></div>
        <div class="field"><label for="sa-cv">Upload CV (PDF)</label><input id="sa-cv" type="file" name="cv_file" accept="application/pdf"><span class="hint">PDF only, max 10 MB. Stored securely; accessible to admins only.</span></div>
        <div class="field"><label for="sa-port">Upload portfolio</label><input id="sa-port" type="file" name="portfolio_file" accept="application/pdf,image/png,image/jpeg,image/webp"><span class="hint">PDF or image, max 10 MB.</span></div>
    </div></fieldset>

    <label class="checkbox" style="margin:16px 0"><input type="checkbox" name="privacy_accepted" value="1" required> I accept the <a href="<?= e(vtx_base_path()) ?>/privacy.php" target="_blank">privacy policy</a>. <span class="req">*</span></label>

    <button type="submit" class="btn btn-primary btn-lg">Submit application</button>
</form>
