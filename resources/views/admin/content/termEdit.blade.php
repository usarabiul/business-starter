{{-- Package term edit. $term (config), $item (Attribute), $parents --}}
@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle($term['singular'].' Edit')}}</title>
@endsection
@php($k = $term['key'])
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.terms',$k)}}">{{$term['label']}}</a></li>
                <li class="breadcrumb-item">{{$term['singular']}} Edit</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.termsAction',[$k,'create'])}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add {{$term['singular']}}</a>
            <a href="{{route('admin.termsAction',[$k,'edit',$item->id])}}" class="btn btn-success"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</div>

@include('admin.alerts')
<form action="{{route('admin.termsAction',[$k,'update',$item->id])}}" method="post" enctype="multipart/form-data" class="ajax-form">
    @csrf
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">{{$term['singular']}} Edit
                    @if($term['slug'] && $item->slug && $item->status=='active')
                    <a href="{{$item->link()}}" class="badge badge-success float-right" target="_blank">View</a>
                    @endif
                    </h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">{{$term['singular']}} Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" data-maxlength="200" placeholder="Enter Name" value="{{$item->name?:old('name')}}" required="" />
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="tinyEditor" placeholder="Enter Description">{!!$item->description!!}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            @if($term['slug'])
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">SEO Optimize</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Title</label>
                            <input type="text" class="form-control" name="seo_title" data-maxlength="100" value="{{$item->seo_title?:old('seo_title')}}" />
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Description</label>
                            <textarea name="seo_description" class="form-control">{!!$item->seo_description!!}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Keyword</label>
                            <textarea name="seo_keyword" class="form-control">{!!$item->seo_keyword!!}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
        <div class="col-md-4">
            @if($term['image'])
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Images</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Image</label>
                            <input type="file" name="image" class="form-control" accept="image/*" data-preview-input="image" />
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($item->image())}}" style="max-width: 100px;" data-preview="image" />
                            <a href="{{$item->imageFile?route('admin.mediesDelete',$item->imageFile->id):'#'}}" class="ajax-delete {{$item->imageFile?'':'d-none'}}" data-preview-delete="image" data-fallback="{{asset('medies/noimage.jpg')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Banner</label>
                            <input type="file" name="banner" class="form-control" accept="image/*" data-preview-input="banner" />
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($item->banner())}}" style="max-width: 100px;" data-preview="banner" />
                            <a href="{{$item->bannerFile?route('admin.mediesDelete',$item->bannerFile->id):'#'}}" class="ajax-delete {{$item->bannerFile?'':'d-none'}}" data-preview-delete="banner" data-fallback="{{asset('medies/noimage.jpg')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            @endif
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">{{$term['singular']}} Action</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        @if($term['parent'])
                        <div class="mb-3">
                            <label class="form-label">Parent</label>
                            <select name="parent_id" class="form-control">
                                <option value="">No Parent</option>
                                @foreach($parents as $parent)
                                <option value="{{$parent->id}}" {{$item->parent_id==$parent->id?'selected':''}}>{{$parent->name}}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif
                        <div class="row">
                            <div class="mb-3 col-6">
                                <label class="form-label">Status</label>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label"><input type="checkbox" class="form-check-input" name="status" {{$item->status=='active'?'checked':''}}>Active</label>
                                </div>
                            </div>
                            <div class="mb-3 col-6">
                                <label class="form-label">Featured</label>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label"><input type="checkbox" class="form-check-input" name="featured" {{$item->featured?'checked':''}}>Active</label>
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection @push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
@endpush
