<form action="{{route('admin.menusItemsPost',$menu->id)}}" method="post" class="ajax-form" data-refresh="#menuItems" data-reset-on-success>
    @csrf
    <input type="hidden" name="parent" value="{{$parent->id}}" />
    <div class="mb-3">
        <label class="form-label">Select Pages <span class="text-danger">*</span></label>
        <select name="pages[]" data-live-search="true" title="Choose pages..." class="selectpicker form-control" multiple="multiple" required>
            @foreach($pages as $page)
            <option value="{{$page->id}}">{{$page->name}} @if($page->template) ({{$page->template}}) @endif</option>
            @endforeach
        </select>
        @if ($errors->has('pages*'))
        <div class="invalid-feedback">The Page Must Be a Number</div>
        @endif
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fa fa-plus"></i> Add to Menu</button>
</form>
