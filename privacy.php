<?php
/** VELTREX — Privacy Policy. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$base=vtx_base_path();
$page_title='Privacy Policy';$page_description='VELTREX ESPORTS privacy policy.';$page_nav='';
require __DIR__.'/includes/header.php';
$email=setting('contact_email','contact@veltrex.esports') ?? '';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Legal</span><h1>Privacy Policy</h1></section>
<section class="section section-sm"><div class="container prose reveal">
    <p class="muted">Last updated: <?= e(date('F j, Y')) ?></p>
    <p>This Privacy Policy explains how VELTREX ESPORTS ("VeltRex", "we", "us") collects, uses and protects information when you use our website, submit applications, contact us, or shop in the VeltRex Store.</p>
    <h2>1. Information we collect</h2>
    <ul>
        <li><strong>Account &amp; contact data:</strong> name, email, phone, Discord username, country, age.</li>
        <li><strong>Application data:</strong> for creator and staff applications — professional info, social links, uploaded CV, portfolio and media.</li>
        <li><strong>Order data:</strong> shipping address, city, postal code, order contents, payment method choice.</li>
        <li><strong>Technical data:</strong> IP address, browser/session data for security and rate limiting.</li>
    </ul>
    <h2>2. How we use information</h2>
    <p>To operate the website, evaluate applications, fulfil orders, send transactional emails (application status, order confirmations, shipping), respond to messages, secure our systems and comply with legal obligations.</p>
    <h2>3. Legal basis</h2>
    <p>We process data to perform a requested action, for legitimate interests (security, recruitment, operations), with your consent where required, and to comply with law.</p>
    <h2>4. Sharing</h2>
    <p>We do not sell personal data. We share with trusted service providers only as needed (e.g. email delivery, hosting, shipping) and disclose when legally required.</p>
    <h2>5. Store payments</h2>
    <p>VeltRex Store supports <strong>Cash on Delivery</strong> and <strong>Bank Transfer</strong>. We do not implement third-party payment gateways; card data is never collected or stored.</p>
    <h2>6. Uploads &amp; security</h2>
    <p>Uploaded files are stored securely with randomized names, validated types, size limits, PHP execution disabled, and private CV access restricted to administrators. Passwords are hashed. We use CSRF protection, prepared statements and rate limiting.</p>
    <h2>7. Retention</h2>
    <p>We retain data only as long as needed for the purposes above, legal requirements and legitimate record-keeping.</p>
    <h2>8. Your rights</h2>
    <p>Depending on your jurisdiction you may access, correct, delete, export or restrict your data, or object to processing. Contact us to exercise these rights.</p>
    <h2>9. Cookies</h2>
    <p>We use strictly necessary session cookies for security and cart functionality. No advertising trackers are set by this platform.</p>
    <h2>10. Contact</h2>
    <p>Privacy questions: <a href="mailto:<?= e(header_safe($email)) ?>"><?= e($email) ?></a>.</p>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
