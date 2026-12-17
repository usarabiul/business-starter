{{-- Plain frontend layout: used by auth / error pages when no theme package is active.
     Theme layouts (packages/<name>/views/layouts/app.blade.php) give the same sections: title, SEO, contents + css/js stacks --}}
<!DOCTYPE html>
<html lang="{{str_replace('_','-',app()->getLocale())}}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{csrf_token()}}">
    @hasSection('title')
    @yield('title')
    @else
    <title>{{websiteTitle()}}</title>
    @endif
    <link rel="icon" href="{{asset(general()->favicon())}}">
    @yield('SEO')
    <link rel="stylesheet" href="{{asset('vendor/bootstrap/bootstrap.min.css')}}">
    <link rel="stylesheet" href="{{asset('vendor/bootstrap-icons/bootstrap-icons.min.css')}}">
    <style>
        :root { --theme-primary: #2563eb; --theme-primary-dark: #1d4ed8; --theme-light: #f3f5f9; --theme-heading: #111827; --theme-muted: #6b7280; --theme-border: #e5e7eb; }
        body { background: var(--theme-light); font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: #374151; }
        a { color: var(--theme-primary); text-decoration: none; }
        .blank-brand { text-align: center; padding: 34px 0 0; }
        .blank-brand img { max-height: 46px; }
    </style>
    @stack('css')
</head>
<body>
    <div class="blank-brand"><a href="{{url('/')}}"><img src="{{asset(general()->logo())}}" alt="{{general()->title}}"></a></div>
    <main>
        @yield('contents')
    </main>
    <script src="{{asset('vendor/jquery/jquery.min.js')}}"></script>
    <script src="{{asset('vendor/bootstrap/bootstrap.bundle.min.js')}}"></script>
    @stack('js')
</body>
</html>
