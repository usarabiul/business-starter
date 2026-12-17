{{--
    User panel layout (/user/*): theme header + footer (theme layout), sidebar + body here.
    Child views: @extends(themeView('user.layout')) + @section('customerTitle') + @section('customerContent')
    A theme can override any of these: packages/<name>/views/user/<file>.blade.php
    Extra menu items: package.php 'user_menu' => [['label' => 'My Bookings', 'icon' => 'bi-suitcase', 'type' => 1]]
    Mobile: sidebar is an offcanvas that slides in from the left (Bootstrap .offcanvas-lg).
--}}
@extends('theme::layouts.app')
@section('title')
<title>{{websiteTitle(trim($__env->yieldContent('customerTitle')) ?: 'My Account')}}</title>
@endsection
@section('SEO')
<meta name="robots" content="noindex, nofollow" />
@endsection

@section('contents')
@php
    $user = auth()->user();
    $menu = [[route('user.dashboard'), 'bi-grid-1x2', 'Dashboard', request()->routeIs('user.dashboard')]];
    foreach(\App\Support\Package::config('user_menu', []) as $m){
        $menu[] = [route('user.requests', $m['type']), $m['icon'] ?? 'bi-list-check', $m['label'], request()->routeIs('user.requests') && (string)request()->route('type') === (string)$m['type']];
    }
    $menu[] = [route('user.profile'), 'bi-person', 'Profile', request()->routeIs('user.profile')];
    $menu[] = [route('user.changePassword'), 'bi-shield-lock', 'Change Password', request()->routeIs('user.changePassword')];
@endphp
<section class="account-area">
    <div class="container">
        {{-- mobile: open sidebar --}}
        <div class="account-mobile-bar d-lg-none">
            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#accountSidebar" aria-controls="accountSidebar">
                <i class="bi bi-list me-1"></i> My Account
            </button>
            <span class="fw-semibold text-dark">@yield('customerTitle')</span>
        </div>

        <div class="row g-4">
            <div class="col-lg-3">
                <aside class="offcanvas-lg offcanvas-start account-sidebar" tabindex="-1" id="accountSidebar" aria-labelledby="accountSidebarLabel">
                    <div class="offcanvas-header d-lg-none border-bottom">
                        <h5 class="offcanvas-title" id="accountSidebarLabel">My Account</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#accountSidebar" aria-label="Close"></button>
                    </div>
                    <div class="offcanvas-body d-block p-0">
                        <div class="account-user">
                            <img src="{{asset($user->image())}}" alt="{{$user->name}}">
                            <div class="min-w-0">
                                <h6>{{$user->name}}</h6>
                                <small>{{$user->email ?: $user->mobile}}</small>
                            </div>
                        </div>
                        <nav class="account-nav">
                            @foreach($menu as [$link, $icon, $label, $active])
                            <a href="{{$link}}" class="{{$active ? 'active' : ''}}"><i class="bi {{$icon}}"></i>{{$label}}</a>
                            @endforeach
                            @if($user->admin)
                            <a href="{{route('admin.dashboard')}}" class="admin-link"><i class="bi bi-speedometer2"></i>Admin Dashboard <i class="bi bi-box-arrow-up-right ms-auto small"></i></a>
                            @endif
                            <form action="{{route('logout')}}" method="post">
                                @csrf
                                <button type="submit" class="logout"><i class="bi bi-box-arrow-right"></i>Logout</button>
                            </form>
                        </nav>
                    </div>
                </aside>
            </div>

            <div class="col-lg-9">
                @include('frontend.alerts')
                @yield('customerContent')
            </div>
        </div>
    </div>
</section>
@endsection

@push('css')
<style>
.whatsapp-float { position: fixed; left: 24px; bottom: 24px; width: 56px; height: 56px; border-radius: 50%; background: #25d366; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 28px; z-index: 1020; box-shadow: 0 8px 24px rgba(37, 211, 102, .45); animation: ttPulse 2.2s infinite; }
.whatsapp-float:hover { color: #fff; transform: scale(1.06); }

/* ---------- Customer / auth / empty ---------- */
.dash-card { background: #fff; border-radius: var(--theme-radius); box-shadow: var(--theme-shadow); padding: 28px; }
.status-pill { display: inline-block; font-size: 12px; font-weight: 600; padding: 3px 12px; border-radius: 20px; background: var(--theme-light); color: var(--theme-heading); }
.status-pill.new { background: #e6f6ea; color: #1e7e34; }
.status-pill.contacted { background: #e7f1ff; color: #0b5ed7; }
.status-pill.confirmed { background: #fff3dc; color: #b46900; }
.empty-state { text-align: center; padding: 70px 20px; color: var(--theme-muted); }
.empty-state i { font-size: 54px; color: rgba(var(--theme-primary-rgb), .3); display: block; margin-bottom: 14px; }


/* ---------- Customer account (sidebar + body) ---------- */
.account-area { padding: 50px 0 90px; background: var(--theme-light); min-height: 70vh; }
.account-mobile-bar { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
.account-sidebar { background: #fff; border-radius: var(--theme-radius); box-shadow: var(--theme-shadow); overflow: hidden; }
@media (min-width: 992px) { .account-sidebar { position: sticky; top: calc(var(--theme-header-h, 80px) + 20px); } }
@media (max-width: 991.98px) { .account-sidebar.offcanvas-lg { border-radius: 0; width: 290px; } }
.account-user { display: flex; align-items: center; gap: 12px; padding: 22px 20px; border-bottom: 1px solid var(--theme-border); background: linear-gradient(135deg, rgba(var(--theme-primary-rgb), .08), rgba(255, 122, 61, .06)); }
.account-user img { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; flex-shrink: 0; border: 2px solid #fff; box-shadow: var(--theme-shadow); }
.account-user h6 { margin: 0; font-size: 15.5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.account-user small { color: var(--theme-muted); display: block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.min-w-0 { min-width: 0; }
.account-nav { padding: 12px; }
.account-nav a, .account-nav button { display: flex; align-items: center; gap: 12px; width: 100%; padding: 12px 14px; border-radius: var(--theme-radius-sm); color: var(--theme-heading); font-weight: 600; font-size: 15px; background: none; border: 0; text-align: left; }
.account-nav a i, .account-nav button i { font-size: 18px; color: var(--theme-muted); }
.account-nav a:hover, .account-nav button:hover { background: var(--theme-light); color: var(--theme-primary); }
.account-nav a.active { background: var(--theme-primary); color: #fff; }
.account-nav a.active i { color: #fff; }
.account-nav .admin-link { color: var(--theme-accent); }
.account-nav .admin-link i { color: var(--theme-accent); }
.account-nav form { margin-top: 6px; padding-top: 6px; border-top: 1px dashed var(--theme-border); }
.account-nav .logout:hover { background: #fdecec; color: #c62828; }
.account-nav .logout:hover i { color: #c62828; }
.account-welcome { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px; }
.account-welcome h3 { font-size: 22px; }
.stat-box { background: #fff; border-radius: var(--theme-radius); box-shadow: var(--theme-shadow); padding: 20px; display: flex; align-items: center; gap: 14px; height: 100%; }
.stat-box .icon { width: 50px; height: 50px; border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; background: rgba(var(--theme-primary-rgb), .1); color: var(--theme-primary); flex-shrink: 0; }
.stat-box .icon.ic-wait { background: #fff3dc; color: #d98a00; }
.stat-box .icon.ic-ok { background: #e6f6ea; color: #1e7e34; }
.stat-box b { display: block; font-size: 24px; line-height: 1.1; color: var(--theme-heading); }
.stat-box small { color: var(--theme-muted); }
.dash-card .table th { font-size: 12.5px; text-transform: uppercase; letter-spacing: .4px; color: var(--theme-muted); font-weight: 600; background: var(--theme-light); border: 0; }
.dash-card .table td { border-color: var(--theme-border); }
/* ---------- Editor (page builder) content ---------- */
</style>
@endpush
