<?php
/** VELTREX ADMIN — Tournament management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('tournaments.view');
$base=vtx_base_path();
$teams=[];try{$teams=VeltrexDatabase::fetchAll("SELECT id,name FROM teams ORDER BY name");}catch(Throwable $e){}
$teamOptions=array_column($teams,'name','id');

admin_crud([
    'table'=>'tournaments','title'=>'Tournaments','nav'=>'tournaments','perm'=>'tournaments','slug_field'=>'slug','slug_from'=>'name',
    'upload_dir'=>'uploads/gallery','default_sort'=>'start_date',
    'search_fields'=>['name','game','location','result'],
    'list_columns'=>[
        ['key'=>'name','label'=>'Name','sortable'=>true],
        ['key'=>'game','label'=>'Game','sortable'=>true],
        ['key'=>'start_date','label'=>'Start','type'=>'datetime','sortable'=>true],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
        ['key'=>'prize_pool','label'=>'Prize'],
    ],
    'filters'=>[['key'=>'status','label'=>'Status','options'=>['upcoming'=>'Upcoming','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled']]],
    'view_url'=>fn($r)=>$base.'/tournaments.php',
    'fields'=>[
        ['name'=>'name','label'=>'Name','type'=>'text','required'=>true,'maxlength'=>200],
        ['name'=>'game','label'=>'Game','type'=>'text','required'=>true,'maxlength'=>120],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>240,'nullable'=>true],
        ['name'=>'description','label'=>'Description','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'image','label'=>'Image','type'=>'image'],
        ['name'=>'team_id','label'=>'Team','type'=>'select','options'=>$teamOptions,'nullable'=>true],
        ['name'=>'location','label'=>'Location','type'=>'text','maxlength'=>200,'nullable'=>true],
        ['name'=>'is_online','label'=>'Online','type'=>'checkbox','default'=>1],
        ['name'=>'start_date','label'=>'Start date','type'=>'datetime-local','nullable'=>true],
        ['name'=>'end_date','label'=>'End date','type'=>'datetime-local','nullable'=>true],
        ['name'=>'registration_deadline','label'=>'Registration deadline','type'=>'datetime-local','nullable'=>true],
        ['name'=>'prize_pool','label'=>'Prize pool','type'=>'text','maxlength'=>150,'nullable'=>true],
        ['name'=>'status','label'=>'Status','type'=>'select','options'=>['upcoming'=>'Upcoming','ongoing'=>'Ongoing','completed'=>'Completed','cancelled'=>'Cancelled'],'default'=>'upcoming','required'=>true],
        ['name'=>'result','label'=>'Result','type'=>'text','maxlength'=>200,'nullable'=>true],
        ['name'=>'external_url','label'=>'External URL','type'=>'url','nullable'=>true],
    ],
    'prepare'=>function($data,$post,$id){
        foreach(['start_date','end_date','registration_deadline'] as $f){ if(isset($data[$f]) && $data[$f]!=='' && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/',(string)$data[$f])){ $data[$f]=str_replace('T',' ',$data[$f]).':00'; } }
        return $data;
    },
]);
