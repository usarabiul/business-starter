{{-- Package content edit (any type of packages/<name>/package.php). $type, $item, $termGroups, $checked --}}
@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle($type['singular'].' Edit')}}</title>
@endsection @push('css')
<style type="text/css">
    .catagorydiv { max-height: 260px; overflow: auto; }
    .catagorydiv ul { padding-left: 20px; }
    .catagorydiv ul li { list-style: none; }
    .catagorydiv ul li label { margin: 3px 0; }
</style>
@endpush
@php($k = $type['key'])
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.content',$k)}}">{{$type['label']}}</a></li>
                <li class="breadcrumb-item">{{$type['singular']}} Edit</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.contentAction',[$k,'create'])}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add {{$type['singular']}}</a>
            <a href="{{route('admin.contentAction',[$k,'edit',$item->id])}}" class="btn btn-success"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</div>

@include('admin.alerts')
<form action="{{route('admin.contentAction',[$k,'update',$item->id])}}" method="post" enctype="multipart/form-data" class="ajax-form" data-refresh="#itemGallery">
    @csrf
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">{{$type['singular']}} Edit
                    @if($type['slug'] && $item->slug && $item->status=='active')
                    <a href="{{$item->link()}}" class="badge badge-success float-right" target="_blank">View</a>
                    @endif
                    </h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-1">
                            <label class="form-label">{{$type['name_label'] ?? $type['singular'].' Name'}} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="name" data-maxlength="200" placeholder="Enter {{$type['singular']}} Name" value="{{$item->name?:old('name')}}" required="" />
                        </div>
                        @if($type['slug'])
                        <div class="mb-3 input-group">
                            <label class="slugEdit" for="slug" style="color: #3F51B5;cursor: pointer;width: 130px;padding: 3px;"><span>{{$item->auto_slug?'Custom Slug':'Auto Slug'}} </span> <i class="fa fa-edit"></i></label>
                            <input type="text" class="slugEditData form-control" @if($item->auto_slug) name="slug" style="display:block;" @endif placeholder="Slug" value="{{$item->slug?:old('slug')}}" />
                        </div>
                        @else
                        <div class="mb-3"></div>
                        @endif
                        @if($type['excerpt'])
                        <div class="mb-3">
                            <label class="form-label">{{$type['excerpt_label'] ?? 'Short Description'}}</label>
                            <textarea name="short_description" class="form-control" rows="3" placeholder="Enter Short Description">{!!$item->short_description!!}</textarea>
                        </div>
                        @endif
                        @if($type['editor'])
                        <div class="mb-3">
                            <label class="form-label">{{$type['editor_label'] ?? 'Description'}}</label>
                            <textarea name="description" class="tinyEditor" placeholder="Enter Description">{!!$item->description!!}</textarea>
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            @include(adminTheme().'includes.customFields',['post'=>$item,'title'=>$type['singular'].' Information'])

            @if($type['slug'])
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">SEO Optimize</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Title</label>
                            <input type="text" class="form-control" name="seo_title" data-maxlength="100" placeholder="Enter SEO Meta Title" value="{{$item->seo_title?:old('seo_title')}}" />
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Description </label>
                            <textarea name="seo_description" class="form-control" placeholder="Enter SEO Meta Description">{!!$item->seo_description!!}</textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Keyword </label>
                            <textarea name="seo_keyword" class="form-control" placeholder="Enter SEO Meta Keyword">{!!$item->seo_keyword!!}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">{{$type['image_label'] ?? 'Image'}}</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <input type="file" name="image" class="form-control" accept="image/*" data-preview-input="image" />
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($item->image())}}" style="max-width: 100px;" data-preview="image" />
                            <a href="{{$item->imageFile?route('admin.mediesDelete',$item->imageFile->id):'#'}}" class="ajax-delete {{$item->imageFile?'':'d-none'}}" data-preview-delete="image" data-fallback="{{asset('medies/noimage.jpg')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                        @if($type['gallery'])
                        <div class="mb-3">
                            <label class="form-label">Gallery</label>
                            <input type="file" name="gallery_image[]" class="form-control" accept="image/*" multiple="" />
                        </div>
                        <div class="row ajax-table" id="itemGallery">
                            @foreach($item->galleryFiles as $galley)
                            <div class="col-4 mb-3">
                            <img src="{{asset($galley->file_url)}}" style="max-width: 60px;max-height: 60px" />
                            <a href="{{route('admin.mediesDelete',$galley->id)}}" class="ajax-row-action" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                            </div>
                            @endforeach
                        </div>
                        @endif
                    </div>
                </div>
            </div>

            @foreach($termGroups as $group)
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">{{$group['term']['label']}}</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="catagorydiv">
                            <ul style="padding: 0;">
                                @foreach($group['items'] as $term)
                                <li>
                                    <label><input type="checkbox" class="form-check-input" name="termid[]" value="{{$term->id}}" {{in_array($term->id,$checked)?'checked':''}}> {{$term->name}}</label>
                                    @if($term->subCtgs->count())
                                    <ul>
                                        @foreach($term->subCtgs as $sub)
                                        <li><label><input type="checkbox" class="form-check-input" name="termid[]" value="{{$sub->id}}" {{in_array($sub->id,$checked)?'checked':''}}> {{$sub->name}}</label></li>
                                        @endforeach
                                    </ul>
                                    @endif
                                </li>
                                @endforeach
                            </ul>
                        </div>
                        @if($group['items']->count()==0)
                        <span>No {{$group['term']['label']}}.</span>
                        @endif
                        @can($group['term']['key'].'.add')
                        <a href="{{route('admin.termsAction',[$group['term']['key'],'create'])}}" target="_blank" class="small"><i class="fa fa-plus"></i> Add {{$group['term']['singular']}}</a>
                        @endcan
                    </div>
                </div>
            </div>
            @endforeach

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">{{$type['singular']}} Action</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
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
                        <div class="mb-3">
                            <label class="form-label">Published Date</label>
                            <input type="date" class="form-control form-control-sm" name="created_at" value="{{$item->created_at->format('Y-m-d')}}">
                        </div>
                        <button type="submit" class="btn btn-primary mr-sm-1 mb-1 mb-sm-0">Save changes</button>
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
