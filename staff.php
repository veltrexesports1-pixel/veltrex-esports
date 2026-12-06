<?php
/** VELTREX — Staff directory. */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/database.php';

$base = vtx_base_path();
$role = trim((string)($_GET['role'] ?? ''));
try {
    $where="status='active' AND publish_state='published'"; $params=[];
    if ($role!=='') { $where.=' AND role = ?'; $params[]=$role; }
    $staff = VeltrexDatabase::fetchAll("SELECT s.*, t.name AS team_name FROM staff s LEFT JOIN teams t ON t.id=s.team_id WHERE {$where} ORDER BY s.sort_order, s.name", $params);
    $roles = VeltrexDatabase::fetchAll("SELECT DISTINCT role FROM staff WHERE status='active' ORDER BY role");
} catch (Throwable $e) { $staff=[]; $roles=[]; }

$page_title='Staff';
$page_description='Meet the VELTREX ESPORTS staff — managers, coaches, creative, marketing and operations.';
$page_nav='staff';
require __DIR__ . '/includes/header.php';
?>
<section class="page-header container"><span class="eyebrow" style="justify-content:center">Organization</span><h1>Our <span class="text-gradient">Staff</span></h1><p class="lead">The people building VeltRex.</p>
    <div style="margin-top:18px"><a class="btn btn-primary" href="<?= e($base) ?>/recruitment.php">Join our staff</a></div>
</section>
<section class="section section-sm"><div class="container">
    <?php if ($roles): ?><div class="filter-chips" style="margin-bottom:24px"><a href="<?= e($base) ?>/staff.php" class="<?= $role===''?'active':'' ?>">All</a><?php foreach($roles as $r): ?><a href="<?= e($base) ?>/staff.php?role=<?= e(urlencode($r['role'])) ?>" class="<?= $role===$r['role']?'active':'' ?>"><?= e($r['role']) ?></a><?php endforeach; ?></div><?php endif; ?>
    <div class="grid grid-auto stagger">
        <?php if(!$staff): ?><p class="muted text-center" style="grid-column:1/-1">Staff profiles are being added.</p><?php endif; ?>
        <?php foreach($staff as $s): ?>
        <article class="card person-card reveal">
            <img class="avatar avatar-lg" src="<?= e($s['photo'] ? upload_url($s['photo']) : logo_url(128)) ?>" alt="<?= e($s['name']) ?>" loading="lazy" width="110" height="110">
            <h3 class="mt-2 mb-0" style="font-size:1.1rem"><?= e($s['name']) ?></h3>
            <p class="muted mb-0" style="font-size:13.5px;color:var(--vtx-neon)"><?= e($s['role']) ?></p>
            <?php if($s['team_name']): ?><p class="muted mb-0" style="font-size:12.5px"><?= e($s['team_name']) ?></p><?php endif; ?>
            <?php if($s['country']): ?><p class="muted mb-0" style="font-size:12.5px"><?= e($s['country']) ?></p><?php endif; ?>
            <p class="muted mt-2" style="font-size:13.5px"><?= e(truncate((string)($s['biography'] ?? ''),110)) ?></p>
        </article>
        <?php endforeach; ?>
    </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
