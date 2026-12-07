<?php
/** VELTREX ADMIN — Staff Applications. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('applications.view');
$base=vtx_base_path();
$admins=[];try{$admins=VeltrexDatabase::fetchAll("SELECT id,name FROM admins WHERE status='active' ORDER BY name");}catch(Throwable $e){}

$status=trim((string)($_GET['status'] ?? ''));
$q=trim((string)($_GET['q'] ?? ''));
$archived=(int)($_GET['archived'] ?? 0);
$sort=trim((string)($_GET['sort'] ?? 'created_at'));
$dir=strtoupper((string)($_GET['dir'] ?? 'DESC'))==='ASC'?'ASC':'DESC';
$page=max(1,(int)($_GET['page'] ?? 1));$per=15;
$viewId=(int)($_GET['id'] ?? 0);
$sortable=['created_at','full_name','email','reference','status','position'];if(!in_array($sort,$sortable,true))$sort='created_at';

$where='archived = ?';$params=[$archived];
if($status!==''){$where.=' AND status=?';$params[]=$status;}
if($q!==''){$where.=' AND (full_name LIKE ? OR email LIKE ? OR reference LIKE ? OR position LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like,$like);}

try{
    $total=VeltrexDatabase::count("SELECT COUNT(*) FROM staff_applications WHERE {$where}",$params);
    $apps=VeltrexDatabase::fetchAll("SELECT * FROM staff_applications WHERE {$where} ORDER BY {$sort} {$dir}, id DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);
}catch(Throwable $e){$total=0;$apps=[];}
$qs=http_build_query(array_filter(['status'=>$status,'q'=>$q,'sort'=>$sort,'dir'=>$dir,'archived'=>$archived]));
$pg=paginate($total,$per,$page,$base.'/admin/staff-applications.php'.($qs?'?'.$qs:''));

$view=null;$notes=[];
if($viewId){try{$view=VeltrexDatabase::fetch("SELECT * FROM staff_applications WHERE id=?",[$viewId]);}catch(Throwable $e){}if($view){$notes=VeltrexDatabase::fetchAll("SELECT n.*,a.name AS admin_name FROM application_notes n LEFT JOIN admins a ON a.id=n.admin_id WHERE application_type='staff' AND application_id=? ORDER BY n.created_at DESC",[$viewId]);}}

// ---- Edit staff application (editable fields; uploaded documents preserved; id/reference preserved) ----
if(($_GET['action'] ?? '')==='edit'){
    $editId=(int)($_GET['id'] ?? 0);$edit=null;try{$edit=VeltrexDatabase::fetch("SELECT * FROM staff_applications WHERE id=?",[$editId]);}catch(Throwable $e){}
    if(!$edit){flash('error','Application not found.');redirect($base.'/admin/staff-applications.php');}
    $adminTitle='Edit staff application';$admin_nav='staff-apps';require __DIR__.'/includes/header.php';?>
    <div class="panel"><div class="panel-head"><h3 class="mt-0">Edit application <?= e($edit['reference']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php?id=<?= (int)$edit['id'] ?>">← Back</a></div>
    <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="form-grid"><?= csrf_field() ?>
        <input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><input type="hidden" name="_action" value="update">
        <div class="field"><label>Full name</label><input type="text" name="full_name" value="<?= e($edit['full_name']) ?>" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($edit['email']) ?>" required></div>
        <div class="field"><label>Phone</label><input type="text" name="phone" value="<?= e($edit['phone'] ?? '') ?>"></div>
        <div class="field"><label>Discord</label><input type="text" name="discord_username" value="<?= e($edit['discord_username'] ?? '') ?>"></div>
        <div class="field"><label>Age</label><input type="number" name="age" value="<?= e((string)($edit['age'] ?? '')) ?>"></div>
        <div class="field"><label>Country</label><input type="text" name="country" value="<?= e($edit['country'] ?? '') ?>"></div>
        <div class="field"><label>Position</label><input type="text" name="position" value="<?= e($edit['position'] ?? '') ?>"></div>
        <div class="field"><label>Category</label><input type="text" name="category" value="<?= e($edit['category'] ?? 'Staff') ?>"></div>
        <div class="field"><label>Availability</label><input type="text" name="availability" value="<?= e($edit['availability'] ?? '') ?>"></div>
        <div class="field"><label>Languages</label><input type="text" name="languages" value="<?= e($edit['languages'] ?? '') ?>"></div>
        <div class="field full"><label>Portfolio URL</label><input type="url" name="portfolio_url" value="<?= e($edit['portfolio_url'] ?? '') ?>"></div>
        <div class="field full"><label>LinkedIn URL</label><input type="url" name="linkedin_url" value="<?= e($edit['linkedin_url'] ?? '') ?>"></div>
        <div class="field full"><label>Experience</label><textarea name="previous_experience" rows="3"><?= e($edit['previous_experience'] ?? '') ?></textarea></div>
        <div class="field full"><label>Skills</label><textarea name="skills" rows="2"><?= e($edit['skills'] ?? '') ?></textarea></div>
        <div class="field full"><label>Previous organizations</label><textarea name="previous_organizations" rows="2"><?= e($edit['previous_organizations'] ?? '') ?></textarea></div>
        <div class="field full"><label>Why join?</label><textarea name="why_join" rows="3"><?= e($edit['why_join'] ?? '') ?></textarea></div>
        <div class="field full"><label>What can you bring?</label><textarea name="what_can_you_bring" rows="3"><?= e($edit['what_can_you_bring'] ?? '') ?></textarea></div>
        <div class="form-actions full"><button class="btn btn-primary btn-sm" type="submit">Save changes</button><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php?id=<?= (int)$edit['id'] ?>">Cancel</a></div></form></div>
    <?php require __DIR__.'/includes/footer.php'; return; }

$adminTitle='Staff Applications';$admin_nav='staff-apps';
require __DIR__.'/includes/header.php';
$statuses=['new'=>'New Application','reviewing'=>'Under Review','shortlisted'=>'Shortlisted','interview'=>'Interview','accepted'=>'Accepted','rejected'=>'Rejected','archived'=>'Archived'];
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Staff Applications <span class="muted">(<?= $total ?>)</span></h3>
        <div class="flex gap-2"><a class="btn btn-ghost btn-sm <?= !$archived?'active':'' ?>" href="<?= e($base) ?>/admin/staff-applications.php">Active</a><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php?archived=1">Archived</a></div>
    </div>
    <form class="admin-toolbar" method="get">
        <input type="hidden" name="archived" value="<?= $archived ?>">
        <div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, reference, position…"></div>
        <select name="status"><option value="">All statuses</option><?php foreach($statuses as $v=>$l): ?><option value="<?= e($v) ?>" <?= $status===$v?'selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
    </form>
    <div class="table-wrap"><table class="data"><thead><tr><th>Ref</th><th>Name</th><th>Position</th><th>Email</th><th>When</th><th>Status</th><th></th></tr></thead><tbody>
    <?php if(!$apps): ?><tr><td colspan="7"><div class="empty-state">No applications.</div></td></tr><?php endif; ?>
    <?php foreach($apps as $a): ?><tr><td><?= e($a['reference']) ?></td><td><?= e($a['full_name']) ?></td><td><?= e($a['position']) ?></td><td class="muted" style="font-size:12.5px"><?= e($a['email']) ?></td><td class="muted" style="font-size:12.5px"><?= e(human_date($a['created_at'],'M j, Y')) ?></td><td><span class="status status-<?= e($a['status']) ?>"><?= e($statuses[$a['status']] ?? $a['status']) ?></span></td><td><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php?id=<?= (int)$a['id'] ?>">View</a> <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php?id=<?= (int)$a['id'] ?>">Open</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?= render_pagination($pg) ?>
</div>

<?php if($view): ?>
<div class="panel reveal">
    <div class="panel-head"><h3 class="mt-0"><?= e($view['full_name']) ?> — <?= e($view['reference']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php">Close</a></div>
    <div class="grid grid-2">
        <div>
            <h4>Personal</h4>
            <p class="muted" style="font-size:14px">Email: <?= e($view['email']) ?><br>Phone: <?= e($view['phone'] ?: '—') ?><br>Age: <?= e((string)($view['age'] ?? '—')) ?><br>Country: <?= e($view['country'] ?: '—') ?><br>Discord: <?= e($view['discord_username'] ?: '—') ?></p>
            <h4>Professional</h4>
            <p class="muted" style="font-size:14px">Position: <strong style="color:#fff"><?= e($view['position']) ?></strong><br>Availability: <?= e($view['availability'] ?: '—') ?><br>Languages: <?= e($view['languages'] ?: '—') ?></p>
            <p style="font-size:14px"><span class="muted">Experience:</span><br><?= nl2br(e($view['previous_experience'] ?: '—')) ?></p>
            <p style="font-size:14px"><span class="muted">Skills:</span><br><?= nl2br(e($view['skills'] ?: '—')) ?></p>
            <p style="font-size:14px"><span class="muted">Previous organizations:</span><br><?= nl2br(e($view['previous_organizations'] ?: '—')) ?></p>
            <p class="muted" style="font-size:13px">Portfolio URL: <?= $view['portfolio_url']?'<a href="'.e(safe_url($view['portfolio_url'])).'" target="_blank" rel="noopener">'.e($view['portfolio_url']).'</a>':'—' ?><br>LinkedIn: <?= $view['linkedin_url']?'<a href="'.e(safe_url($view['linkedin_url'])).'" target="_blank" rel="noopener">'.e($view['linkedin_url']).'</a>':'—' ?></p>
            <h4>Why join?</h4><p style="font-size:14px"><?= nl2br(e($view['why_join'] ?? '—')) ?></p>
            <h4>What can you bring?</h4><p style="font-size:14px"><?= nl2br(e($view['what_can_you_bring'] ?: '—')) ?></p>
            <h4>Documents</h4><ul style="font-size:13px">
                <li>CV (PDF): <?= $view['cv_file'] ? '<a href="'.e($base).'/admin/download.php?f='.e(urlencode($view['cv_file'])).'" target="_blank">Download CV</a>' : '—' ?></li>
                <li>Portfolio: <?= $view['portfolio_file'] ? '<a href="'.e($base).'/admin/download.php?f='.e(urlencode($view['portfolio_file'])).'" target="_blank">View portfolio</a>' : '—' ?></li>
            </ul>
        </div>
        <div>
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status">
                <div class="field"><label>Status</label><select name="status"><?php foreach($statuses as $v=>$l): ?><option value="<?= e($v) ?>" <?= $view['status']===$v?'selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                <label class="checkbox" style="margin:10px 0"><input type="checkbox" name="send_email" value="1"> Send notification email</label>
                <div class="field"><label>Optional message</label><textarea name="email_message" rows="2"></textarea></div>
                <button class="btn btn-primary btn-sm" type="submit">Update status</button>
            </form>
            <!-- quick actions: Edit / Approve(Accept) / Reject + Interview -->
            <div class="flex gap-2 flex-wrap mt-3" style="margin-bottom:14px">
                <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/staff-applications.php?action=edit&id=<?= (int)$view['id'] ?>">Edit</a>
                <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status"><input type="hidden" name="status" value="accepted"><input type="hidden" name="send_email" value="1"><button class="btn btn-primary btn-sm" type="submit">Approve</button></form>
                <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status"><input type="hidden" name="status" value="rejected"><input type="hidden" name="send_email" value="1"><button class="btn btn-danger btn-sm" type="submit">Reject</button></form>
                <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status"><input type="hidden" name="status" value="interview"><input type="hidden" name="send_email" value="1"><button class="btn btn-ghost btn-sm" type="submit">Interview</button></form>
            </div>
            <!-- explicit email actions -->
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="send_email">
                <div class="field"><label>Send email</label><select name="email_kind"><option value="shortlisted">Shortlisted</option><option value="interview">Interview invitation</option><option value="accepted">Acceptance</option><option value="rejected">Rejection</option><option value="more_info">Request more info</option></select></div>
                <div class="field"><label>Message</label><textarea name="email_message" rows="2"></textarea></div>
                <button class="btn btn-ghost btn-sm" type="submit">Send</button>
            </form>
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="assign">
                <div class="field"><label>Assign responsible staff</label><select name="assigned_to"><option value="0">— Unassigned</option><?php foreach($admins as $ad): ?><option value="<?= (int)$ad['id'] ?>" <?= (int)$view['assigned_to']===(int)$ad['id']?'selected':'' ?>><?= e($ad['name']) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-ghost btn-sm" type="submit">Assign</button></form>
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="add_note">
                <div class="field"><label>Internal note</label><textarea name="note" rows="2" required></textarea></div>
                <button class="btn btn-ghost btn-sm" type="submit">Add note</button></form>
            <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="archive"><button class="btn btn-danger btn-sm" type="submit" data-confirm="Archive this application?">Archive</button></form>
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" style="display:inline" onsubmit="return confirm('Permanently delete this application? This cannot be undone.')"><?= csrf_field() ?><input type="hidden" name="type" value="staff"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="delete"><button class="btn btn-danger btn-sm" type="submit">Delete</button></form>
            <h4 class="mt-4">Internal notes</h4><div class="notes-list"><?php if(!$notes): ?><p class="muted" style="font-size:13px">No notes.</p><?php endif; ?><?php foreach($notes as $n): ?><div class="note-item"><?= nl2br(e($n['note'])) ?><div class="meta"><?= e($n['admin_name'] ?? 'admin') ?> · <?= e(human_date($n['created_at'],'M j, Y H:i')) ?></div></div><?php endforeach; ?></div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
