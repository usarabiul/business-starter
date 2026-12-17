@extends(adminTheme().'layouts.app') @section('title')
<title> {{websiteTitle('User Roles')}}</title>
@endsection @push('css')
<style type="text/css">
    .role-name { font-weight: 600; color: #333; }
    .role-chip { display: inline-block; font-size: 11px; padding: 2px 8px; border-radius: 20px; background: #f1f2f6; color: #555; margin: 2px 2px 0 0; }
    .role-chip.more { background: #e8f6ec; color: #1e7e34; }
    .role-users { font-size: 12px; padding: 3px 10px; border-radius: 20px; background: #e7f1ff; color: #0b5ed7; }
</style>
@endpush @section('contents')

@php($moduleNames = collect(config('permissions.groups'))->flatMap(fn($modules) => collect($modules)->map(fn($m) => $m[0]))->all())

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">Roles &amp; Permissions</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            @can('adminRoles.add')
            <a href="{{route('admin.userRoleAction','create')}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add Role</a>
            @endcan
            <a href="{{route('admin.userRoles')}}" class="btn btn-success" data-ajax-load="#itemsTable">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">Roles List</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <div class="row">
                <div class="col-md-5">
                    <form action="{{route('admin.userRoles')}}" class="ajax-filter" data-target="#itemsTable">
                        <div class="input-group mb-3">
                            <input type="text" name="search" value="{{request()->search?request()->search:''}}" placeholder="Search role name" class="form-control" />
                            <button type="submit" class="btn btn-success btn-sm rounded-0">Search</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="ajax-table-message"></div>
            <div id="itemsTable" class="ajax-table">
                <div class="table-responsive" style="min-height:250px;">
                    <table class="table table-responsive-md">
                        <thead>
                            <tr>
                                <th style="min-width: 60px;width: 60px;text-align: center;">SL</th>
                                <th style="min-width: 200px;">Role</th>
                                <th style="min-width: 300px;">Access</th>
                                <th style="min-width: 110px; width: 110px;">Users</th>
                                <th style="min-width: 60px; width: 60px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($roles as $i=>$role)
                            @php($granted = array_values(array_intersect_key($moduleNames, array_filter(json_decode($role->permission ?: '[]', true) ?: []))))
                            <tr>
                                <td class="text-center"><strong class="text-black">{{$roles->firstItem() + $i}}</strong></td>
                                <td>
                                    <span class="role-name">{{$role->name}}</span>
                                    @if($role->id==1)<br><small class="text-muted"><i class="fa fa-lock"></i> Full access, can not be deleted</small>@endif
                                </td>
                                <td>
                                    @if(!count($granted))
                                    <span class="text-muted small">No access given</span>
                                    @else
                                    @foreach(array_slice($granted,0,6) as $name)<span class="role-chip">{{$name}}</span>@endforeach
                                    @if(count($granted) > 6)<span class="role-chip more">+{{count($granted) - 6}} more</span>@endif
                                    @endif
                                </td>
                                <td>
                                    <a href="{{route('admin.usersAdmin',['role'=>$role->id])}}" class="role-users"><i class="fa fa-user"></i> {{$role->users_count}}</a>
                                </td>
                                <td style="text-align:center;">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown">
                                            <i class="fas fa-ellipsis-h"></i>
                                        </button>
                                        <div class="dropdown-menu">
                                            @if($role->id==1)
                                            <a class="dropdown-item" href="{{route('admin.userRoleAction',['edit',$role->id])}}"><i class="fa fa-eye"></i> View </a>
                                            @else
                                            <a class="dropdown-item" href="{{route('admin.userRoleAction',['edit',$role->id])}}"><i class="fa fa-edit"></i> Edit </a>
                                            @can('adminRoles.delete')
                                            <a class="ajax-row-action dropdown-item" href="{{route('admin.userRoleAction',['delete',$role->id])}}" data-confirm="Are you sure you want to delete this role?"><i class="fa fa-trash"></i> Delete </a>
                                            @endcan
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center">No Result Found</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>

                    {{$roles->links('pagination')}}
                </div>
            </div>
        </div>
    </div>
</div>

@endsection @push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
 @endpush
