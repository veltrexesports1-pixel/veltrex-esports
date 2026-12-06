<?php
/** VELTREX ADMIN — Players management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('players.view');
$base=vtx_base_path();

$teams=[];try{$teams=VeltrexDatabase::fetchAll("SELECT id,name FROM teams ORDER BY name");}catch(Throwable $e){}
$teamOptions=array_column($teams,'name','id');
$games=array_column(VeltrexDatabase::fetchAll("SELECT DISTINCT game FROM players ORDER BY game") ?: [],'game','game');

admin_crud([
    'table'=>'players','title'=>'Players','nav'=>'players','perm'=>'players','slug_field'=>'slug','slug_from'=>'nickname',
    'upload_dir'=>'uploads/players','default_sort'=>'sort_order',
    'search_fields'=>['nickname','real_name','game','country','role'],
    'list_columns'=>[
        ['key'=>'photo','label'=>'','type'=>'image'],
        ['key'=>'nickname','label'=>'Nickname','sortable'=>true],
        ['key'=>'real_name','label'=>'Real name','sortable'=>true],
        ['key'=>'game','label'=>'Game','sortable'=>true],
        ['key'=>'role','label'=>'Role'],
        ['key'=>'country','label'=>'Country'],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
    ],
    'filters'=>[
        ['key'=>'game','label'=>'Game','options'=>$games],
        ['key'=>'status','label'=>'Status','options'=>['active'=>'Active','inactive'=>'Inactive']],
        ['key'=>'team_id','label'=>'Team','options'=>$teamOptions],
    ],
    'view_url'=>fn($r)=>$base.'/player.php?slug='.urlencode($r['slug']),
    'fields'=>[
        ['name'=>'nickname','label'=>'Gaming nickname','type'=>'text','required'=>true,'maxlength'=>100],
        ['name'=>'real_name','label'=>'Real name','type'=>'text','required'=>true,'maxlength'=>150],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>180,'nullable'=>true],
        ['name'=>'photo','label'=>'Profile photo','type'=>'image'],
        ['name'=>'game','label'=>'Game','type'=>'text','required'=>true,'maxlength'=>120],
        ['name'=>'role','label'=>'Role','type'=>'text','maxlength'=>100,'default'=>'Player'],
        ['name'=>'country','label'=>'Country','type'=>'text','maxlength'=>100,'nullable'=>true],
        ['name'=>'country_code','label'=>'Country code','type'=>'text','maxlength'=>8,'nullable'=>true],
        ['name'=>'team_id','label'=>'Team','type'=>'select','options'=>$teamOptions,'nullable'=>true],
        ['name'=>'biography','label'=>'Biography','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'social_instagram','label'=>'Instagram','type'=>'url','nullable'=>true],
        ['name'=>'social_twitter','label'=>'X / Twitter','type'=>'url','nullable'=>true],
        ['name'=>'social_tiktok','label'=>'TikTok','type'=>'url','nullable'=>true],
        ['name'=>'social_youtube','label'=>'YouTube','type'=>'url','nullable'=>true],
        ['name'=>'social_twitch','label'=>'Twitch','type'=>'url','nullable'=>true],
        ['name'=>'social_kick','label'=>'Kick','type'=>'url','nullable'=>true],
        ['name'=>'social_discord','label'=>'Discord','type'=>'url','nullable'=>true],
        ['name'=>'status','label'=>'Active / inactive','type'=>'select','options'=>['active'=>'Active','inactive'=>'Inactive'],'default'=>'active','required'=>true],
        ['name'=>'publish_state','label'=>'Publishing','type'=>'select','options'=>['published'=>'Published','draft'=>'Draft','archived'=>'Archived'],'default'=>'published','required'=>true],
        ['name'=>'is_featured','label'=>'Featured player','type'=>'checkbox'],
        ['name'=>'sort_order','label'=>'Order','type'=>'number','default'=>0],
        ['name'=>'joined_at','label'=>'Joined date','type'=>'date','nullable'=>true],
    ],
]);
