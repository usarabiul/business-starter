@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Post Tags')}}</title>
@endsection

@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">Tags List</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.postsTagsAction','create')}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add Tag</a>
            <a href="{{route('admin.postsTags')}}" class="btn btn-success" data-ajax-load="#itemsTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="card">
    <div class="card-header">
        <h4 class="card-title">Tags List</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <form action="{{route('admin.postsTags')}}" class="ajax-filter" data-target="#itemsTable">
                <div class="row">
                    <div class="col-md-12 mb-0">
                        <div class="input-group">
                            <input type="text" name="search" value="{{request()->search?:''}}" placeholder="Tag Name" class="form-control" />
                            <button type="submit" class="btn btn-success btn-sm rounded-0">Search</button>
                        </div>
                    </div>
                </div>
            </form>
            <hr />
            <div class="ajax-table-message"></div>
<div id="itemsTable" class="ajax-table">
<form action="{{route('admin.postsTags')}}" class="ajax-bulk">
                <div class="row">
                    <div class="col-md-4">
                        <div class="input-group mb-1">
                            <select class="form-control form-control-sm rounded-0" name="action">
                                <option value="">Select Action</option>
                                <option value="1">Active</option>
                                <option value="2">InActive</option>
                                <option value="3">Featured</option>
                                <option value="4">Un-featured</option>
                                <option value="5">Deleted</option>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary rounded-0">Action</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive" style="min-height: 300px;">
                    <table class="table table-responsive-md">
                        <thead>
                            <tr>
                                <th style="min-width: 100px;width:100px">
                                    <label>
                                        <input type="checkbox" class="form-check-input m-0" id="checkall"> All <span class="checkCounter"></span>
                                    </label>
                                </th>
                                <th style="min-width: 300px;">Tag Name</th>
                                <th style="min-width: 60px; width: 60px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tags as $i=>$tag)
                            <tr>
                                <td>
                                    <label>
                                        <input type="checkbox" class="form-check-input" name="checkid[]" value="{{$tag->id}}">
                                    </label>
                                    <br/>
                                    <b>SL:</b> {{$tags->currentpage()==1?$i+1:$i+($tags->perpage()*($tags->currentpage() - 1))+1}}
                                </td>
                                <td>
                                    <a href="{{route('blogTag',$tag->slug?:'no-title')}}" target="_blank"><b>{{$tag->name}}</b></a><br />
                                    @if($tag->status=='active')
                                    <span class="badge badge-success">Active</span>
                                    @else
                                    <span class="badge badge-danger">Inactive</span>
                                    @endif
                                    @if($tag->featured)
                                    <span><i class="fa fa-star" style="color: #faca51;"></i></span>
                                    @endif
                                    <span style="color: #ccc;">
                                        <i class="fa fa-user" style="color: #1ab394;"></i>
                                        {{$tag->user?$tag->user->name:'No Author'}}
                                    </span>
                                    <span><i class="fa fa-calendar" style="color: #1ab394;"></i> {{$tag->created_at->format('d-m-Y')}}</span>
                                </td>
                                <td style="text-align:center;">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button>
                                        <div class="dropdown-menu">
                                            <a class="dropdown-item" href="{{route('admin.postsTagsAction',['edit',$tag->id])}}"><i class="fa fa-edit"></i> Edit </a>
                                            <a class="ajax-row-action dropdown-item" href="{{route('admin.postsTagsAction',['delete',$tag->id])}}" data-confirm="Are you sure you want to delete this item?"><i class="fa fa-trash"></i> Delete </a>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                            @if($tags->count()==0)
                            <tr>
                                <td colspan="3" style="text-align: center;">No Record Found</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                    {{$tags->links('pagination')}}
                </div>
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
