{{-- Admin sidebar: few groups with sub menus. Shown by role permission (config/permissions.php); routes are protected too.
     Theme package menu (packages/<name>/package.php types + terms) comes as its own group after Content. --}}
@php
    $user = Auth::user();
    $package = \App\Support\Package::config();
    $newInquiries = $user->can('inquiries.list') ? \App\Models\Inquiry::newCount() : 0;

    $menus = [
        ['label'=>'Dashboard', 'icon'=>'flaticon-381-networking', 'route'=>route('admin.dashboard'), 'active'=>'admin/dashboard'],
        ['label'=>'Content', 'icon'=>'flaticon-381-diploma', 'items'=>[
            ['label'=>'All Posts', 'can'=>'posts.list', 'route'=>route('admin.posts'), 'active'=>['admin/posts','admin/posts/edit*']],
            ['label'=>'New Post', 'can'=>'posts.add', 'route'=>route('admin.postsAction','create'), 'active'=>'admin/posts/create'],
            ['label'=>'Categories', 'can'=>'postsOther.category', 'route'=>route('admin.postsCategories'), 'active'=>'admin/posts/categories*'],
            ['label'=>'Tags', 'can'=>'postsOther.tags', 'route'=>route('admin.postsTags'), 'active'=>'admin/posts/tags*'],
            ['label'=>'Comments', 'can'=>'postsOther.comments', 'route'=>route('admin.postsCommentsAll'), 'active'=>'admin/posts/comments*'],
            ['label'=>'Pages', 'can'=>'pages.list', 'route'=>route('admin.pages'), 'active'=>'admin/pages*'],
        ]],
    ];

    if($package){
        $menus[] = ['label'=>$package['menu']['label'] ?? $package['name'], 'icon'=>'fa-solid '.($package['menu']['icon'] ?? 'fa-layer-group'), 'items'=>\App\Support\Package::adminMenu()];
    }

    $menus = array_merge($menus, [
        ['label'=>'Media Assets', 'icon'=>'flaticon-381-cloud', 'can'=>'medies.list', 'route'=>route('admin.medies'), 'active'=>'admin/medies*'],
        ['label'=>'Inquiries', 'icon'=>'flaticon-381-notification', 'badge'=>$newInquiries, 'items'=>[
            ['label'=>'All Inquiries', 'can'=>'inquiries.list', 'route'=>route('admin.inquiries'), 'active'=>'admin/inquiries*', 'badge'=>$newInquiries],
            ['label'=>'Subscribers', 'can'=>'subscribe.list', 'route'=>route('admin.subscribes'), 'active'=>'admin/subscribes*'],
        ]],
        ['label'=>'General Widgets', 'icon'=>'flaticon-381-app', 'items'=>[
            ['label'=>'Sliders', 'can'=>'sliders.list', 'route'=>route('admin.sliders'), 'active'=>'admin/sliders*'],
            ['label'=>'Galleries', 'can'=>'galleries.list', 'route'=>route('admin.galleries'), 'active'=>'admin/galleries*'],
            ['label'=>'Clients', 'can'=>'clients.list', 'route'=>route('admin.clients'), 'active'=>'admin/clients*'],
            ['label'=>'Brands', 'can'=>'brands.list', 'route'=>route('admin.brands'), 'active'=>'admin/brands*'],
            ['label'=>'Menus', 'can'=>'menus.list', 'route'=>route('admin.menus'), 'active'=>'admin/menus*'],
        ]],
        ['label'=>'Users Manage', 'icon'=>'flaticon-381-user', 'items'=>[
            ['label'=>'Admin Users', 'can'=>'adminUsers.list', 'route'=>route('admin.usersAdmin'), 'active'=>'admin/users/admin*'],
            ['label'=>'All Users', 'can'=>'users.list', 'route'=>route('admin.usersCustomer'), 'active'=>'admin/users/customer*'],
            ['label'=>'Roles & Permissions', 'can'=>'adminRoles.list', 'route'=>route('admin.userRoles'), 'active'=>'admin/users/roles*'],
        ]],
        ['label'=>'Apps Setting', 'icon'=>'flaticon-381-controls-2', 'items'=>[
            ['label'=>'General Setting', 'can'=>'appsSetting.general', 'route'=>route('admin.setting','general'), 'active'=>'admin/setting/general*'],
            ['label'=>'Mail Setting', 'can'=>'appsSetting.mail', 'route'=>route('admin.setting','mail'), 'active'=>'admin/setting/mail*'],
            ['label'=>'SMS Setting', 'can'=>'appsSetting.sms', 'route'=>route('admin.setting','sms'), 'active'=>'admin/setting/sms*'],
            ['label'=>'Social Setting', 'can'=>'appsSetting.social', 'route'=>route('admin.setting','social'), 'active'=>'admin/setting/social*'],
        ]],
    ]);

    // only allowed items; a group without allowed items is hidden
    foreach($menus as $i => $menu){
        if(isset($menu['items'])){
            $menus[$i]['items'] = array_values(array_filter($menu['items'], fn($item) => empty($item['can']) || $user->can($item['can'])));
            if(!$menus[$i]['items']) unset($menus[$i]);
        }elseif(!empty($menu['can']) && !$user->can($menu['can'])){
            unset($menus[$i]);
        }
    }
    $isActive = fn($item) => Request::is(...(array)$item['active']);
@endphp
<div class="deznav">
    <div class="deznav-scroll dz-scroll">
        <ul class="metismenu" id="menu">
            @foreach($menus as $menu)
            @if(isset($menu['items']))
            @php($groupActive = collect($menu['items'])->contains(fn($item) => $isActive($item)))
            <li class="{{$groupActive ? 'mm-active' : ''}}">
                <a class="has-arrow ai-icon" href="javascript:void(0);" aria-expanded="{{$groupActive ? 'true' : 'false'}}">
                    <i class="{{$menu['icon']}}"></i>
                    <span class="nav-text">{{$menu['label']}} @if(!empty($menu['badge']))<span class="badge badge-sm badge-success ms-1">{{$menu['badge']}}</span>@endif</span>
                </a>
                <ul aria-expanded="false">
                    @foreach($menu['items'] as $item)
                    <li><a href="{{$item['route']}}" class="{{$isActive($item) ? 'mm-active' : ''}}">{{$item['label']}} @if(!empty($item['badge']))<span class="badge badge-xs badge-success ms-1">{{$item['badge']}}</span>@endif</a></li>
                    @endforeach
                </ul>
            </li>
            @else
            <li class="{{$isActive($menu) ? 'mm-active' : ''}}">
                <a href="{{$menu['route']}}" class="ai-icon {{$isActive($menu) ? 'mm-active' : ''}}" aria-expanded="false">
                    <i class="{{$menu['icon']}}"></i>
                    <span class="nav-text">{{$menu['label']}}</span>
                </a>
            </li>
            @endif
            @endforeach
        </ul>
        <div class="copyright">
            <p><b>Help:</b> +8801743988622</p>
        </div>
    </div>
</div>
