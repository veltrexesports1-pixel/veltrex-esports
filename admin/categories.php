<?php
/** VELTREX ADMIN — Product categories. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('categories.view');

admin_crud([
    'table'=>'categories','title'=>'Product Categories','nav'=>'categories','perm'=>'categories','slug_field'=>'slug','slug_from'=>'name',
    'upload_dir'=>'uploads/products','default_sort'=>'sort_order',
    'search_fields'=>['name','slug','description'],
    'list_columns'=>[
        ['key'=>'image','label'=>'','type'=>'image'],
        ['key'=>'name','label'=>'Name','sortable'=>true],
        ['key'=>'slug','label'=>'Slug'],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
    ],
    'filters'=>[['key'=>'status','label'=>'Status','options'=>['active'=>'Active','hidden'=>'Hidden']]],
    'fields'=>[
        ['name'=>'name','label'=>'Name','type'=>'text','required'=>true,'maxlength'=>120],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>160,'nullable'=>true],
        ['name'=>'description','label'=>'Description','type'=>'text','maxlength'=>500,'nullable'=>true],
        ['name'=>'image','label'=>'Image','type'=>'image'],
        ['name'=>'sort_order','label'=>'Sort order','type'=>'number','default'=>0],
        ['name'=>'status','label'=>'Active / hidden','type'=>'select','options'=>['active'=>'Active','hidden'=>'Hidden'],'default'=>'active','required'=>true],
    ],
]);
