<?php
/** VELTREX ADMIN — Media Library. Lists uploaded images, upload, preview, copy URL, safe delete (reference-checked). */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/uploads.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

admin_require('gallery.view');
$base=vtx_base_path();
$imgExts=['png','jpg','jpeg','gif','webp'];

// references map: column references to check before delete
$referenceChecks = [
    ['table'=>'teams','cols'=>['logo','banner']],
    ['table'=>'players','cols'=>['photo']],
    ['table'=>'creators','cols'=>['profile_image']],
    ['table'=>'staff','cols'=>['photo']],
    ['table'=>'news','cols'=>['image']],
    ['table'=>'tournaments','cols'=>['image']],
    ['table'=>'achievements','cols'=>['image']],
    ['table'=>'partners','cols'=>['logo']],
    ['table'=>'gallery','cols'=>['image']],
    ['table'=>'categories','cols'=>['image']],
    ['table'=>'product_images','cols'=>['image']],
    ['table'=>'products','cols'=>[]],
];

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_verify();$action=(string)($_POST['_action'] ?? '');
    if($action==='upload'){
        admin_require('gallery.create');
        $maxBytes=(int)vtx_config('security.max_upload_bytes',10*1024*1024);
        if(!empty($_FILES['media']) && ($_FILES['media']['error'] ?? UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $r=vtx_handle_upload($_FILES['media'],VTX_ROOT.'/uploads/gallery',VTX_IMAGE_MIMES,$maxBytes,'uploads/gallery');
            if($r->ok){ flash('success','Media uploaded.'); } else { flash('error','Upload: '.$r->message); }
        }
        redirect($base.'/admin/media.php');
    }
    if($action==='delete'){
        admin_require('gallery.delete');
        $rel=ltrim(str_replace('\\','/',(string)($_POST['path'] ?? '')),'/');
        if($rel!=='' && !str_contains($rel,'..')){
            $references=[]; 
            foreach($referenceChecks as $rc){ if(empty($rc['cols'])) continue; foreach($rc['cols'] as $col){ try{ if((int)VeltrexDatabase::scalar("SELECT COUNT(*) FROM `{$rc['table']}` WHERE `{$col}` = ?",[$rel])>0){ $references[]=$rc['table'].'.'.$col; } }catch(Throwable $e){} } }
            if($references){
                flash('error','Not deleted — this file is still referenced by: '.implode(', ',array_unique($references)).'. Remove those references first.');
            } else {
                vtx_delete_upload($rel); flash('success','Media deleted.');
            }
        }
        redirect($base.'/admin/media.php');
    }
    redirect($base.'/admin/media.php');
}

$q=trim((string)($_GET['q'] ?? ''));
$files=[];
$uploadsRoot=VTX_ROOT.'/uploads';
if(is_dir($uploadsRoot)){
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($uploadsRoot,FilesystemIterator::SKIP_DOTS));
    foreach($it as $file){
        if(!$file->isFile()) continue;
        $ext=strtolower($file->getExtension());
        if(!in_array($ext,$imgExts,true)) continue;
        $full=$file->getPathname();
        $relPath=ltrim(str_replace('\\','/',substr($full,strlen(VTX_ROOT.'/'))),'/');
        if(str_contains($relPath,'uploads/applications')) continue; // private docs not shown in image media
        $name=$file->getFilename();
        if($q!=='' && stripos($name,$q)===false && stripos($relPath,$q)===false) continue;
        $files[]=['rel'=>$relPath,'name'=>$name,'size'=>$file->getSize(),'mtime'=>$file->getMTime(),'url'=>upload_url($relPath)];
    }
    usort($files,fn($a,$b)=>$b['mtime']<=>$a['mtime']);
}
// also include shipped logo images? assets/images are code-shipped; show read-only listing
$adminTitle='Media Library';$admin_nav='gallery';require __DIR__.'/includes/header.php';
?>
<div class="panel">
    <div class="panel-head"><h3 class="mt-0">Media Library <span class="muted">(<?= count($files) ?>)</span></h3>
        <form method="post" enctype="multipart/form-data" class="flex gap-2 flex-wrap"><?= csrf_field() ?><input type="hidden" name="_action" value="upload"><input type="file" name="media" accept="image/png,image/jpeg,image/gif,image/webp" required style="max-width:300px"><button class="btn btn-primary btn-sm" type="submit">Upload image</button></form>
    </div>
    <form class="admin-toolbar" method="get"><div class="search"><input type="search" name="q" value="<?= e($q) ?>" placeholder="Search files…"></div><button class="btn btn-ghost btn-sm">Filter</button></form>
    <?php if(!$files): ?><div class="empty-state">No media files yet.</div><?php endif; ?>
    <div class="grid grid-4 stagger">
    <?php foreach($files as $f): ?>
        <div class="card reveal" style="padding:12px">
            <img src="<?= e($f['url']) ?>" alt="<?= e($f['name']) ?>" loading="lazy" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:9px;background:var(--vtx-bg-3);margin-bottom:8px">
            <div style="font-size:12px;word-break:break-all"><?= e($f['name']) ?></div>
            <div class="muted" style="font-size:11px"><?= e((string)round($f['size']/1024)) ?> KB · <?= e(date('M j, Y',$f['mtime'])) ?></div>
            <div class="muted" style="font-size:10px;word-break:break-all"><?= e($f['rel']) ?></div>
            <div class="flex gap-2 flex-wrap mt-2">
                <button type="button" class="btn-xs" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?= e(addslashes($f['url'])) ?>');this.textContent='Copied!'">Copy URL</button>
                <a class="btn-xs" href="<?= e($f['url']) ?>" target="_blank" rel="noopener">View</a>
                <form method="post" style="display:inline" onsubmit="return confirm('Delete this media file?')"><?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="path" value="<?= e($f['rel']) ?>"><button class="btn-xs" type="submit">Delete</button></form>
            </div>
        </div>
    <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__.'/includes/footer.php'; ?>
