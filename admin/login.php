<?php
/** VELTREX ADMIN — secure login. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$base=vtx_base_path();

// already logged in?
if (admin_user()) { redirect($base.'/admin/dashboard.php'); }

$error='';$locked=false;

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();
    $email=input_email($_POST,'email');
    $password=(string)($_POST['password'] ?? '');
    $ip=vtx_client_ip();

    // rate limiting on login attempts
    if(!rate_limit_check('admin-login:'.$ip,8,300) || !rate_limit_check('admin-login-user:'.$email,8,300)){
        $locked=true;$error='Too many login attempts. Please wait a few minutes and try again.';
    } elseif(admin_login_locked($email,$ip)){
        $locked=true;$error='Account temporarily locked due to repeated failed attempts. Try again later.';
    } elseif(admin_login($email,$password,$ip)){
        $redir=$_SESSION['_admin_redirect'] ?? $base.'/admin/dashboard.php';
        unset($_SESSION['_admin_redirect']);
        // safe local redirect only
        if(!is_string($redir) || !str_starts_with($redir,$base.'/admin')){ $redir=$base.'/admin/dashboard.php'; }
        redirect($redir);
    } else {
        $error='Invalid email or password.';
    }
}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Admin Login — VELTREX</title><link rel="icon" type="image/png" href="<?= e(logo_url(64)) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/css/style.min.css')) ?>"><link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head><body class="admin-body">
<div class="admin-login">
    <div class="card login-card reveal in">
        <div style="text-align:center;margin-bottom:22px">
            <img src="<?= e(logo_url(128)) ?>" alt="VELTREX" width="64" height="64" style="border-radius:12px;margin:0 auto 12px;border:1px solid var(--vtx-border-soft)">
            <h1 class="mt-0" style="font-size:1.4rem">VELTREX <span class="text-gradient">Admin</span></h1>
            <p class="muted" style="font-size:13.5px">Secure administration panel</p>
        </div>
        <?= render_flash() ?>
        <?php if($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required autofocus autocomplete="username" value="<?= e(old('email')) ?>"></div>
            <div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
            <button type="submit" class="btn btn-primary btn-block mt-3">Sign in</button>
        </form>
        <p class="text-center mt-3" style="font-size:13.5px"><a href="<?= e($base) ?>/admin/reset-password.php">Forgot password?</a></p>
        <p class="text-center muted" style="font-size:12px;margin-top:14px"><a href="<?= e($base) ?>/index.php">← Back to site</a></p>
    </div>
</div>
<script src="<?= e(asset('assets/js/main.min.js')) ?>" defer></script>
</body></html>
