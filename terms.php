<?php
/** VELTREX — Terms & Conditions. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$base=vtx_base_path();
$page_title='Terms & Conditions';$page_description='VELTREX ESPORTS terms & conditions.';$page_nav='';
require __DIR__.'/includes/header.php';
$email=setting('contact_email','contact@veltrex.esports') ?? '';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Legal</span><h1>Terms &amp; Conditions</h1></section>
<section class="section section-sm"><div class="container prose reveal">
    <p class="muted">Last updated: <?= e(date('F j, Y')) ?></p>
    <h2>1. Acceptance</h2>
    <p>By using this website, submitting applications, or placing orders, you agree to these Terms. If you disagree, please do not use the site.</p>
    <h2>2. Content &amp; intellectual property</h2>
    <p>All branding, logos, designs, text and media belong to VELTREX ESPORTS or its licensors. The VeltRex name and logo may not be used without permission. User-submitted application materials remain yours but are licensed to VeltRex for evaluation.</p>
    <h2>3. Recruitment</h2>
    <p>Submitting an application does not create employment or a contractual relationship. Application data is handled per our Privacy Policy. VeltRex may accept, reject, shortlist, interview or archive applications at its discretion. Submitted content must be accurate and yours to share.</p>
    <h2>4. VeltRex Store</h2>
    <ul>
        <li>Orders are subject to product availability and stock.</li>
        <li>Prices are displayed in the indicated currency; discounts shown where applicable.</li>
        <li>Payment methods: <strong>Cash on Delivery</strong> and <strong>Bank Transfer</strong>. No fake or third-party gateway payments are processed.</li>
        <li>Order status updates and shipping notifications are sent by email.</li>
        <li>We reserve the right to cancel orders (e.g. stock or fraud) and notify you.</li>
    </ul>
    <h2>5. Order tracking</h2>
    <p>Order status can be tracked with your order number; order history is available for your submitted email. Keep your order number and email for support.</p>
    <h2>6. Acceptable use</h2>
    <p>Do not abuse, attack, scrape excessively, attempt unauthorized access, upload malicious files, or submit unlawful content. We may block abusive use.</p>
    <h2>7. Discord &amp; external links</h2>
    <p>Third-party links (Discord, Instagram, socials, sponsors) are provided for convenience; we are not responsible for external content. Discord has its own terms.</p>
    <h2>8. Disclaimer &amp; liability</h2>
    <p>The site is provided "as is". We disclaim warranties to the extent permitted by law and limit liability for indirect or consequential loss.</p>
    <h2>9. Governing law</h2>
    <p>These terms are governed by the laws applicable at VeltRex's principal location, without prejudice to mandatory consumer protections.</p>
    <h2>10. Changes</h2>
    <p>We may update these terms; continued use after changes constitutes acceptance.</p>
    <h2>11. Contact</h2>
    <p>Questions: <a href="mailto:<?= e(header_safe($email)) ?>"><?= e($email) ?></a>.</p>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
