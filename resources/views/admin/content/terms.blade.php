{{-- Package term list (destinations, departments ...). $term, $items, $total --}}
@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle($term['label'])}}</title>
@endsection
@php($k = $term['key'])
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">{{$term['label']}}</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            @can($k.'.add')<a href="{{route('admin.termsAction',[$k,'create'])}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add {{$term['singular']}}</a>@endcan
            <a href="{{route('admin.terms',$k)}}" class="btn btn-success" data-ajax-load="#itemsTable"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</div>

@include('admin.alerts')
<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">{{$term['label']}}</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <form action="{{route('admin.terms',$k)}}" class="ajax-filter" data-target="#itemsTable">
                <input type="hidden" name="status" value="{{request()->status}}" />
                <div class="row">
                    <div class="col-md-6"></div>
                    <div class="col-md-6 mb-1">
                        <div class="input-group">
                            <input type="text" name="search" value="{{request()->search}}" placeholder="{{$term['singular']}} Name" class="form-control" />
                            <button type="submit" class="btn btn-success btn-sm rounded-0">Search</button>
                        </div>
                    </div>
                </div>
            </form>
            <hr>
            <div class="ajax-table-message"></div>
<div id="itemsTable" class="ajax-table">
<form action="{{route('admin.terms',$k)}}" class="ajax-bulk">
                <div class="row">
                    <div class="col-md-4">
                        <div class="input-group mb-1">
                            <select class="form-control form-control-sm rounded-0" name="action">
                                <option value="">Select Action</option>
                                @can($k.'.add')
                                <option value="1">Active</option>
                                <option value="2">InActive</option>
                                <option value="3">Featured</option>
                                <option value="4">Un-featured</option>
                                @endcan
                                @can($k.'.delete')<option value="5">Delete</option>@endcan
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary rounded-0">Action</button>
                        </div>
                    </div>
                    <div class="col-md-4"></div>
                    <div class="col-md-4">
                        <ul class="statuslist">
                            <li><a href="{{route('admin.terms',$k)}}" data-filter-name="status" data-filter-value="" data-target="#itemsTable" class="{{request()->status?'':'fw-bold'}}">All ({{$total->total}})</a></li>
                            <li><a href="{{route('admin.terms',[$k,'status'=>'active'])}}" data-filter-name="status" data-filter-value="active" data-target="#itemsTable" class="{{request()->status=='active'?'fw-bold':''}}">Active ({{$total->active}})</a></li>
                            <li><a href="{{route('admin.terms',[$k,'status'=>'inactive'])}}" data-filter-name="status" data-filter-value="inactive" data-target="#itemsTable" class="{{request()->status=='inactive'?'fw-bold':''}}">Inactive ({{$total->inactive}})</a></li>
                        </ul>
                    </div>
                </div>
                <div class="table-responsive" style="min-height:300px;">
                    <table class="table table-responsive-md">
                        <thead>
                            <tr>
                                <th style="min-width: 100px;width:100px;"><label><input type="checkbox" class="form-check-input m-0" id="checkall"> All <span class="checkCounter"></span></label></th>
                                <th style="min-width: 260px;">{{$term['singular']}}</th>
                                @if($term['image'])<th style="width: 80px;text-align:center;">Image</th>@endif
                                @if($term['parent'])<th>Parent</th>@endif
                                <th style="width: 90px;">Items</th>
                                <th style="min-width: 60px;width: 60px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($items as $i=>$item)
                            <tr>
                                <td>
                                    <label><input type="checkbox" class="form-check-input" name="checkid[]" value="{{$item->id}}"></label>
                                    <br /><b>SL:</b> {{$items->firstItem()+$i}}
                                </td>
                                <td>
                                    <b>@if($term['slug'])<a href="{{$item->link()}}" target="_blank">{{$item->name ?: 'Untitled'}}</a>@else{{$item->name ?: 'Untitled'}}@endif</b><br>
                                    @if($item->status=='active')<span class="badge badge-success">Active</span>@else<span class="badge badge-danger">Inactive</span>@endif
                                    @if($item->featured)<span><i class="fa fa-star" style="color: #faca51;"></i></span>@endif
                                </td>
                                @if($term['image'])<td style="padding:5px;text-align:center;"><img src="{{asset($item->image())}}" style="max-width: 70px; max-height: 45px;" /></td>@endif
                                @if($term['parent'])<td>{{$item->parent->name ?? '-'}}</td>@endif
                                <td>{{$item->term_posts_count}}</td>
                                <td style="text-align:center;">
                                    <div class="dropdown {{(Auth::user()->can($k.'.add') || Auth::user()->can($k.'.delete'))?'':'d-none'}}">
                                        <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-h"></i></button>
                                        <div class="dropdown-menu">
                                            @can($k.'.add')<a class="dropdown-item" href="{{route('admin.termsAction',[$k,'edit',$item->id])}}"><i class="fa fa-edit"></i> Edit </a>@endcan
                                            @can($k.'.delete')<a class="ajax-row-action dropdown-item" href="{{route('admin.termsAction',[$k,'delete',$item->id])}}" data-confirm="Are you sure you want to delete this item?"><i class="fa fa-trash"></i> Delete </a>@endcan
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="6" style="text-align:center;">No Record Found</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    {{$items->links('pagination')}}
                </div>
            </form>
</div>
        </div>
    </div>
</div>

@endsection @push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
@endpush
