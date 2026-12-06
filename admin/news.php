<?php
/** VELTREX ADMIN — News management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('news.view');
$base=vtx_base_path();

admin_crud([
    'table'=>'news','title'=>'News','nav'=>'news','perm'=>'news','slug_field'=>'slug','slug_from'=>'title',
    'upload_dir'=>'uploads/news','default_sort'=>'created_at',
    'search_fields'=>['title','excerpt','body','category','author'],
    'list_columns'=>[
        ['key'=>'image','label'=>'','type'=>'image'],
        ['key'=>'title','label'=>'Title','sortable'=>true],
        ['key'=>'category','label'=>'Category','sortable'=>true],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
        ['key'=>'is_featured','label'=>'Featured','type'=>'bool'],
        ['key'=>'published_at','label'=>'Published','type'=>'datetime','sortable'=>true],
    ],
    'filters'=>[['key'=>'status','label'=>'Status','options'=>['draft'=>'Draft','published'=>'Published']]],
    'view_url'=>fn($r)=>$r['status']==='published' ? $base.'/news-article.php?slug='.urlencode($r['slug']) : null,
    'fields'=>[
        ['name'=>'title','label'=>'Title','type'=>'text','required'=>true,'maxlength'=>250],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>280,'nullable'=>true],
        ['name'=>'excerpt','label'=>'Excerpt','type'=>'text','maxlength'=>500,'nullable'=>true],
        ['name'=>'body','label'=>'Body','type'=>'textarea','full'=>true,'required'=>true],
        ['name'=>'image','label'=>'Image','type'=>'image'],
        ['name'=>'author','label'=>'Author','type'=>'text','maxlength'=>150,'nullable'=>true],
        ['name'=>'category','label'=>'Category','type'=>'text','maxlength'=>100,'nullable'=>true],
        ['name'=>'game','label'=>'Game','type'=>'text','maxlength'=>120,'nullable'=>true],
        ['name'=>'is_featured','label'=>'Featured','type'=>'checkbox'],
        ['name'=>'status','label'=>'Status','type'=>'select','options'=>['draft'=>'Draft','published'=>'Published'],'default'=>'draft','required'=>true],
        ['name'=>'published_at','label'=>'Published at','type'=>'datetime-local','nullable'=>true],
        ['name'=>'meta_title','label'=>'SEO title','type'=>'text','maxlength'=>250,'nullable'=>true],
        ['name'=>'meta_description','label'=>'SEO description','type'=>'text','maxlength'=>500,'nullable'=>true],
    ],
    // auto-set published_at when publishing if empty
    'prepare'=>function($data,$post,$id){
        if(($data['status']??'')==='published'){
            if(empty($data['published_at'])){ $data['published_at']=date('Y-m-d H:i:s'); }
        }
        if(($data['published_at']??'')!=='' && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',(string)$data['published_at'])){ $data['published_at']=str_replace('T',' ',$data['published_at']).':00'; }
        return $data;
    },
]);
