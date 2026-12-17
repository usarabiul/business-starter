<form action="{{route('admin.menusItemsPost',$menu->id)}}" method="post" class="ajax-form" data-refresh="#menuItems" data-reset-on-success>
    @csrf
    <input type="hidden" name="parent" value="{{$parent->id}}" />
    <div class="mb-3">
        <label class="form-label">Select Post Categories <span class="text-danger">*</span></label>
        <select name="blogCategories[]" data-live-search="true" title="Choose categories..." class="selectpicker form-control" multiple="multiple" required>
            @foreach($blogCategories as $bctg)
            <option value="{{$bctg->id}}">{{$bctg->name}}</option>
            @if($bctg->subctgs->count() >0) @include(adminTheme().'menus.includes.postCategorySubList',['subcategories' => $bctg->subctgs,'i'=>1]) @endif
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-plus"></i> Add to Menu</button>
</form>
