<?php
/** VELTREX — creator application success page with reference number. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$base=vtx_base_path();
$ref = trim((string)($_GET['ref'] ?? ''));
$ref = preg_replace('/[^A-Za-z0-9\-]/', '', $ref);

$page_title='Application received';$page_description='Your VeltRex creator application has been received.';$page_nav='creators';
require __DIR__.'/includes/header.php';
?>
<section class="section"><div class="container" style="max-width:640px">
    <div class="card reveal success-panel" style="text-align:center">
        <div class="success-icon">✓</div>
        <span class="eyebrow" style="justify-content:center">Creator program</span>
        <h1>Application received</h1>
        <p class="lead">Thank you! Your creator application has been submitted successfully.</p>
        <?php if($ref): ?>
        <div class="card" style="background:var(--vtx-bg-2);margin:18px 0">
            <p class="muted mb-1" style="font-size:12px;text-transform:uppercase;letter-spacing:.12em">Application reference</p>
            <p style="font-size:1.5rem;font-weight:800;color:var(--vtx-neon);letter-spacing:.05em;margin:0"><?= e($ref) ?></p>
        </div>
        <p class="muted" style="font-size:13.5px">Please keep this reference number. A confirmation email has been sent to you, and our team has been notified.</p>
        <?php endif; ?>
        <div class="flex gap-2" style="justify-content:center;margin-top:22px">
            <a class="btn btn-primary" href="<?= e($base) ?>/creators.php">Back to Creators</a>
            <a class="btn btn-ghost" href="<?= e($base) ?>/index.php">Home</a>
        </div>
    </div>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
