<?php
/** VELTREX ADMIN — Staff management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('staff.view');
$base=vtx_base_path();

$teams=[];try{$teams=VeltrexDatabase::fetchAll("SELECT id,name FROM teams ORDER BY name");}catch(Throwable $e){}
$teamOptions=array_column($teams,'name','id');

admin_crud([
    'table'=>'staff','title'=>'Staff','nav'=>'staff','perm'=>'staff','slug_field'=>'slug','slug_from'=>'name',
    'upload_dir'=>'uploads/staff','default_sort'=>'sort_order',
    'search_fields'=>['name','role','country'],
    'list_columns'=>[
        ['key'=>'photo','label'=>'','type'=>'image'],
        ['key'=>'name','label'=>'Name','sortable'=>true],
        ['key'=>'role','label'=>'Role','sortable'=>true],
        ['key'=>'country','label'=>'Country'],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
    ],
    'filters'=>[['key'=>'status','label'=>'Status','options'=>['active'=>'Active','inactive'=>'Inactive']]],
    'fields'=>[
        ['name'=>'name','label'=>'Name','type'=>'text','required'=>true,'maxlength'=>150],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>180,'nullable'=>true],
        ['name'=>'role','label'=>'Role','type'=>'text','required'=>true,'maxlength'=>120],
        ['name'=>'photo','label'=>'Photo','type'=>'image'],
        ['name'=>'biography','label'=>'Biography','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'country','label'=>'Country','type'=>'text','maxlength'=>100,'nullable'=>true],
        ['name'=>'team_id','label'=>'Team','type'=>'select','options'=>$teamOptions,'nullable'=>true],
        ['name'=>'social_instagram','label'=>'Instagram','type'=>'url','nullable'=>true],
        ['name'=>'social_twitter','label'=>'X / Twitter','type'=>'url','nullable'=>true],
        ['name'=>'social_linkedin','label'=>'LinkedIn','type'=>'url','nullable'=>true],
        ['name'=>'social_discord','label'=>'Discord','type'=>'url','nullable'=>true],
        ['name'=>'status','label'=>'Active / inactive','type'=>'select','options'=>['active'=>'Active','inactive'=>'Inactive'],'default'=>'active','required'=>true],
        ['name'=>'publish_state','label'=>'Publishing','type'=>'select','options'=>['published'=>'Published','draft'=>'Draft','archived'=>'Archived'],'default'=>'published','required'=>true],
        ['name'=>'sort_order','label'=>'Sort order','type'=>'number','default'=>0],
    ],
]);
