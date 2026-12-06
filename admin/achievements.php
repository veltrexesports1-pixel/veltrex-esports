<?php
/** VELTREX ADMIN — Achievements management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('achievements.view');
$teams=[];try{$teams=VeltrexDatabase::fetchAll("SELECT id,name FROM teams ORDER BY name");}catch(Throwable $e){}
$teamOptions=array_column($teams,'name','id');
$tournaments=[];try{$tournaments=VeltrexDatabase::fetchAll("SELECT id,name FROM tournaments ORDER BY name");}catch(Throwable $e){}
$tournamentOptions=array_column($tournaments,'name','id');

admin_crud([
    'table'=>'achievements','title'=>'Achievements','nav'=>'achievements','perm'=>'achievements','slug_field'=>'slug','slug_from'=>'title',
    'upload_dir'=>'uploads/gallery','default_sort'=>'achieved_on',
    'search_fields'=>['title','game','tournament','placement'],
    'list_columns'=>[
        ['key'=>'title','label'=>'Title','sortable'=>true],
        ['key'=>'game','label'=>'Game','sortable'=>true],
        ['key'=>'tournament','label'=>'Tournament'],
        ['key'=>'placement','label'=>'Placement'],
        ['key'=>'achieved_on','label'=>'Date','type'=>'date','sortable'=>true],
    ],
    'fields'=>[
        ['name'=>'title','label'=>'Title','type'=>'text','required'=>true,'maxlength'=>250],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>280,'nullable'=>true],
        ['name'=>'game','label'=>'Game','type'=>'text','maxlength'=>120,'nullable'=>true],
        ['name'=>'team_id','label'=>'Team','type'=>'select','options'=>$teamOptions,'nullable'=>true],
        ['name'=>'tournament','label'=>'Tournament name','type'=>'text','maxlength'=>200,'nullable'=>true],
        ['name'=>'tournament_id','label'=>'Linked tournament','type'=>'select','options'=>$tournamentOptions,'nullable'=>true],
        ['name'=>'placement','label'=>'Placement','type'=>'text','maxlength'=>100,'nullable'=>true],
        ['name'=>'description','label'=>'Description','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'image','label'=>'Image','type'=>'image'],
        ['name'=>'achieved_on','label'=>'Achieved on','type'=>'date','nullable'=>true],
    ],
]);
