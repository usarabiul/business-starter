@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle('Dashboard')}}</title>
@endsection @push('css')
<style type="text/css">
    .db { --db-text: #1f2430; --db-muted: #8a8f9c; --db-line: #eef0f4; --db-brand: #ea7a9a; }

    .db-head { margin-bottom: 22px; }
    .db-head h3 { margin: 0; font-weight: 600; font-size: 22px; color: var(--db-text); }
    .db-head p { margin: 4px 0 0; color: var(--db-muted); font-size: 13px; }

    .db .card { border-radius: 14px; box-shadow: 0 1px 3px rgba(20,30,50,.06); margin-bottom: 1.5rem; }

    /* Summary cards */
    .db-stat { display: block !important; padding: 18px 18px 14px; color: inherit; height: calc(100% - 1.5rem); transition: transform .2s, box-shadow .2s; }
    .db-stat[href]:hover { color: inherit; transform: translateY(-2px); box-shadow: 0 8px 22px rgba(20,30,50,.09); }
    .db-stat-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 10px; }
    .db-stat .db-label { font-size: 13px; color: var(--db-muted); font-weight: 500; }
    .db-stat .db-num { font-size: 28px; font-weight: 700; line-height: 1.2; color: var(--db-text); margin-top: 4px; }
    .db-stat .db-sub { font-size: 12px; color: var(--db-muted); margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--db-line); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-icon { flex: 0 0 44px; width: 44px; height: 44px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 18px; }
    .ic-pink { background: #fdecf1; color: #e0607f; }
    .ic-blue { background: #e7f1ff; color: #0b5ed7; }
    .ic-purple { background: #f0ebff; color: #6f42c1; }
    .ic-gray { background: #eef0f3; color: #555; }

    /* Latest lists */
    .db-card-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 16px 20px; border-bottom: 1px solid var(--db-line); }
    .db-card-head h4 { margin: 0; font-size: 15px; font-weight: 600; color: var(--db-text); }
    .db-card-head a { font-size: 12px; color: var(--db-muted); }
    .db-card-head a:hover { color: var(--db-brand); }
    .db-list { list-style: none; margin: 0; padding: 0; }
    .db-list li { display: flex; align-items: center; gap: 12px; padding: 12px 20px; border-bottom: 1px solid var(--db-line); }
    .db-list li:last-child { border-bottom: 0; }
    .db-list img { flex: 0 0 48px; width: 48px; height: 48px; border-radius: 10px; object-fit: cover; background: #f3f4f6; }
    .db-list .db-text { min-width: 0; flex: 1; }
    .db-list .db-text a { display: block; font-size: 13px; font-weight: 600; color: var(--db-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-list .db-text a:hover { color: var(--db-brand); }
    .db-list .db-text p { margin: 3px 0 0; font-size: 12px; color: var(--db-muted); }
    .db-badge { flex-shrink: 0; font-size: 11px; font-weight: 500; padding: 3px 9px; border-radius: 20px; }
    .db-active { background: #e6f6ea; color: #1e7e34; }
    .db-inactive { background: #eef0f3; color: #666; }
    .db-empty { justify-content: center; color: var(--db-muted); font-size: 13px; padding: 36px 10px !important; }

    @media (max-width: 575px) {
        .db-head h3 { font-size: 18px; }
        .db .row { --bs-gutter-x: 12px; }
        .db .card { margin-bottom: 12px; }
        .db-stat { padding: 14px 14px 12px; height: calc(100% - 12px); }
        .db-stat .db-num { font-size: 22px; }
        .db-icon { flex-basis: 36px; width: 36px; height: 36px; font-size: 15px; border-radius: 10px; }
        .db-list li { padding: 10px 14px; }
    }
</style>
@endpush @section('contents')

@php($colors = ['ic-pink','ic-purple','ic-gray','ic-blue'])

<div class="db">

<div class="db-head">
    <h3>Welcome back, {{Auth::user()->name}}</h3>
    <p>{{now()->format('l, d M Y')}}</p>
</div>

<div class="row">
    @foreach($cards as $card)
    <div class="col-6 col-lg-3">
        <a @can($card['can']) href="{{$card['route']}}" @endcan class="card db-stat">
            <div class="db-stat-top">
                <div>
                    <div class="db-label">{{$card['label']}}</div>
                    <div class="db-num">{{number_format($card['num'])}}</div>
                </div>
                <div class="db-icon {{$colors[$loop->index % 4]}}"><i class="fa-solid {{$card['icon']}}"></i></div>
            </div>
            <div class="db-sub">{{$card['sub'] ?? number_format($card['total']).' total · '.number_format($card['total'] - $card['num']).' inactive'}}</div>
        </a>
    </div>
    @endforeach
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="db-card-head">
                <h4>Latest Blog Posts</h4>
                @can('posts.list')<a href="{{route('admin.posts')}}">View all <i class="fa-solid fa-arrow-right"></i></a>@endcan
            </div>
            <ul class="db-list">
                @forelse($latestPosts as $item)
                <li>
                    <img src="{{asset($item->image())}}" alt="{{$item->name}}" loading="lazy">
                    <div class="db-text">
                        @can('posts.add')
                        <a href="{{route('admin.postsAction',['edit',$item->id])}}">{{$item->name ?: 'Untitled'}}</a>
                        @else
                        <a>{{$item->name ?: 'Untitled'}}</a>
                        @endcan
                        <p>{{$item->created_at->format('d M Y')}} &middot; <i class="fa-regular fa-eye"></i> {{number_format($item->view)}}</p>
                    </div>
                    <span class="db-badge {{$item->status == 'active' ? 'db-active' : 'db-inactive'}}">{{ucfirst($item->status)}}</span>
                </li>
                @empty
                <li class="db-empty">Nothing added yet</li>
                @endforelse
            </ul>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="db-card-head">
                <h4>Latest Inquiries</h4>
                @can('inquiries.list')<a href="{{route('admin.inquiries')}}">View all <i class="fa-solid fa-arrow-right"></i></a>@endcan
            </div>
            <ul class="db-list">
                @forelse($latestInquiries as $item)
                <li>
                    <div class="db-icon ic-blue"><i class="fa-solid fa-envelope"></i></div>
                    <div class="db-text">
                        <a @can('inquiries.list') href="{{route('admin.inquiriesAction',['view',$item->id])}}" @endcan>{{$item->name}} &middot; {{$item->typeName()}}</a>
                        <p>{{$item->subject ?: ($item->post->name ?? '-')}} &middot; {{$item->created_at->format('d M Y')}}</p>
                    </div>
                    <span class="db-badge {{$item->status == 'new' ? 'db-active' : 'db-inactive'}}">{{$item->statusName()}}</span>
                </li>
                @empty
                <li class="db-empty">No inquiry yet</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>

</div>

@endsection @push('js')
<script>
</script>
@endpush
