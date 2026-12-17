@extends(adminTheme().'layouts.app') 
@section('title')
<title>{{websiteTitle('Posts List')}}</title>
@endsection 

@push('css')
<style type="text/css"></style>
@endpush 

@section('contents')
<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">Posts List</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            @can('posts.add')<a href="{{route('admin.postsAction','create')}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add Post</a>@endcan
            <a href="{{route('admin.posts')}}" class="btn btn-success" data-ajax-load="#itemsTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>



@include(adminTheme().'alerts')


<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">Posts List</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <form action="{{route('admin.posts')}}" class="ajax-filter" data-target="#itemsTable">
<input type="hidden" name="status" value="{{request()->status}}" />
                <div class="row">
                    <div class="col-md-6 mb-1">
                        <div class="input-group">
                            <input type="date" name="startDate" value="{{request()->startDate?Carbon\Carbon::parse(request()->startDate)->format('Y-m-d') :''}}" class="form-control {{$errors->has('startDate')?'error':''}}" />
                            <input type="date" value="{{request()->endDate?Carbon\Carbon::parse(request()->endDate)->format('Y-m-d') :''}}" name="endDate" class="form-control {{$errors->has('endDate')?'error':''}}" />
                        </div>
                    </div>
                    <div class="col-md-6 mb-1">
                        <div class="input-group">
                            <input type="text" name="search" value="{{request()->search?request()->search:''}}" placeholder="Post Name, Category Name" class="form-control {{$errors->has('search')?'error':''}}" />
                            <button type="submit" class="btn btn-success btn-sm rounded-0">Search</button>
                        </div>
                    </div>
                </div>
            </form>
            <hr>
            <div class="ajax-table-message"></div>
<div id="itemsTable" class="ajax-table">
<form action="{{route('admin.posts')}}" class="ajax-bulk">
                <div class="row">
                    <div class="col-md-4">
                        <div class="input-group mb-1">
                            <select class="form-control form-control-sm rounded-0" name="action">
                                <option value="">Select Action</option>
                                @can('posts.add')<option value="1">Active</option>@endcan
                                @can('posts.add')<option value="2">InActive</option>@endcan
                                @can('posts.add')<option value="3">Feature</option>@endcan
                                @can('posts.add')<option value="4">Un-feature</option>@endcan
                                @can('posts.delete')<option value="5">Delete</option>@endcan
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary rounded-0">Action</button>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <ul class="statuslist">
                            <li><a href="{{route('admin.posts')}}" data-filter-name="status" data-filter-value="" data-target="#itemsTable" class="{{request()->status?'':'fw-bold'}}">All ({{$total->total}})</a></li>
                            <li><a href="{{route('admin.posts',['status'=>'active'])}}" data-filter-name="status" data-filter-value="active" data-target="#itemsTable" class="{{request()->status=='active'?'fw-bold':''}}">Active ({{$total->active}})</a></li>
                            <li><a href="{{route('admin.posts',['status'=>'inactive'])}}" data-filter-name="status" data-filter-value="inactive" data-target="#itemsTable" class="{{request()->status=='inactive'?'fw-bold':''}}">Inactive ({{$total->inactive}})</a></li>
                            @if($total->pending)<li><a href="{{route('admin.posts',['status'=>'pending'])}}" data-filter-name="status" data-filter-value="pending" data-target="#itemsTable" class="{{request()->status=='pending'?'fw-bold':''}}" style="border-color:#f0ad4e;background:#fff4e5;">Pending ({{$total->pending}})</a></li>@endif
                            <li><a href="{{route('admin.posts',['status'=>'featured'])}}" style="border-color: #faca51;background: #fff6de;">Featured ({{$total->featured}})</a></li>
                        </ul>
                    </div>
                </div>
                <div class="table-responsive" style="min-height:300px;">
                    <table class="table table-responsive-md">
                        <thead>
                            <tr>
                                <th style="min-width: 100px;width:100px;">
                                    <label>
                                        <input type="checkbox" class="form-check-input m-0" id="checkall"  > All <span class="checkCounter"></span>
                                    </label>
                                </th>
                                <th style="min-width: 300px;">Post Name</th>
                                <th style="min-width: 80px;width:80px;">Image</th>
                                <th style="min-width: 200px;">Category</th>
                                <th style="min-width: 60px;width:60px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($posts as $i=>$post)
                            <tr>
                                <td>
                                    <label>
                                        <input type="checkbox" class="form-check-input" name="checkid[]" value="{{$post->id}}" >
                                    </label>
                                    <br /><b>SL:</b>
                                    {{$posts->currentpage()==1?$i+1:$i+($posts->perpage()*($posts->currentpage() - 1))+1}}
                                </td>
                                <td>
                                    <span><a href="{{route('blogView',$post->slug?:'no-title')}}" target="_blank">{{$post->name}}</a></span><br />

                                    <span title="Unique views"><i class="fa fa-eye" style="color: #1ab394;"></i> {{number_format($post->view)}}</span>
                                    @if($post->status=='active')
                                    <span class="badge badge-success">Active </span>
                                    @elseif($post->status=='pending')
                                    <span class="badge badge-warning">Pending </span>
                                    @elseif($post->status=='inactive')
                                    <span class="badge badge-danger">Inactive </span>
                                    @else
                                    <span class="badge badge-danger">Draft </span>
                                    @endif @if($post->featured==true)
                                    <span><i class="fa fa-star" style="color: #faca51;"></i></span>
                                    @endif

                                    <span><i class="fa fa-calendar" style="color: #1ab394;"></i> {{$post->created_at->format('d-m-Y')}}</span>

                                    <span>
                                        <a href="{{route('admin.postsComments',$post->id)}}"><i class="fa fa-comment" style="color: #1ab394;"></i> ({{$post->postComments->where('status','<>','temp')->count()}})</a>
                                    </span>
                                    <span>
                                        <i class="fa fa-user" style="color: #1ab394;"></i>
                                        {{Str::limit($post->user?$post->user->name:'No Author',12)}}
                                    </span>
                                </td>
                                <td style="padding: 5px; text-align: center;">
                                    <img src="{{asset($post->image())}}" style="max-width: 80px; max-height: 50px;" />
                                </td>
                                <td>
                                    @foreach($post->postCategories as $i=>$ctg) {{$i==0?'':'-'}} {{$ctg->name}} @endforeach
                                </td>
                                <td style="text-align:center;">
                                    <div class="dropdown {{(Auth::user()->can('posts.add') || Auth::user()->can('posts.delete'))?'':'d-none'}}">
                                        <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button>
                                        <div class="dropdown-menu">
                                            @can('posts.add')<a class="dropdown-item" href="{{route('admin.postsAction',['edit',$post->id])}}"><i class="fa fa-edit"></i> Edit </a>@endcan
                                            @can('posts.delete')<a class="ajax-row-action dropdown-item" href="{{route('admin.postsAction',['delete',$post->id])}}" data-confirm="Are you sure you want to delete this item?"><i class="fa fa-trash"></i> Delete </a>@endcan
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                            @if($posts->count()==0)
                            <tr>
                                <td colspan="5" style="text-align:center;">No Record Found</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>

                    {{$posts->links('pagination')}}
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

<script type="text/javascript">
    
</script>
@endpush
