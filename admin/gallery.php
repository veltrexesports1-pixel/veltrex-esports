<?php
/** VELTREX ADMIN — Gallery management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('gallery.view');

admin_crud([
    'table'=>'gallery','title'=>'Gallery','nav'=>'gallery','perm'=>'gallery',
    'upload_dir'=>'uploads/gallery','default_sort'=>'sort_order',
    'search_fields'=>['title','caption','category','game'],
    'list_columns'=>[
        ['key'=>'image','label'=>'Image','type'=>'image'],
        ['key'=>'title','label'=>'Title','sortable'=>true],
        ['key'=>'category','label'=>'Category','sortable'=>true],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
    ],
    'filters'=>[['key'=>'status','label'=>'Status','options'=>['active'=>'Active','hidden'=>'Hidden']]],
    'fields'=>[
        ['name'=>'title','label'=>'Title','type'=>'text','maxlength'=>250,'nullable'=>true],
        ['name'=>'image','label'=>'Image','type'=>'image','required'=>!isset($_GET['action']) || ($_GET['action']!=='edit')],
        ['name'=>'caption','label'=>'Caption','type'=>'text','maxlength'=>500,'nullable'=>true],
        ['name'=>'category','label'=>'Category','type'=>'text','maxlength'=>100,'nullable'=>true],
        ['name'=>'game','label'=>'Game','type'=>'text','maxlength'=>120,'nullable'=>true],
        ['name'=>'taken_on','label'=>'Taken on','type'=>'date','nullable'=>true],
        ['name'=>'sort_order','label'=>'Sort order','type'=>'number','default'=>0],
        ['name'=>'status','label'=>'Active / hidden','type'=>'select','options'=>['active'=>'Active','hidden'=>'Hidden'],'default'=>'active','required'=>true],
    ],
]);
