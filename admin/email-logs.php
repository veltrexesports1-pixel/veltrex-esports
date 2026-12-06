<?php
/** VELTREX ADMIN — Email logs. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('emails.view');
$base=vtx_base_path();

// Email Management: send a manual email / test
if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php';csrf_verify();
    require_once dirname(__DIR__).'/includes/notifications.php';
    $action=(string)($_POST['_action'] ?? '');
    if($action==='send_email'){
        $to=input_email($_POST,'to');
        $subject=input_string($_POST,'subject',500);
        $body=input_string($_POST,'body',10000);
        if($to===''){flash('error','Valid recipient required.');}
        elseif($subject===''){flash('error','Subject required.');}
        else{
            $ok=VeltrexMailer::send($to,$subject,vtx_email_template($subject,nl2br(e($body))),null,'admin.manual',[]);
            flash($ok?'success':'error',$ok?'Email sent.':'Email queued but delivery failed — see logs.');
        }
    } elseif($action==='send_test'){
        $to=input_email($_POST,'to') ?: (admin_user()['email'] ?? '');
        if($to){$ok=VeltrexMailer::send($to,'VELTREX test email',vtx_email_template('Test email','<p>This is a test email from VELTREX ESPORTS admin.</p>'),null,'admin.test',[]);flash($ok?'success':'error',$ok?'Test email sent.':'Test email failed — see logs (SMTP config?).');}
    }
    redirect($base.'/admin/email-logs.php');
}

$status=trim((string)($_GET['status'] ?? ''));$q=trim((string)($_GET['q'] ?? ''));$page=max(1,(int)($_GET['page'] ?? 1));$per=25;
$where='1=1';$params=[];
if(in_array($status,['queued','sent','failed'],true)){$where.=' AND status=?';$params[]=$status;}
if($q!==''){$where.=' AND (recipient LIKE ? OR subject LIKE ? OR event LIKE ?)';$like='%'.$q.'%';array_push($params,$like,$like,$like);}
try{$total=VeltrexDatabase::count("SELECT COUNT(*) FROM email_logs WHERE {$where}",$params);$logs=VeltrexDatabase::fetchAll("SELECT * FROM email_logs WHERE {$where} ORDER BY created_at DESC LIMIT {$per} OFFSET ".(($page-1)*$per),$params);}catch(Throwable $e){$total=0;$logs=[];}
$filterQs=http_build_query(array_filter(['status'=>$status,'q'=>$q]));
$pg=paginate($total,$per,$page,$base.'/admin/email-logs.php'.($filterQs?'?'.$filterQs:''));

$adminTitle='Email Management';$admin_nav='emails';
require __DIR__.'/includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Email Logs <span class="muted">(<?= $total ?>)</span></h3><span class="muted" style="font-size:12.5px">Failures are logged; data is never lost.</span></div>
    <form class="admin-toolbar" method="get"><div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search recipient, subject, event…"></div>
        <select name="status"><option value="">All</option><option value="sent" <?= $status==='sent'?'selected':'' ?>>Sent</option><option value="failed" <?= $status==='failed'?'selected':'' ?>>Failed</option><option value="queued" <?= $status==='queued'?'selected':'' ?>>Queued</option></select>
        <button class="btn btn-ghost btn-sm">Filter</button></form>
    <div class="panel" style="background:var(--vtx-bg-2);margin-bottom:16px"><h3>Send email</h3>
        <form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="_action" value="send_email">
            <div class="field"><label>To</label><input type="email" name="to" required></div><div class="field"><label>Subject</label><input type="text" name="subject" required></div>
            <div class="field full"><label>Body</label><textarea name="body" rows="3"></textarea></div>
            <div class="form-actions full"><button class="btn btn-primary btn-sm" type="submit">Send</button></div></form>
        <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="_action" value="send_test"><button class="btn btn-ghost btn-sm" type="submit">Send test email to my address</button></form>
    </div>

    <div class="table-wrap"><table class="data"><thead><tr><th>When</th><th>Event</th><th>Recipient</th><th>Subject</th><th>Status</th><th>Error</th></tr></thead><tbody>
    <?php if(!$logs): ?><tr><td colspan="6"><div class="empty-state">No email activity. Configure SMTP to send notifications.</div></td></tr><?php endif; ?>
    <?php foreach($logs as $m): ?><tr><td class="muted" style="font-size:12.5px;white-space:nowrap"><?= e(human_date($m['created_at'],'M j, Y H:i')) ?></td><td><?= e($m['event']) ?></td><td class="muted" style="font-size:12.5px"><?= e(truncate($m['recipient'],45)) ?></td><td><?= e(truncate((string)$m['subject'],55)) ?></td><td><span class="status status-<?= e($m['status']) ?>"><?= e($m['status']) ?></span></td><td class="muted" style="font-size:12px;max-width:260px"><?= e(truncate((string)($m['error'] ?? ''),120)) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?= render_pagination($pg) ?>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
