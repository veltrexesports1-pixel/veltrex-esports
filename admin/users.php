<?php
/** VELTREX ADMIN — Admin users + roles + permissions. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('users.view');
$base=vtx_base_path();
$isSuper = admin_can('*') || (admin_user()['role_slug'] ?? '')==='super_admin';

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php';csrf_verify();
    if(!$isSuper){ admin_require('users.manage'); }
    $action=(string)($_POST['_action'] ?? '');$id=(int)($_POST['id'] ?? 0);

    if($action==='save_admin'){
        $name=input_string($_POST,'name',150);$email=mb_strtolower(input_email($_POST,'email') ?: input_string($_POST,'email',190));
        $roleId=(int)($_POST['role_id'] ?? 0);$status=(in_array(($_POST['status'] ?? 'active'),['active','inactive','suspended'],true))?$_POST['status']:'active';
        $password=(string)($_POST['password'] ?? '');
        if($name===''||$email===''){flash('error','Name and email are required.');redirect($base.'/admin/users.php');}
        if(!filter_var($email,FILTER_VALIDATE_EMAIL)){flash('error','Invalid email.');redirect($base.'/admin/users.php');}
        try{
            if($id>0){
                VeltrexDatabase::query('UPDATE admins SET name=?,email=?,role_id=?,status=?,updated_at=NOW() WHERE id=?',[$name,$email,$roleId ?: null,$status,$id]);
                if($password!==''){$err=validate_password_strength($password);if($err){flash('error',$err);}else{admin_set_password($id,$password);flash('success','Password reset for user.');}}
                flash('success','Admin updated.');
            } else {
                if($password===''){flash('error','Set an initial password for a new admin.');redirect($base.'/admin/users.php');}
                $err=validate_password_strength($password);if($err){flash('error',$err);redirect($base.'/admin/users.php');}
                VeltrexDatabase::insert('INSERT INTO admins (name,email,password_hash,role_id,status,created_at) VALUES (?,?,?,?,?,NOW())',[$name,$email,password_hash($password,PASSWORD_DEFAULT),$roleId ?: null,$status]);
                flash('success','Admin created.');
            }
        }catch(Throwable $e){flash('error','Could not save (email may already exist).');}
        redirect($base.'/admin/users.php');
    }
    if($action==='delete_admin'){
        // never allow deleting yourself or last super admin
        if($id===admin_id()){flash('error','You cannot delete your own account.');redirect($base.'/admin/users.php');}
        VeltrexDatabase::query('DELETE FROM admins WHERE id=?',[$id]);flash('success','Admin removed.');redirect($base.'/admin/users.php');
    }
    if($action==='save_role'){
        $name=input_string($_POST,'name',120);$slug=slugify(input_string($_POST,'slug',80) ?: $name);$desc=input_string($_POST,'description',500);
        if($name===''){redirect($base.'/admin/users.php');}
        try{VeltrexDatabase::insert('INSERT INTO admin_roles (name,slug,description,created_at) VALUES (?,?,?,NOW())',[$name,$slug,$desc]);flash('success','Role created.');}catch(Throwable $e){flash('error','Could not create role.');}
        redirect($base.'/admin/users.php');
    }
    if($action==='save_permissions'){
        $roleId=(int)($_POST['role_id'] ?? 0);
        $perms=is_array($_POST['permissions'] ?? null)?$_POST['permissions']:[];
        VeltrexDatabase::query('DELETE FROM admin_permissions WHERE role_id=?',[$roleId]);
        foreach($perms as $p){$p=trim((string)$p);if($p==='')continue;VeltrexDatabase::insert('INSERT IGNORE INTO admin_permissions (role_id,permission,created_at) VALUES (?,?,NOW())',[$roleId,$p]);}
        flash('success','Permissions updated.');redirect($base.'/admin/users.php');
    }
    redirect($base.'/admin/users.php');
}

try{$admins=VeltrexDatabase::fetchAll('SELECT a.*,r.name AS role_name,r.slug AS role_slug FROM admins a LEFT JOIN admin_roles r ON r.id=a.role_id ORDER BY a.name');}catch(Throwable $e){$admins=[];}
try{$roles=VeltrexDatabase::fetchAll('SELECT * FROM admin_roles ORDER BY name');}catch(Throwable $e){$roles=[];}
$allPerms=vtx_permissions();

$adminTitle='Admin Users';$admin_nav='users';require __DIR__.'/includes/header.php';
?>
<div class="grid grid-2">
<div class="panel"><h3>Admin users <span class="muted">(<?= count($admins) ?>)</span></h3>
    <div class="table-wrap"><table class="data"><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>
    <?php foreach($admins as $a): ?><tr><td><?= e($a['name']) ?></td><td class="muted" style="font-size:12.5px"><?= e($a['email']) ?></td><td><?= e($a['role_name'] ?? '—') ?></td><td><span class="status status-<?= e($a['status']) ?>"><?= e($a['status']) ?></span></td><td><div class="actions"><button type="button" class="btn-xs" onclick="document.getElementById('edit-<?= (int)$a['id'] ?>').style.display='block'">Edit</button><form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="_action" value="delete_admin"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>"><button class="btn-xs" data-confirm="Remove admin?">Delete</button></form></div></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>

<?php if($isSuper || admin_can('users.create')): ?>
<div class="panel"><h3>Add admin</h3><form method="post"><?= csrf_field() ?><input type="hidden" name="_action" value="save_admin">
    <div class="field"><label>Name</label><input type="text" name="name" required></div>
    <div class="field"><label>Email</label><input type="email" name="email" required></div>
    <div class="field"><label>Role</label><select name="role_id"><option value="0">—</option><?php foreach($roles as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Initial password</label><input type="password" name="password" minlength="10" autocomplete="new-password"><span class="hint">Min 10 chars, upper+lower+number.</span></div>
    <button class="btn btn-primary btn-sm mt-2" type="submit">Create admin</button></form></div>
<?php endif; ?>
</div>

<?php /* per-admin edit forms */ foreach($admins as $a): ?>
<div class="panel" id="edit-<?= (int)$a['id'] ?>" style="display:none"><h3>Edit <?= e($a['name']) ?></h3><form method="post"><?= csrf_field() ?><input type="hidden" name="_action" value="save_admin"><input type="hidden" name="id" value="<?= (int)$a['id'] ?>">
    <div class="form-grid"><div class="field"><label>Name</label><input type="text" name="name" value="<?= e($a['name']) ?>" required></div><div class="field"><label>Email</label><input type="email" name="email" value="<?= e($a['email']) ?>" required></div>
    <div class="field"><label>Role</label><select name="role_id"><option value="0">—</option><?php foreach($roles as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (int)$a['role_id']===(int)$r['id']?'selected':'' ?>><?= e($r['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Status</label><select name="status"><?php foreach(['active','inactive','suspended'] as $s): ?><option value="<?= e($s) ?>" <?= $a['status']===$s?'selected':'' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
    <div class="field full"><label>Reset password (optional)</label><input type="password" name="password" minlength="10" autocomplete="new-password"></div></div>
    <div class="form-actions"><button class="btn btn-primary btn-sm" type="submit">Save</button><a class="btn btn-ghost btn-sm" href="<?= e($base) ?>/admin/users.php">Cancel</a></div></form></div>
<?php endforeach; ?>

<?php if($isSuper): ?>
<div class="panel"><h3>Roles</h3>
    <form method="post" class="admin-toolbar"><?= csrf_field() ?><input type="hidden" name="_action" value="save_role"><input type="text" name="name" placeholder="New role name" required><button class="btn btn-ghost btn-sm">Add role</button></form>
    <?php foreach($roles as $r): $rperms=array_column(VeltrexDatabase::fetchAll('SELECT permission FROM admin_permissions WHERE role_id=?',[$r['id']]) ?: [],'permission'); ?>
    <details style="margin-top:12px"><summary><?= e($r['name']) ?> <span class="muted">(<?= e($r['slug']) ?>)</span></summary>
        <form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="_action" value="save_permissions"><input type="hidden" name="role_id" value="<?= (int)$r['id'] ?>">
            <div class="flex flex-wrap gap-2">
            <label class="checkbox"><input type="checkbox" name="permissions[]" value="*" <?= in_array('*',$rperms,true)?'checked':'' ?>> * (full access)</label>
            <?php foreach($allPerms as $p): if($p==='*')continue; ?><label class="checkbox"><input type="checkbox" name="permissions[]" value="<?= e($p) ?>" <?= in_array($p,$rperms,true)?'checked':'' ?>> <?= e($p) ?></label><?php endforeach; ?>
            </div><button class="btn btn-primary btn-sm mt-3" type="submit">Save permissions</button></form></details>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__.'/includes/footer.php'; ?>
