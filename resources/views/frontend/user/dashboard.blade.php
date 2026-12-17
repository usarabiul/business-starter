@extends(themeView('user.layout'))
@section('customerTitle', 'Dashboard')

@section('customerContent')
<div class="dash-card mb-4 account-welcome">
    <div>
        <h3 class="mb-1">Hello, {{\Str::before($user->name, ' ') ?: $user->name}} 👋</h3>
        <p class="text-muted mb-0">{{\App\Support\Package::config('user_panel_text', 'Track your requests and manage your account from here.')}}</p>
    </div>
    @if($cta = \App\Support\Package::config('user_cta'))
    <a href="{{url($cta['url'])}}" class="btn btn-theme">{{$cta['label']}}</a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-box"><span class="icon"><i class="bi bi-suitcase-lg"></i></span><div><b>{{$counts->total}}</b><small>Total Requests</small></div></div>
    </div>
    <div class="col-sm-4">
        <div class="stat-box"><span class="icon ic-wait"><i class="bi bi-hourglass-split"></i></span><div><b>{{$counts->pending}}</b><small>In Progress</small></div></div>
    </div>
    <div class="col-sm-4">
        <div class="stat-box"><span class="icon ic-ok"><i class="bi bi-check2-circle"></i></span><div><b>{{$counts->confirmed}}</b><small>Confirmed</small></div></div>
    </div>
</div>

<div class="dash-card">
    <div class="d-flex justify-content-between align-items-center mb-4"><h4 class="mb-0">Latest Requests</h4><a href="{{route('user.requests')}}" class="small">View all</a></div>
    @if($inquiries->count())
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Request</th><th>Type</th><th>Status</th><th class="text-end">Date</th></tr></thead>
            <tbody>
                @foreach($inquiries as $inquiry)
                <tr>
                    <td>
                        @if($inquiry->post)
                        <a href="{{$inquiry->post->link()}}" class="fw-semibold">{{\Str::limit($inquiry->post->name, 45)}}</a>
                        @else
                        <span class="fw-semibold text-dark">{{\Str::limit($inquiry->subject ?: 'General inquiry', 45)}}</span>
                        @endif
                    </td>
                    <td>{{$inquiry->typeName()}}</td>
                    <td><span class="status-pill {{$inquiry->status}}">{{$inquiry->statusName()}}</span></td>
                    <td class="text-end text-muted small text-nowrap">{{$inquiry->created_at->format('d M Y')}}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="empty-state py-5"><i class="bi bi-suitcase-lg"></i><p class="mb-0">You have not sent any request yet.</p></div>
    @endif
</div>
@endsection
