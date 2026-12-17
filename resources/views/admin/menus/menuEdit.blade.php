@extends(adminTheme().'layouts.app')
@section('title')
<title>{{websiteTitle('Menu Config')}}</title>
@endsection
@push('css')
<link rel="stylesheet" href="{{asset(assetLinkAdmin().'/vendor/nestable2/css/jquery.nestable.min.css')}}">
@include(adminTheme().'menus.includes.menuItemFormCss')
<style type="text/css">
    .me-card .card-header { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; border-bottom: 1px solid #e3ebf3; }
    .me-card .card-header h4 { margin: 0; }
    .me-card .card-header small { color: #888; font-size: 12px; }

    /* add items: tabs */
    .me-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; margin-bottom: 16px; }
    .me-tabs .nav-link { display: flex; align-items: center; gap: 8px; border: 1px solid #e3e6ef; border-radius: 8px; padding: 10px 12px; color: #3d4465; font-size: 13px; font-weight: 500; background: #fff; text-align: left; width: 100%; }
    .me-tabs .nav-link i { width: 16px; color: #ea7a9a; }
    .me-tabs .nav-link.active { background: #ea7a9a; border-color: #ea7a9a; color: #fff; }
    .me-tabs .nav-link.active i { color: #fff; }
    .me-pane-hint { font-size: 12px; color: #888; margin-bottom: 12px; }
    /* ajax-form wraps submit buttons in an inline span; full width "Add to Menu" */
    .tab-pane .ajax-btn-wrap { display: block; }

    /* settings row */
    .me-settings { background: #f8f9fc; border-radius: 10px; padding: 14px 16px 4px; margin-bottom: 16px; }
    .me-settings .form-label { font-size: 12px; color: #6e6e6e; margin-bottom: 4px; }
    .me-switch { display: flex; align-items: center; gap: 8px; height: 100%; padding-top: 22px; }
    .me-switch .form-check-input { width: 42px; height: 22px; margin: 0; cursor: pointer; }

    /* tree toolbar */
    .me-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; margin-bottom: 10px; }
    .me-toolbar .me-count { font-size: 13px; color: #6e6e6e; }
    .me-toolbar .me-bulk { display: flex; align-items: center; gap: 10px; }
    .me-toolbar label { cursor: pointer; margin: 0; font-size: 13px; display: flex; align-items: center; gap: 6px; }
    .mt-help { font-size: 12px; color: #888; background: #fdf6f8; border: 1px dashed #f3c5d2; border-radius: 8px; padding: 8px 12px; margin-bottom: 14px; }
    .me-empty { text-align: center; padding: 40px 10px; color: #aab; }
    .me-empty i { font-size: 34px; display: block; margin-bottom: 10px; color: #d9dce6; }

    /* tree (also styles the copy nestable moves to <body> while dragging) */
    .menu-tree { max-width: 100%; }
    .menu-tree > .dd-list { padding-left: 0; }
    :is(.menu-tree, .dd-dragel) .dd-list .dd-list { padding-left: 32px; }
    :is(.menu-tree, .dd-dragel) .dd-item { position: relative; margin: 6px 0; }
    :is(.menu-tree, .dd-dragel) .dd-handle { height: auto; min-height: 44px; display: flex; align-items: center; gap: 10px; padding: 10px 80px 10px 12px; margin: 0;
        background: #fff; border: 1px solid #e3e6ef; border-radius: 8px; color: #3d4465; font-weight: 500; font-size: 14px; cursor: move; transition: border-color .15s, box-shadow .15s; }
    :is(.menu-tree, .dd-dragel) .dd-handle:hover { border-color: #ea7a9a; box-shadow: 0 2px 8px rgba(0,0,0,.05); color: #3d4465; background: #fff; }
    :is(.menu-tree, .dd-dragel) .dd-list .dd-list .dd-handle { background: #fbfbfd; }
    :is(.menu-tree, .dd-dragel) .mt-missing { border-color: #f72b50; }
    :is(.menu-tree, .dd-dragel) .mt-grip { color: #b5b9c8; }
    :is(.menu-tree, .dd-dragel) .mt-img { width: 22px; height: 22px; object-fit: cover; border-radius: 4px; }
    :is(.menu-tree, .dd-dragel) .mt-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    :is(.menu-tree, .dd-dragel) .mt-type { font-size: 11px; color: #999; background: #f1f2f6; border-radius: 20px; padding: 2px 9px; font-weight: 400; white-space: nowrap; }
    :is(.menu-tree, .dd-dragel) .mt-actions { position: absolute; right: 12px; top: 12px; display: flex; align-items: center; gap: 14px; z-index: 2; }
    :is(.menu-tree, .dd-dragel) .mt-actions label { margin: 0; display: flex; }
    :is(.menu-tree, .dd-dragel) .mt-edit { color: #2bc155; }
    :is(.menu-tree, .dd-dragel) .dd-placeholder { min-height: 44px; background: #fdf1f4; border: 1px dashed #ea7a9a; border-radius: 8px; margin: 6px 0; }
    .dd-dragel { list-style: none; padding: 0; margin: 0; }
    .dd-dragel > .dd-item { position: relative; margin: 0; }
    .dd-dragel .dd-list { list-style: none; padding-left: 32px; margin: 0; }
    .dd-dragel .dd-handle { box-shadow: 0 10px 24px rgba(0,0,0,.15); border-color: #ea7a9a !important; opacity: .95; }

    .me-footer { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; border-top: 1px solid #eef0f5; padding: 14px 20px; }
    .me-footer small { color: #888; }
    .me-message:empty { display: none; }
    .me-message { padding: 0 20px 6px; }

    @media (max-width: 575px) {
        .me-tabs { grid-template-columns: 1fr 1fr; }
        :is(.menu-tree, .dd-dragel) .dd-list .dd-list { padding-left: 16px; }
        :is(.menu-tree, .dd-dragel) .mt-type { display: none; }
        :is(.menu-tree, .dd-dragel) .dd-handle { padding-right: 70px; font-size: 13px; }
        .me-footer .ajax-btn-wrap, .me-footer .btn { display: block; width: 100%; }
    }
</style>
@endpush
@section('contents')

<div class="row">
    <div class="col-md-6">
        <div class="page-titles">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active"><a href="{{route('admin.dashboard')}}">Dashboard </a></li>
                <li class="breadcrumb-item active"><a href="{{route('admin.menus')}}">Menus List </a></li>
                <li class="breadcrumb-item">{{$parent->name ?: 'Menu Edit'}}</li>
            </ol>
        </div>
    </div>
    <div class="col-md-6">
        <div class="text-start text-md-end mb-3">
            <a href="{{route('admin.menus')}}" class="btn btn-info"><i class="fa-solid fa-arrow-left"></i> Back</a>
            <a href="{{route('admin.menusAction',['edit',$menu->id])}}" class="btn btn-success"><i class="fa-solid fa-rotate"></i></a>
        </div>
    </div>
</div>

@include(adminTheme().'alerts')

<div class="row">
    {{-- Add items --}}
    <div class="col-lg-4">
        <div class="card me-card">
            <div class="card-header">
                <h4 class="card-title">Add Menu Items</h4>
            </div>
            <div class="card-body">
                <div class="nav me-tabs" role="tablist">
                    <button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#addCustom" role="tab"><i class="fa-solid fa-link"></i> Custom Link</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#addPages" role="tab"><i class="fa-solid fa-file-lines"></i> Pages</button>
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#addPostCtg" role="tab"><i class="fa-solid fa-newspaper"></i> Post Category</button>
                    @if($productCategories->count())
                    <button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#addServiceCtg" role="tab"><i class="fa-solid fa-tags"></i> Theme Terms</button>
                    @endif
                </div>
                <div class="tab-content">
                    <div class="tab-pane fade show active" id="addCustom" role="tabpanel">
                        <p class="me-pane-hint">Any link - inside the site or outside.</p>
                        @include(adminTheme().'menus.includes.customLink')
                    </div>
                    <div class="tab-pane fade" id="addPages" role="tabpanel">
                        <p class="me-pane-hint">Pick one or more pages.</p>
                        @include(adminTheme().'menus.includes.pagesList')
                    </div>
                    <div class="tab-pane fade" id="addPostCtg" role="tabpanel">
                        <p class="me-pane-hint">Blog categories (sub categories shown with -).</p>
                        @include(adminTheme().'menus.includes.postCategoryList')
                    </div>
                    <div class="tab-pane fade" id="addServiceCtg" role="tabpanel">
                        <p class="me-pane-hint">Terms of the active theme (destinations, departments ...).</p>
                        @include(adminTheme().'menus.includes.serviceCategoryList')
                    </div>
                </div>
                
            </div>
        </div>
    </div>

    {{-- Menu structure --}}
    <div class="col-lg-8">
        <form action="{{route('admin.menusAction',['update',$menu->id])}}" method="post" class="ajax-form" data-refresh="#menuItems">
            @csrf
            <input type="hidden" name="tree" id="menuTreeData">
            <div class="card me-card">
                <div class="card-header">
                    <h4 class="card-title">Menu Structure</h4>
                    <small>Drag &amp; drop to arrange</small>
                </div>
                <div class="card-body">
                    <div class="me-settings">
                        <div class="row">
                            <div class="col-md-5 mb-3">
                                <label class="form-label">Menu Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control {{$errors->has('name')?'error':''}}" name="name" data-maxlength="200" placeholder="Enter Menu Name" value="{{$parent->name?:old('name')}}" required />
                            </div>
                            <div class="col-md-4 col-8 mb-3">
                                <label class="form-label">Show In</label>
                                <select class="form-control" name="location">
                                    <option value="">Not used</option>
                                    <option value="Header Menus" {{$parent->location=='Header Menus'?'selected':''}}>Header Menus</option>
                                    <option value="Footer Two" {{$parent->location=='Footer Two'?'selected':''}}>Footer Two</option>
                                    <option value="Footer Three" {{$parent->location=='Footer Three'?'selected':''}}>Footer Three</option>
                                </select>
                            </div>
                            <div class="col-md-3 col-4 mb-3">
                                <label class="me-switch form-check form-switch">
                                    <input type="checkbox" class="form-check-input" name="status" {{$parent->status=='active'?'checked':''}}>
                                    <span>Active</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div id="menuItems" class="ajax-table">
                        @php($totalItems = \App\Models\Attribute::where('type',8)->where('category_id',$parent->id)->count())
                        <div class="me-toolbar">
                            <span class="me-count"><b>{{$totalItems}}</b> {{\Str::plural('item',$totalItems)}} in this menu</span>
                            @if($menu->subMenus->count())
                            <div class="me-bulk">
                                <label><input class="checkbox form-check-input m-0" type="checkbox" id="checkall" /> Select all <span class="checkCounter"></span></label>
                                <button type="submit" class="btn btn-xs btn-outline-danger" data-loading-text="Deleting..." onclick="return confirm('Delete selected items (and their sub items)?')"><i class="fa fa-trash"></i> Delete</button>
                            </div>
                            @endif
                        </div>
                        @if($menu->subMenus->count())
                        <div class="dd menu-tree" id="menuTree">
                            <ol class="dd-list">
                                @foreach($menu->subMenus as $item)
                                @include(adminTheme().'menus.includes.menuTreeItem',['item'=>$item,'level'=>1])
                                @endforeach
                            </ol>
                        </div>
                        @else
                        <div class="me-empty">
                            <i class="fa-solid fa-bars-staggered"></i>
                            No menu item yet.<br>Add items from the left side.
                        </div>
                        @endif
                    </div>
                </div>
                <div class="me-footer">
                    <small><i class="fa-solid fa-circle-info"></i> Changes in order / sub menu are saved only after <b>Save Changes</b>.</small>
                    <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> Save Changes</button>
                </div>
                <div class="ajax-form-message me-message"></div>
            </div>
        </form>
    </div>
</div>

{{-- menu item edit popup (form is loaded by ajax; kept outside the menu form) --}}
<div class="modal fade" id="menuItemModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title">Edit Menu Item</h4>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="menuItemBody"></div>
        </div>
    </div>
</div>

@endsection
@push('js')
<script src="{{asset(assetLinkAdmin().'/js/ajax-form.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/js/ajax-table.js')}}"></script>
<script src="{{asset(assetLinkAdmin().'/vendor/nestable2/js/jquery.nestable.min.js')}}"></script>
<script>
(function(){
    // tree order goes with the form (parent + position of every item)
    function saveTree(){
        $('#menuTreeData').val($('#menuTree').length ? JSON.stringify($('#menuTree').nestable('serialize')) : '');
    }
    function initTree(){
        var $tree = $('#menuTree');
        if(!$tree.length){ saveTree(); return; }
        if($tree.data('nestable')) return;
        $tree.nestable({maxDepth: 3, expandBtnHTML: '', collapseBtnHTML: ''}).on('change', saveTree);
        // edit link + delete checkbox are not drag handles
        $tree.find('.mt-actions').addClass('dd-nodrag');
        saveTree();
    }
    initTree();
    // re-init after the list part is reloaded by ajax-form
    $(document).on('ajax:swapped', '#menuItems', initTree);

    // edit item in popup
    var itemModal = new bootstrap.Modal(document.getElementById('menuItemModal'));
    $(document).on('click', '#menuTree .mt-edit', function(e){
        e.preventDefault();
        var url = $(this).attr('href');
        $('#menuItemBody').html('<div class="text-center text-muted py-5"><span class="spinner-border spinner-border-sm"></span> Loading...</div>');
        itemModal.show();
        $.ajax({url: url, dataType: 'json'}).done(function(res){
            $('#menuItemBody').html(res.html);
        }).fail(function(xhr){
            $('#menuItemBody').html('<div class="alert alert-danger mb-0">' + $.ajaxUi.errorMessage(xhr) + '</div>');
        });
    });
    // saved => tree is refreshed by data-refresh; close the popup
    $(document).on('ajax:success', '#menuItemBody form', function(){
        setTimeout(function(){ itemModal.hide(); }, 700);
    });
})();
</script>
@endpush
