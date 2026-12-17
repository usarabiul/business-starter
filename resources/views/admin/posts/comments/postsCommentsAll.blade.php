@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Comments List')}}</title>
@endsection
@include(adminTheme().'posts.comments.includes.commentStyle')
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">Comments</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.postsCommentsAll')}}" class="btn btn-success" data-ajax-load="#itemsTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">All Comments</h4>
    </div>
    <div class="card-body">
        <form action="{{route('admin.postsCommentsAll')}}" class="ajax-filter" data-target="#itemsTable">
            <input type="hidden" name="status" value="{{request()->status}}" />
            <div class="input-group">
                <input type="text" name="search" value="{{request()->search}}" placeholder="Search name, email, website or comment text" class="form-control" />
                <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-search"></i> Search</button>
            </div>
        </form>
        <hr>
        <div class="ajax-table-message"></div>
        <div id="itemsTable" class="ajax-table">
            <form action="{{route('admin.postsCommentsAll')}}" class="ajax-bulk" data-confirm="Apply this action to selected comments? Delete also removes their replies.">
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
                                <option value="3">Feature</option>
                                <option value="4">Un-feature</option>
                                <option value="5">Delete</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary">Action</button>
                        </div>
                    </div>
                    <ul class="statuslist">
                        <li><a href="{{route('admin.postsCommentsAll')}}" data-filter-name="status" data-filter-value="" class="{{request()->status?'':'fw-bold'}}">All ({{$total->total}})</a></li>
                        <li><a href="{{route('admin.postsCommentsAll',['status'=>'active'])}}" data-filter-name="status" data-filter-value="active" class="{{request()->status=='active'?'fw-bold':''}}">Approved ({{$total->active}})</a></li>
                        <li><a href="{{route('admin.postsCommentsAll',['status'=>'inactive'])}}" data-filter-name="status" data-filter-value="inactive" class="{{request()->status=='inactive'?'fw-bold':''}}">Pending ({{$total->inactive}})</a></li>
                    </ul>
                </div>

                <div class="cm-list">
                    @forelse($comments as $comment)
                        @include(adminTheme().'posts.comments.includes.commentItem',['comment'=>$comment,'showPost'=>true,'checkbox'=>true])
                    @empty
                    <div class="cm-empty"><i class="fa fa-comments"></i> No comment found</div>
                    @endforelse
                </div>
                <div class="mt-3">{{$comments->links('pagination')}}</div>
            </form>
        </div>
    </div>
</div>

@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
@endpush
