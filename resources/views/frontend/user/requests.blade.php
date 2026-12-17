@extends(themeView('user.layout'))
@section('customerTitle', $title)

@section('customerContent')
<div class="dash-card">
    <h4 class="mb-4">{{$title}}</h4>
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
                @if($inquiry->data)
                <tr class="small text-muted"><td colspan="4" class="pt-0 border-top-0">
                    @foreach(\App\Support\CustomFields::forInquiry($inquiry->type) as $fk => $fd)
                    @php($fv = \App\Support\CustomFields::display($fd, $inquiry->data[$fk] ?? null))
                    @if($fv !== null)
                    <span class="me-3"><b>{{$fd['label']}}:</b> {{$fv}}</span>
                    @endif
                    @endforeach
                </td></tr>
                @endif
                @endforeach
            </tbody>
        </table>
    </div>
    @include('frontend.pagination', ['paginator' => $inquiries])
    @else
    <div class="empty-state py-5"><i class="bi bi-suitcase-lg"></i><p class="mb-0">You have not sent any request yet.</p></div>
    @endif
</div>
@endsection
