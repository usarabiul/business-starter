@extends(adminTheme().'layouts.app') @section('title')
<title>{{websiteTitle('Category Edit')}}</title>
@endsection @push('css')

<style type="text/css"></style>
@endpush @section('contents')


<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.postsCategories')}}">Categories List</a></li>
                <li class="breadcrumb-item x"><a>Category Edit</a></li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.postsCategoriesAction','create')}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add Category</a>
            <a href="{{route('admin.postsCategoriesAction',['edit',$category->id])}}" class="btn btn-success">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>


@include(adminTheme().'alerts')
<form action="{{route('admin.postsCategoriesAction',['update',$category->id])}}" method="post" enctype="multipart/form-data" class="ajax-form">
    @csrf
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Category Edit</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Category Name(*) </label>
                            <input type="text" class="form-control {{$errors->has('name')?'error':''}}" name="name" data-maxlength="200" placeholder="Enter Category Name" value="{{$category->name?:old('name')}}" required="" />
                            @if ($errors->has('name'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('name') }}</p>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Parent Category</label>
                            <select name="parent_id" class="form-control">
                                <option value="">Select Category</option>
                                @foreach($parents as $parent) @if($parent->id==$category->id) @else
                                <option value="{{$parent->id}}" {{$parent->id==$category->parent_id?'selected':''}}>{{$parent->name}}</option>
                                @if($parent->subctgs->count() > 0) @include(adminTheme().'posts.includes.editSubcategory',['subcategories' =>$parent->subctgs, 'i'=>1]) @endif @endif @endforeach
                            </select>
                            @if ($errors->has('parent_id'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('parent_id') }}</p>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description </label>
                            <textarea name="description" class="{{$errors->has('description')?'error':''}} tinyEditor" placeholder="Enter Description">{!!$category->description!!}</textarea>
                            @if ($errors->has('description'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('description') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">SEO Optimize</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Title</label>
                            <input type="text" class="form-control {{$errors->has('seo_title')?'error':''}}" name="seo_title" data-maxlength="100" placeholder="Enter SEO Meta Title" value="{{$category->seo_title?:old('seo_title')}}" />
                            @if ($errors->has('seo_title'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('seo_title') }}</p>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Description </label>
                            <textarea name="seo_description" class="form-control {{$errors->has('seo_description')?'error':''}}" placeholder="Enter SEO Meta Description">{!!$category->seo_description!!}</textarea>
                            @if ($errors->has('seo_description'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('seo_description') }}</p>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Keyword </label>
                            <textarea name="seo_keyword" class="form-control {{$errors->has('seo_keyword')?'error':''}}" placeholder="Enter SEO Meta Keyword">{!!$category->seo_keyword!!}</textarea>
                            @if ($errors->has('seo_keyword'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('seo_keyword') }}</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Category Images</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Image</label>
                            <input type="file" name="image" class="form-control {{$errors->has('image')?'error':''}}" accept="image/*" data-preview-input="image" />
                            @if ($errors->has('image'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('image') }}</p>
                            @endif
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($category->image())}}" style="max-width: 100px;" data-preview="image" />
                            <a href="{{$category->imageFile?route('admin.mediesDelete',$category->imageFile->id):'#'}}" class="ajax-delete {{$category->imageFile?'':'d-none'}}" data-preview-delete="image" data-fallback="{{asset('medies/noimage.jpg')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Banner</label>
                            <input type="file" name="banner" class="form-control {{$errors->has('banner')?'error':''}}" accept="image/*" data-preview-input="banner" />
                            @if ($errors->has('banner'))
                            <p style="color: red; margin: 0; font-size: 10px;">{{ $errors->first('banner') }}</p>
                            @endif
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($category->banner())}}" style="max-width: 200px;" data-preview="banner" />
                            <a href="{{$category->bannerFile?route('admin.mediesDelete',$category->bannerFile->id):'#'}}" class="ajax-delete {{$category->bannerFile?'':'d-none'}}" data-preview-delete="banner" data-fallback="{{asset('medies/no-banner.png')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Category Action</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">

                        <div class="row">
                            <div class="mb-3 col-6">
                                <label class="form-label">Status</label>
                                <div class="form-check">
                                    <label class="form-check-label">
                                        <input type="checkbox" class="form-check-input" name="status" {{$category->status=='active'?'checked':''}} >Active
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3 col-6">
                                <label class="form-label">Featured</label>
                                <div class="form-check">
                                    <label class="form-check-label">
                                        <input type="checkbox" class="form-check-input" name="featured" {{$category->featured?'checked':''}} >Active
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Published Date</label>
                            <input type="date" class="form-control form-control-sm" name="created_at" value="{{$category->created_at->format('Y-m-d')}}">
                            @if ($errors->has('created_at'))
                            <div class="invalid-feedback">{{ $errors->first('created_at') }}</div>
                            @endif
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


<script>

</script>

@endpush
