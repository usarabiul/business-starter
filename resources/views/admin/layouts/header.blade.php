<div class="nav-header">
    <a href="{{route('index')}}" class="brand-logo">
        <img class="logo-abbr" src="{{asset(general()->favicon())}}" alt="{{general()->title}}" />
        <img class="logo-compact" src="{{asset(general()->favicon())}}" alt="{{general()->title}}" />
        <span class="brand-title">BNS</span>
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
                    <div class="dashboard_bar"><span>Welcome to Bussiness!</span></div>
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
