<?php
/** VELTREX ADMIN — Recruitment management (open positions). */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('recruitment.view');

admin_crud([
    'table'=>'staff_positions','title'=>'Recruitment Positions','nav'=>'recruitment','perm'=>'recruitment','slug_field'=>'slug','slug_from'=>'title',
    'default_sort'=>'sort_order','search_fields'=>['title','slug','description'],
    'list_columns'=>[
        ['key'=>'title','label'=>'Position','sortable'=>true],
        ['key'=>'slug','label'=>'Slug'],
        ['key'=>'is_open','label'=>'Open','type'=>'bool','sortable'=>true],
    ],
    'filters'=>[['key'=>'is_open','label'=>'Open','options'=>['1'=>'Open','0'=>'Closed']]],
    'fields'=>[
        ['name'=>'title','label'=>'Position title','type'=>'text','required'=>true,'maxlength'=>150],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>180,'nullable'=>true],
        ['name'=>'description','label'=>'Description','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'is_open','label'=>'Open for applications','type'=>'checkbox','default'=>1],
        ['name'=>'sort_order','label'=>'Sort order','type'=>'number','default'=>0],
    ],
]);
