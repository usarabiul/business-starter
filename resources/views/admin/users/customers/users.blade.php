@extends(adminTheme().'layouts.app') 
@section('title')
<title>{{websiteTitle('Customer Users')}}</title>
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
                <li class="breadcrumb-item">All Users</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            @can('users.add')<button type="button" data-bs-toggle="modal" data-bs-target="#AddUser" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add User</button>@endcan
            <a href="{{route('admin.usersCustomer')}}" class="btn btn-success" data-ajax-load="#usersTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>



@include(adminTheme().'alerts')

<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">Users List</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <form action="{{route('admin.usersCustomer')}}" class="ajax-filter" data-target="#usersTable">
                <input type="hidden" name="status" value="{{request()->status}}" />
                <div class="row">
                    <div class="col-md-6 mb-1">
                        <div class="input-group">
                            <input type="date" name="startDate" value="{{request()->startDate?:''}}" class="form-control {{$errors->has('startDate')?'error':''}}" />
                            <input type="date" value="{{request()->endDate?:''}}" name="endDate" class="form-control {{$errors->has('endDate')?'error':''}}" />
                        </div>
                    </div>
                    <div class="col-md-6 mb-1">
                        <div class="input-group">
                            <input type="text" name="search" value="{{request()->search?:''}}" placeholder="User Name, Email, Mobile" class="form-control {{$errors->has('search')?'error':''}}" />
                            <button type="submit" class="btn btn-success btn-sm rounded-0">Search</button>
                        </div>
                    </div>
                </div>
            </form>
            <hr>
        <div class="ajax-table-message"></div>
        <div id="usersTable" class="ajax-table">
        <form action="{{route('admin.usersCustomer')}}" class="ajax-bulk" data-confirm="Are you sure you want to do this action? Delete can not be undone.">
            <div class="row">
                <div class="col-md-4">
                    <div class="input-group mb-1">
                        <select class="form-control form-control-sm rounded-0" name="action">
                            <option value="">Select Action</option>
                            @can('users.update')<option value="1">Active</option>@endcan
                            @can('users.update')<option value="2">Inactive</option>@endcan
                            @can('users.delete')<option value="5">Delete</option>@endcan
                        </select>
                        <button type="submit" class="btn btn-sm btn-primary rounded-0">Action</button>
                    </div>
                </div>
                <div class="col-md-4">
                    
                </div>
                <div class="col-md-4">
                    <ul class="statuslist">
                        <li><a href="{{route('admin.usersCustomer')}}" data-filter-name="status" data-filter-value="" class="{{request()->status?'':'fw-bold'}}">All ({{$total->total}})</a></li>
                        <li><a href="{{route('admin.usersCustomer',['status'=>'active'])}}" data-filter-name="status" data-filter-value="active" class="{{request()->status=='active'?'fw-bold':''}}">Active ({{$total->active}})</a></li>
                        <li><a href="{{route('admin.usersCustomer',['status'=>'inactive'])}}" data-filter-name="status" data-filter-value="inactive" class="{{request()->status=='inactive'?'fw-bold':''}}">Inactive ({{$total->inactive}})</a></li>
                    </ul>
                </div>
            </div>

            <div class="table-responsive" style="min-height:300px;">
                <table class="table table-responsive-md">
                    <thead>
                        <tr>
                            <th style="min-width: 100px; width: 100px;">
                                <label> 
                                    <input type="checkbox" class="form-check-input m-0" id="checkall"  > All <span class="checkCounter"></span>     
                                </label>
                            </th>
                            <th style="min-width: 80px; width: 80px;text-align: center;">Image</th>
                            <th style="min-width: 200px; width: 200px;">Name</th>
                            <th style="min-width: 150px;">Email/Mobile</th>
                            <th style="min-width: 80px;">Status</th>
                            <th style="min-width: 100px;">Join Date</th>
                            <th style="min-width: 60px; width: 60px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($users as $i=>$user)
                        <tr>
                            <td>
                                @if($user->id!=Auth::id())
                                <label>
                                    <input type="checkbox" class="form-check-input" name="checkid[]" value="{{$user->id}}" >
                                </label>
                                @endif
                                <br />
                                <b>SL:</b> {{$users->currentpage()==1?$i+1:$i+($users->perpage()*($users->currentpage() - 1))+1}}
                            </td>
                            <td style="padding: 0 3px; text-align: center;">
                                <span>
                                    <img src="{{asset($user->image())}}" style="max-width: 60px; max-height: 50px;" />
                                </span>
                            </td>
                            <td><b><a href="{{route('admin.usersCustomerAction',['view',$user->id])}}" class="invoice-action-view mr-1">{{$user->name}}</a></b></td>
                            <td>{{$user->email?:$user->mobile}}</td>
                            <td>
                                @if($user->status)
                                <span class="badge badge-success">Active </span>
                                @else
                                <span class="badge badge-danger">Inactive </span>
                                @endif
                            </td>
                            <td>{{$user->created_at->format('d M Y')}}</td>
                            <td style="text-align:center;">
                                <div class="dropdown">
                                    <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown">
                                        <i class="fas fa-ellipsis-h"></i>
                                    </button>
                                    <div class="dropdown-menu">
                                        <a class="dropdown-item" href="{{route('admin.usersCustomerAction',['view',$user->id])}}"><i class="fa fa-eye"></i> View </a>
                                        @can('users.update')<a class="dropdown-item" href="{{route('admin.usersCustomerAction',['edit',$user->id])}}"><i class="fa fa-edit"></i> Edit </a>@endcan
                                        @if($user->id!=Auth::id())
                                        @can('users.delete')<a class="dropdown-item ajax-row-action" href="{{route('admin.usersCustomerAction',['delete',$user->id])}}" data-confirm="Are you sure you want to delete this user?"><i class="fa fa-trash"></i> Delete </a>@endcan
                                        @endif 
                                    </div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                        @if($users->count()==0)
                        <tr>
                            <td colspan="7" class="text-center">No Result Found</td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            {{$users->links('pagination')}}

        </form>
        </div>
        </div>
    </div>
</div>



 <!-- Modal -->
 <div class="modal fade text-left" id="AddUser" tabindex="-1" role="dialog">
   <div class="modal-dialog" role="document">
	 <div class="modal-content">
	 	<form action="{{route('admin.usersCustomerAction','create')}}" method="post" class="ajax-form">
	   		@csrf
	   <div class="modal-header">
		 <h4 class="modal-title">Add User</h4>
		 <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
	   </div>
	   <div class="modal-body">
	   		<div class="mb-3">
			    <label class="form-label">Name* </label>
                <input type="text" class="form-control {{$errors->has('name')?'error':''}}" name="name" placeholder="Enter Name" required="">
				@if ($errors->has('name'))
				<div class="invalid-feedback">{{ $errors->first('name') }}</div>
				@endif
         	</div>
			 <div class="mb-3">
				<label class="form-label">Email/Mobile* </label>
                <input type="text" class="form-control {{$errors->has('email_mobile')?'error':''}}" name="email_mobile" placeholder="Enter Email/Mobile" required="">
                @if ($errors->has('email_mobile'))
                <div class="invalid-feedback">{{ $errors->first('email_mobile') }}</div>
                @endif
         	</div>
			 <div class="ajax-form-message"></div>
	   </div>
	   <div class="modal-footer">
		 <button type="button" class="btn grey btn-outline-secondary" data-bs-dismiss="modal">Close </button>
		 <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Add User</button>
	   </div>
	   </form>
	 </div>
   </div>
 </div>



@endsection 
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
@endpush
