<?php
/** VELTREX ADMIN — Creator Applications. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('applications.view');
$base=vtx_base_path();

// admins for assignment
$admins=[];try{$admins=VeltrexDatabase::fetchAll("SELECT id,name FROM admins WHERE status='active' ORDER BY name");}catch(Throwable $e){}
// notes
function app_notes(string $type,int $id): array { try{return VeltrexDatabase::fetchAll("SELECT n.*, a.name AS admin_name FROM application_notes n LEFT JOIN admins a ON a.id=n.admin_id WHERE application_type=? AND application_id=? ORDER BY n.created_at DESC",[$type,$id]);}catch(Throwable $e){return [];} }

$status=trim((string)($_GET['status'] ?? ''));
$q=trim((string)($_GET['q'] ?? ''));
$sort=trim((string)($_GET['sort'] ?? 'created_at'));
$dir=strtoupper((string)($_GET['dir'] ?? 'DESC'))==='ASC'?'ASC':'DESC';
$page=max(1,(int)($_GET['page'] ?? 1));$per=15;
$viewId=(int)($_GET['id'] ?? 0);

$sortable=['created_at','full_name','email','reference','status'];if(!in_array($sort,$sortable,true))$sort='created_at';

$where='1=1';$params=[];
if($status!==''){$where.=' AND status=?';$params[]=$status;}
if($q!==''){$where.=' AND (full_name LIKE ? OR email LIKE ? OR reference LIKE ? OR gaming_name LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like,$like);}

try{
    $total=VeltrexDatabase::count("SELECT COUNT(*) FROM creator_applications WHERE {$where}",$params);
    $apps=VeltrexDatabase::fetchAll("SELECT * FROM creator_applications WHERE {$where} ORDER BY {$sort} {$dir}, id DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);
}catch(Throwable $e){$total=0;$apps=[];}
$pg=paginate($total,$per,$page,admin_url_q(['status'=>$status,'q'=>$q,'sort'=>$sort,'dir'=>$dir],$base.'/admin/applications.php'));

// detail view
$view=null;$notes=[];
if($viewId){try{$view=VeltrexDatabase::fetch("SELECT * FROM creator_applications WHERE id=?",[$viewId]);}catch(Throwable $e){}if($view){$notes=app_notes('creator',$viewId);}}

// ---- Edit creator application (editable fields; uploaded files managed separately; id/reference preserved) ----
if(($_GET['action'] ?? '')==='edit'){
    $editId=(int)($_GET['id'] ?? 0);$edit=null;try{$edit=VeltrexDatabase::fetch("SELECT * FROM creator_applications WHERE id=?",[$editId]);}catch(Throwable $e){}
    if(!$edit){flash('error','Application not found.');redirect($base.'/admin/applications.php');}
    $adminTitle='Edit creator application';$admin_nav='creator-apps';require __DIR__.'/includes/header.php';?>
    <div class="panel"><div class="panel-head"><h3 class="mt-0">Edit application <?= e($edit['reference']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php?id=<?= (int)$edit['id'] ?>">← Back</a></div>
    <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="form-grid"><?= csrf_field() ?>
        <input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>"><input type="hidden" name="_action" value="update">
        <div class="field"><label>Full name</label><input type="text" name="full_name" value="<?= e($edit['full_name']) ?>" required></div>
        <div class="field"><label>Gaming name</label><input type="text" name="gaming_name" value="<?= e($edit['gaming_name']) ?>" required></div>
        <div class="field"><label>Email</label><input type="email" name="email" value="<?= e($edit['email']) ?>" required></div>
        <div class="field"><label>Discord</label><input type="text" name="discord_username" value="<?= e($edit['discord_username'] ?? '') ?>"></div>
        <div class="field"><label>Age</label><input type="number" name="age" value="<?= e((string)($edit['age'] ?? '')) ?>"></div>
        <div class="field"><label>Country</label><input type="text" name="country" value="<?= e($edit['country'] ?? '') ?>"></div>
        <div class="field"><label>Main game</label><input type="text" name="main_game" value="<?= e($edit['main_game'] ?? '') ?>"></div>
        <div class="field"><label>Main platform</label><input type="text" name="main_platform" value="<?= e($edit['main_platform'] ?? '') ?>"></div>
        <div class="field"><label>Category</label><input type="text" name="category" value="<?= e($edit['category'] ?? 'Content Creators') ?>"></div>
        <div class="field"><label>Followers</label><input type="number" name="followers" value="<?= (int)$edit['followers'] ?>"></div>
        <div class="field"><label>Average views</label><input type="number" name="average_views" value="<?= (int)$edit['average_views'] ?>"></div>
        <div class="field full"><label>Social links</label><textarea name="social_links" rows="2"><?= e($edit['social_links'] ?? '') ?></textarea></div>
        <div class="field full"><label>Content experience</label><textarea name="content_experience" rows="3"><?= e($edit['content_experience'] ?? '') ?></textarea></div>
        <div class="field full"><label>Why join VeltRex?</label><textarea name="why_join" rows="3"><?= e($edit['why_join'] ?? '') ?></textarea></div>
        <div class="form-actions full"><button class="btn btn-primary btn-sm" type="submit">Save changes</button><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php?id=<?= (int)$edit['id'] ?>">Cancel</a></div></form></div>
    <?php require __DIR__.'/includes/footer.php'; return; }

$adminTitle='Creator Applications';$admin_nav='creator-apps';
require __DIR__.'/includes/header.php';
$statuses=['new'=>'New Application','reviewing'=>'Under Review','shortlisted'=>'Shortlisted','accepted'=>'Accepted','rejected'=>'Rejected','more_info'=>'More Info','archived'=>'Archived'];
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Creator Applications <span class="muted">(<?= $total ?>)</span></h3><span class="muted" style="font-size:12.5px">New applications are also listed in Recruitment</span></div>
    <form class="admin-toolbar" method="get">
        <div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search name, email, reference…"></div>
        <select name="status"><option value="">All statuses</option><?php foreach($statuses as $v=>$l): ?><option value="<?= e($v) ?>" <?= $status===$v?'selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn-ghost btn-sm" type="submit">Filter</button><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php">Reset</a>
    </form>

    <div class="table-wrap"><table class="data"><thead><tr><th>Ref</th><th>Name</th><th>Gaming</th><th>Email</th><th>Platform</th><th>When</th><th>Status</th><th></th></tr></thead><tbody>
    <?php if(!$apps): ?><tr><td colspan="8"><div class="empty-state">No applications.</div></td></tr><?php endif; ?>
    <?php foreach($apps as $a): ?>
    <tr><td><?= e($a['reference']) ?></td><td><?= e($a['full_name']) ?></td><td><?= e($a['gaming_name']) ?></td><td class="muted" style="font-size:12.5px"><?= e($a['email']) ?></td><td><?= e($a['main_platform'] ?? '') ?></td><td class="muted" style="font-size:12.5px"><?= e(human_date($a['created_at'],'M j, Y')) ?></td><td><span class="status status-<?= e($a['status']) ?>"><?= e($statuses[$a['status']] ?? $a['status']) ?></span></td><td><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php?id=<?= (int)$a['id'] ?>">View</a> <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php?id=<?= (int)$a['id'] ?>">Open</a></td></tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <?= render_pagination($pg) ?>
</div>

<?php if($view): ?>
<div class="panel reveal">
    <div class="panel-head"><h3 class="mt-0"><?= e($view['full_name']) ?> — <?= e($view['reference']) ?></h3><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php">Close</a></div>
    <div class="grid grid-2">
        <div>
            <p><span class="muted">Gaming name:</span> <?= e($view['gaming_name']) ?><br><span class="muted">Email:</span> <?= e($view['email']) ?><br><span class="muted">Discord:</span> <?= e($view['discord_username'] ?: '—') ?><br><span class="muted">Age:</span> <?= e((string)($view['age'] ?? '—')) ?><br><span class="muted">Country:</span> <?= e($view['country'] ?: '—') ?></p>
            <p><span class="muted">Main game:</span> <?= e($view['main_game'] ?? '—') ?><br><span class="muted">Main platform:</span> <?= e($view['main_platform'] ?? '—') ?><br><span class="muted">Platforms:</span> <?= e(implode(', ', json_decode((string)($view['content_platforms'] ?? '[]'),true) ?: [])) ?><br><span class="muted">Followers:</span> <?= (int)$view['followers'] ?><br><span class="muted">Avg views:</span> <?= (int)$view['average_views'] ?></p>
            <h4>Social links</h4><p style="white-space:pre-line;font-size:13px"><?= e($view['social_links'] ?? '—') ?></p>
            <h4>Content experience</h4><p style="font-size:14px"><?= nl2br(e($view['content_experience'] ?? '—')) ?></p>
            <h4>Why join VeltRex?</h4><p style="font-size:14px"><?= nl2br(e($view['why_join'] ?? '—')) ?></p>
            <h4>Media</h4>
            <ul style="font-size:13px">
                <li>Profile picture: <?= $view['profile_picture'] ? '<a href="'.e($base).'/admin/download.php?f='.e(urlencode($view['profile_picture'])).'" target="_blank">Download</a>' : '—' ?></li>
                <li>Portfolio file: <?= $view['portfolio'] ? '<a href="'.e($base).'/admin/download.php?f='.e(urlencode($view['portfolio'])).'" target="_blank">Download</a>' : '—' ?></li>
                <li>Portfolio URL: <?= $view['portfolio_url'] ? '<a href="'.e(safe_url($view['portfolio_url'])).'" target="_blank" rel="noopener">'.e($view['portfolio_url']).'</a>' : '—' ?></li>
            </ul>
        </div>
        <div>
            <!-- status change -->
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status">
                <div class="field"><label>Status</label><select name="status"><?php foreach($statuses as $v=>$l): ?><option value="<?= e($v) ?>" <?= $view['status']===$v?'selected':'' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                <label class="checkbox" style="margin:10px 0"><input type="checkbox" name="send_email" value="1"> Send status notification email</label>
                <div class="field"><label>Optional message</label><textarea name="email_message" rows="2"></textarea></div>
                <button class="btn btn-primary btn-sm" type="submit">Update status</button>
            </form>
            <!-- quick actions: Edit / Approve / Reject -->
            <div class="flex gap-2 flex-wrap mt-3" style="margin-bottom:14px">
                <a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/applications.php?action=edit&id=<?= (int)$view['id'] ?>">Edit</a>
                <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status"><input type="hidden" name="status" value="accepted"><input type="hidden" name="send_email" value="1"><button class="btn btn-primary btn-sm" type="submit">Approve</button></form>
                <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="set_status"><input type="hidden" name="status" value="rejected"><input type="hidden" name="send_email" value="1"><button class="btn btn-danger btn-sm" type="submit">Reject</button></form>
            </div>
            <!-- assign -->
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="assign">
                <div class="field"><label>Assign responsible staff</label><select name="assigned_to"><option value="0">— Unassigned</option><?php foreach($admins as $ad): ?><option value="<?= (int)$ad['id'] ?>" <?= (int)$view['assigned_to']===(int)$ad['id']?'selected':'' ?>><?= e($ad['name']) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn-ghost btn-sm" type="submit">Assign</button>
            </form>
            <!-- note -->
            <form method="post" action="<?= e($base) ?>/actions/update-application.php" class="card" style="background:var(--vtx-bg-2);margin-bottom:14px"><?= csrf_field() ?>
                <input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="add_note">
                <div class="field"><label>Internal note</label><textarea name="note" rows="2" required></textarea></div>
                <button class="btn btn-ghost btn-sm" type="submit">Add note</button>
            </form>
            <!-- archive -->
            <form method="post" action="<?= e($base) ?>/actions/update-application.php"><?= csrf_field() ?><input type="hidden" name="type" value="creator"><input type="hidden" name="id" value="<?= (int)$view['id'] ?>"><input type="hidden" name="_action" value="archive"><button class="btn btn-danger btn-sm" type="submit" data-confirm="Archive this application?">Archive</button></form>

            <h4 class="mt-4">Internal notes</h4>
            <div class="notes-list"><?php if(!$notes): ?><p class="muted" style="font-size:13px">No notes.</p><?php endif; ?>
            <?php foreach($notes as $n): ?><div class="note-item"><?= nl2br(e($n['note'])) ?><div class="meta"><?= e($n['admin_name'] ?? 'admin') ?> · <?= e(human_date($n['created_at'],'M j, Y H:i')) ?></div></div><?php endforeach; ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require __DIR__.'/includes/footer.php'; ?>
<?php
function admin_url_q(array $p,string $self):string{$p=array_filter($p,fn($v)=>$v!==null&&$v!=='');$qs=http_build_query($p);return $self.($qs?'?'.$qs:'');}
