@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Post Comments')}}</title>
@endsection
@include(adminTheme().'posts.comments.includes.commentStyle')
@push('css')
<style type="text/css">
    .cm-postcard{display:flex;gap:14px;align-items:center;}
    .cm-postcard img{width:90px;height:64px;object-fit:cover;border-radius:10px;background:#f1f2f6;}
    .cm-postcard h5{margin:0 0 4px;font-size:1.05rem;}
    .cm-stat{display:inline-block;margin-right:10px;font-size:12px;color:#8a8fa3;}
    .cm-stat b{color:#3d4465;}
    @media (max-width: 575px){ .cm-postcard img{width:64px;height:48px;} }
</style>
@endpush
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.postsCommentsAll')}}">Comments</a></li>
                <li class="breadcrumb-item">Post Comments</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.postsCommentsAll')}}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> All Comments</a>
            <a href="{{route('admin.postsComments',$post->id)}}" class="btn btn-success" data-ajax-load="#itemsTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="row">
    <div class="col-xl-8 col-lg-7 order-2 order-lg-1">
        <div class="card">
            <div class="card-body">
                <div class="cm-postcard">
                    <img src="{{asset($post->image())}}" alt="{{$post->name}}">
                    <div style="min-width:0;">
                        <h5>{{$post->name}}</h5>
                        <span class="cm-stat">Total <b>{{$total->total}}</b></span>
                        <span class="cm-stat">Approved <b>{{$total->active}}</b></span>
                        <span class="cm-stat">Pending <b>{{$total->inactive}}</b></span>
                        <div class="mt-1">
                            <a href="{{route('blogView',$post->slug)}}" target="_blank" class="cm-post"><i class="fa fa-external-link-alt"></i> View Post</a>
                            @can('posts.add')<a href="{{route('admin.postsAction',['edit',$post->id])}}" class="cm-post"><i class="fa fa-edit"></i> Edit Post</a>@endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="card-title">Comments</h4>
            </div>
            <div class="card-body">
                <form action="{{route('admin.postsComments',$post->id)}}" class="ajax-filter" data-target="#itemsTable">
                    <input type="hidden" name="status" value="{{request()->status}}" />
                    <div class="input-group">
                        <input type="text" name="search" value="{{request()->search}}" placeholder="Search name, email or comment text" class="form-control" />
                        <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-search"></i></button>
                    </div>
                </form>
                <hr>
                <div class="ajax-table-message"></div>
                <div id="itemsTable" class="ajax-table">
                    <form action="{{route('admin.postsComments',$post->id)}}" class="ajax-bulk" data-confirm="Apply this action to selected comments? Delete also removes their replies.">
                        <div class="cm-toolbar">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <label class="mb-0" style="cursor:pointer;">
                                    <input type="checkbox" class="form-check-input m-0" id="checkall"> All <span class="checkCounter"></span>
                                </label>
                                <div class="input-group input-group-sm" style="width:auto;">
                                    <select class="form-control form-control-sm" name="action">
                                        <option value="">Select Action</option>
                                        <option value="1">Approve</option>
                                        <option value="2">Un-approve</option>
                                        <option value="5">Delete</option>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-primary">Action</button>
                                </div>
                            </div>
                            <ul class="statuslist">
                                <li><a href="{{route('admin.postsComments',$post->id)}}" data-filter-name="status" data-filter-value="" class="{{request()->status?'':'fw-bold'}}">All</a></li>
                                <li><a href="{{route('admin.postsComments',[$post->id,'status'=>'active'])}}" data-filter-name="status" data-filter-value="active" class="{{request()->status=='active'?'fw-bold':''}}">Approved</a></li>
                                <li><a href="{{route('admin.postsComments',[$post->id,'status'=>'inactive'])}}" data-filter-name="status" data-filter-value="inactive" class="{{request()->status=='inactive'?'fw-bold':''}}">Pending</a></li>
                            </ul>
                        </div>

                        <div class="cm-list">
                            @forelse($comments as $comment)
                            <div>
                                @include(adminTheme().'posts.comments.includes.commentItem',['comment'=>$comment,'showPost'=>false,'checkbox'=>true])
                                @if($comment->replays->count())
                                <div class="cm-replies">
                                    @foreach($comment->replays as $reply)
                                        @include(adminTheme().'posts.comments.includes.commentItem',['comment'=>$reply,'showPost'=>false,'checkbox'=>true])
                                    @endforeach
                                </div>
                                @endif
                            </div>
                            @empty
                            <div class="cm-empty"><i class="fa fa-comments"></i> No comment yet. Add the first one.</div>
                            @endforelse
                        </div>
                        <div class="mt-3">{{$comments->links('pagination')}}</div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4 col-lg-5 order-1 order-lg-2">
        <div class="card" style="position:sticky;top:90px;">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="card-title"><i class="fa fa-comment-medical"></i> Add Comment</h4>
            </div>
            <div class="card-body">
                <form action="{{route('admin.postsCommentsAction',['store',$post->id])}}" method="post" class="ajax-form" data-refresh="#itemsTable">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{Auth::user()->name}}" class="form-control" data-maxlength="200" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{Auth::user()->email}}" class="form-control" data-maxlength="200">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Website</label>
                        <input type="text" name="website" value="{{route('index')}}" class="form-control" data-maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Comment <span class="text-danger">*</span></label>
                        <textarea name="content" rows="4" class="form-control" placeholder="Write a comment..." required data-clear-on-success></textarea>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="newCommentStatus" name="status" checked>
                        <label class="form-check-label" for="newCommentStatus">Approved (show on website)</label>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" data-loading-text="Posting..."><i class="fa fa-paper-plane"></i> Post Comment</button>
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
