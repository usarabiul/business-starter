<?php

/*
|--------------------------------------------------------------------------
| Admin Roles & Permissions
|--------------------------------------------------------------------------
|
| Role permissions are saved as JSON in permissions.permissions:
|   {"posts":{"list":"on","add":"on"}, ...}
|
| Check anywhere with "module.action":
|   Route      : ->middleware('permission:posts')          (action from {action} param)
|                ->middleware('permission:posts,list')     (fixed action)
|   Blade      : @can('posts.add') ... @endcan
|   Controller : Auth::user()->can('posts.all')
|
| "list" = open the list and see the menu.
| "all"  = manage items added by other users too.
|
*/

return [

    // permissions.id of the Master Admin role (always has every permission)
    'master_role' => 1,

    /*
    | Role edit page matrix. Keys (module => actions) are what the app checks, do not rename.
    | module => [label, font-awesome icon, [action => label]]
    */
    'groups' => [
        'Content' => [
            'posts' => ['Posts', 'fa-newspaper', ['list' => 'List', 'add' => 'Add/Update', 'publish' => 'Publish (without: saved as Pending)', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'postsOther' => ['Post Others', 'fa-tags', ['category' => 'Categories', 'tags' => 'Tags', 'comments' => 'Comments']],
            'pages' => ['Pages', 'fa-file-alt', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'inquiries' => ['Inquiries', 'fa-inbox', ['list' => 'List', 'add' => 'Update Status', 'delete' => 'Delete']],
            'medies' => ['Media Library', 'fa-images', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
        ],
        'Widgets' => [
            'sliders' => ['Sliders', 'fa-sliders-h', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'galleries' => ['Galleries', 'fa-th', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'clients' => ['Clients', 'fa-handshake', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'brands' => ['Brands', 'fa-copyright', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'menus' => ['Menus', 'fa-bars', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
        ],
        'Users' => [
            'adminUsers' => ['Admin Users', 'fa-user-shield', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete']],
            'adminRoles' => ['Roles & Permissions', 'fa-user-lock', ['list' => 'List', 'add' => 'Add/Update', 'delete' => 'Delete', 'all' => 'All Users Items']],
            'users' => ['Users', 'fa-users', ['list' => 'List', 'add' => 'Add', 'update' => 'Update', 'delete' => 'Delete']],
            'subscribe' => ['Subscribers', 'fa-envelope-open-text', ['list' => 'List', 'delete' => 'Delete']],
        ],
        'Settings' => [
            'appsSetting' => ['Apps Setting', 'fa-cogs', ['general' => 'General', 'mail' => 'Mail', 'sms' => 'SMS', 'social' => 'Social']],
        ],
    ],

    /*
    | Route {action} (or bulk action) => permission action, per module.
    | Not listed: view => list, *delete* / bulk 5 => delete, anything else => add.
    */
    'map' => [
        'adminRoles' => ['edit' => 'list'],
        'users' => ['create' => 'add', '*' => 'update'],
        'subscribe' => ['*' => 'delete'], // only bulk delete exists
        'appsSetting' => [
            'logo' => 'general', 'favicon' => 'general', 'banner' => 'general',
            'document' => 'general', 'cache-clear' => 'general',
            'send-testing-mail' => 'mail', 'send-testing-sms' => 'sms',
        ],
    ],

];
