<?php
/** VELTREX ADMIN — Contact messages. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('applications.view');
$base=vtx_base_path();

// mark read
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php'; csrf_verify();
    $id=(int)($_POST['id'] ?? 0);$read=!empty($_POST['is_read']);
    try{VeltrexDatabase::query('UPDATE contact_messages SET is_read=? WHERE id=?',[$read?1:0,$id]);}catch(Throwable $e){}
    redirect($base.'/admin/contact.php');
}

$q=trim((string)($_GET['q'] ?? ''));$page=max(1,(int)($_GET['page'] ?? 1));$per=20;
$where='1=1';$params=[];
if($q!==''){$where.=' AND (full_name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like,$like);}
try{$total=VeltrexDatabase::count("SELECT COUNT(*) FROM contact_messages WHERE {$where}",$params);$msgs=VeltrexDatabase::fetchAll("SELECT * FROM contact_messages WHERE {$where} ORDER BY created_at DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);}catch(Throwable $e){$total=0;$msgs=[];}
$pg=paginate($total,$per,$page,$base.'/admin/contact.php'.($q?'?q='.urlencode($q):''));

$adminTitle='Contact Messages';$admin_nav='contact';
require __DIR__.'/includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Contact Messages <span class="muted">(<?= $total ?>)</span></h3></div>
    <form class="admin-toolbar" method="get"><div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search…"></div><button class="btn btn-ghost btn-sm">Filter</button></form>
    <div class="table-wrap"><table class="data"><thead><tr><th>Name</th><th>Email</th><th>Subject</th><th>Message</th><th>When</th><th>Read</th></tr></thead><tbody>
    <?php if(!$msgs): ?><tr><td colspan="6"><div class="empty-state">No messages.</div></td></tr><?php endif; ?>
    <?php foreach($msgs as $m): ?><tr><td><?= e($m['full_name']) ?></td><td class="muted" style="font-size:12.5px"><?= e($m['email']) ?></td><td><?= e($m['subject']) ?></td><td class="muted" style="font-size:13px;max-width:320px"><?= e(truncate((string)$m['message'],140)) ?></td><td class="muted" style="font-size:12.5px"><?= e(human_date($m['created_at'],'M j, Y H:i')) ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>"><input type="hidden" name="is_read" value="<?= $m['is_read']?0:1 ?>"><button class="btn btn-ghost btn-sm"><?= $m['is_read']?'Unread':'Mark read' ?></button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?= render_pagination($pg) ?>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
