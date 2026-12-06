<?php
/** VELTREX — Staff recruitment. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base=vtx_base_path();
try{$positions=VeltrexDatabase::fetchAll("SELECT * FROM staff_positions WHERE is_open=1 ORDER BY sort_order,title");}catch(Throwable $e){$positions=[];}

$page_title='Recruitment';$page_description='VELTREX ESPORTS staff recruitment. Apply for Esports Manager, Coach, Graphic Designer, Video Editor, Marketing and more.';$page_nav='staff';
require __DIR__.'/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Careers</span><h1>Staff <span class="text-gradient">Recruitment</span></h1><p class="lead"><?= e(setting('brand_phrase_3','YOUR TALENT. YOUR AMBITION. OUR LEGACY.')) ?></p></section>

<section class="section section-sm"><div class="container">
    <h2 class="reveal">Available positions</h2>
    <div class="grid grid-auto stagger" style="margin-bottom:40px">
        <?php if(!$positions): ?><p class="muted">No open positions right now.</p><?php endif; ?>
        <?php foreach($positions as $p): ?>
        <div class="card reveal">
            <h3 class="mt-0"><?= e($p['title']) ?></h3>
            <?= $p['description'] ? '<p class="muted" style="font-size:13.5px">'.e($p['description']).'</p>' : '' ?>
            <a class="btn btn-ghost btn-sm" href="#apply" onclick="var s=document.getElementById('sa-position');if(s){s.value='<?= e(addslashes($p['title'])) ?>';}">Apply for this role</a>
        </div>
        <?php endforeach; ?>
    </div>
</div></section>

<section class="section section-alt" id="apply" aria-label="Staff application"><div class="container" style="max-width:900px">
    <div class="section-head reveal"><span class="eyebrow">Apply</span><h2>Staff Application</h2><p class="lead">Tell us about yourself. Required fields are marked.</p></div>
    <?= render_flash() ?>
    <div class="reveal"><?php require __DIR__.'/includes/staff-application-form.php'; ?></div>
</div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
