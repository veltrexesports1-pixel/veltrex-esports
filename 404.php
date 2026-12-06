<?php
/** VELTREX — custom 404. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
if (!headers_sent()) { http_response_code(404); }
$base=vtx_base_path();
$page_title='Page not found';$page_description='The page you are looking for does not exist.';$page_nav='';
require __DIR__.'/includes/header.php';
?>
<section class="section" style="min-height:60vh;display:flex;align-items:center"><div class="container text-center reveal">
    <p class="eyebrow" style="justify-content:center">Error 404</p>
    <h1 style="font-size:clamp(3rem,10vw,7rem);margin:.2em 0">404</h1>
    <p class="lead">This page doesn't exist or has moved.</p>
    <div class="flex gap-2 flex-wrap" style="justify-content:center;margin-top:24px">
        <a class="btn btn-primary" href="<?= e($base) ?>/index.php">Back home</a>
        <a class="btn btn-ghost" href="<?= e($base) ?>/contact.php">Contact us</a>
    </div>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
