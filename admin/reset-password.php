<?php
/** VELTREX ADMIN — secure password reset (request + confirm). */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notifications.php';

$base=vtx_base_path();
$token=(string)($_GET['token'] ?? $_POST['token'] ?? '');
$mode = $token !== '' ? 'reset' : 'request';
$message='';$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    if(!rate_limit_check('pwreset:'.vtx_client_ip(),5,300)){ $error='Too many attempts. Please wait.'; }
    elseif($mode==='request'){
        $email=input_email($_POST,'email');
        // always respond generically (don't reveal whether account exists)
        $message='If an account exists for that email, a reset link has been sent.';
        if($email!==''){
            try{$admin=VeltrexDatabase::fetch('SELECT id,name,email FROM admins WHERE email=? AND status=\'active\' LIMIT 1',[$email]);}catch(Throwable $e){$admin=null;}
            if($admin){
                $tok=admin_create_reset_token((int)$admin['id']);
                $resetUrl=$base.'/admin/reset-password.php?token='.urlencode($tok);
                $body='<p>Hi '.e($admin['name']).',</p><p>A password reset was requested for your VeltRex admin account. Use the button below to set a new password. This link expires in 1 hour.</p>';
                VeltrexMailer::send((string)$admin['email'],'VeltRex admin password reset', vtx_email_template('Password reset',$body,'Reset password',$resetUrl), null, 'admin.password_reset', []);
            }
        }
    } elseif($mode==='reset'){
        $password=(string)($_POST['password'] ?? '');
        $confirm=(string)($_POST['password_confirm'] ?? '');
        $strength=validate_password_strength($password);
        if($password!==$confirm){ $error='Passwords do not match.'; }
        elseif($strength){ $error=$strength; }
        else{
            $adminId=admin_consume_reset_token($token);
            if($adminId===null){ $error='This reset link is invalid or has expired.'; }
            else{ admin_set_password($adminId,$password); $message='Password updated. You can now sign in.'; $mode='done'; }
        }
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Reset password — VELTREX Admin</title><link rel="stylesheet" href="<?= e(asset('assets/css/style.min.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>"></head><body class="admin-body">
<div class="admin-login"><div class="card login-card">
    <h1 class="mt-0" style="font-size:1.4rem">Password reset</h1>
    <?php if($message): ?><div class="flash flash-success"><?= e($message) ?></div><?php endif; ?>
    <?php if($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>

    <?php if($mode==='done'): ?>
        <a class="btn btn-primary btn-block mt-3" href="<?= e($base) ?>/admin/login.php">Go to sign in</a>
    <?php elseif($mode==='reset'): ?>
        <form method="post" novalidate><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($token) ?>">
            <div class="field"><label for="password">New password</label><input id="password" type="password" name="password" required minlength="10" autocomplete="new-password"><span class="hint">Min 10 chars, upper + lower + number.</span></div>
            <div class="field"><label for="password_confirm">Confirm password</label><input id="password_confirm" type="password" name="password_confirm" required minlength="10" autocomplete="new-password"></div>
            <button type="submit" class="btn btn-primary btn-block mt-3">Set new password</button></form>
    <?php else: ?>
        <?php if(!$message): ?>
        <form method="post" novalidate><?= csrf_field() ?>
            <div class="field"><label for="email">Admin email</label><input id="email" type="email" name="email" required autocomplete="email"></div>
            <button type="submit" class="btn btn-primary btn-block mt-3">Send reset link</button></form>
        <?php endif; ?>
    <?php endif; ?>
    <p class="text-center mt-3" style="font-size:13px"><a href="<?= e($base) ?>/admin/login.php">← Back to sign in</a></p>
</div></div></body></html>
