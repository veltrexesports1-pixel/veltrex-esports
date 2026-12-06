<?php
/** VELTREX — Contact Us. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$base=vtx_base_path();
$page_title='Contact Us';$page_description='Contact VELTREX ESPORTS. Get in touch via the form, Instagram, Discord or email.';$page_nav='staff';
require __DIR__.'/includes/header.php';

$instagram=setting('instagram_url','https://www.instagram.com/veltrex_esports/') ?? '';
$discord=setting('discord_url','https://discord.gg/hcPXGVucka') ?? '';
$email=setting('contact_email','contact@veltrex.esports') ?? '';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Get in touch</span><h1>Contact <span class="text-gradient">Us</span></h1><p class="lead">Questions, partnerships, press — we read everything.</p></section>

<section class="section section-sm"><div class="container" style="max-width:1000px">
    <div class="grid" style="grid-template-columns:1.5fr 1fr;gap:28px" class="contact-grid">
        <div class="card reveal">
            <h2>Send a message</h2>
            <?= render_flash() ?>
            <form method="post" action="<?= e($base) ?>/actions/contact.php" novalidate>
                <?= csrf_field() ?>
                <div class="sr-only" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                <div class="form-grid">
                    <div class="field"><label for="ct-name">Full name <span class="req">*</span></label><input id="ct-name" type="text" name="full_name" required maxlength="150" value="<?= e(old('full_name')) ?>"></div>
                    <div class="field"><label for="ct-email">Email <span class="req">*</span></label><input id="ct-email" type="email" name="email" required maxlength="190" value="<?= e(old('email')) ?>"></div>
                    <div class="field full"><label for="ct-subject">Subject <span class="req">*</span></label><input id="ct-subject" type="text" name="subject" required maxlength="250" value="<?= e(old('subject')) ?>"></div>
                    <div class="field full"><label for="ct-message">Message <span class="req">*</span></label><textarea id="ct-message" name="message" required maxlength="5000" rows="6"><?= e(old('message')) ?></textarea></div>
                </div>
                <button type="submit" class="btn btn-primary mt-3">Send message</button>
            </form>
        </div>

        <div class="flex" style="flex-direction:column;gap:16px">
            <div class="card reveal"><h3>Contact methods</h3>
                <ul style="line-height:2">
                    <li>📧 <a href="mailto:<?= e(header_safe($email)) ?>"><?= e($email) ?></a></li>
                    <?php if($instagram): ?><li>📸 <a href="<?= e(safe_url($instagram)) ?>" target="_blank" rel="noopener noreferrer">Instagram</a></li><?php endif; ?>
                    <?php if($discord): ?><li>💬 <a href="<?= e(safe_url($discord)) ?>" target="_blank" rel="noopener noreferrer">Discord</a></li><?php endif; ?>
                </ul>
            </div>
            <div class="card reveal"><h3>Follow us</h3>
                <div class="social-row">
                    <?php if($instagram): ?><a href="<?= e(safe_url($instagram)) ?>" target="_blank" rel="noopener noreferrer">Instagram</a><?php endif; ?>
                    <?php if($discord): ?><a href="<?= e(safe_url($discord)) ?>" target="_blank" rel="noopener noreferrer">Discord</a><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div></section>
<style>@media(max-width:860px){.contact-grid{grid-template-columns:1fr!important}}</style>
<?php require __DIR__.'/includes/footer.php'; ?>
