@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Items Update')}}</title>
@endsection
@push('css')
@include(adminTheme().'menus.includes.menuItemFormCss')
@endpush
@section('contents')
<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.menus')}}">Menus List </a></li>
                <li class="breadcrumb-item">Menu Item Edit</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a class="btn btn-info" href="{{route('admin.menusAction',['edit',$item->category_id ?: $item->parent_id])}}"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')
<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                <h4 class="card-title">Menu Item Edit</h4>
            </div>
            <div class="card-body">
                @include(adminTheme().'menus.includes.menuItemForm')
            </div>
        </div>
    </div>
</div>
@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
@endpush
