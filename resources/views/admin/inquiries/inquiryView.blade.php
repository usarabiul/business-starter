@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Inquiry Details')}}</title>
@endsection
@push('css')
<style type="text/css">
    .iq-head { display: flex; gap: 14px; align-items: center; }
    .iq-avatar { width: 54px; height: 54px; border-radius: 50%; background: #e8f6ec; color: #28a745; display: flex; align-items: center; justify-content: center; font-size: 22px; font-weight: 700; flex-shrink: 0; }
    .iq-head h4 { margin: 0; }
    .iq-badge { font-size: 11px; padding: 3px 8px; border-radius: 20px; background: #f1f2f6; color: #444; }
    .iq-info { display: grid; grid-template-columns: 150px 1fr; gap: 10px 14px; margin: 0; font-size: 14px; }
    .iq-info dt { color: #888; font-weight: 600; }
    .iq-info dd { margin: 0; word-break: break-word; }
    .iq-message { background: #f7f8fa; border-radius: 10px; padding: 14px; line-height: 1.6; white-space: pre-line; word-break: break-word; }
    .iq-contact .btn { margin: 0 6px 6px 0; }
    .iq-meta { font-size: 12px; color: #999; }
    @media (max-width: 575px) {
        .iq-info { grid-template-columns: 1fr; gap: 2px; }
        .iq-info dd { margin-bottom: 8px; }
    }
</style>
@endpush
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.inquiries')}}">Inquiries</a></li>
                <li class="breadcrumb-item">Details</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.inquiries')}}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back</a>
            @can('inquiries.delete')
            <a href="{{route('admin.inquiriesAction',['delete',$inquiry->id])}}" class="btn btn-danger" onclick="return confirm('Are you sure you want to delete this inquiry?')"><i class="fa fa-trash"></i> Delete</a>
            @endcan
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <div class="iq-head mb-4">
                    <div class="iq-avatar">{{mb_strtoupper(mb_substr($inquiry->name,0,1))}}</div>
                    <div style="min-width:0;">
                        <h4>{{$inquiry->name}}</h4>
                        <span class="iq-badge">{{$inquiry->typeName()}}</span>
                        <span class="iq-meta ms-1"><i class="fa fa-clock"></i> {{$inquiry->created_at->format('d M Y, h:i A')}} ({{$inquiry->created_at->diffForHumans()}})</span>
                    </div>
                </div>

                <dl class="iq-info">
                    @if($inquiry->email)<dt>Email</dt><dd><a href="mailto:{{$inquiry->email}}">{{$inquiry->email}}</a></dd>@endif
                    @if($inquiry->mobile)<dt>Mobile</dt><dd><a href="tel:{{$inquiry->mobile}}">{{$inquiry->mobile}}</a></dd>@endif
                    @if($inquiry->post)
                    <dt>For</dt>
                    <dd>
                        {{$inquiry->post->name}}
                        <a href="{{route('admin.inquiries',['src_id'=>$inquiry->src_id])}}" class="small ms-1">(all inquiries of this)</a>
                    </dd>
                    @elseif($inquiry->src_id)
                    <dt>For</dt><dd class="text-muted">Deleted item #{{$inquiry->src_id}}</dd>
                    @endif
                    @if($inquiry->subject)<dt>Subject</dt><dd>{{$inquiry->subject}}</dd>@endif
                    @foreach($inquiry->extraFields() as $row)
                    <dt>{{$row['label']}}</dt><dd>{{$row['value']}}</dd>
                    @endforeach
                </dl>

                @if($inquiry->message)
                <h6 class="mt-4 mb-2 text-muted">Message</h6>
                <div class="iq-message">{{$inquiry->message}}</div>
                @endif

                <div class="iq-contact mt-4">
                    @if($inquiry->email)
                    <a href="mailto:{{$inquiry->email}}?subject={{rawurlencode('Re: '.($inquiry->subject ?: $inquiry->typeName()))}}" class="btn btn-sm btn-primary"><i class="fa fa-reply"></i> Reply by Email</a>
                    @endif
                    @if($inquiry->mobile)
                    <a href="tel:{{$inquiry->mobile}}" class="btn btn-sm btn-outline-primary"><i class="fa fa-phone"></i> Call</a>
                    <a href="https://wa.me/{{preg_replace('/\D/','',$inquiry->mobile)}}" target="_blank" class="btn btn-sm btn-outline-success"><i class="fab fa-whatsapp"></i> WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        @can('inquiries.add')
        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="card-title">Follow Up</h4>
            </div>
            <div class="card-body">
                <form action="{{route('admin.inquiriesAction',['update',$inquiry->id])}}" method="post" class="ajax-form">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required>
                            @foreach($statuses as $key => $label)
                            <option value="{{$key}}" {{$inquiry->status==$key?'selected':''}}>{{$label}}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Admin Note</label>
                        <textarea name="note" rows="5" class="form-control" placeholder="Call summary, price offered, next step..." data-maxlength="5000">{{$inquiry->note}}</textarea>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" data-loading-text="Saving..."><i class="fa fa-save"></i> Save</button>
                    <div class="ajax-form-message mt-3"></div>
                </form>
            </div>
        </div>
        @endcan

        <div class="card">
            <div class="card-body iq-meta">
                @if($inquiry->user)<div class="mb-1"><i class="fa fa-user"></i> Logged in user: {{$inquiry->user->name}}</div>@endif
                @if($inquiry->page_url)<div class="mb-1" style="word-break:break-all;"><i class="fa fa-link"></i> Sent from:
                    @if(preg_match('#^https?://#i',$inquiry->page_url))<a href="{{$inquiry->page_url}}" target="_blank" rel="noopener">{{$inquiry->page_url}}</a>@else{{$inquiry->page_url}}@endif
                </div>@endif
                @if($inquiry->ip)<div class="mb-1"><i class="fa fa-globe"></i> IP: {{$inquiry->ip}}</div>@endif
                @if($inquiry->editedBy)<div><i class="fa fa-edit"></i> Last updated by {{$inquiry->editedBy->name}}, {{$inquiry->updated_at->diffForHumans()}}</div>@endif
            </div>
        </div>
    </div>
</div>

@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
@endpush
