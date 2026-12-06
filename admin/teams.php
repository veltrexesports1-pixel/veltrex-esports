<?php
/** VELTREX ADMIN — Teams management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('teams.view');
$base=vtx_base_path();

admin_crud([
    'table'=>'teams','title'=>'Teams','nav'=>'teams','perm'=>'teams','slug_field'=>'slug','slug_from'=>'name',
    'upload_dir'=>'uploads/teams',
    'default_sort'=>'sort_order','search_fields'=>['name','game','slug','team_manager','coach'],
    'list_columns'=>[
        ['key'=>'logo','label'=>'Logo','type'=>'image'],
        ['key'=>'name','label'=>'Name','sortable'=>true],
        ['key'=>'game','label'=>'Game','sortable'=>true],
        ['key'=>'competitive_status','label'=>'Status','type'=>'status','sortable'=>true],
        ['key'=>'team_manager','label'=>'Manager'],
        ['key'=>'is_active','label'=>'Active','type'=>'bool','sortable'=>true],
    ],
    'filters'=>[
        ['key'=>'game','label'=>'Game','options'=>array_column(VeltrexDatabase::fetchAll("SELECT DISTINCT game FROM teams ORDER BY game") ?: [],'game','game')],
        ['key'=>'competitive_status','label'=>'Status','options'=>['Active'=>'Active','Inactive'=>'Inactive','In Development'=>'In Development','Retired'=>'Retired']],
    ],
    'view_url'=>fn($r)=>$base.'/team.php?slug='.urlencode($r['slug']),
    'fields'=>[
        ['name'=>'name','label'=>'Team name','type'=>'text','required'=>true,'maxlength'=>150],
        ['name'=>'game','label'=>'Game','type'=>'text','required'=>true,'maxlength'=>120],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>180,'hint'=>'Auto-generated if empty.'],
        ['name'=>'logo','label'=>'Team logo','type'=>'image'],
        ['name'=>'banner','label'=>'Banner image','type'=>'image'],
        ['name'=>'description','label'=>'Description','type'=>'textarea','full'=>true],
        ['name'=>'competitive_status','label'=>'Competitive status','type'=>'select','options'=>['Active'=>'Active','Inactive'=>'Inactive','In Development'=>'In Development','Retired'=>'Retired'],'default'=>'Active','required'=>true],
        ['name'=>'team_manager','label'=>'Team manager','type'=>'text','maxlength'=>150],
        ['name'=>'coach','label'=>'Coach','type'=>'text','maxlength'=>150],
        ['name'=>'region','label'=>'Region','type'=>'text','maxlength'=>100],
        ['name'=>'founded_year','label'=>'Founded year','type'=>'number','min'=>1900,'max'=>2100,'nullable'=>true],
        ['name'=>'social_instagram','label'=>'Instagram URL','type'=>'url','nullable'=>true],
        ['name'=>'social_twitter','label'=>'X / Twitter URL','type'=>'url','nullable'=>true],
        ['name'=>'social_tiktok','label'=>'TikTok URL','type'=>'url','nullable'=>true],
        ['name'=>'social_youtube','label'=>'YouTube URL','type'=>'url','nullable'=>true],
        ['name'=>'social_discord','label'=>'Discord URL','type'=>'url','nullable'=>true],
        ['name'=>'social_facebook','label'=>'Facebook URL','type'=>'url','nullable'=>true],
        ['name'=>'social_kick','label'=>'Kick URL','type'=>'url','nullable'=>true],
        ['name'=>'is_active','label'=>'Active','type'=>'checkbox','default'=>1],
        ['name'=>'publish_state','label'=>'Publishing','type'=>'select','options'=>['published'=>'Published','draft'=>'Draft','archived'=>'Archived'],'default'=>'published','required'=>true],
        ['name'=>'is_featured','label'=>'Featured team','type'=>'checkbox'],
        ['name'=>'sort_order','label'=>'Sort order','type'=>'number','default'=>0],
    ],
]);
