{{-- Auth pages layout: inside the theme layout (or plain one when no theme). Theme can override a whole page: packages/<name>/views/auth/login.blade.php --}}
@extends(frontLayout())
@section('title')
<title>{{websiteTitle($pageTitle)}}</title>
@endsection
@section('SEO')
<meta name="robots" content="noindex, nofollow" />
<meta property="og:title" content="{{websiteTitle($pageTitle)}}" />
<link rel="canonical" href="{{url()->current()}}">
@endsection
@section('contents')
@php
    // logo on the auth card only without a theme (theme header already shows it) and only when one is uploaded
    $authLogo = !\App\Support\Package::active() && general()->logo ? asset(general()->logo()) : null;
    $authImage = \App\Support\Package::active() && is_file(public_path(assetLink().'/images/auth.jpg')) ? asset(assetLink().'/images/auth.jpg') : null;
@endphp

<section class="sign_in_split">
    <div class="container">
        <div class="auth-card">
            <div class="row g-0">
                <div class="col-lg-6 d-none d-lg-block">
                    <div class="auth-side" @if($authImage) style="background-image:url('{{$authImage}}')" @endif>
                        @if($authLogo)<a href="{{url('/')}}" class="auth-logo"><img src="{{$authLogo}}" alt="{{general()->title}}"></a>@endif
                        <div>
                            <span class="tag">{{\App\Support\Package::config('auth.tag','Welcome')}}</span>
                            <h2>{{\App\Support\Package::config('auth.title',general()->title)}}</h2>
                            <p>{{\App\Support\Package::config('auth.text','Sign in to continue.')}}</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="sign_in_form">
                        @if($authLogo)<a href="{{url('/')}}" class="auth-logo-mobile d-lg-none"><img src="{{$authLogo}}" alt="{{general()->title}}"></a>@endif
                        <h3>{{$pageTitle}}</h3>

                        @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif
                        @if($errors->any())
                        <div class="alert alert-danger">{{ $errors->first() }}</div>
                        @endif

                        @yield('form')
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
@push('css')
<style>
    /* auth pages (login, register, otp, password) share this layout; class names are used by resources/views/auth/* */
    .sign_in_split { --theme-radius: 16px; --theme-radius-sm: 10px; --theme-shadow-lg: 0 20px 50px rgba(15,23,42,.12); --theme-accent: #fbbf24; --theme-primary-rgb: 37,99,235; padding: 70px 0; background: var(--theme-light, #f3f5f9); }
    .auth-card { background: #fff; border-radius: var(--theme-radius); box-shadow: var(--theme-shadow-lg); overflow: hidden; max-width: 1040px; margin: 0 auto; }
    .auth-side { height: 100%; min-height: 560px; background: linear-gradient(135deg, var(--theme-primary), var(--theme-primary-dark)); background-size: cover; background-position: center; position: relative; display: flex; align-items: flex-end; padding: 44px; color: #fff; isolation: isolate; }
    .auth-side::before { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(10,25,38,.1), rgba(10,25,38,.85)); z-index: -1; }
    .auth-logo { position: absolute; top: 36px; left: 44px; background: #fff; border-radius: var(--theme-radius-sm); padding: 8px 14px; line-height: 0; }
    .auth-logo img, .auth-logo-mobile img { max-height: 38px; max-width: 180px; }
    .auth-logo-mobile { display: inline-block; margin-bottom: 22px; }
    .auth-side .tag { font-family: var(--theme-font-script, inherit); font-size: 24px; font-weight: 700; color: var(--theme-accent); }
    .auth-side h2 { color: #fff; font-size: 32px; }
    .auth-side p { color: rgba(255,255,255,.85); margin: 0; }
    .sign_in_form { padding: 50px 46px; }
    .sign_in_form h3 { font-size: 26px; margin-bottom: 26px; }
    .sign_in_input { margin-bottom: 18px; }
    .sign_in_input label { font-weight: 600; color: var(--theme-heading); font-size: 14px; margin-bottom: 6px; display: inline-block; }
    .sign_in_input .form-control { height: 50px; background: var(--theme-light); border-color: transparent; }
    .sign_in_input .form-control:focus { background: #fff; border-color: var(--theme-primary); }
    .sign_in_input .input-group .form-control { border-top-right-radius: 0; border-bottom-right-radius: 0; }
    .common_btn { display: inline-flex; align-items: center; gap: 6px; background: var(--theme-primary); color: #fff; border: 0; border-radius: 50px; padding: 13px 28px; font-weight: 700; transition: .25s; }
    .common_btn:hover { background: var(--theme-primary-dark); color: #fff; box-shadow: 0 10px 24px rgba(var(--theme-primary-rgb), .3); }
    .dont_account { text-align: center; margin: 22px 0 0; color: var(--theme-muted); }
    .dont_account a { font-weight: 700; }
    .showPassword { cursor: pointer; background: var(--theme-light); border-color: transparent; border-radius: 0 var(--theme-radius-sm) var(--theme-radius-sm) 0 !important; }
    .social_login { display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
    .social_login a { flex: 1; min-width: 110px; text-align: center; border: 1px solid var(--theme-border); padding: 10px; border-radius: var(--theme-radius-sm); color: var(--theme-heading); font-weight: 600; }
    .social_login a:hover { border-color: var(--theme-primary); color: var(--theme-primary); }
    .otp_input { text-align: center; font-size: 24px; letter-spacing: 10px; }
    @media (max-width: 575px) { .sign_in_form { padding: 34px 22px; } .sign_in_split { padding: 40px 0; } }
</style>
@endpush
@push('js')
<script>
    $(document).on('click', '.showPassword', function () {
        var $input = $(this).closest('.input-group').find('input');
        var $icon = $(this).find('i');
        if ($input.attr('type') === 'password') {
            $input.attr('type', 'text');
            $icon.removeClass('bi-eye-slash').addClass('bi-eye');
        } else {
            $input.attr('type', 'password');
            $icon.removeClass('bi-eye').addClass('bi-eye-slash');
        }
    });
</script>
@stack('auth_js')
@endpush
