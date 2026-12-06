<?php
/** VELTREX ADMIN — Website settings (site_settings key/value) + homepage statistics. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';

admin_require('settings.view');
$base=vtx_base_path();

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once dirname(__DIR__).'/includes/csrf.php';csrf_verify();admin_require('settings.update');
    $action=(string)($_POST['_action'] ?? '');
    if($action==='save_settings'){
        foreach(($_POST['settings'] ?? []) as $key=>$value){
            $key=trim((string)$key);if($key==='')continue;
            VeltrexDatabase::query('UPDATE site_settings SET `value`=? WHERE `key`=?',[(string)$value,$key]);
        }
        flash('success','Settings saved.');redirect($base.'/admin/settings.php');
    }
    if($action==='add_setting'){
        $key=trim((string)($_POST['key'] ?? ''));$label=trim((string)($_POST['label'] ?? ''));$group=trim((string)($_POST['group'] ?? 'general'));$value=(string)($_POST['value'] ?? '');
        if($key!==''&&preg_match('/^[a-z0-9_.\-]+$/i',$key)){VeltrexDatabase::query('INSERT IGNORE INTO site_settings (`key`,`value`,`group`,`label`,`type`) VALUES (?,?,?,?,\'text\')',[$key,$value,$group ?: 'general',$label ?: $key]);flash('success','Setting added.');}
        redirect($base.'/admin/settings.php');
    }
}

try{$groups=VeltrexDatabase::fetchAll('SELECT DISTINCT `group` FROM site_settings ORDER BY `group`');}catch(Throwable $e){$groups=[];}
$all=[];try{$all=VeltrexDatabase::fetchAll('SELECT * FROM site_settings ORDER BY `group`,`key`');}catch(Throwable $e){}

$adminTitle='Website Settings';$admin_nav='settings';require __DIR__.'/includes/header.php';
?>
<div class="panel"><div class="panel-head"><h3 class="mt-0">Website Settings</h3></div>
<form method="post"><?= csrf_field() ?><input type="hidden" name="_action" value="save_settings">
    <?php $currentGroup=''; foreach($all as $s):
        if($s['group']!==$currentGroup){ $currentGroup=$s['group']; echo '<h4 class="mt-4">'.e(ucfirst($currentGroup)).'</h4>'; } ?>
        <div class="field"><label><?= e($s['label'] ?: $s['key']) ?> <span class="muted" style="font-size:11px">(<?= e($s['key']) ?>)</span></label>
        <?php if(($s['type'] ?? 'text')==='textarea'): ?><textarea name="settings[<?= e($s['key']) ?>]" rows="3"><?= e($s['value'] ?? '') ?></textarea>
        <?php elseif(($s['type'] ?? 'text')==='boolean'): ?><input type="hidden" name="settings[<?= e($s['key']) ?>]" value="0"><label class="checkbox"><input type="checkbox" name="settings[<?= e($s['key']) ?>]" value="1" <?= ($s['value']==='1'||$s['value']==='true')?'checked':'' ?>> Enabled</label>
        <?php else: ?><input type="text" name="settings[<?= e($s['key']) ?>]" value="<?= e($s['value'] ?? '') ?>"><?php endif; ?></div>
    <?php endforeach; ?>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Save settings</button></div>
</form>
</div>

<div class="panel"><h3>Add custom setting</h3><form method="post" class="admin-toolbar"><?= csrf_field() ?><input type="hidden" name="_action" value="add_setting">
    <input type="text" name="key" placeholder="key" required><input type="text" name="label" placeholder="label"><input type="text" name="group" placeholder="group" value="general"><input type="text" name="value" placeholder="value"><button class="btn btn-ghost btn-sm">Add</button></form></div>
<?php require __DIR__.'/includes/footer.php'; ?>
