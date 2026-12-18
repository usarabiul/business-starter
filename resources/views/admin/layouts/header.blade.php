{{-- brand: uploaded logo, else first letter + site title (Apps Setting > General).
     Page name: @section('pageTitle'), else the part before " - " of the page <title> (websiteTitle('Posts List')) --}}
@php
    $adminPageTitle = trim($__env->yieldContent('pageTitle'));
    if ($adminPageTitle === '') {
        $adminPageTitle = trim(explode(' - ', html_entity_decode(strip_tags($__env->yieldContent('title'))))[0]);
        if ($adminPageTitle === '' || $adminPageTitle === general()->title) $adminPageTitle = 'Admin Panel';
    }
@endphp
<div class="nav-header">
    <a href="{{route('admin.dashboard')}}" class="brand-logo">
        @if(general()->logo)
        <img class="admin-brand-logo" src="{{asset(general()->logo())}}" alt="{{general()->title}}" />
        @else
        <span class="admin-brand-mark">{{mb_strtoupper(mb_substr(general()->title ?: 'A', 0, 1))}}</span>
        <span class="admin-brand-name">{{general()->title ?: 'Admin'}}</span>
        @endif
    </a>

    <div class="nav-control">
        <div class="hamburger"><span class="line"></span><span class="line"></span><span class="line"></span></div>
    </div>
</div>

<div class="header">
    <div class="header-content">
        <nav class="navbar navbar-expand">
            <div class="collapse navbar-collapse justify-content-between">
                <div class="header-left">
                    <div class="dashboard_bar">
                        <span>{{$adminPageTitle}}</span>
                        @if(\App\Support\Package::active())<a href="{{route('index')}}" target="_blank" class="view-site"><i class="fa-solid fa-arrow-up-right-from-square"></i> View site</a>@endif
                    </div>
                </div>
                <ul class="navbar-nav header-right">
                    @include(adminTheme().'layouts.includes.notifications')
                    @include(adminTheme().'layouts.includes.calendar')

                    <li class="nav-item dropdown header-profile">
                        <a class="nav-link" href="javascript:void(0)" role="button" data-bs-toggle="dropdown">
                            <img src="{{asset(Auth::user()->image())}}" width="20" alt="/" />
                            <div class="header-info">
                                <span class="text-black"><strong>{{Auth::user()->name}}</strong></span>
                                <p class="fs-12 mb-0">{{Auth::user()->roleName()}}</p>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end">
                            @if(Auth::user()->customer && \App\Support\Package::userPanel())
                            <a href="{{route('user.dashboard')}}" class="dropdown-item ai-icon" target="_blank">
                                <i class="fa-solid fa-table-columns text-primary"></i><span class="ms-2">User Dashboard</span>
                            </a>
                            @endif
                            <a href="{{route('admin.myProfile')}}" class="dropdown-item ai-icon">
                                <i class="fa-regular fa-user text-primary"></i><span class="ms-2">Profile</span>
                            </a>
                            <a href="javascript:void(0)" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="dropdown-item ai-icon">
                                <i class="fa-solid fa-arrow-right-from-bracket text-danger"></i><span class="ms-2">Logout</span>
                            </a>
                            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                @csrf
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</div>
