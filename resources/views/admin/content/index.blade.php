{{-- Package content list (any type of packages/<name>/package.php). $type, $items, $total, $termOptions --}}
@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle($type['label'])}}</title>
@endsection
@php($fields = \App\Support\CustomFields::forPost($type['id']))
@php($columns = array_intersect_key($fields, array_flip($type['columns'])))
@php($k = $type['key'])
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item">{{$type['label']}}</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            @can($k.'.add')<a href="{{route('admin.contentAction',[$k,'create'])}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add {{$type['singular']}}</a>@endcan
            <a href="{{route('admin.content',$k)}}" class="btn btn-success" data-ajax-load="#itemsTable"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</div>

@include('admin.alerts')
<div class="card">
    <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
        <h4 class="card-title">{{$type['label']}}</h4>
    </div>
    <div class="card-content">
        <div class="card-body">
            <form action="{{route('admin.content',$k)}}" class="ajax-filter" data-target="#itemsTable">
                <input type="hidden" name="status" value="{{request()->status}}" />
                <div class="row">
                    <div class="col-md-4 mb-1">
                        <div class="input-group">
                            <input type="date" name="startDate" value="{{request()->startDate}}" class="form-control" />
                            <input type="date" name="endDate" value="{{request()->endDate}}" class="form-control" />
                        </div>
                    </div>
                    <div class="col-md-3 mb-1">
                        @if($termOptions->count())
                        <select name="term" class="form-control">
                            <option value="">All {{implode(' / ',array_map(fn($id) => \App\Support\Package::term($id)['label'] ?? '', $type['terms']))}}</option>
                            @foreach($termOptions as $opt)
                            <option value="{{$opt->id}}" {{request()->term==$opt->id?'selected':''}}>{{$opt->name}}</option>
                            @endforeach
                        </select>
                        @endif
                    </div>
                    <div class="col-md-5 mb-1">
                        <div class="input-group">
                            <input type="text" name="search" value="{{request()->search}}" placeholder="{{$type['singular']}} Name" class="form-control" />
                            <button type="submit" class="btn btn-success btn-sm rounded-0">Search</button>
                        </div>
                    </div>
                </div>
            </form>
            <hr>
            <div class="ajax-table-message"></div>
<div id="itemsTable" class="ajax-table">
<form action="{{route('admin.content',$k)}}" class="ajax-bulk">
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
                    <div class="col-md-2"></div>
                    <div class="col-md-6">
                        <ul class="statuslist">
                            <li><a href="{{route('admin.content',$k)}}" data-filter-name="status" data-filter-value="" data-target="#itemsTable" class="{{request()->status?'':'fw-bold'}}">All ({{$total->total}})</a></li>
                            <li><a href="{{route('admin.content',[$k,'status'=>'active'])}}" data-filter-name="status" data-filter-value="active" data-target="#itemsTable" class="{{request()->status=='active'?'fw-bold':''}}">Active ({{$total->active}})</a></li>
                            <li><a href="{{route('admin.content',[$k,'status'=>'inactive'])}}" data-filter-name="status" data-filter-value="inactive" data-target="#itemsTable" class="{{request()->status=='inactive'?'fw-bold':''}}">Inactive ({{$total->inactive}})</a></li>
                            <li><a href="{{route('admin.content',[$k,'status'=>'featured'])}}" data-filter-name="status" data-filter-value="featured" data-target="#itemsTable" class="{{request()->status=='featured'?'fw-bold':''}}" style="border-color: #faca51;background: #fff6de;">Featured</a></li>
                        </ul>
                    </div>
                </div>
                <div class="table-responsive" style="min-height:300px;">
                    <table class="table table-responsive-md">
                        <thead>
                            <tr>
                                <th style="min-width: 100px;width:100px;">
                                    <label><input type="checkbox" class="form-check-input m-0" id="checkall"> All <span class="checkCounter"></span></label>
                                </th>
                                <th style="min-width: 260px;">{{$type['singular']}}</th>
                                <th style="min-width: 70px; width: 70px;text-align: center;">Image</th>
                                @foreach($columns as $col)
                                <th style="min-width: 110px;">{{$col['label']}}</th>
                                @endforeach
                                @if($type['terms'])<th style="min-width: 160px;">{{\App\Support\Package::term($type['terms'][0])['label'] ?? 'Terms'}}</th>@endif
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
                                    <b>@if($type['slug'])<a href="{{$item->link()}}" target="_blank">{{$item->name ?: 'Untitled'}}</a>@else{{$item->name ?: 'Untitled'}}@endif</b>
                                    <br/>
                                    @if($type['slug'])<span style="color: #ccc;" title="Unique views"><i class="fa fa-eye" style="color: #1ab394;"></i> {{number_format($item->view)}}</span>@endif
                                    @if($item->status=='active')
                                    <span class="badge badge-success">Active</span>
                                    @else
                                    <span class="badge badge-danger">Inactive</span>
                                    @endif
                                    @if($item->featured)<span><i class="fa fa-star" style="color: #faca51;"></i></span>@endif
                                    <span style="color: #ccc;"><i class="fa fa-calendar" style="color: #1ab394;"></i> {{$item->created_at->format('d-m-Y')}}</span>
                                </td>
                                <td style="padding: 5px; text-align: center;">
                                    <img src="{{asset($item->image())}}" style="max-width: 80px; max-height: 50px;" />
                                </td>
                                @foreach($columns as $colKey=>$col)
                                <td>{{\App\Support\CustomFields::display($col,$item->meta($colKey)) ?? '-'}}</td>
                                @endforeach
                                @if($type['terms'])<td>{{$item->terms->pluck('name')->implode(', ') ?: '-'}}</td>@endif
                                <td style="text-align:center;">
                                    <div class="dropdown {{(Auth::user()->can($k.'.add') || Auth::user()->can($k.'.delete'))?'':'d-none'}}">
                                        <button type="button" class="btn btn-success light sharp" data-bs-toggle="dropdown"><i class="fas fa-ellipsis-h"></i></button>
                                        <div class="dropdown-menu">
                                            @can($k.'.add')<a class="dropdown-item" href="{{route('admin.contentAction',[$k,'edit',$item->id])}}"><i class="fa fa-edit"></i> Edit </a>@endcan
                                            @can($k.'.delete')<a class="ajax-row-action dropdown-item" href="{{route('admin.contentAction',[$k,'delete',$item->id])}}" data-confirm="Are you sure you want to delete this item?"><i class="fa fa-trash"></i> Delete </a>@endcan
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="{{5+count($columns)}}" style="text-align:center;">No Record Found</td></tr>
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
