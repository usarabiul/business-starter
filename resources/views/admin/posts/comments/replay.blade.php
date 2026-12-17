@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Comment Reply')}}</title>
@endsection
@include(adminTheme().'posts.comments.includes.commentStyle')
@push('css')
<style type="text/css">
    .cm-thread-title{font-size:13px;font-weight:600;color:#8a8fa3;text-transform:uppercase;letter-spacing:.04em;margin:18px 0 10px;}
    .cm-root .cm-item{border-color:#f3c7d4;background:#fffafc;}
</style>
@endpush
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.postsComments',[$comment->src_id])}}">Post Comments</a></li>
                <li class="breadcrumb-item">Reply</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.postsComments',[$comment->src_id])}}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back</a>
            <a href="{{route('admin.postsCommentsAction',['replay',$comment->id])}}" class="btn btn-success" data-ajax-load="#replyList">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="row">
    <div class="col-xl-8 col-lg-7 order-2 order-lg-1">
        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="card-title"><i class="fa fa-comments"></i> Conversation</h4>
                @if($comment->post)
                <a href="{{route('blogView',$comment->post->slug)}}" target="_blank" class="cm-post"><i class="fa fa-file-alt"></i> <span>{{$comment->post->name}}</span> <i class="fa fa-external-link-alt"></i></a>
                @endif
            </div>
            <div class="card-body">
                <div class="ajax-table-message"></div>
                <div id="replyList" class="ajax-table">
                    <div class="cm-root">
                        @include(adminTheme().'posts.comments.includes.commentItem',['comment'=>$comment,'showPost'=>false,'checkbox'=>false,'showReplyLink'=>false])
                    </div>

                    <div class="cm-thread-title">{{$comment->replays->count()}} {{$comment->replays->count()==1?'Reply':'Replies'}}</div>
                    @if($comment->replays->count())
                    <div class="cm-replies" style="margin-top:0;">
                        @foreach($comment->replays as $reply)
                            @include(adminTheme().'posts.comments.includes.commentItem',['comment'=>$reply,'showPost'=>false,'checkbox'=>false,'showReplyLink'=>false])
                        @endforeach
                    </div>
                    @else
                    <div class="cm-empty"><i class="fa fa-reply"></i> No reply yet</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5 order-1 order-lg-2">
        <div class="card" style="position:sticky;top:90px;">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="card-title"><i class="fa fa-reply"></i> Write a Reply</h4>
            </div>
            <div class="card-body">
                <form action="{{route('admin.postsCommentsAction',['replay',$comment->id])}}" method="post" class="ajax-form" data-refresh="#replyList">
                    @csrf
                    <div class="row">
                        <div class="col-sm-6 col-lg-12 mb-3">
                            <label class="form-label">Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" data-maxlength="200" value="{{Auth::user()->name}}" class="form-control" placeholder="Your name" required>
                        </div>
                        <div class="col-sm-6 col-lg-12 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" data-maxlength="200" value="{{Auth::user()->email}}" class="form-control" placeholder="Your email">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Website</label>
                        <input type="text" name="website" data-maxlength="100" value="{{route('index')}}" class="form-control" placeholder="Your website">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reply <span class="text-danger">*</span></label>
                        <textarea name="content" rows="5" class="form-control" placeholder="Write your reply to {{$comment->name}}..." required data-clear-on-success></textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="replyStatus" name="status" checked>
                        <label class="form-check-label" for="replyStatus">Approved (show on website)</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" data-loading-text="Sending..."><i class="fa fa-paper-plane"></i> Send Reply</button>
                    <div class="ajax-form-message mt-3"></div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
@endpush
