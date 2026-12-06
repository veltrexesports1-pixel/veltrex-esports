<?php
/** VELTREX ADMIN — Creators management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('creators.view');
$base=vtx_base_path();

admin_crud([
    'table'=>'creators','title'=>'Creators','nav'=>'creators','perm'=>'creators','slug_field'=>'slug','slug_from'=>'name',
    'upload_dir'=>'uploads/creators','default_sort'=>'name',
    'search_fields'=>['name','username','main_game','main_platform','country'],
    'list_columns'=>[
        ['key'=>'profile_image','label'=>'','type'=>'image'],
        ['key'=>'name','label'=>'Name','sortable'=>true],
        ['key'=>'username','label'=>'Username','sortable'=>true],
        ['key'=>'main_platform','label'=>'Platform','sortable'=>true],
        ['key'=>'main_game','label'=>'Main game'],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
    ],
    'filters'=>[['key'=>'status','label'=>'Status','options'=>['active'=>'Active','inactive'=>'Inactive']]],
    'view_url'=>fn($r)=>$base.'/creator.php?slug='.urlencode($r['slug']),
    'fields'=>[
        ['name'=>'name','label'=>'Creator name','type'=>'text','required'=>true,'maxlength'=>150],
        ['name'=>'username','label'=>'Username','type'=>'text','required'=>true,'maxlength'=>100],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>180,'nullable'=>true],
        ['name'=>'profile_image','label'=>'Profile image','type'=>'image'],
        ['name'=>'main_platform','label'=>'Main platform','type'=>'select','options'=>['TikTok'=>'TikTok','YouTube'=>'YouTube','Kick'=>'Kick','Instagram'=>'Instagram','Twitch'=>'Twitch','Facebook'=>'Facebook','Other'=>'Other'],'default'=>'YouTube','required'=>true],
        ['name'=>'main_game','label'=>'Main game','type'=>'text','maxlength'=>120,'nullable'=>true],
        ['name'=>'country','label'=>'Country','type'=>'text','maxlength'=>100,'nullable'=>true],
        ['name'=>'biography','label'=>'Biography','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'platform_tiktok','label'=>'TikTok URL','type'=>'url','nullable'=>true],
        ['name'=>'platform_youtube','label'=>'YouTube URL','type'=>'url','nullable'=>true],
        ['name'=>'platform_kick','label'=>'Kick URL','type'=>'url','nullable'=>true],
        ['name'=>'platform_instagram','label'=>'Instagram URL','type'=>'url','nullable'=>true],
        ['name'=>'social_instagram','label'=>'Instagram (social)','type'=>'url','nullable'=>true],
        ['name'=>'social_youtube','label'=>'YouTube (social)','type'=>'url','nullable'=>true],
        ['name'=>'social_tiktok','label'=>'TikTok (social)','type'=>'url','nullable'=>true],
        ['name'=>'social_kick','label'=>'Kick (social)','type'=>'url','nullable'=>true],
        ['name'=>'social_twitter','label'=>'X / Twitter','type'=>'url','nullable'=>true],
        ['name'=>'social_discord','label'=>'Discord','type'=>'url','nullable'=>true],
        ['name'=>'status','label'=>'Active / inactive','type'=>'select','options'=>['active'=>'Active','inactive'=>'Inactive'],'default'=>'active','required'=>true],
        ['name'=>'publish_state','label'=>'Publishing','type'=>'select','options'=>['published'=>'Published','draft'=>'Draft','archived'=>'Archived'],'default'=>'published','required'=>true],
    ],
]);
