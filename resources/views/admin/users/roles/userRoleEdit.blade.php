@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle($role->id==1?'View Role':'Role Update')}}</title>
@endsection
@section('contents')

@php($isMaster = $role->id==1)
@php($canSave = Auth::user()->can('adminRoles.add'))

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.userRoles')}}">Roles &amp; Permissions</a></li>
                <li class="breadcrumb-item">{{$isMaster?'View Role':'Edit Role'}}</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.userRoles')}}" class="btn btn-outline-secondary"><i class="fa fa-arrow-left"></i> Back</a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<form action="{{route('admin.userRoleAction',['update',$role->id])}}" method="post" class="ajax-form">
    @csrf
    <div class="card">
        <div class="card-body">
            <div class="row align-items-end g-3">
                <div class="col-md-6">
                    <label class="form-label">Role Name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" name="name" data-maxlength="100" placeholder="e.g. Editor, Sales Manager" value="{{$role->name}}" required />
                </div>
                <div class="col-md-6">
                    <a href="{{route('admin.usersAdmin',['role'=>$role->id])}}" class="btn btn-sm btn-light"><i class="fa fa-user"></i> {{$role->users()->count()}} user(s) with this role</a>
                </div>
            </div>
            @if($isMaster)
            <div class="alert alert-info mt-3 mb-0 py-2">
                <i class="fa fa-lock"></i> Master Admin always has full access. Only the name can be changed.
            </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            @include(adminTheme().'users.includes.rolesPermission',['readonly'=>$isMaster])

            @if($canSave)
            <div class="ajax-form-message"></div>
            <div class="text-end">
                <button type="submit" class="btn btn-primary" data-loading-text="Saving..."><i class="fa fa-save"></i> Save changes</button>
            </div>
            @endif
        </div>
    </div>
</form>

@endsection @push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
@endpush
