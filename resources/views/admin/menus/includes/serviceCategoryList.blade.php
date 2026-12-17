<form action="{{route('admin.menusItemsPost',$menu->id)}}" method="post" class="ajax-form" data-refresh="#menuItems" data-reset-on-success>
    @csrf
    <input type="hidden" name="parent" value="{{$parent->id}}" />
    <div class="mb-3">
        <label class="form-label">Select Terms <span class="text-danger">*</span></label>
        <select name="productCategories[]" data-live-search="true" title="Choose categories..." class="selectpicker form-control" multiple="multiple" required>
            @foreach($productCategories as $productCtg)
            <option value="{{$productCtg->id}}">{{$productCtg->name}} ({{\App\Support\Package::term($productCtg->type)['singular'] ?? ''}})</option>
            @if($productCtg->subctgs->count() >0) @include(adminTheme().'menus.includes.serviceCategorySubList',['subcategories' => $productCtg->subctgs,'i'=>1]) @endif
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-plus"></i> Add to Menu</button>
</form>
