{{-- menu item edit form: used in the popup on menu page (ajax) and in the full page --}}
@php
    $typeName = [1=>'Page', 2=>'Post Category', 3=>'Theme Term'][$item->menu_type] ?? 'Custom Link';
@endphp
<form action="{{route('admin.menusItemsAction',['update',$item->id])}}" method="post" enctype="multipart/form-data" class="ajax-form mi-form" data-refresh="#menuItems">
    @csrf
    @if($item->menu_type)
    <div class="mi-linked mb-3">
        <small>{{$typeName}}</small>
        <b>{{$item->menuName() ?: 'Not Found'}}</b>
        <span>Name and link come from the {{strtolower($typeName)}}.</span>
    </div>
    @else
    <div class="mb-3">
        <label class="form-label">Menu Name <span class="text-danger">*</span></label>
        <input type="text" name="name" data-maxlength="200" value="{{$item->name}}" class="form-control" placeholder="Enter Menu Name" required />
    </div>
    <div class="mb-3">
        <label class="form-label">Menu Link</label>
        <input type="text" name="link" data-maxlength="250" value="{{$item->slug}}" placeholder="e.g. shop or https://..." class="form-control" />
    </div>
    @endif
    <div class="mb-3">
        <label class="form-label">Menu Icon <small class="text-muted">(font icon class, optional)</small></label>
        <input type="text" name="icon" data-maxlength="100" value="{{$item->icon}}" placeholder="e.g. bi bi-star" class="form-control" />
    </div>
    <div class="mb-3">
        <label class="form-label">Menu Image <small class="text-muted">(1x1, optional)</small></label>
        <div class="mi-image">
            <div class="mi-thumb">
                <img src="{{asset($item->image())}}" data-preview="image" alt="">
                <a href="{{$item->imageFile?route('admin.mediesDelete',$item->imageFile->id):'#'}}" class="ajax-delete {{$item->imageFile?'':'d-none'}}" data-preview-delete="image" data-fallback="{{asset('medies/noimage.jpg')}}" data-confirm="Are you sure you want to delete this image?" title="Remove image"><i class="fa fa-times-circle"></i></a>
            </div>
            <input type="file" name="image" accept="image/*" data-preview-input="image" class="form-control" />
        </div>
    </div>
    <div class="mb-3">
        <label class="form-check form-switch mb-0 d-flex align-items-center gap-2">
            <input type="checkbox" class="form-check-input m-0" name="target" {{$item->target?'checked':''}}>
            <span>Open in new window</span>
        </label>
    </div>
    <div class="text-end">
        <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Save Item</button>
    </div>
    <div class="ajax-form-message mt-3"></div>
</form>
