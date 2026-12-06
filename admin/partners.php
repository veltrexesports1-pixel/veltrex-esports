<?php
/** VELTREX ADMIN — Partners management. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/admin-crud.php';

admin_require('partners.view');

admin_crud([
    'table'=>'partners','title'=>'Partners','nav'=>'partners','perm'=>'partners','slug_field'=>'slug','slug_from'=>'name',
    'upload_dir'=>'uploads/partners','default_sort'=>'sort_order',
    'search_fields'=>['name','website','tier'],
    'list_columns'=>[
        ['key'=>'logo','label'=>'Logo','type'=>'image'],
        ['key'=>'name','label'=>'Name','sortable'=>true],
        ['key'=>'tier','label'=>'Tier','type'=>'status','sortable'=>true],
        ['key'=>'website','label'=>'Website'],
        ['key'=>'status','label'=>'Status','type'=>'status','sortable'=>true],
    ],
    'filters'=>[
        ['key'=>'tier','label'=>'Tier','options'=>['title'=>'Title','sponsor'=>'Sponsor','partner'=>'Partner','community'=>'Community']],
        ['key'=>'status','label'=>'Status','options'=>['active'=>'Active','inactive'=>'Inactive']],
    ],
    'fields'=>[
        ['name'=>'name','label'=>'Name','type'=>'text','required'=>true,'maxlength'=>150],
        ['name'=>'slug','label'=>'Slug','type'=>'text','maxlength'=>180,'nullable'=>true],
        ['name'=>'logo','label'=>'Logo','type'=>'image'],
        ['name'=>'website','label'=>'Website','type'=>'url','nullable'=>true],
        ['name'=>'description','label'=>'Description','type'=>'textarea','full'=>true,'nullable'=>true],
        ['name'=>'tier','label'=>'Tier','type'=>'select','options'=>['title'=>'Title Sponsor','sponsor'=>'Sponsor','partner'=>'Partner','community'=>'Community'],'default'=>'partner','required'=>true],
        ['name'=>'sort_order','label'=>'Sort order','type'=>'number','default'=>0],
        ['name'=>'status','label'=>'Active / inactive','type'=>'select','options'=>['active'=>'Active','inactive'=>'Inactive'],'default'=>'active','required'=>true],
    ],
]);
