@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Admin User View')}}</title>
@endsection
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.usersAdmin')}}">Admin Users </a></li>
                <li class="breadcrumb-item">User View</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            @can('adminUsers.add')<a href="{{route('admin.usersAdminAction',['edit',$user->id])}}" class="btn btn-primary"><i class="fa fa-edit"></i> Edit</a>@endcan
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

@include(adminTheme().'users.includes.userView',[
    'editUrl'=>Auth::user()->can('adminUsers.add') ? route('admin.usersAdminAction',['edit',$user->id]) : null,
    'backUrl'=>route('admin.usersAdmin'),
    'isAdminPage'=>true,
])

@endsection
