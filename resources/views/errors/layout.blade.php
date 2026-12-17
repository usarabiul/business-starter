{{-- Error pages: theme layout when a theme is active (500/503 always plain, theme code may be the problem) --}}
@extends(in_array($code, [500, 503]) ? 'layouts.blank' : frontLayout())
@section('title')
<title>{{websiteTitle($title)}}</title>
@endsection
@push('css')
<style>
    .errorPage { text-align: center; padding: 90px 0 110px; }
    .errorPage h1 { font-size: 110px; line-height: 1; font-weight: 800; color: var(--theme-primary, #2563eb); margin-bottom: 10px; }
    .errorPage h2 { font-size: 26px; color: var(--theme-heading, #111827); }
    .errorPage p { color: var(--theme-muted, #6b7280); margin-bottom: 28px; }
    .errorPage .btn { background: var(--theme-primary, #2563eb); color: #fff; border-radius: 50px; padding: .7rem 1.6rem; }
</style>
@endpush
@section('contents')
<div class="container">
    <div class="errorPage">
        <h1>{{$code}}</h1>
        <h2>{{$title}}</h2>
        <p>{{$message}}</p>
        <a href="{{url('/')}}" class="btn"><i class="bi bi-house-door"></i> Return Home</a>
    </div>
</div>
@endsection
