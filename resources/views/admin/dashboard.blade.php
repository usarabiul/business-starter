@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Dashboard')}}</title>
@endsection
@section('pageTitle', 'Dashboard')
@push('css')
<style>
    /* compact dashboard: small cards, dense lists (colors: public/admin/css/admin-ui.css) */
    .db-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; flex-wrap: wrap; }
    .db-head h3 { margin: 0; font-size: 18px; font-weight: 800; }
    .db-head p { margin: 0; color: var(--admin-muted); font-size: 12.5px; }

    .db-stats { display: grid; grid-template-columns: repeat(auto-fill, minmax(165px, 1fr)); gap: 12px; margin-bottom: 18px; }
    .db-stat { display: flex; align-items: center; gap: 11px; padding: 12px 13px; border-radius: var(--admin-radius); border: 1px solid transparent; color: var(--admin-text); transition: transform .15s, box-shadow .15s; min-width: 0; }
    .db-stat[href]:hover { color: var(--admin-text); transform: translateY(-1px); box-shadow: 0 6px 16px rgba(15,23,42,.08); }
    .db-stat .ic { flex: 0 0 38px; width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; color: #fff; }
    .db-stat .num { font-size: 20px; font-weight: 800; line-height: 1.1; }
    .db-stat .lbl { font-size: 12.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-stat .sub { font-size: 11px; color: var(--admin-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-stat > div { min-width: 0; }
    .tone-0 { background: #eef4ff; border-color: #dbe6ff; } .tone-0 .ic { background: #2563eb; }
    .tone-1 { background: #ecfdf3; border-color: #d1f5df; } .tone-1 .ic { background: #16a34a; }
    .tone-2 { background: #f4f0ff; border-color: #e6ddff; } .tone-2 .ic { background: #7c3aed; }
    .tone-3 { background: #fff6ec; border-color: #ffe7cc; } .tone-3 .ic { background: #f59e0b; }
    .tone-4 { background: #ecfeff; border-color: #cff7fa; } .tone-4 .ic { background: #0891b2; }
    .tone-5 { background: #fff1f3; border-color: #ffdde3; } .tone-5 .ic { background: #e11d48; }

    .db-card { height: calc(100% - 18px); }
    .db-card .card-header { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .db-card .card-header h4 { margin: 0; font-size: 14px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
    .db-card .card-header h4 i { width: 26px; height: 26px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; background: rgba(var(--admin-primary-rgb), .1); color: var(--admin-primary); }
    .db-card .card-header a { font-size: 12px; font-weight: 600; }
    .db-card .card-header small { color: var(--admin-muted); font-size: 11.5px; }
    .db-bars-chart { display: grid; grid-template-columns: 26px 1fr; grid-template-rows: 190px auto; column-gap: 8px; }
    .db-bars-chart .y { display: flex; flex-direction: column; justify-content: space-between; font-size: 10.5px; color: var(--admin-muted); text-align: right; margin: -6px 0; }
    .db-bars-chart .plot { display: flex; align-items: flex-end; gap: 3px; border-bottom: 1px solid var(--admin-line); background: repeating-linear-gradient(to top, transparent 0, transparent calc(25% - 1px), #eef2f7 calc(25% - 1px), #eef2f7 25%); }
    .db-bars-chart .col { flex: 1; height: 100%; display: flex; align-items: flex-end; cursor: default; }
    .db-bars-chart .col i { display: block; width: 100%; min-height: 2px; background: var(--admin-primary); border-radius: 3px 3px 0 0; opacity: .9; }
    .db-bars-chart .col:hover i { opacity: 1; background: color-mix(in srgb, var(--admin-primary), #000 15%); }
    .db-bars-chart .x { grid-column: 2; display: flex; gap: 3px; font-size: 10.5px; color: var(--admin-muted); margin-top: 5px; }
    .db-bars-chart .x span { flex: 1; white-space: nowrap; overflow: visible; }

    .db-donut { display: flex; align-items: center; gap: 14px; }
    .db-donut .wrap { position: relative; flex: 0 0 112px; height: 112px; border-radius: 50%; }
    .db-donut .center { position: absolute; inset: 15px; border-radius: 50%; background: #fff; display: flex; flex-direction: column; align-items: center; justify-content: center; }
    .db-donut .center b { font-size: 20px; line-height: 1; } .db-donut .center span { font-size: 11px; color: var(--admin-muted); }
    .db-legend { list-style: none; margin: 0; padding: 0; flex: 1; min-width: 0; }
    .db-legend li { display: flex; align-items: center; gap: 7px; font-size: 12.5px; padding: 3px 0; }
    .db-legend li i { width: 9px; height: 9px; border-radius: 3px; flex-shrink: 0; }
    .db-legend li b { margin-left: auto; }
    .db-types { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--admin-line); }
    .db-types span { font-size: 11.5px; background: #f1f5f9; border-radius: 20px; padding: 3px 9px; font-weight: 600; }

    .db-kv { list-style: none; margin: 0; padding: 0; }
    .db-kv li { display: flex; align-items: center; gap: 10px; padding: 7px 0; border-bottom: 1px solid var(--admin-line); font-size: 12.5px; }
    .db-kv li:last-child { border-bottom: 0; }
    .db-kv li i { width: 26px; height: 26px; border-radius: 8px; background: #f1f5f9; color: var(--admin-muted); display: inline-flex; align-items: center; justify-content: center; font-size: 11px; flex-shrink: 0; }
    .db-kv li b { margin-left: auto; font-size: 13.5px; }

    .db-table td .name { font-weight: 700; display: block; white-space: nowrap; }
    .db-table td .meta { font-size: 11.5px; color: var(--admin-muted); white-space: nowrap; }
    .db-table td.subj { max-width: 220px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .st { display: inline-block; font-size: 11px; font-weight: 700; padding: 2px 9px; border-radius: 20px; white-space: nowrap; }
    .st-new { background: #e8f0ff; color: #1d4ed8; } .st-contacted { background: #e0f7fa; color: #0e7490; }
    .st-confirmed, .st-active { background: #e7f8ee; color: #15803d; } .st-closed, .st-inactive { background: #f1f5f9; color: #475569; }
    .st-spam { background: #fde8ec; color: #be123c; } .st-pending { background: #fff4e0; color: #b45309; }

    .db-feed { list-style: none; margin: 0; padding: 0; }
    .db-feed li { position: relative; padding: 0 0 12px 18px; font-size: 12.5px; }
    .db-feed li:last-child { padding-bottom: 0; }
    .db-feed li::before { content: ''; position: absolute; left: 4px; top: 14px; bottom: -2px; width: 1px; background: var(--admin-line); }
    .db-feed li:last-child::before { display: none; }
    .db-feed .dot { position: absolute; left: 0; top: 4px; width: 9px; height: 9px; border-radius: 50%; }
    .db-feed .txt { display: block; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-feed small { color: var(--admin-muted); font-size: 11px; }

    .db-posts { list-style: none; margin: 0; padding: 0; }
    .db-posts li { display: flex; align-items: center; gap: 10px; padding: 7px 0; border-bottom: 1px solid var(--admin-line); }
    .db-posts li:last-child { border-bottom: 0; }
    .db-posts img { width: 40px; height: 40px; border-radius: 8px; object-fit: cover; flex-shrink: 0; background: #f1f5f9; }
    .db-posts .t { min-width: 0; flex: 1; }
    .db-posts .t a { display: block; font-weight: 700; font-size: 12.5px; color: var(--admin-text); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .db-posts .t a:hover { color: var(--admin-primary); }
    .db-posts .t small { color: var(--admin-muted); font-size: 11px; }

    .db-bars .row-bar { margin-bottom: 10px; } .db-bars .row-bar:last-child { margin-bottom: 0; }
    .db-bars .top { display: flex; justify-content: space-between; font-size: 12.5px; font-weight: 600; margin-bottom: 4px; }
    .db-bars .top span { color: var(--admin-muted); font-weight: 500; font-size: 11.5px; }
    .db-bars .bar { height: 6px; background: #eef2f7; border-radius: 6px; overflow: hidden; }
    .db-bars .bar i { display: block; height: 100%; background: var(--admin-primary); border-radius: 6px; }

    .db-quick { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .db-quick a { display: flex; flex-direction: column; align-items: center; gap: 5px; padding: 10px 4px; border: 1px solid var(--admin-line); border-radius: 10px; font-size: 11.5px; font-weight: 700; color: var(--admin-text); text-align: center; line-height: 1.2; }
    .db-quick a i { font-size: 15px; color: var(--admin-primary); }
    .db-quick a:hover { border-color: var(--admin-primary); background: rgba(var(--admin-primary-rgb), .05); }
    .db-sys { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; padding-top: 10px; border-top: 1px dashed var(--admin-line); }
    .db-sys span { font-size: 11px; background: #f8fafc; border: 1px solid var(--admin-line); border-radius: 6px; padding: 2px 8px; color: var(--admin-muted); }
    .db-sys span b { color: var(--admin-text); }
    .db-empty { text-align: center; color: var(--admin-muted); font-size: 12.5px; padding: 26px 0; }

    @media (max-width: 575px) {
        .db-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-bottom: 12px; }
        .db-stat { padding: 10px; gap: 8px; }
        .db-stat .ic { flex-basis: 32px; width: 32px; height: 32px; font-size: 13px; }
        .db-stat .num { font-size: 17px; }
        .db-card { height: calc(100% - 12px); }
        .db-bars-chart { grid-template-rows: 150px auto; }
        .db-bars-chart .plot, .db-bars-chart .x { gap: 2px; }
        .db-donut .wrap { flex-basis: 96px; height: 96px; }
        .db-donut .center { inset: 13px; }
    }
</style>
@endpush
@section('contents')
@php
    $statusColors = ['new' => '#2563eb', 'contacted' => '#0891b2', 'confirmed' => '#16a34a', 'closed' => '#94a3b8', 'spam' => '#e11d48'];
    $dotColors = ['primary' => '#2563eb', 'success' => '#16a34a', 'warning' => '#f59e0b'];
    $inquiryTotal = $statuses->sum('count');
    $canInquiries = Auth::user()->can('inquiries.list');
@endphp

<div class="db-head">
    <div>
        <h3>Welcome back, {{Auth::user()->name}}</h3>
        <p>{{now()->format('l, d M Y')}}</p>
    </div>
</div>

{{-- stat cards (package content types first) --}}
<div class="db-stats">
    @foreach($cards as $card)
    <a @can($card['can']) href="{{$card['route']}}" @endcan class="db-stat tone-{{$loop->index % 6}}">
        <span class="ic"><i class="fa-solid {{$card['icon']}}"></i></span>
        <div>
            <div class="num">{{number_format($card['num'])}}</div>
            <div class="lbl">{{$card['label']}}</div>
            <div class="sub">{{$card['sub'] ?? number_format($card['total']).' total · '.number_format($card['total'] - $card['num']).' inactive'}}</div>
        </div>
    </a>
    @endforeach
</div>

<div class="row">
    @if($canInquiries)
    <div class="col-xl-6">
        <div class="card db-card">
            <div class="card-header">
                <h4><i class="fa-solid fa-chart-column"></i> Inquiries</h4>
                <small>Last 30 days · {{number_format(array_sum($chart['values']))}} total</small>
            </div>
            <div class="card-body">
                @php
                    $chartMax = max(1, max($chart['values']));
                    $chartTop = $chartMax <= 4 ? $chartMax : (int) ceil($chartMax / 4) * 4;
                @endphp
                <div class="db-bars-chart">
                    <div class="y">@foreach([4,3,2,1,0] as $step)<span>{{round($chartTop / 4 * $step)}}</span>@endforeach</div>
                    <div class="plot">
                        @foreach($chart['values'] as $i => $v)
                        <div class="col" title="{{$chart['labels'][$i]}}: {{$v}}"><i style="height: {{round($v / $chartTop * 100, 1)}}%"></i></div>
                        @endforeach
                    </div>
                    <div class="x">@foreach($chart['labels'] as $i => $label)<span>{{$i % 5 == 0 || $loop->last ? $label : ''}}</span>@endforeach</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6">
        <div class="card db-card">
            <div class="card-header"><h4><i class="fa-solid fa-chart-pie"></i> Inquiry Status</h4></div>
            <div class="card-body">
                <div class="db-donut">
                    @php
                        $donut = []; $at = 0;
                        foreach ($statuses as $key => $st) {
                            if (!$st['count']) continue;
                            $to = $at + $st['count'] / $inquiryTotal * 100;
                            $donut[] = ($statusColors[$key] ?? '#94a3b8').' '.round($at, 2).'% '.round($to, 2).'%';
                            $at = $to;
                        }
                    @endphp
                    <div class="wrap" style="background: {{$donut ? 'conic-gradient('.implode(', ', $donut).')' : '#eef2f7'}}">
                        <div class="center"><b>{{number_format($inquiryTotal)}}</b><span>Total</span></div>
                    </div>
                    <ul class="db-legend">
                        @foreach($statuses as $key => $s)
                        <li><i style="background: {{$statusColors[$key] ?? '#94a3b8'}}"></i>{{$s['label']}} <b>{{number_format($s['count'])}}</b></li>
                        @endforeach
                    </ul>
                </div>
                @if($inquiryTypes->count())
                <div class="db-types">
                    @foreach($inquiryTypes as $t)<span>{{$t['label']}} · {{number_format($t['count'])}}</span>@endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
    @endif
    <div class="{{$canInquiries ? 'col-xl-3 col-md-6' : 'col-xl-4 col-md-6'}}">
        <div class="card db-card">
            <div class="card-header"><h4><i class="fa-solid fa-gauge-high"></i> At a Glance</h4></div>
            <div class="card-body py-2">
                <ul class="db-kv">
                    @foreach($glance as $g)
                    <li><i class="fa-solid {{$g['icon']}}"></i>{{$g['label']}} <b>{{number_format($g['value'])}}</b></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="row">
    @if($canInquiries)
    <div class="col-xl-8">
        <div class="card db-card">
            <div class="card-header">
                <h4><i class="fa-solid fa-inbox"></i> Latest Inquiries</h4>
                <a href="{{route('admin.inquiries')}}">View all <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover db-table">
                    <thead><tr><th>Name</th><th class="d-none d-sm-table-cell">Type</th><th class="d-none d-md-table-cell">Subject</th><th>Date</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse($latestInquiries as $item)
                        <tr>
                            <td>
                                <a href="{{route('admin.inquiriesAction',['view',$item->id])}}" class="name text-body">{{$item->name}}</a>
                                <span class="meta">{{$item->mobile ?: $item->email}}<span class="d-sm-none"> · {{$item->typeName()}}</span></span>
                            </td>
                            <td class="d-none d-sm-table-cell">{{$item->typeName()}}</td>
                            <td class="subj d-none d-md-table-cell">{{$item->subject ?: ($item->post->name ?? '-')}}</td>
                            <td><span class="meta">{{$item->created_at->format('d M Y')}}<br>{{$item->created_at->format('h:i A')}}</span></td>
                            <td><span class="st st-{{$item->status}}">{{$item->statusName()}}</span></td>
                        </tr>
                        @empty
                        <tr><td colspan="5" class="db-empty">No inquiry yet</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    @endif
    <div class="{{$canInquiries ? 'col-xl-4' : 'col-xl-4 col-md-6'}}">
        <div class="card db-card">
            <div class="card-header"><h4><i class="fa-solid fa-wave-square"></i> Recent Activity</h4></div>
            <div class="card-body">
                @if($activity->count())
                <ul class="db-feed">
                    @foreach($activity as $a)
                    <li>
                        <span class="dot" style="background: {{$dotColors[$a['color']] ?? '#94a3b8'}}"></span>
                        <span class="txt" title="{{$a['text']}}">{{$a['text']}}</span>
                        <small>{{$a['time']->diffForHumans()}}</small>
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="db-empty">Nothing happened yet</div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row">
    @can('posts.list')
    <div class="col-xl-4 col-md-6">
        <div class="card db-card">
            <div class="card-header">
                <h4><i class="fa-solid fa-newspaper"></i> Latest Posts</h4>
                <a href="{{route('admin.posts')}}">View all <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="card-body py-2">
                @if($latestPosts->count())
                <ul class="db-posts">
                    @foreach($latestPosts as $item)
                    <li>
                        <img src="{{asset($item->image())}}" alt="" loading="lazy">
                        <div class="t">
                            <a @can('posts.add') href="{{route('admin.postsAction',['edit',$item->id])}}" @endcan>{{$item->name ?: 'Untitled'}}</a>
                            <small>{{$item->created_at->format('d M Y')}} · <i class="fa-regular fa-eye"></i> {{number_format($item->view)}}</small>
                        </div>
                        <span class="st st-{{$item->status}}">{{ucfirst($item->status)}}</span>
                    </li>
                    @endforeach
                </ul>
                @else
                <div class="db-empty">Nothing added yet</div>
                @endif
            </div>
        </div>
    </div>
    @endcan
    <div class="col-xl-4 col-md-6">
        <div class="card db-card">
            <div class="card-header"><h4><i class="fa-solid fa-layer-group"></i> Content Overview</h4></div>
            <div class="card-body db-bars">
                @foreach($overview as $o)
                <div class="row-bar">
                    <div class="top">{{$o['label']}} <span>{{number_format($o['active'])}} active / {{number_format($o['total'])}}</span></div>
                    <div class="bar"><i style="width: {{$o['total'] ? round($o['active'] / $o['total'] * 100) : 0}}%"></i></div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card db-card">
            <div class="card-header"><h4><i class="fa-solid fa-bolt"></i> Quick Actions</h4></div>
            <div class="card-body">
                <div class="db-quick">
                    @foreach($quick as $q)
                    <a href="{{$q['route']}}"><i class="fa-solid {{$q['icon']}}"></i>{{$q['label']}}</a>
                    @endforeach
                </div>
                <div class="db-sys">
                    @foreach($system as $k => $v)<span>{{$k}}: <b>{{$v}}</b></span>@endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
