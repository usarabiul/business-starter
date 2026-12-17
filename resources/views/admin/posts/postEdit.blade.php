@extends(adminTheme().'layouts.app') 
@section('title')
<title>{{websiteTitle('Post Edit')}}</title>
@endsection 

@push('css')

<style type="text/css">
    .catagorydiv {
        max-height: 300px;
        overflow: auto;
    }
    .catagorydiv ul {
        padding-left: 20px;
    }
    .catagorydiv ul li {
        list-style: none;
    }
    .catagorydiv ul li label {
        margin: 3px 0;
    }
</style>
@endpush 
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.posts')}}">Posts List</a></li>
                <li class="breadcrumb-item x"><a>Post Edit</a></li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.postsAction','create')}}" class="btn btn-info"><i class="fa-solid fa-plus"></i> Add Post</a>
            <a href="{{route('admin.postsAction',['edit',$post->id])}}" class="btn btn-success">
                <i class="fa-solid fa-rotate"></i>
            </a>
        </div>
    </div>
</div>


@include(adminTheme().'alerts')
<form action="{{route('admin.postsAction',['update',$post->id])}}" method="post" enctype="multipart/form-data" class="ajax-form">
    @csrf
    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Post Edit</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-1">
                            <label class="form-label">Post Name </label>
                            <input type="text" class="form-control {{$errors->has('name')?'error':''}}" name="name" data-maxlength="200" placeholder="Enter Post Name" value="{{$post->name?:old('name')}}" required="" />
                            @if ($errors->has('name'))
                            <div class="invalid-feedback">{{ $errors->first('name') }}</div>
                            @endif
                        </div>
                        <div class="mb-3 input-group">
                            <label class="slugEdit" for="slug" style="color: #3F51B5;cursor: pointer;width: 130px;padding: 3px;"><span>{{$post->auto_slug?'Custom Slug':'Auto Slug'}} </span> <i class="fa fa-edit"></i></label>
                            <input type="text" 
                            class="slugEditData form-control {{$errors->has('slug')?'error':''}}"
                            placeholder="Post Slug" value="{{$post->slug?:old('slug')}}"
                            @if($post->auto_slug) 
                                name="slug"
                                style="display:block;"
                            @endif
                            />
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Short Description </label>
                            <textarea name="short_description" class="form-control {{$errors->has('short_description')?'error':''}}" placeholder="Enter Short Description">{!!$post->short_description!!}</textarea>
                            @if ($errors->has('short_description'))
                            <div class="invalid-feedback">{{ $errors->first('short_description') }}</div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description </label>
                            <textarea name="description" class="{{$errors->has('description')?'error':''}} tinyEditor" placeholder="Enter Description">{!!$post->description!!}</textarea>
                            @if ($errors->has('description'))
                            <div class="invalid-feedback">{{ $errors->first('description') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @include(adminTheme().'includes.customFields',['post'=>$post,'title'=>'Post Information'])

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">SEO Optimize</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Title</label>
                            <input type="text" class="form-control {{$errors->has('seo_title')?'error':''}}" name="seo_title" data-maxlength="100" placeholder="Enter SEO Meta Title" value="{{$post->seo_title?:old('seo_title')}}" />
                            @if ($errors->has('seo_title'))
                            <div class="invalid-feedback">{{ $errors->first('seo_title') }}</div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Description </label>
                            <textarea name="seo_description" class="form-control {{$errors->has('seo_description')?'error':''}}" placeholder="Enter SEO Meta Description">{!!$post->seo_description!!}</textarea>
                            @if ($errors->has('seo_description'))
                            <div class="invalid-feedback">{{ $errors->first('seo_description') }}</div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <label class="form-label">SEO Meta Keyword </label>
                            <textarea name="seo_keyword" class="form-control {{$errors->has('seo_keyword')?'error':''}}" placeholder="Enter SEO Meta Keyword">{!!$post->seo_keyword!!}</textarea>
                            @if ($errors->has('seo_keyword'))
                            <div class="invalid-feedback">{{ $errors->first('seo_keyword') }}</div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Post Images</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">Post Image</label>
                            <input type="file" name="image" class="form-control {{$errors->has('image')?'error':''}}" accept="image/*" data-preview-input="image" />
                            @if ($errors->has('image'))
                            <div class="invalid-feedback">{{ $errors->first('image') }}</div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($post->image())}}" style="max-width: 100px;" data-preview="image" />
                            <a href="{{$post->imageFile?route('admin.mediesDelete',$post->imageFile->id):'#'}}" class="ajax-delete {{$post->imageFile?'':'d-none'}}" data-preview-delete="image" data-fallback="{{asset('medies/noimage.jpg')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Post Banner</label>
                            <input type="file" name="banner" class="form-control {{$errors->has('banner')?'error':''}}" accept="image/*" data-preview-input="banner" />
                            @if ($errors->has('banner'))
                            <div class="invalid-feedback">{{ $errors->first('banner') }}</div>
                            @endif
                        </div>
                        <div class="mb-3">
                            <img src="{{asset($post->banner())}}" style="max-width: 200px;" data-preview="banner" />
                            <a href="{{$post->bannerFile?route('admin.mediesDelete',$post->bannerFile->id):'#'}}" class="ajax-delete {{$post->bannerFile?'':'d-none'}}" data-preview-delete="banner" data-fallback="{{asset('medies/no-banner.png')}}" data-confirm="Are you sure you want to delete this image?" style="color: red;"><i class="fa fa-trash"></i></a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Post Category</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        @if ($errors->has('categoryid*'))
                        <div class="invalid-feedback">The Category Must Be a Number</div>
                        @endif
                        <div class="catagorydiv">
                            <ul style="padding: 0;">
                                @foreach($categories as $ctg)
                                <li>
                                    <label>
                                        <input type="checkbox" class="form-check-input" name="categoryid[]" value="{{$ctg->id}}"

                                        @foreach($post->postCtgs as $postctg)
                                        {{$postctg->reff_id==$ctg->id?'checked':''}} 
                                        @endforeach
                                        
                                        >
                                        {{$ctg->name}}
                                    </label>
                                    @if($ctg->subCtgs->count() >0) @include(adminTheme().'posts.includes.postsEditSubctg',['subcategories' => $ctg->subCtgs,'i'=>1]) @endif
                                </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Post Tags</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <label class="form-label">Tag Comma (,) multiple</label>
                        <textarea id="hero-demo" name="tagskey">{!!$post->tags?:old('tagskey')!!}</textarea>
                        <!--@if ($errors->has('tags*'))-->
                        <!--<p style="color: red; margin: 0; font-size: 10px;">The Tags Must Be a Number</p>-->
                        <!--@endif-->
                        <!--<select data-placeholder="Select Tags..." name="tags[]" class="select2 form-control" multiple="multiple">-->
                        <!--    @foreach($tags as $i=>$tag)-->
                        <!--    <option value="{{$tag->id}}" @foreach($post->postTags as $posttag) {{$posttag->reff_id==$tag->id?'selected':''}} @endforeach>{{$tag->name}}</option>-->
                        <!--    @endforeach-->
                        <!--</select>-->
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header" style="border-bottom: 1px solid #e3ebf3;">
                    <h4 class="card-title">Post Action</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="row">
                            <div class="mb-3 col-6">
                                <label class="form-label">Status</label>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label">
                                        <input type="checkbox" class="form-check-input" name="status" {{in_array($post->status,['active','pending'])?'checked':''}} >{{Auth::user()->can('posts.publish') ? 'Active' : 'Publish (needs approval)'}}
                                        @if($post->status=='pending')<span class="badge badge-warning ms-1">Pending</span>@endif
                                    </label>
                                </div>
                            </div>
                            <div class="mb-3 col-6">
                                <label class="form-label">Featured</label>
                                <div class="form-check form-check-inline">
                                    <label class="form-check-label">
                                        <input type="checkbox" class="form-check-input" name="featured" {{$post->featured?'checked':''}} >Active
                                    </label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Published Date</label>
                            <input type="date" class="form-control form-control-sm" name="created_at" value="{{$post->created_at->format('Y-m-d')}}">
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


@endsection 
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>

<script>
    $(function() {
        $('#hero-demo').tagEditor({
            placeholder: 'Enter tags ...',
        });
    });
</script>

@endpush
