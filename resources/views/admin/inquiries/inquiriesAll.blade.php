@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Inquiries')}}</title>
@endsection
@push('css')
<style type="text/css">
    .iq-unread td { background: #f6fbf7; }
    .iq-unread .iq-name { font-weight: 700; }
    .iq-dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #28a745; margin-right: 4px; }
    .iq-msg { color: #777; font-size: 13px; }
    .iq-badge { font-size: 11px; padding: 3px 8px; border-radius: 20px; }
    .iq-st-new { background: #e8f6ec; color: #1e7e34; }
    .iq-st-contacted { background: #e7f1ff; color: #0b5ed7; }
    .iq-st-confirmed { background: #fff4e0; color: #b46900; }
    .iq-st-closed { background: #eef0f3; color: #555; }
    .iq-st-spam { background: #fdecec; color: #c62828; }
    .iq-type { background: #f1f2f6; color: #444; }
</style>
@endpush
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">Inquiries</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.inquiries')}}" class="btn btn-success" data-ajax-load="#itemsTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">Inquiries
            @if($forPost)
            <small class="text-muted">— {{$forPost->name}} <a href="{{route('admin.inquiries')}}" class="text-danger" title="Show all"><i class="fa fa-times"></i></a></small>
            @endif
        </h4>
    </div>
    <div class="card-body">
        <form action="{{route('admin.inquiries')}}" class="ajax-filter" data-target="#itemsTable">
            <input type="hidden" name="status" value="{{request()->status}}" />
            @if($forPost)<input type="hidden" name="src_id" value="{{$forPost->id}}" />@endif
            <div class="row g-2">
                <div class="col-md-3">
                    <select name="type" class="form-control">
                        <option value="">All Types</option>
                        @foreach($types as $typeId => $type)
                        <option value="{{$typeId}}" {{request()->filled('type') && (int)request()->type===(int)$typeId?'selected':''}}>{{$type['label']}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-9">
                    <div class="input-group">
                        <input type="text" name="search" value="{{request()->search}}" placeholder="Search name, email, mobile, subject or message" class="form-control" />
                        <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-search"></i> Search</button>
                    </div>
                </div>
            </div>
        </form>
        <hr>
        <div class="ajax-table-message"></div>
        <div id="itemsTable" class="ajax-table">
            <form action="{{route('admin.inquiries')}}" class="ajax-bulk" data-confirm="Apply this action to selected inquiries?">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <label class="mb-0" style="cursor:pointer;">
                            <input type="checkbox" class="form-check-input m-0" id="checkall"> All <span class="checkCounter"></span>
                        </label>
                        <div class="input-group input-group-sm" style="width:auto;">
                            <select class="form-control form-control-sm" name="action">
                                <option value="">Select Action</option>
                                @can('inquiries.add')
                                @foreach($statuses as $key => $label)
                                <option value="{{$key}}">Mark as {{$label}}</option>
                                @endforeach
                                @endcan
                                @can('inquiries.delete')<option value="delete">Delete</option>@endcan
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Action</button>
                        </div>
                    </div>
                    <ul class="statuslist mb-0">
                        <li><a href="{{route('admin.inquiries')}}" data-filter-name="status" data-filter-value="" class="{{request()->status?'':'fw-bold'}}">All ({{$counts->sum()}})</a></li>
                        @foreach($statuses as $key => $label)
                        <li><a href="{{route('admin.inquiries',['status'=>$key])}}" data-filter-name="status" data-filter-value="{{$key}}" class="{{request()->status==$key?'fw-bold':''}}">{{$label}} ({{$counts[$key] ?? 0}})</a></li>
                        @endforeach
                    </ul>
                </div>

                <div class="table-responsive" style="min-height:300px;">
                    <table class="table table-responsive-md">
                        <thead>
                            <tr>
                                <th style="width: 40px;"></th>
                                <th style="min-width: 200px;">Customer</th>
                                <th style="min-width: 260px;">Request</th>
                                <th style="min-width: 100px; width: 100px;">Status</th>
                                <th style="min-width: 120px; width: 120px;">Date</th>
                                <th style="min-width: 60px; width: 60px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($inquiries as $inquiry)
                            <tr class="{{$inquiry->read_at?'':'iq-unread'}}">
                                <td><input type="checkbox" class="form-check-input" name="checkid[]" value="{{$inquiry->id}}"></td>
                                <td>
                                    <a href="{{route('admin.inquiriesAction',['view',$inquiry->id])}}" class="iq-name text-dark">
                                        @unless($inquiry->read_at)<span class="iq-dot" title="Unread"></span>@endunless{{$inquiry->name}}
                                    </a>
                                    @if($inquiry->email)<div class="iq-msg"><i class="fa fa-envelope"></i> {{$inquiry->email}}</div>@endif
                                    @if($inquiry->mobile)<div class="iq-msg"><i class="fa fa-phone"></i> {{$inquiry->mobile}}</div>@endif
                                </td>
                                <td>
                                    <span class="iq-badge iq-type">{{$inquiry->typeName()}}</span>
                                    @if($inquiry->post)
                                    <a href="{{route('admin.inquiries',['src_id'=>$inquiry->src_id])}}" class="small">{{Str::limit($inquiry->post->name,40)}}</a>
                                    @endif
                                    @if($inquiry->subject && (!$inquiry->post || $inquiry->subject!=$inquiry->post->name))
                                    <div><b>{{Str::limit($inquiry->subject,60)}}</b></div>
                                    @endif
                                    @if($inquiry->message)<div class="iq-msg">{{Str::limit($inquiry->message,90)}}</div>@endif
                                </td>
                                <td><span class="iq-badge iq-st-{{$inquiry->status}}">{{$inquiry->statusName()}}</span></td>
                                <td class="iq-msg">{{$inquiry->created_at->format('d M Y')}}<br>{{$inquiry->created_at->format('h:i A')}}</td>
                                <td style="text-align:center;">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item" href="{{route('admin.inquiriesAction',['view',$inquiry->id])}}"><i class="fa fa-eye"></i> View </a>
                                            @can('inquiries.delete')<a class="ajax-row-action dropdown-item" href="{{route('admin.inquiriesAction',['delete',$inquiry->id])}}" data-confirm="Are you sure you want to delete this inquiry?"><i class="fa fa-trash"></i> Delete </a>@endcan
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4"><i class="fa fa-inbox"></i> No inquiry found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{$inquiries->links('pagination')}}</div>
            </form>
        </div>
    </div>
</div>

@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
@endpush
